<?php

declare(strict_types=1);

namespace Gemvc\Response\Toon;

/**
 * Pure-PHP encoder for TOON (Token-Oriented Object Notation).
 *
 * Compact, LLM-friendly serialization that reduces token usage by 30–60% vs JSON:
 * - Uniform arrays of objects become tabular blocks: `users[2]{id,name}:\n  1,Alice\n  2,Bob`
 * - Primitive lists become compact inline rows: `tags[3]: php,gemvc,ai`
 * - Objects use 2-space indentation without braces or redundant quotes.
 */
final class ToonEncoder
{
    public static function encode(mixed $data, int $indent = 0): string
    {
        if (!is_array($data)) {
            return self::formatScalar($data);
        }

        if ($data === []) {
            return '';
        }

        if (array_is_list($data)) {
            return self::encodeRootList($data, $indent);
        }

        return self::encodeObject($data, $indent);
    }

    /**
     * @param array<mixed> $object
     */
    private static function encodeObject(array $object, int $indent): string
    {
        $prefix = str_repeat('  ', $indent);
        $lines = [];

        foreach ($object as $key => $value) {
            $keyStr = (string) $key;

            if (!is_array($value)) {
                $lines[] = "{$prefix}{$keyStr}: " . self::formatScalar($value);
                continue;
            }

            if ($value === []) {
                $lines[] = "{$prefix}{$keyStr}[0]:";
                continue;
            }

            if (array_is_list($value)) {
                $lines[] = self::encodeNamedList($keyStr, $value, $indent);
                continue;
            }

            $lines[] = "{$prefix}{$keyStr}:";
            $lines[] = self::encodeObject($value, $indent + 1);
        }

        return implode("\n", $lines);
    }

    /**
     * @param list<mixed> $list
     */
    private static function encodeRootList(array $list, int $indent): string
    {
        $prefix = str_repeat('  ', $indent);
        $count = count($list);

        if (self::isUniformTabularList($list)) {
            /** @var list<array<string, mixed>> $list */
            $columns = array_keys($list[0]);
            $lines = ["{$prefix}[{$count}]{" . implode(',', $columns) . "}:"];
            foreach ($list as $row) {
                $cells = [];
                foreach ($columns as $col) {
                    $cells[] = self::formatScalar($row[$col] ?? null);
                }
                $lines[] = $prefix . '  ' . implode(',', $cells);
            }
            return implode("\n", $lines);
        }

        if (self::isScalarList($list)) {
            $cells = array_map(static fn (mixed $v): string => self::formatScalar($v), $list);
            return "{$prefix}[{$count}]: " . implode(',', $cells);
        }

        $lines = ["{$prefix}[{$count}]:"];
        foreach ($list as $item) {
            if (is_array($item)) {
                $lines[] = $prefix . '  -';
                $lines[] = self::encode($item, $indent + 2);
            } else {
                $lines[] = $prefix . '  - ' . self::formatScalar($item);
            }
        }
        return implode("\n", $lines);
    }

    /**
     * @param list<mixed> $list
     */
    private static function encodeNamedList(string $key, array $list, int $indent): string
    {
        $prefix = str_repeat('  ', $indent);
        $count = count($list);

        if (self::isUniformTabularList($list)) {
            /** @var list<array<string, mixed>> $list */
            $columns = array_keys($list[0]);
            $lines = ["{$prefix}{$key}[{$count}]{" . implode(',', $columns) . "}:"];
            foreach ($list as $row) {
                $cells = [];
                foreach ($columns as $col) {
                    $cells[] = self::formatScalar($row[$col] ?? null);
                }
                $lines[] = $prefix . '  ' . implode(',', $cells);
            }
            return implode("\n", $lines);
        }

        if (self::isScalarList($list)) {
            $cells = array_map(static fn (mixed $v): string => self::formatScalar($v), $list);
            return "{$prefix}{$key}[{$count}]: " . implode(',', $cells);
        }

        $lines = ["{$prefix}{$key}[{$count}]:"];
        foreach ($list as $item) {
            if (is_array($item)) {
                $lines[] = $prefix . '  -';
                $lines[] = self::encode($item, $indent + 2);
            } else {
                $lines[] = $prefix . '  - ' . self::formatScalar($item);
            }
        }
        return implode("\n", $lines);
    }

    /**
     * @param list<mixed> $list
     */
    private static function isUniformTabularList(array $list): bool
    {
        if ($list === [] || !is_array($list[0]) || $list[0] === [] || array_is_list($list[0])) {
            return false;
        }

        $expectedKeys = array_keys($list[0]);
        foreach ($expectedKeys as $k) {
            if (!is_string($k)) {
                return false;
            }
        }

        foreach ($list as $row) {
            if (!is_array($row) || array_keys($row) !== $expectedKeys) {
                return false;
            }
            foreach ($row as $cell) {
                if (is_array($cell) || is_object($cell)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param list<mixed> $list
     */
    private static function isScalarList(array $list): bool
    {
        foreach ($list as $item) {
            if (is_array($item) || is_object($item)) {
                return false;
            }
        }
        return true;
    }

    private static function formatScalar(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if ($value instanceof \JsonSerializable) {
            $encoded = json_encode($value->jsonSerialize(), JSON_UNESCAPED_UNICODE);
            return is_string($encoded) ? $encoded : 'null';
        }
        if (is_object($value)) {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
            return is_string($encoded) ? $encoded : 'null';
        }

        $str = is_string($value) ? $value : '';
        if (
            $str === ''
            || $str === 'null'
            || $str === 'true'
            || $str === 'false'
            || is_numeric($str)
            || preg_match('/[,\n\r:"\\\\]/', $str) === 1
            || trim($str) !== $str
        ) {
            $quoted = json_encode($str, JSON_UNESCAPED_UNICODE);
            return is_string($quoted) ? $quoted : '""';
        }

        return $str;
    }
}
