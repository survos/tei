# survos/tei

Read the ShakeDraCor drama profile and TEI interview transcripts in PHP 8.4+.

## Drama

Select a TEI body from a DOM document. The reader uses Slugline’s Sabre XML mapper to hydrate ordered mixed content with source IDs, line numbers, speaker references and nested directions.

```php
use Survos\Tei\Reader;

$document = new DOMDocument();
$document->loadXML($xml, LIBXML_NONET);
$body = (new Reader())->body($document->getElementsByTagNameNS(Reader::NS, 'body')->item(0));
foreach ($body->directions() as $stage) {
    echo $stage->id, ' ', $stage->type, ' ', $stage->text(), PHP_EOL;
}
```

On a Speech, fragments() yields Stage objects and pairs of line marker and text in document order. The marker can be null. A direction may interrupt a single line. Use foreach or iterator_to_array with preserve_keys set to false. The body reader supports the mapped drama vocabulary, not arbitrary TEI extensions.

## Interviews

```php
foreach ((new Reader())->transcript($xml) as $block) {
    // Speech containing Speaker and Prose children, or a loose Prose paragraph.
}
```

The reader accepts TEI namespaces and unnamespaced TEI.2 documents, excludes headers and prefers explicit speaker turns. Paragraphs preserve highlight runs. Speaker inference, heading conventions and downstream rendering belong to the consumer. Invalid XML raises InvalidArgumentException during iteration.
