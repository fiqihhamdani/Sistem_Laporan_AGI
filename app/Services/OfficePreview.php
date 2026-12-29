<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use PharData;
use RuntimeException;

class OfficePreview
{
    private const XML_LIMIT = 4 * 1024 * 1024;

    public function read(string $path, string $format): array
    {
        try {
            $archive = new PharData($path);

            return $format === 'docx' ? $this->word($archive) : $this->workbook($archive);
        } catch (RuntimeException) {
            return [];
        }
    }

    private function xml(PharData $archive, string $name, string $prefix): ?DOMXPath
    {
        if (! isset($archive[$name]) || $archive[$name]->getSize() > self::XML_LIMIT) {
            return null;
        }

        $contents = $archive[$name]->getContent();
        $document = new DOMDocument;
        if ($contents === '' || ! $document->loadXML($contents, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
            || $document->doctype !== null || ! $document->documentElement?->namespaceURI) {
            return null;
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace($prefix, $document->documentElement->namespaceURI);

        return $xpath;
    }

    private function word(PharData $archive): array
    {
        $document = $this->xml($archive, 'word/document.xml', 'w');
        if ($document === null) {
            return [];
        }

        $blocks = [];
        foreach ($document->query('//w:body//w:p[not(ancestor::w:tbl)] | //w:body//w:tbl[not(ancestor::w:tbl)]') as $block) {
            if ($block->localName === 'p') {
                $text = $document->evaluate('string(.)', $block);
                if (trim($text) !== '') {
                    $blocks[] = ['text' => $text];
                }

                continue;
            }

            $rows = [];
            foreach ($document->query('./w:tr', $block) as $row) {
                $cells = [];
                foreach ($document->query('./w:tc', $row) as $cell) {
                    $cells[] = trim($cell->textContent);
                }
                $rows[] = $cells;
            }
            $blocks[] = ['rows' => $rows];
        }

        return $blocks;
    }

    private function workbook(PharData $archive): array
    {
        $workbook = $this->xml($archive, 'xl/workbook.xml', 'x');
        $relationships = $this->xml($archive, 'xl/_rels/workbook.xml.rels', 'p');
        if ($workbook === null || $relationships === null) {
            return [];
        }

        $worksheetPaths = [];
        foreach ($relationships->query('/p:Relationships/p:Relationship') as $relationship) {
            $target = $relationship->getAttribute('Target');
            if ($relationship->getAttribute('TargetMode') !== 'External'
                && str_ends_with($relationship->getAttribute('Type'), '/worksheet')
                && preg_match('~\A(?:/xl/)?(worksheets/[\w.-]+\.xml)\z~', $target, $match)) {
                $worksheetPaths[$relationship->getAttribute('Id')] = 'xl/'.$match[1];
            }
        }

        $strings = [];
        $shared = $this->xml($archive, 'xl/sharedStrings.xml', 'x');
        if ($shared !== null) {
            foreach ($shared->query('/x:sst/x:si') as $item) {
                $strings[] = $item->textContent;
            }
        }

        $sheets = [];
        foreach ($workbook->query('/x:workbook/x:sheets/x:sheet[position() <= 8]') as $sheet) {
            $namespace = $sheet->lookupNamespaceURI('r');
            $id = $sheet->getAttributeNS($namespace, 'id');
            $path = $worksheetPaths[$id] ?? null;
            if ($path !== null && ($worksheet = $this->xml($archive, $path, 'x')) !== null) {
                $sheets[] = ['name' => $sheet->getAttribute('name'), 'rows' => $this->worksheet($worksheet, $strings)];
            }
        }

        return $sheets;
    }

    private function worksheet(DOMXPath $worksheet, array $strings): array
    {
        $rows = [];
        foreach ($worksheet->query('/x:worksheet/x:sheetData/x:row[position() <= 150]') as $row) {
            $cells = [];
            foreach ($worksheet->query('./x:c[position() <= 40]', $row) as $cell) {
                $column = 0;
                $reference = $cell->getAttribute('r');
                foreach (str_split(rtrim($reference, '0123456789')) as $letter) {
                    $column = $column * 26 + ord($letter) - ord('A') + 1;
                    if ($column > 40) {
                        break;
                    }
                }
                if ($column < 1 || $column > 40) {
                    continue;
                }

                $raw = $worksheet->evaluate('string(x:v)', $cell);
                $value = match ($cell->getAttribute('t')) {
                    's' => ctype_digit($raw) ? ($strings[(int) $raw] ?? '') : '',
                    'inlineStr' => $worksheet->evaluate('string(x:is)', $cell),
                    default => $raw,
                };
                $cells[$column - 1] = mb_strcut($value, 0, 1024, 'UTF-8').(strlen($value) > 1024 ? '…' : '');
            }
            if ($cells !== []) {
                $rows[] = array_replace(array_fill(0, max(array_keys($cells)) + 1, ''), $cells);
            }
        }

        return $rows;
    }
}
