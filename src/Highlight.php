<?php

declare(strict_types=1);

namespace Survos\Tei;

use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Element;

#[Element('hi', inline: true)]
final class Highlight extends Node
{
    #[Attr] public ?string $rend = null;
}
