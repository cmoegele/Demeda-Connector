<?php
final class TypesController extends MosesConnector\AuthenticatedController
{
    public function before_filter(&$action, &$args)
    {
        parent::before_filter($action, $args);

        $class = $this->mapTypeToClass($action);
        if (!class_exists($class)) {
            throw new MosesConnector\NotFoundException();
        }

        ini_set('memory_limit', '2G');

        array_unshift($args, $class, $action);
        $action = 'export';
    }

    public function export_action($class, $type)
    {
        $type_class = new $class();

        $this->render_xml($type_class(), $type);
    }

    private function render_xml(array $data, $type)
    {
        // "Create" the document.
        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->preserveWhiteSpace = false;
        $xml->formatOutput = true;
        $xml->standalone = false;

        $xml->appendChild($import = $xml->createElement('import'));
        $import->setAttribute('xmlns', 'https://www.mathplan.de/moses/xsd/default');

        $import->appendChild($list = $xml->createElement('list'));
        $list->setAttribute('type', $type);

        foreach ($data as $row) {
            $entry = $xml->createElement($type);

            foreach ($row as $key => $value) {
                if (is_array($value)) {
                    foreach ($value as $val) {
                        $this->addNode($xml, $entry, $key, $val);
                    }
                } else{
                    $this->addNode($xml, $entry, $key, $value);
                }
            }

            $list->appendChild($entry);
        }

        // Validate xml
        libxml_use_internal_errors(true);
        if (!Request::submitted('novalidate') && !$this->validateXML($xml)) {
            page_close();

            header('Content-Type: text/plain;charset=utf-8');
            header('Status: 500 Validation failed');
            print "Validation failed\n";
            print "=================\n";
            foreach (libxml_get_errors() as $error) {
                print $this->transformError($error) . "\n";
            }
            die;
        } else {
            $this->set_content_type('application/xml; charset=UTF-8');
            $this->render_text($xml->saveXML());
        }
    }

    private function addNode($document, $entry, $key, $value)
    {
        if ($value === MosesConnector::NODE_UNDEFINED) {
            return;
        }

        $item = $document->createElement($key, '');
        $item->nodeValue = $this->transform($value, $item, $document);
        $entry->appendChild($item);

    }

    private function transform($what, &$item, $document)
    {
        if ($what instanceof MosesConnector\Date) {
            return $what->format('Y-m-d');
        }

        if ($what instanceof DateTime) {
            return $what->format('Y-m-d\TH:i:s');
        }

        if (is_bool($what)) {
            return $what ? 'true' : 'false';
        }

        if ($what === null) {
            $document->createAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'xsi:nil');
            $attribute = $document->createAttribute('xsi:nil');
            $attribute->value = 'true';
            $item->appendChild($attribute);

            return null;
        }

        return htmlspecialchars($what);
    }

    private function mapTypeToClass($type)
    {
        // Convert type to PascalCase
        $type = implode(array_map('ucfirst', preg_split('/[^a-z]/', strtolower($type))));
        return "MosesConnector\\Types\\{$type}";
    }

    private function validateXML(DOMDocument $xml)
    {
        $temp_file = tempnam('/tmp', 'xml-validation');
        $xml->save($temp_file);

        $temp_dom = new DOMDocument();
        $temp_dom->load($temp_file);

        if (is_file($temp_file)) {
            unlink($temp_file);
        }

        return $temp_dom->schemaValidate(__DIR__ . '/../moses/moses.xsd');
    }

    private function transformError(LibXMLError $error)
    {
        $type = 'Warning';
        if ($error->level === LIBXML_ERR_ERROR) {
            $type = 'Error';
        } elseif ($error->level === LIBXML_ERR_FATAL) {
            $type = 'Fatal error';
        }

        return sprintf(
            '%s [#%u] at line %u: %s',
            $type,
            $error->code,
            $error->line,
            $error->message
        );
    }
}
