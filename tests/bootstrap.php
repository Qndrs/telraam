<?php
/** Dependency-free test doubles; never loaded by the plugin. */
declare(strict_types=1);

namespace Qndrs\TelraamInzicht\Api {
    function microtime(bool $as_float = false): float { return $GLOBALS['clock']; }
    function usleep(int $microseconds): void { $GLOBALS['clock'] += $microseconds / 1000000; }
}

namespace {
    define('ABSPATH', __DIR__ . '/');
    define('MINUTE_IN_SECONDS', 60);
    final class WP_Error {
        public function __construct(private string $code, private string $message, public mixed $data = null) {}
        public function get_error_code(): string { return $this->code; }
        public function get_error_message(): string { return $this->message; }
    }
    final class Redirect extends RuntimeException {}
    final class FakeDatabase {
        public string $options = 'wp_options';
        public array $rows = [];
        public bool $fail = false;
        public function prepare(string $query, mixed ...$args): array { return [$query, $args]; }
        public function query(array $prepared): int|false {
            if ($this->fail) { return false; }
            [$sql, $args] = $prepared;
            if (str_starts_with($sql, 'DELETE')) {
                [$name, $now] = $args;
                if (isset($this->rows[$name]) && (float) $this->rows[$name] <= $now) {
                    unset($this->rows[$name]); return 1;
                }
                return 0;
            }
            if (str_starts_with($sql, 'INSERT IGNORE')) {
                [$name, $value] = $args;
                if (isset($this->rows[$name])) { return 0; }
                $this->rows[$name] = $value; return 1;
            }
            if (str_starts_with($sql, 'UPDATE')) {
                [$value, $name, $owner] = $args;
                if (($this->rows[$name] ?? null) !== $owner) { return 0; }
                $this->rows[$name] = $value; return 1;
            }
            throw new RuntimeException('Unexpected SQL in test double');
        }
    }
    function __ (string $text, string $domain = ''): string { return $text; }
    function esc_html__(string $text, string $domain = ''): string { return esc_html($text); }
    function esc_html_e(string $text, string $domain = ''): void { echo esc_html($text); }
    function esc_attr_e(string $text, string $domain = ''): void { echo esc_attr($text); }
    function esc_html(string $text): string { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
    function esc_attr(string $text): string { return esc_html($text); }
    function is_wp_error(mixed $value): bool { return $value instanceof WP_Error; }
    function wp_json_encode(mixed $value): string|false { return json_encode($value); }
    function get_option(string $key, mixed $default = false): mixed { return $GLOBALS['options'][$key] ?? $default; }
    function update_option(string $key, mixed $value, mixed $autoload = null): bool {
        $GLOBALS['options'][$key] = $value; return true;
    }
    function wp_generate_uuid4(): string { static $id = 0; return 'test-generation-' . ++$id; }
    function get_transient(string $key): mixed {
        $entry = $GLOBALS['transients'][$key] ?? null;
        return $entry && $entry['expires'] > $GLOBALS['clock'] ? $entry['value'] : false;
    }
    function set_transient(string $key, mixed $value, int $ttl): bool {
        $GLOBALS['transients'][$key] = ['value' => $value, 'expires' => $GLOBALS['clock'] + $ttl]; return true;
    }
    function delete_transient(string $key): bool { unset($GLOBALS['transients'][$key]); return true; }
    function wp_remote_post(string $url, array $args): array|WP_Error {
        $GLOBALS['calls'][] = [$url, $args];
        if (isset($GLOBALS['during_http'])) { ($GLOBALS['during_http'])(); }
        return array_shift($GLOBALS['responses']) ?? v2_response(['message' => 'ok', 'dates' => [], 'data' => []]);
    }
    function wp_remote_retrieve_response_code(array $response): int { return $response['response']['code']; }
    function wp_remote_retrieve_body(array $response): string { return $response['body'] ?? ''; }
    function absint(mixed $value): int { return abs((int) $value); }
    function wp_unslash(string $value): string { return stripslashes($value); }
    function sanitize_text_field(string $value): string { return trim(strip_tags($value)); }
    function wp_strip_all_tags(string $value): string { return strip_tags($value); }
    function sanitize_key(string $value): string { return preg_replace('/[^a-z0-9_\-]/', '', strtolower($value)); }
    function shortcode_atts(array $defaults, array $attributes, string $shortcode): array { return array_merge($defaults, array_intersect_key($attributes, $defaults)); }
    function wp_unique_id(string $prefix): string { static $id = 0; return $prefix . ++$id; }
    function number_format_i18n(int|float $number, int $decimals = 0): string { return number_format($number, $decimals); }
    function wp_date(string $format, int $timestamp): string { return gmdate($format, $timestamp); }
    function get_current_user_id(): int { return 17; }
    function current_user_can(string $capability): bool { return $GLOBALS['authorized']; }
    function wp_die(string $message): never { throw new RuntimeException('forbidden'); }
    function check_admin_referer(string $action): void {
        if (! $GLOBALS['nonce_valid']) { throw new RuntimeException('invalid nonce'); }
    }
    function admin_url(string $path): string { return $path; }
    function wp_create_nonce(string $action): string { return 'test-nonce'; }
    function add_query_arg(array $args, string $url): string { return $url; }
    function wp_safe_redirect(string $url): never { throw new Redirect($url); }

    require_once __DIR__ . '/../includes/Api/Client.php';
    require_once __DIR__ . '/../includes/Api/TrafficReportRepository.php';
    require_once __DIR__ . '/../includes/Api/TrafficReportNormalizer.php';
    require_once __DIR__ . '/../includes/Admin/SettingsPage.php';
    require_once __DIR__ . '/../includes/Frontend/Shortcodes.php';

    function v2_response(array $body): array {
        return ['response' => ['code' => 200], 'body' => json_encode($body, JSON_THROW_ON_ERROR)];
    }

    /** Two synthetic hours with fractional counts, missing values and genuine zeroes. */
    function v2_segment(int $segment = 123): array {
        return [
            'message' => 'ok', 'level' => 'segment', 'segment_id' => $segment,
            'timezone_data' => 'UTC',
            'dates' => ['2026-10-19T12:00:00Z', '2026-10-20T12:00:00+00:00'],
            'data' => [
                'counts_legacy' => [
                    'car_A_B' => [10.4, 12], 'car_B_A' => [5.4, 9],
                    'heavy-vehicle_A_B' => [0, 3], 'heavy-vehicle_B_A' => [0, 4],
                    'two-wheeler_A_B' => [1, null], 'two-wheeler_B_A' => [4, 8],
                    'pedestrian_A_B' => [3, 5], 'pedestrian_B_A' => [6, 2],
                    'night-object_A_B' => [null, 8], 'night-object_B_A' => [null, 9],
                ],
                'uptime' => [0.8, 1],
                'car_v85' => [36.5, 37],
            ],
        ];
    }

    function reset_test(): void {
        $GLOBALS['clock'] = 2000000000.0;
        $GLOBALS['options'] = ['date_format' => 'Y-m-d', 'time_format' => 'H:i'];
        $GLOBALS['transients'] = $GLOBALS['calls'] = $GLOBALS['responses'] = [];
        $GLOBALS['wpdb'] = new FakeDatabase();
        $GLOBALS['authorized'] = $GLOBALS['nonce_valid'] = true;
        unset($GLOBALS['during_http']);
        (new ReflectionProperty(Qndrs\TelraamInzicht\Api\Client::class, 'last_request_time'))->setValue(null, 0.0);
    }
    function same(mixed $expected, mixed $actual): void {
        if ($expected !== $actual) { throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)); }
    }
    function truth(bool $value): void { same(true, $value); }
}
