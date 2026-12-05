<?php

declare(strict_types=1);

namespace Tavaan\Engines\Utility;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۶۱ — XML: رمزگذار/رمزگشای XML بومی (encode/decode/validate).
 * phase 202، layer 0، group utility، profile shared+full، survival vital.
 * بدون وابستگی خارجی؛ از ext-dom و ext-simplexml (هستهٔ PHP) استفاده می‌کند.
 */
final class XmlEngine extends AbstractEngine
{
    /** @param array<string, mixed> $data */
    public function encode(array $data, string $root = 'root'): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $rootEl = $dom->createElement($this->safeTag($root));
        $dom->appendChild($rootEl);
        $this->append($dom, $rootEl, $data);

        return $dom->saveXML() ?: '';
    }

    /** @return array<string, mixed> */
    public function decode(string $xml): array
    {
        $prev = libxml_use_internal_errors(true);
        $simple = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NOCDATA);
        if ($simple === false) {
            libxml_use_internal_errors($prev);
            InfrastructureException::raise('XML نامعتبر — invalid xml', ['xml' => $xml]);
        }
        libxml_use_internal_errors($prev);

        return $this->xmlToArray($simple);
    }

    public function validate(string $xml): bool
    {
        $prev = libxml_use_internal_errors(true);
        $ok = simplexml_load_string($xml) !== false;
        libxml_use_internal_errors($prev);

        return $ok;
    }

    private function append(\DOMDocument $dom, \DOMElement $parent, mixed $data): void
    {
        foreach ($data as $key => $value) {
            if (is_int($key)) {
                $key = 'item';
            }
            $el = $dom->createElement($this->safeTag((string) $key));
            $parent->appendChild($el);
            if (is_array($value)) {
                $this->append($dom, $el, $value);
            } else {
                $el->appendChild($dom->createTextNode((string) $value));
            }
        }
    }

    /** @return array<string, mixed> */
    private function xmlToArray(\SimpleXMLElement $el): array
    {
        $out = [];
        foreach ($el->children() as $child) {
            $name = $child->getName();
            $val = $child->count() > 0 ? $this->xmlToArray($child) : (string) $child;
            if (isset($out[$name])) {
                if (!is_array($out[$name]) || !array_is_list($out[$name])) {
                    $out[$name] = [$out[$name]];
                }
                $out[$name][] = $val;
            } else {
                $out[$name] = $val;
            }
        }

        return $out;
    }

    private function safeTag(string $tag): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_\-:]/', '_', $tag);
        if ($clean === '' || $clean === null || preg_match('/^[^a-zA-Z_]/', $clean)) {
            $clean = 'tag_' . $clean;
        }

        return $clean;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.xml', version: '0.1.0', name: 'XML', persianName: 'اکس‌ام‌ال', contract: 'EngineContract', layer: 0, phase: 202, group: 'utility', profile: ['shared', 'full'], survival: 'vital', dependsOn: [], swappable: false, minImplementations: 1);
    }
}
