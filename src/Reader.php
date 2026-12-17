<?php

declare(strict_types=1);

namespace Survos\Tei;

use Survos\Slugline\Xml\Mapper;

/** The drama profile keeps mixed content. The interview profile preserves turn boundaries. */
final class Reader
{
    public const string NS = 'http://www.tei-c.org/ns/1.0';

    private ?Mapper $mapper = null;

    /** C14N includes inherited namespaces when the caller selected a subtree. */
    public function body(\DOMElement $body): Body
    {
        if ('body' !== $body->localName || self::NS !== $body->namespaceURI) {
            throw new \InvalidArgumentException('Expected a TEI body element.');
        }
        $this->mapper ??= new Mapper(self::NS, [Body::class]);

        return $this->mapper->read($body->C14N());
    }

    /**
     * TEI P5 and unnamespaced TEI.2 transcripts. Prefer explicit speaker turns
     * over loose paragraphs. Unrecognized inline markup contributes its text.
     *
     * @return iterable<Speech|Prose>
     */
    public function transcript(string $xml): iterable
    {
        $doc = new \DOMDocument();
        if ('' === trim($xml) || !$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | (defined('LIBXML_NO_XXE') ? LIBXML_NO_XXE : 0))) {
            throw new \InvalidArgumentException('Invalid transcript XML.');
        }
        $xp = new \DOMXPath($doc);
        $xp->registerNamespace('tei', self::NS);
        $outsideHeader = 'not(ancestor::*[translate(local-name(), "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz")="teiheader"])';
        $turns = $xp->query("//*[self::sp or self::tei:sp][speaker or tei:speaker][$outsideHeader]");
        if (!$turns->length) {
            foreach ($xp->query("//*[self::p or self::tei:p][$outsideHeader]") as $paragraph) {
                yield $this->paragraph($paragraph);
            }

            return;
        }
        foreach ($turns as $element) {
            $turn = new Speech();
            $turn->id = $element->getAttribute('xml:id') ?: null;
            $turn->who = $element->getAttribute('who') ?: null;
            foreach ($element->childNodes as $child) {
                if (!$child instanceof \DOMElement) {
                    continue;
                }
                if ('speaker' === $child->localName) {
                    $speaker = new Speaker();
                    $speaker->content = [$child->textContent];
                    $turn->content[] = $speaker;
                } else {
                    $turn->content[] = $this->paragraph($child);
                }
            }
            yield $turn;
        }
    }

    private function paragraph(\DOMElement $element): Prose
    {
        $p = new Prose();
        $p->id = $element->getAttribute('xml:id') ?: null;
        foreach ($element->childNodes as $child) {
            if ($child instanceof \DOMElement && 'hi' === strtolower($child->localName)) {
                $highlight = new Highlight();
                $highlight->rend = $child->getAttribute('rend') ?: null;
                $highlight->content = [$child->textContent];
                $p->content[] = $highlight;
            } elseif ($child instanceof \DOMText || $child instanceof \DOMElement) {
                $p->content[] = $child->textContent;
            }
        }

        return $p;
    }
}
