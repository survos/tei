# survos/tei

Read [Text Encoding Initiative (TEI) XML](https://tei-c.org/release/doc/tei-p5-doc/en/html/ST.html) into typed PHP objects. Requires PHP 8.4+.

TEI defines a modular standard for encoding texts. This library implements a subset. Use `Reader::body()` for ordered P5 text, including divisions, paragraphs, verse, speeches and stage directions. Use `Reader::transcript()` for a view of speaker turns or paragraphs, including selected older unnamespaced encodings. Neither method validates a document against a TEI schema or guarantees a lossless round trip. Keep the original XML for headers, unmapped attributes and extensions.

```sh
composer require survos/tei
```

## Dependencies

[survos/xml-mapper](https://github.com/survos/xml-mapper) hydrates the mapped body elements. The transcript reader uses DOM and XPath and shares the same model. Neither reader requires a screenplay library.

## Reading a P5 body

Select a TEI body from a DOM document. The reader uses the shared XML mapper to hydrate ordered mixed content with source IDs, line numbers, speaker references and nested directions.

```php
use Survos\Tei\Reader;

$document = new DOMDocument();
$document->loadXML($xml, LIBXML_NONET);
$body = (new Reader())->body($document->getElementsByTagNameNS(Reader::NS, 'body')->item(0));
foreach ($body->directions() as $stage) {
    echo $stage->id, ' ', $stage->type, ' ', $stage->text(), PHP_EOL;
}
```

On a Speech, fragments() yields Stage objects and pairs of line marker and text in document order. The marker can be null. A direction may interrupt a single line. Use foreach or iterator_to_array with preserve_keys set to false. See [Node](src/Node.php) for the supported elements. The mapper normalizes whitespace. Use the original XML when spacing is editorially significant.

## Interviews

```php
foreach ((new Reader())->transcript($xml) as $block) {
    // Speech containing Speaker and Prose children, or a loose Prose paragraph.
}
```

The reader accepts TEI namespaces and unnamespaced TEI.2 documents, excludes headers and prefers explicit speaker turns. Paragraphs preserve highlight runs. Speaker inference, heading conventions and downstream rendering belong to the consumer. Invalid XML raises InvalidArgumentException during iteration.

## Testing across collections

Run `vendor/bin/phpunit tests` for offline examples. [CorpusTest](tests/CorpusTest.php) also accepts a directory of local source files. The test performs no downloads and the package redistributes no collection texts.

| Collection | File in `TEI_FIXTURES` | Check |
| --- | --- | --- |
| [ShakeDraCor, The Comedy of Errors](https://raw.githubusercontent.com/dracor-org/shakedracor/66efae847ba80c1d66cb346665117b1be3b790e5/tei/the-comedy-of-errors.xml) | `comedyerrors.xml` | 155 stage directions |
| [Perseus, Homer’s Iliad](https://raw.githubusercontent.com/PerseusDL/canonical-greekLit/a0ba24d352ce6fdd1c356ae1e6fdce3bf31221d0/data/tlg0012/tlg001/tlg0012.tlg001.perseus-grc2.xml) | `iliad.xml` | 15,687 verse elements |
| Library of Congress, Alice Gaston | `afc1941018_afs05091b-transcript.xml` | 10 paragraphs from nested lowercase `tei2` |
| Library of Congress, Thorvald Aanden | `afc2001001.44003-transcript.xml` | 6 explicit speaker turns from `TEI.2` |

The LOC counts apply to the two Harvest test fixtures in `tests/Fixtures/loc/`, which may be excerpts. Copy them alongside the two linked XML files, then run `TEI_FIXTURES=/path/to/files vendor/bin/phpunit tests`. These checks cover structure and counts. They do not certify full support for any collection.
