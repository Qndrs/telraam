<?php
/** Run with php tests/run.php; no WordPress install or API token required. */
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

use Qndrs\TelraamInzicht\Api\Client;
use Qndrs\TelraamInzicht\Api\TrafficReportRepository as Repository;
use Qndrs\TelraamInzicht\Api\TrafficReportNormalizer as Normalizer;
use Qndrs\TelraamInzicht\Admin\SettingsPage;
use Qndrs\TelraamInzicht\Frontend\Shortcodes;

$tests = [];
$tests['normalizer accepts all supported response envelopes and filters invalid rows'] = function (): void {
    $row = ['date' => '2026-10-20 12:00:00Z', 'pedestrian' => '2.6', 'bike' => 4, 'car' => 8, 'heavy' => 2, 'night' => 17, 'uptime' => '0.8'];
    $normalizer = new Normalizer();
    $expected = $normalizer->normalize(['report' => [$row]]);
    foreach ([['data' => [$row, null, 'bad']], [$row, null]] as $input) { same($expected, $normalizer->normalize($input)); }
    same(3, $expected['summary']['pedestrians']);
    same(8, $expected['summary']['cars']);
    same(2, $expected['summary']['heavy_vehicles']);
    same(17, $expected['summary']['night']);
};
$tests['normalizer handles aliases, negatives, missing fields and uptime averaging'] = function (): void {
    $report = (new Normalizer())->normalize(['report' => [
        ['datetime' => 'a', 'pedestrians' => -5, 'bicycle' => '4.4', 'cars' => 'invalid', 'trucks' => 2, 'night_count' => 3, 'uptime' => 0],
        ['time_start' => 'b', 'cars' => 6, 'uptime' => '1'],
        ['uptime' => 'unknown'],
    ]]);
    same(0, $report['summary']['pedestrians']); same(4, $report['summary']['two_wheelers']);
    same(6, $report['summary']['cars']); same(0.5, $report['summary']['average_uptime']);
    same(null, $report['rows'][2]['uptime']); same('', $report['rows'][2]['time']);
    same([], (new Normalizer())->normalize(['unexpected' => 'shape'])['rows']);
    same(null, (new Normalizer())->normalize([])['summary']['average_uptime']);
};
$tests['client rejects missing input without HTTP calls'] = function (): void {
    same('qndrs_telraam_inzicht_missing_api_token', (new Client(' '))->get_traffic_report('123', 1)->get_error_code());
    same('qndrs_telraam_inzicht_missing_segment_id', (new Client('test-token'))->get_traffic_report('abc', 1)->get_error_code());
    same(0, count($GLOBALS['calls']));
};
$tests['client sanitizes segment and clamps request periods'] = function (): void {
    foreach ([0 => 1, 999 => 90] as $input => $days) {
        truth(is_array((new Client('test-token'))->get_traffic_report('ab12-34', $input)));
        $body = json_decode(end($GLOBALS['calls'])[1]['body'], true);
        same('1234', $body['id']);
        same($days * 86400, strtotime($body['time_end']) - strtotime($body['time_start']));
    }
};
$tests['client handles HTTP, transport and JSON failures'] = function (): void {
    foreach ([
        [new WP_Error('timeout', 'timeout'), 'qndrs_telraam_inzicht_request_failed'],
        [['response' => ['code' => 403]], 'qndrs_telraam_inzicht_unexpected_status'],
        [['response' => ['code' => 200], 'body' => 'not-json'], 'qndrs_telraam_inzicht_invalid_json'],
    ] as [$response, $code]) {
        $GLOBALS['responses'] = [$response];
        same($code, (new Client('test-token'))->get_traffic_report('123', 7)->get_error_code());
    }
};
$tests['client retries 429 once and stops after a second 429'] = function (): void {
    $limited = ['response' => ['code' => 429]];
    $GLOBALS['responses'] = [$limited, ['response' => ['code' => 200], 'body' => '{"report":[]}']];
    same(['report' => []], (new Client('test-token'))->get_traffic_report('123', 7));
    same(2, count($GLOBALS['calls']));
    $GLOBALS['responses'] = [$limited, $limited];
    same('qndrs_telraam_inzicht_unexpected_status', (new Client('test-token'))->get_traffic_report('123', 7)->get_error_code());
    same(4, count($GLOBALS['calls']));
};
$tests['concurrent client is blocked during HTTP and during shared cooldown'] = function (): void {
    $GLOBALS['during_http'] = function (): void {
        unset($GLOBALS['during_http']);
        // Simulate a different PHP request: it has no local timing state.
        (new ReflectionProperty(Client::class, 'last_request_time'))->setValue(null, 0.0);
        $result = (new Client('test-token'))->get_traffic_report('456', 7);
        same('qndrs_telraam_inzicht_request_busy', $result->get_error_code());
    };
    truth(is_array((new Client('test-token'))->get_traffic_report('123', 7)));
    (new ReflectionProperty(Client::class, 'last_request_time'))->setValue(null, 0.0);
    same('qndrs_telraam_inzicht_request_busy', (new Client('test-token'))->get_traffic_report('456', 7)->get_error_code());
    same(1, count($GLOBALS['calls']));
    $GLOBALS['clock'] += 1.2;
    truth(is_array((new Client('test-token'))->get_traffic_report('456', 7)));
};
$tests['expired lease recovers and old owner cannot replace a new lease'] = function (): void {
    $acquire = new ReflectionMethod(Client::class, 'acquire_request_lease');
    $finish = new ReflectionMethod(Client::class, 'finish_request_lease');
    $old = $acquire->invoke(null); truth(is_string($old)); same(null, $acquire->invoke(null));
    $GLOBALS['clock'] += 61;
    $new = $acquire->invoke(null); truth(is_string($new));
    $finish->invoke(null, $old);
    same(null, $acquire->invoke(null));
    same($new, $GLOBALS['wpdb']->rows['qndrs_telraam_inzicht_request_lock']);
};
$tests['database failure prevents HTTP requests'] = function (): void {
    $GLOBALS['wpdb']->fail = true;
    truth(is_wp_error((new Client('test-token'))->get_traffic_report('123', 7)));
    same([], $GLOBALS['calls']);
};
$tests['repository reuses normalized keys, isolates segments and periods, supports refresh and expiry'] = function (): void {
    $repo = new Repository(new Client('test-token'), 5);
    $repo->get_traffic_report('ab123', 0); $repo->get_traffic_report('123', 1);
    same(1, count($GLOBALS['calls']));
    $repo->get_traffic_report('456', 1); $repo->get_traffic_report('123', 2);
    same(3, count($GLOBALS['calls']));
    $repo->get_traffic_report('123', 1, true); same(4, count($GLOBALS['calls']));
    $GLOBALS['clock'] += 301;
    $repo->get_traffic_report('123', 1); same(5, count($GLOBALS['calls']));
};
$tests['repository clamps cache TTL to five minutes and one day'] = function (): void {
    foreach ([0 => 300, 9999 => 86400] as $minutes => $seconds) {
        (new Repository(new Client('test-token'), $minutes))->get_traffic_report((string) $minutes, 1);
        $entry = end($GLOBALS['transients']);
        truth(abs($entry['expires'] - $GLOBALS['clock'] - $seconds) < 0.001);
    }
};
$tests['failed API responses are never cached'] = function (): void {
    $GLOBALS['responses'] = [new WP_Error('timeout', 'timeout')];
    $repo = new Repository(new Client('test-token'), 60);
    truth(is_wp_error($repo->get_traffic_report('123', 7)));
    same([], $GLOBALS['transients']);
    truth(is_array($repo->get_traffic_report('123', 7))); same(2, count($GLOBALS['calls']));
};
$tests['targeted cache deletion preserves unrelated reports'] = function (): void {
    $repo = new Repository(new Client('test-token'), 60);
    $repo->get_traffic_report('123', 1); $repo->get_traffic_report('123', 7); $repo->get_traffic_report('456', 7);
    Repository::delete_cache('123', 1);
    $repo->get_traffic_report('123', 7); same(3, count($GLOBALS['calls']));
    $repo->get_traffic_report('123', 1); same(4, count($GLOBALS['calls']));
    Repository::delete_segment_cache('123');
    $repo->get_traffic_report('456', 7); same(4, count($GLOBALS['calls']));
    $repo->get_traffic_report('123', 7); same(5, count($GLOBALS['calls']));
};
$tests['global invalidation includes shortcode overrides and preserves other plugin caches'] = function (): void {
    $repo = new Repository(new Client('test-token'), 60);
    set_transient('unrelated', ['keep'], 3600);
    $repo->get_traffic_report('123', 1); $repo->get_traffic_report('456', 90);
    Repository::delete_all_cache();
    $repo->get_traffic_report('123', 1); $repo->get_traffic_report('456', 90);
    same(4, count($GLOBALS['calls'])); same(['keep'], get_transient('unrelated'));
};
$tests['an in-flight report cannot repopulate cache after invalidation'] = function (): void {
    $repo = new Repository(new Client('test-token'), 60);
    $GLOBALS['during_http'] = function (): void { unset($GLOBALS['during_http']); Repository::delete_all_cache(); };
    $repo->get_traffic_report('123', 7); $repo->get_traffic_report('123', 7);
    same(2, count($GLOBALS['calls']));
};
$tests['settings clamp limits, sanitize segment and preserve or clear token deliberately'] = function (): void {
    $GLOBALS['options']['qndrs_telraam_inzicht_options'] = ['api_token' => 'test-token'];
    $result = SettingsPage::sanitize_options(['api_token' => '', 'default_segment_id' => 'abc12-34', 'default_days' => 999, 'cache_duration_minutes' => 0]);
    same('test-token', $result['api_token']); same('1234', $result['default_segment_id']);
    same(90, $result['default_days']); same(5, $result['cache_duration_minutes']);
    $result = SettingsPage::sanitize_options(['_clear_api_token' => true, 'default_segment_id' => 'abc', 'default_days' => 0, 'cache_duration_minutes' => 9999]);
    same('', $result['api_token']); same('9000010390', $result['default_segment_id']);
    same(1, $result['default_days']); same(1440, $result['cache_duration_minutes']);
    same('test-token', SettingsPage::sanitize_options(null)['api_token']);
};
$tests['admin cache and token handlers enforce capability and nonce before mutation'] = function (): void {
    foreach (['handle_clear_cache', 'handle_clear_api_token'] as $handler) {
        foreach ([[false, true, 'forbidden'], [true, false, 'invalid nonce']] as [$authorized, $nonce, $message]) {
            $GLOBALS['authorized'] = $authorized; $GLOBALS['nonce_valid'] = $nonce;
            try { SettingsPage::$handler(); throw new LogicException('Handler did not reject'); }
            catch (RuntimeException $error) { same($message, $error->getMessage()); }
            same(false, get_option('qndrs_telraam_inzicht_cache_generation'));
        }
    }
};
$tests['authorized admin cache and token actions invalidate every segment'] = function (): void {
    foreach (['handle_clear_cache', 'handle_clear_api_token'] as $handler) {
        $repo = new Repository(new Client('test-token'), 60);
        $repo->get_traffic_report('456', 90);
        $GLOBALS['options']['qndrs_telraam_inzicht_options'] = ['api_token' => 'test-token'];
        try { SettingsPage::$handler(); } catch (Redirect) {}
        truth(is_string(get_option('qndrs_telraam_inzicht_cache_generation')));
        if ('handle_clear_api_token' === $handler) { same('', SettingsPage::get_options()['api_token']); }
        $before = count($GLOBALS['calls']); $repo->get_traffic_report('456', 90); same($before + 1, count($GLOBALS['calls']));
    }
};
$tests['shortcode clamps days and table rows, sorts newest first and escapes headings'] = function (): void {
    $GLOBALS['options']['qndrs_telraam_inzicht_options'] = ['api_token' => 'test-token'];
    $GLOBALS['responses'] = [['response' => ['code' => 200], 'body' => json_encode(['report' => [
        ['date' => '2026-10-19 12:00:00Z', 'car' => 1], ['date' => '2026-10-20 12:00:00Z', 'car' => 2],
    ]])]];
    $html = Shortcodes::render_segment(['id' => 'abc123', 'days' => '999', 'view' => 'table', 'rows' => '1', 'title' => '<b>A & B</b>']);
    truth(str_contains($html, 'A &amp; B')); truth(! str_contains($html, '<b>'));
    truth(str_contains($html, 'last 90 days')); truth(str_contains($html, '2026-10-20T12:00:00+00:00'));
    truth(! str_contains($html, '2026-10-19T12:00:00+00:00'));
    foreach (['0' => 24, '999' => 500, 'all' => null, 'bad' => 24] as $value => $expected) {
        same($expected, (new ReflectionMethod(Shortcodes::class, 'parse_rows_limit'))->invoke(null, (string) $value));
    }
    truth(str_contains(Shortcodes::render_segment(['id' => '123', 'days' => '90', 'title' => '']), '__screen-reader-text'));
    same(1, count($GLOBALS['calls']));
};
$tests['shortcode rejects missing segment without contacting Telraam'] = function (): void {
    truth(str_contains(Shortcodes::render_segment(['id' => 'abc']), 'role="alert"'));
    same([], $GLOBALS['calls']);
};

$failures = 0;
foreach ($tests as $name => $test) {
    reset_test();
    try { $test(); echo "PASS $name\n"; }
    catch (Throwable $error) { ++$failures; fwrite(STDERR, "FAIL $name: {$error->getMessage()}\n"); }
}
echo count($tests) . " tests, $failures failures\n";
exit($failures > 0 ? 1 : 0);
