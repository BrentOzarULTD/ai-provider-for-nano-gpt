<?php

/**
 * Plugin Name: ModelTrestle AI Connector for Nano-GPT
 * Plugin URI: https://github.com/BrentOzarULTD/ai-provider-for-nano-gpt
 * Description: Nano-GPT text and image generation provider for the WordPress AI Client.
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * Version: 2.0.3
 * Author: Brent Ozar
 * Author URI: https://www.brentozar.com/
 * License: GPL-2.0-or-later
 * License URI: https://spdx.org/licenses/GPL-2.0-or-later.html
 * Text Domain: modeltrestle-ai-connector-for-nano-gpt
 *
 * @package WordPress\NanoGptAiProvider
 */

declare(strict_types=1);

namespace WordPress\NanoGptAiProvider;

use WordPress\AiClient\AiClient;
use WordPress\NanoGptAiProvider\Observability\ActivityLoggingHttpTransporter;
use WordPress\NanoGptAiProvider\Provider\NanoGptProvider;
use WordPress\NanoGptAiProvider\WordPress\ActivityPage;
use WordPress\NanoGptAiProvider\WordPress\ActivityRepository;
use WordPress\NanoGptAiProvider\WordPress\SettingsPage;
use WordPress\NanoGptAiProvider\WordPress\WordPressActivityRecorder;

if (!defined('ABSPATH')) {
    return;
}

// The original 2.0.0 ZIP used a different plugin path but the same PHP namespace.
const LEGACY_PLUGIN = 'ai-provider-for-nano-gpt/ai-provider-for-nano-gpt.php';

function retire_legacy_uninstaller(): void
{
    // Both versions own the same table and settings. Deleting the retired files
    // must not run the old uninstaller against the active installation.
    $hooks = get_option('uninstall_plugins', []);
    if (is_array($hooks) && ($hooks[LEGACY_PLUGIN] ?? null) === [ActivityRepository::class, 'uninstall']) {
        unset($hooks[LEGACY_PLUGIN]);
        update_option('uninstall_plugins', $hooks);
    }
}

// Only retire the previous installation once WordPress has activated this one.
add_action('activated_plugin', static function (string $plugin, bool $networkWide): void {
    if ($plugin !== plugin_basename(__FILE__)) {
        return;
    }
    if (is_plugin_active(LEGACY_PLUGIN)) {
        deactivate_plugins(LEGACY_PLUGIN, true, $networkWide);
    }
    if (!is_plugin_active(LEGACY_PLUGIN)) {
        retire_legacy_uninstaller();
    }
}, 10, 2);

// The old autoloader and hooks live until this request ends. On the next
// request, maybeInstall() upgrades the existing table with the new code.
if (
    function_exists(__NAMESPACE__ . '\\register_provider')
    || (is_multisite() && in_array(LEGACY_PLUGIN, (array) get_option('active_plugins', []), true)
        && is_file(WP_PLUGIN_DIR . '/' . LEGACY_PLUGIN))
) {
    return;
}

// Cover in-place upgrades with a previously deactivated legacy copy, too.
add_action('init', __NAMESPACE__ . '\\retire_legacy_uninstaller');

// Keep an inactive legacy copy from being turned back on beside ModelTrestle.
add_filter('validate_plugin_requirements', static function ($result, string $plugin) {
    if ($plugin !== LEGACY_PLUGIN || is_wp_error($result)) {
        return $result;
    }
    return new \WP_Error(
        'nanogpt_already_active',
        __('ModelTrestle already provides Nano-GPT. Deactivate it before switching back.', 'modeltrestle-ai-connector-for-nano-gpt')
    );
}, 10, 2);

require_once __DIR__ . '/src/autoload.php';

// A conditional declaration keeps PHP from defining this function before the legacy check.
if (!function_exists(__NAMESPACE__ . '\\register_provider')) {
    /**
     * Registers Nano-GPT with the WordPress AI Client.
     *
     * @since 1.0.0
     */
    function register_provider(): void
    {
        if (!class_exists(AiClient::class)) {
            return;
        }

        $registry = AiClient::defaultRegistry();
        if (!$registry->hasProvider(NanoGptProvider::class)) {
            $registry->registerProvider(NanoGptProvider::class);
        }

        $transporter = $registry->getHttpTransporter();
        if (!$transporter instanceof ActivityLoggingHttpTransporter) {
            $registry->setHttpTransporter(
                new ActivityLoggingHttpTransporter($transporter, new WordPressActivityRecorder())
            );
        }
    }
}

add_action('init', __NAMESPACE__ . '\\register_provider', 5);
SettingsPage::register(__FILE__);
ActivityPage::register();

register_activation_hook(__FILE__, [ActivityRepository::class, 'install']);
register_deactivation_hook(__FILE__, [ActivityPage::class, 'deactivate']);
register_uninstall_hook(__FILE__, [ActivityRepository::class, 'uninstall']);
