<?php

declare(strict_types=1);

namespace Tavaan\Engines\Xml;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۶۱ — XML: رمزگذار/رمزگشای XML بومی (encode/decode/validate).
 * phase 202، layer 0، group utility، profile shared+full، survival vital.
 * بدون وابستگی خارجی؛ از ext-dom و ext-simplexml (هستهٔ PHP) استفاده می‌کند.
 *
 * سخت‌سازی XXE: LIBXML_NONET در همهٔ simplexml_load_stringها برای مسدودکردن
 * بارگذاری موجودیت خارجی/شبکه. عمق تودرتو با سقف 256 محدود می‌شود.
 */
final class XmlEngine extends AbstractEngine
{
    /** سقف عمق تودرتو برای جلوگیری از XML bomb / استک سرریز. */
    private const MAX_DEPTH = 256;

    /** @param array<string, mixed> $data */
    public function encode(array $data, string $root = 'root'): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $rootEl = $dom->createElement($this->safeTag($root));
        $dom->appendChild($rootEl);
        $this->append($dom, $rootEl, $data, 0);

        $xml = $dom->saveXML();
        if ($xml === false) {
            InfrastructureException::raise(
                'شکست کدگذاری XML — saveXML failed',
                ['root' => $root],
            );
        }

        return $xml;
    }

    /** @return array<string, mixed> */
    public function decode(string $xml): array
    {
        $prev = libxml_use_internal_errors(true);
        try {
            $simple = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
            if ($simple === false) {
                InfrastructureException::raise(
                    'XML نامعتبر — invalid xml',
                    ['length' => strlen($xml), 'snippet' => substr($xml, 0, 200)],
                );
            }

            return $this->xmlToArray($simple, 0);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    public function validate(string $xml): bool
    {
        $prev = libxml_use_internal_errors(true);
        try {
            return simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET) !== false;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    /**
     * افزودن بازگشتی گره‌ها.
     *
     * @param array<string, mixed> $data
     * @throws InfrastructureException سرریز عمق تودرتو.
     */
    private function append(\DOMDocument $dom, \DOMElement $parent, mixed $data, int $depth): void
    {
        if ($depth >= self::MAX_DEPTH) {
            InfrastructureException::raise(
                'سرریز عمق XML — xml nesting exceeds max depth',
                ['depth' => $depth, 'max' => self::MAX_DEPTH],
            );
        }
        foreach ($data as $key => $value) {
            if (is_int($key)) {
                $key = 'item';
            }
            $el = $dom->createElement($this->safeTag((string) $key));
            $parent->appendChild($el);
            if (is_array($value)) {
                $this->append($dom, $el, $value, $depth + 1);
            } else {
                $el->appendChild($dom->createTextNode((string) $value));
            }
        }
    }

    /**
     * تبدیل بازگشتی SimpleXMLElement به آرایه.
     *
     * @return array<string, mixed>
     * @throws InfrastructureException سرریز عمق تودرتو.
     */
    private function xmlToArray(\SimpleXMLElement $el, int $depth): array
    {
        if ($depth >= self::MAX_DEPTH) {
            InfrastructureException::raise(
                'سرریز عمق XML — xml nesting exceeds max depth',
                ['depth' => $depth, 'max' => self::MAX_DEPTH],
            );
        }
        $out = [];
        foreach ($el->children() as $child) {
            $name = $child->getName();
            $val = $child->count() > 0 ? $this->xmlToArray($child, $depth + 1) : (string) $child;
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
        return new Manifest(
            id: 'engine.xml',
            version: '0.1.0',
            name: 'XML',
            persianName: 'اکس‌ام‌ال',
            contract: 'EngineContract',
            layer: 0,
            phase: 202,
            group: 'utility',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
