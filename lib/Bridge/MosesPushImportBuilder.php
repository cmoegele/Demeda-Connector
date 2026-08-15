<?php
namespace MosesConnector\Bridge;

/**
 * Erzeugt Moses-Push-Import-XML (modification/ADAPT) für eidFromImport.
 */
final class MosesPushImportBuilder
{
    /**
     * @param list<array<string, mixed>> $updates
     */
    public function build(array $updates, bool $execute = false): string
    {
        $xml = new \DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;

        $import = $xml->createElement('import');
        $import->setAttribute('xmlns', 'https://www.mathplan.de/moses/xsd/default');
        $import->setAttribute('execute', $execute ? 'true' : 'false');
        $xml->appendChild($import);

        $list = $xml->createElement('list');
        $list->setAttribute('type', 'modification');
        $import->appendChild($list);

        foreach ($updates as $update) {
            $list->appendChild($this->createModification($xml, $update));
        }

        return $xml->saveXML() ?: '';
    }

    /**
     * @param array<string, mixed> $update
     */
    private function createModification(\DOMDocument $xml, array $update): \DOMElement
    {
        $modification = $xml->createElement('modification');

        $modification->appendChild($xml->createElement('action', 'ADAPT'));

        $inner_list = $xml->createElement('list');
        $inner_list->setAttribute('type', (string) $update['entity']);
        $modification->appendChild($inner_list);

        $entity_tag = (string) $update['entity'];
        $entity = $xml->createElement($entity_tag);
        $this->appendText($xml, $entity, 'id', (string) $update['id']);
        $this->appendText($xml, $entity, 'name', (string) $update['name']);

        if ($entity_tag === 'mpl_modul') {
            $this->appendText($xml, $entity, 'kurzname', (string) $update['kurzname']);
        } else {
            $this->appendText($xml, $entity, 'mplModulId', (string) $update['mplModulId']);
            $this->appendText($xml, $entity, 'mplSubmodultyp', 'Regulaer');
        }

        $inner_list->appendChild($entity);
        $this->appendText($xml, $modification, 'id', (string) $update['target_eid']);

        return $modification;
    }

    private function appendText(\DOMDocument $xml, \DOMElement $parent, string $tag, string $value): void
    {
        $node = $xml->createElement($tag);
        $node->appendChild($xml->createTextNode($value));
        $parent->appendChild($node);
    }
}
