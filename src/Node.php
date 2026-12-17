<?php

declare(strict_types=1);

namespace Survos\Tei;

use Survos\Slugline\Xml\Mapping\Attr;
use Survos\Slugline\Xml\Mapping\MixedContent;

/** Ordered mixed content of the ShakeDraCor drama profile. */
abstract class Node
{
    #[Attr('{http://www.w3.org/XML/1998/namespace}id')] public ?string $id = null;
    #[Attr] public ?string $n = null;
    #[Attr] public ?string $type = null;
    #[Attr] public ?string $who = null;
    #[MixedContent([Division::class, Speech::class, Stage::class, Verse::class, Prose::class,
        BreakLine::class, Stanza::class, Quote::class, Block::class, Marker::class, Gap::class,
        Label::class, Highlight::class, Name::class, Heading::class, Speaker::class])]
    public array $content = [];

    public function people(): array
    {
        return preg_split('/[\s#]+/', $this->who ?? '', flags: PREG_SPLIT_NO_EMPTY);
    }

    public function text(): string
    {
        return trim($this->innerText());
    }

    // Spaces just inside an inline tag can separate two words in its parent.
    private function innerText(): string
    {
        return implode('', array_map(static fn ($child) => is_string($child) ? $child : $child->innerText(), $this->content));
    }

    /** @return iterable<Stage> */
    public function directions(): iterable
    {
        if ($this instanceof Stage) {
            yield $this;
        }
        foreach ($this->content as $child) {
            if ($child instanceof self) {
                foreach ($child->directions() as $direction) {
                    yield $direction;
                }
            }
        }
    }

    /** Preserve a direction inside a verse or prose line at its exact position. */
    public function fragments(?Node &$line = null): iterable
    {
        if ($this instanceof Verse || $this instanceof Prose || $this instanceof Block) {
            $line = $this;
        }
        foreach ($this->content as $child) {
            if ($child instanceof Stage) {
                yield $child;
            } elseif ($child instanceof Speaker || $child instanceof Heading) {
                continue;
            } elseif ($child instanceof BreakLine) {
                $line = $child;
            } elseif (is_string($child)) {
                if ('' !== trim($child)) {
                    yield [$line, $child];
                }
            } else {
                foreach ($child->fragments($line) as $fragment) {
                    yield $fragment;
                }
            }
        }
    }
}
