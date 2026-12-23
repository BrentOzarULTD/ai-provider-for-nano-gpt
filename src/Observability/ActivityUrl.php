<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\Observability;

final class ActivityUrl
{
    /**
     * Uses WordPress URL parsing while retaining Composer-library compatibility.
     *
     * @return array<string, mixed> Parsed URL components.
     */
    public static function parts(string $url): array
    {
        if (function_exists('wp_parse_url')) {
            $parts = wp_parse_url($url);
        } else {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Standalone Composer fallback.
            $parts = parse_url($url);
        }

        return is_array($parts) ? $parts : [];
    }
}
