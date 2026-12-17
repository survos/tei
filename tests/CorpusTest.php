<?php

declare(strict_types=1);

namespace Survos\Tei\Tests;

use PHPUnit\Framework\TestCase;
use Survos\Tei\Body;
use Survos\Tei\Highlight;
use Survos\Tei\Marker;
use Survos\Tei\Node;
use Survos\Tei\Prose;
use Survos\Tei\Reader;
use Survos\Tei\Speech;
use Survos\Tei\Verse;

final class CorpusTest extends TestCase
{
    private function body(string $xml): Body
    {
        $doc = new \DOMDocument();
        self::assertTrue($doc->loadXML($xml, LIBXML_NONET));

        return (new Reader())->body($doc->getElementsByTagNameNS(Reader::NS, 'body')->item(0));
    }

    public function testPerseusVerseStructure(): void
    {
        // Synthetic text in the structure of the opening of Iliad 1.
        $body = $this->body(<<<'XML'
            <TEI xmlns="http://www.tei-c.org/ns/1.0"><text><body>
              <div type="edition" xml:lang="grc"><div type="textpart" subtype="Book" n="1">
                <milestone ed="p" n="1" unit="card"/>
                <l n="1"><milestone ed="P" unit="para"/>α <q>β</q> γ</l>
              </div></div>
            </body></text></TEI>
            XML);
        [$marker, $verse] = $body->content[0]->content[0]->content;
        self::assertInstanceOf(Marker::class, $marker);
        self::assertInstanceOf(Verse::class, $verse);
        self::assertSame('1', $verse->n);
        self::assertSame('α β γ', $verse->text());
    }

    public function testNestedDirectionsKeepWordBoundaries(): void
    {
        $body = $this->body(<<<'XML'
            <TEI xmlns="http://www.tei-c.org/ns/1.0"><text><body>
              <stage><stage>formerly <name>A</name></stage>, <stage>now <hi>B</hi> again</stage></stage>
            </body></text></TEI>
            XML);
        self::assertSame('formerly A, now B again', $body->content[0]->text());
    }

    public function testLibraryOfCongressStructures(): void
    {
        $reader = new Reader();
        $header = '<teiheader><filedesc><publicationstmt><p>Metadata</p></publicationstmt></filedesc></teiheader>';
        [$block] = iterator_to_array($reader->transcript("<tei2><body><tei2>$header<text><div><p><hi rend='bold'>A</hi> B</p></div></text></tei2></body></tei2>"));
        self::assertInstanceOf(Highlight::class, $block->content[0]);
        self::assertSame('A B', $block->text());
        [$turn] = iterator_to_array($reader->transcript('<TEI.2><teiHeader><p>Metadata</p></teiHeader><text><body><div1><sp><speaker>A</speaker><p>B</p></sp></div1></body></text></TEI.2>'));
        self::assertInstanceOf(Speech::class, $turn);
        self::assertSame('B', $turn->content[1]->text());
    }

    public function testFullSourceFiles(): void
    {
        $dir = getenv('TEI_FIXTURES');
        if (!$dir) {
            self::markTestSkipped('Set TEI_FIXTURES for the external corpus checks described in README.md.');
        }
        foreach (['afc1941018_afs05091b-transcript.xml' => [10, Prose::class], 'afc2001001.44003-transcript.xml' => [6, Speech::class]] as $file => [$count, $type]) {
            $blocks = iterator_to_array((new Reader())->transcript(file_get_contents("$dir/$file")));
            self::assertCount($count, $blocks);
            self::assertContainsOnlyInstancesOf($type, $blocks);
        }
        $play = $this->body(file_get_contents("$dir/comedyerrors.xml"));
        self::assertSame(155, iterator_count($play->directions()));
        $epic = $this->body(file_get_contents("$dir/iliad.xml"));
        self::assertSame(15687, self::verseCount($epic));
    }

    private static function verseCount(Node $node): int
    {
        $count = (int) ($node instanceof Verse);
        foreach ($node->content as $child) {
            if ($child instanceof Node) {
                $count += self::verseCount($child);
            }
        }

        return $count;
    }
}
