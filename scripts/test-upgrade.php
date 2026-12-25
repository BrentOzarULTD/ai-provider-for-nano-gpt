<?php

// Run in a fresh PHP process for each request against the extracted release ZIP.
declare(strict_types=1);

namespace WordPress\NanoGptAiProvider {
    if ($argv[1] === 'legacy') {
        // The original 2.0.0 bootstrap declared this function.
        function register_provider(): void
        {
        }
    }
}

namespace {

    use WordPress\NanoGptAiProvider\WordPress\ActivityRepository;

    define('ABSPATH', __DIR__ . '/');
    const ORIGINAL = 'ai-provider-for-nano-gpt/ai-provider-for-nano-gpt.php';
    const CURRENT = 'modeltrestle-ai-connector-for-nano-gpt/modeltrestle-ai-connector-for-nano-gpt.php';
    $legacy = $argv[1] === 'legacy';
    $active = $legacy ? [ORIGINAL, CURRENT] : [CURRENT];
    $callbacks = [];
    $uninstallers = [ORIGINAL => [ActivityRepository::class, 'uninstall'], 'other' => 'keep'];
    function check(bool $ok, string $message): void
    {
        if (!$ok) {
            throw new RuntimeException($message);
        }
    }

    function plugin_basename(string $path): string
    {
        return basename(dirname($path)) . '/' . basename($path);
    }

    function add_action($name, $callback): void
    {
        $GLOBALS['callbacks'][$name][] = $callback;
    }

    function add_filter($name, $callback): void
    {
        add_action($name, $callback);
    }

    function is_multisite(): bool
    {
        return false;
    }

    function is_plugin_active($plugin): bool
    {
        return in_array($plugin, $GLOBALS['active'], true);
    }

    function deactivate_plugins($plugin, $silent, $network): void
    {
        check($plugin === ORIGINAL && $silent && !$network, 'Unexpected deactivation');
        $GLOBALS['active'] = array_values(array_diff($GLOBALS['active'], [$plugin]));
    }

    function get_option($name)
    {
        check($name === 'uninstall_plugins', 'Unexpected option read');
        return $GLOBALS['uninstallers'];
    }

    function update_option($name, $value): void
    {
        check($name === 'uninstall_plugins', 'Unexpected option write');
        $GLOBALS['uninstallers'] = $value;
    }

    function register_activation_hook($file, $callback): void
    {
        add_action('activation', $callback);
    }

    function register_deactivation_hook($file, $callback): void
    {
        add_action('deactivation', $callback);
    }

    function register_uninstall_hook($file, $callback): void
    {
        $GLOBALS['uninstallers'][plugin_basename($file)] = $callback;
    }

    require getcwd() . '/' . CURRENT;
    $activate = $callbacks['activated_plugin'][0];
    $activate('other', false);
    check(is_plugin_active(ORIGINAL) === $legacy, 'Unrelated activation changed the provider');
    if ($legacy) {
        check(!isset($callbacks['init']) && !isset($callbacks['activation']), 'Competing plugin hooks registered');
        $activate(CURRENT, false);
    } else {
        check(isset($callbacks['activation'], $callbacks['deactivation'], $uninstallers[CURRENT]), 'Missing lifecycle hooks');
        check(is_callable('WordPress\\NanoGptAiProvider' . '\\register_provider'), 'Missing provider callback');
        foreach ($callbacks['init'] as $callback) {
            if ($callback === 'WordPress\\NanoGptAiProvider' . '\\retire_legacy_uninstaller') {
                $callback();
            }
        }
    }
    check($active === [CURRENT], 'Wrong plugin active');
    check(!isset($uninstallers[ORIGINAL]) && $uninstallers['other'] === 'keep', 'Unsafe uninstall hooks');
}
