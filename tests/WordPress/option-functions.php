<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\WordPress {
    use WordPress\NanoGptAiProvider\Tests\WordPress\TestActivityFilters;

    require_once __DIR__ . '/TestOptions.php';

    /**
     * Test double for the WordPress option API.
     *
     * @param mixed $default Default value.
     * @return mixed Stored or default value.
     */
    function get_option(string $option, $default = false)
    {
        return \WordPress\NanoGptAiProvider\Tests\WordPress\TestOptions::$values[$option] ?? $default;
    }
    /**
     * @param mixed $value
     * @return mixed
     */
    function apply_filters(string $hook, $value, string $field = '')
    {
        return $hook === 'nanogpt_activity_log_value' && $field === 'response' && TestActivityFilters::$replaceResponse
            ? ['filtered' => true]
            : $value;
    }

    function current_time(string $format, bool $utc): string
    {
        return '2025-01-01 00:00:00';
    }
}
