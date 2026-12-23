<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Observability;

/**
 * Removes secrets and large inline media from activity-log payloads.
 *
 * @since 2.0.0
 */
class ActivityContentSanitizer
{
    private const MAX_JSON_BYTES = 200000;

    /**
     * @param mixed $value Raw request or response value.
     * @return mixed Sanitized value.
     */
    public static function sanitize($value)
    {
        if (is_array($value)) {
            $sanitized = [];
            foreach ($value as $key => $item) {
                $keyString = is_string($key) ? strtolower($key) : '';
                if (self::isSecretKey($keyString)) {
                    $sanitized[$key] = '[redacted]';
                    continue;
                }
                if (in_array($keyString, ['b64_json', 'imagedataurl', 'imagedataurls'], true)) {
                    $sanitized[$key] = self::omittedMediaLabel($item);
                    continue;
                }
                $sanitized[$key] = self::sanitize($item);
            }

            return $sanitized;
        }

        if (is_string($value) && preg_match('/^data:(?:[^,]*;)?base64,/i', $value)) {
            return self::omittedMediaLabel($value);
        }

        if (is_string($value) && preg_match('~^https?://\S+$~iD', trim($value))) {
            $parts = ActivityUrl::parts(trim($value));
            if (!is_string($parts['host'] ?? null) || !is_string($parts['scheme'] ?? null)) {
                return '[invalid URL]';
            }
            return strtolower($parts['scheme']) . '://' . $parts['host']
                . (is_int($parts['port'] ?? null) ? ':' . $parts['port'] : '')
                . (is_string($parts['path'] ?? null) ? $parts['path'] : '');
        }

        return $value;
    }

    /**
     * Encodes and caps a sanitized payload for database storage.
     *
     * @param mixed $value Payload.
     */
    public static function encode($value): string
    {
        $json = function_exists('wp_json_encode')
            ? wp_json_encode(self::sanitize($value), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            : json_encode(self::sanitize($value), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return '';
        }
        if (strlen($json) <= self::MAX_JSON_BYTES) {
            return $json;
        }

        $strings = [];
        self::collectStrings(json_decode($json, true), $strings);
        $text = $strings ? implode(' ', $strings) : $json;
        $low = 0;
        $high = min(strlen($text), self::MAX_JSON_BYTES);
        $bounded = '';
        while ($low <= $high) {
            $length = intdiv($low + $high, 2);
            $end = $length;
            while ($end > 0 && isset($text[$end]) && (ord($text[$end]) & 0xc0) === 0x80) {
                --$end;
            }
            $candidate = json_encode([
                'truncated' => true,
                'preview' => substr($text, 0, $end),
            ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (strlen($candidate) <= self::MAX_JSON_BYTES) {
                $bounded = $candidate;
                $low = $length + 1;
            } else {
                $high = $length - 1;
            }
        }
        return $bounded;
    }

    public static function preview(string $json): string
    {
        if ($json === '' || $json === '[]') {
            return '—';
        }
        $decoded = json_decode($json, true);
        $strings = [];
        self::collectStrings($decoded, $strings);
        $preview = trim(implode(' ', $strings));
        if ($preview === '') {
            return '—';
        }

        preg_match('/^.{0,141}/us', $preview, $matches);
        $prefix = $matches[0] ?? '';
        if (function_exists('mb_strimwidth')) {
            $prefix = mb_strimwidth($prefix, 0, 140, '…');
        }
        preg_match('/^.{0,140}/us', $prefix, $matches);
        return $matches[0] ?? '';
    }

    /**
     * @param mixed $value Value.
     * @param list<string> $strings Strings.
     */
    private static function collectStrings($value, array &$strings): void
    {
        if (is_string($value)) {
            $strings[] = $value;
            return;
        }
        if (!is_array($value)) {
            return;
        }
        foreach ($value as $item) {
            self::collectStrings($item, $strings);
        }
    }

    private static function isSecretKey(string $key): bool
    {
        if (
            in_array(
                $key,
                [
                    'authorization',
                    'api_key',
                    'apikey',
                    'cookie',
                    'password',
                    'set-cookie',
                    'secret',
                    'token',
                    'x-api-key',
                ],
                true
            )
        ) {
            return true;
        }

        return substr($key, -6) === '_token'
            || substr($key, -7) === '_secret'
            || substr($key, -9) === '_password';
    }

    /**
     * @param mixed $value Media value.
     */
    private static function omittedMediaLabel($value): string
    {
        if (is_string($value)) {
            return '[inline media omitted: ' . strlen($value) . ' bytes]';
        }
        if (is_array($value)) {
            return '[inline media omitted: ' . count($value) . ' items]';
        }

        return '[inline media omitted]';
    }
}
