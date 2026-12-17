<?php

declare(strict_types=1);

namespace Survos\Tei\Tests;

use PHPUnit\Framework\TestCase;
use Survos\Tei\Highlight;
use Survos\Tei\Prose;
use Survos\Tei\Reader;
use Survos\Tei\Speaker;
use Survos\Tei\Speech;
use Survos\Tei\Stage;

final class ReaderTest extends TestCase
{
    public function testDramaPreservesSourceIdsAndInlineCues(): void
    {
        $doc = new \DOMDocument();
        $doc->loadXML(<<<'XML'
            <TEI xmlns="http://www.tei-c.org/ns/1.0"><text><body>
              <div type="scene" n="1"><sp xml:id="s1" who="#a #b">
                <speaker>Both</speaker>
                <l xml:id="l1" n="1.1.1">Wait.<stage xml:id="d1" type="exit" who="#b">B leaves.</stage>Go!</l>
                <p><lb xml:id="l2"/>Now.</p>
              </sp></div>
            </body></text></TEI>
            XML);
        $body = (new Reader())->body($doc->getElementsByTagName('body')->item(0));
        $speech = $body->content[0]->content[0];
        self::assertInstanceOf(Speech::class, $speech);
        self::assertSame('s1', $speech->id);
        self::assertSame(['a', 'b'], $speech->people());
        [$before, $stage, $after, $prose] = iterator_to_array($speech->fragments(), false);
        self::assertSame('l1', $before[0]->id);
        self::assertSame('Wait.', trim($before[1]));
        self::assertInstanceOf(Stage::class, $stage);
        self::assertSame('d1', $stage->id);
        self::assertSame($before[0], $after[0]);
        self::assertSame('Go!', trim($after[1]));
        self::assertSame('l2', $prose[0]->id);
    }

    public function testNamespacedTranscriptSkipsHeaderAndPreservesTurns(): void
    {
        $xml = '<TEI xmlns="http://www.tei-c.org/ns/1.0"><teiHeader><sp><speaker>Header</speaker></sp></teiHeader>
            <text><body><sp xml:id="one"><speaker>A</speaker><p>First</p><p>Second</p></sp></body></text></TEI>';
        $turns = iterator_to_array((new Reader())->transcript($xml));
        self::assertCount(1, $turns);
        self::assertSame('one', $turns[0]->id);
        self::assertInstanceOf(Speaker::class, $turns[0]->content[0]);
        self::assertSame('Second', $turns[0]->content[2]->text());
    }

    public function testLooseParagraphsExposeHighlightStructure(): void
    {
        $xml = '<tei2><teiheader><p>Description</p></teiheader><text><p><hi rend="bold">End</hi></p></text></tei2>';
        $rows = iterator_to_array((new Reader())->transcript($xml));
        self::assertCount(1, $rows);
        self::assertInstanceOf(Prose::class, $rows[0]);
        self::assertInstanceOf(Highlight::class, $rows[0]->content[0]);
        self::assertSame('bold', $rows[0]->content[0]->rend);
    }

    public function testInlineWhitespaceSeparatesWords(): void
    {
        $xml = '<TEI.2><p>One <hi rend="bold">small </hi>step.</p></TEI.2>';
        [$p] = iterator_to_array((new Reader())->transcript($xml));
        self::assertSame('One small step.', $p->text());
    }

    public function testInvalidTranscriptFailsExplicitly(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        iterator_to_array((new Reader())->transcript('<TEI.2>'));
    }
}
