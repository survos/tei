<?php

declare(strict_types=1);

namespace Survos\Tei;

use Survos\Slugline\Xml\Mapping\Attr;
use Survos\Slugline\Xml\Mapping\Element;

#[Element('hi')]
final class Highlight extends Node
{
    #[Attr] public ?string $rend = null;
}
