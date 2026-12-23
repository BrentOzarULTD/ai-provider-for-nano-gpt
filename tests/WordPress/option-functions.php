<?php

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider\WordPress {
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
}
