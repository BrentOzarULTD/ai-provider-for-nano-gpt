<?php

declare(strict_types=1);

function esc_html(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr(string $text): string
{
    return esc_html($text);
}

function __(string $text, string $domain): string
{
    return $text;
}

function esc_html__(string $text, string $domain): string
{
    return esc_html($text);
}

function esc_url(string $url): string
{
    return esc_html($url);
}

function admin_url(string $path): string
{
    return 'https://example.org/wp-admin/' . $path;
}

/**
 * @param array<string, int|string>|string $key
 * @param string|int $value
 */
function add_query_arg($key, $value, string $url = ''): string
{
    if (is_array($key)) {
        return $value . '&' . http_build_query($key);
    }
    return $url . '&' . http_build_query([$key => $value]);
}


function current_user_can(string $capability): bool
{
    return $capability === 'manage_options' && $GLOBALS['activity_authorized'];
}

function wp_die(string $message): void
{
    throw new DomainException($message);
}

/**
 * @param mixed $default
 * @return mixed
 */
function get_option(string $option, $default = false)
{
    $options = $GLOBALS['activity_options'] ?? [];
    return is_array($options) ? ($options[$option] ?? $default) : $default;
}

function absint(string $value): int
{
    return abs((int) $value);
}

function wp_unslash(string $value): string
{
    return stripslashes($value);
}

function sanitize_text_field(string $value): string
{
    return trim(strip_tags($value));
}

function check_admin_referer(string $action): int
{
    if ($action !== 'nanogpt_clear_activity') {
        throw new LogicException('Unexpected nonce action.');
    }
    return 1;
}

function wp_safe_redirect(string $url): bool
{
    throw new UnexpectedValueException($url);
}
