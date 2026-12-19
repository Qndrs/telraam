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
$tests['v2 combines directions before rounding, separates night and averages uptime'] = function (): void {
    $rows = Normalizer::hourly_rows(v2_segment(), 123);
    $report = Normalizer::summarize($rows);
    same(2, count($report['rows']));
    same(16, $report['rows'][0]['cars']);
    same(null, $report['rows'][0]['night']);
    same(0, $report['rows'][0]['heavy_vehicles']);
    same([
        'pedestrians' => 16, 'two_wheelers' => 13, 'cars' => 37,
        'heavy_vehicles' => 7, 'night' => 17, 'average_uptime' => 0.9,
    ], $report['summary']);
};
$tests['v2 preserves unknowns and zero uptime for old and offline devices'] = function (): void {
    $body = v2_segment();
    unset($body['data']['counts_legacy']['night-object_A_B'], $body['data']['counts_legacy']['night-object_B_A']);
    $body['data']['uptime'] = [0, null];
    $report = Normalizer::summarize(Normalizer::hourly_rows($body, 123));
    same(null, $report['summary']['night']);
    same(0.0, $report['summary']['average_uptime']);
    $GLOBALS['options']['qndrs_telraam_inzicht_options'] = ['api_token' => 'test-token'];
    $GLOBALS['responses'] = [v2_response($body)];
    $html = Shortcodes::render_segment(['id' => 123, 'view' => 'table']);
    truth(str_contains($html, '<dd>Unknown</dd>'));
    truth(str_contains($html, '<td>0</td>'));
    truth(str_contains($html, '<dd>0.0%</dd>'));
};
$tests['v2 rejects invalid shapes and columns instead of caching false zeroes'] = function (): void {
    $body = v2_segment();
    $invalid = [['report' => []], [], ['dates' => [], 'data' => [], 'message' => 'error'], v2_segment(456)];
    foreach ([
        ['dates' => ['invalid', 'also invalid']],
        ['dates' => ['2026-02-30T12:00:00Z', '2026-10-20T12:00:00Z']],
        ['level' => 'instance'], ['message' => 'invalid key'],
        ['data' => ['uptime' => [1.1, 0.7]]],
        ['data' => ['counts_legacy' => ['car_A_B' => [1, 2, 3]]]],
        ['data' => ['counts_legacy' => ['pedestrian_B_A' => [-1, 4]]]],
        ['data' => ['counts_legacy' => ['two-wheeler_A_B' => [1, 'bad']]]],
    ] as $override) {
        $invalid[] = array_replace_recursive($body, $override);
    }
    // Replace a complete vector to simulate an unexpectedly short response.
    $short = $body;
    $short['data']['uptime'] = [1];
    $invalid[] = $short;
    unset($body['data']['counts_legacy']['car_A_B']);
    $invalid[] = $body;
    $repo = new Repository(new Client('test-token'), 60);
    foreach ($invalid as $bad) {
        $GLOBALS['responses'] = [v2_response($bad)];
        same('qndrs_telraam_inzicht_invalid_report', $repo->get_traffic_report('123', 1)->get_error_code());
        same([], $GLOBALS['transients']);
    }
};
$tests['empty traffic is reported explicitly without false zeroes'] = function (): void {
    $GLOBALS['options']['qndrs_telraam_inzicht_options'] = ['api_token' => 'test-token'];
    $html = Shortcodes::render_segment(['id' => '123']);
    truth(str_contains($html, 'No traffic rows'));
    truth(! str_contains($html, '<dd>0</dd>'));
};
$tests['v2 deduplicates equivalent instants and distinguishes repeated local hours'] = function (): void {
    $a = v2_segment();
    $a['dates'] = ['2026-10-25T02:00:00+02:00', '2026-10-25T02:00:00+01:00'];
    $b = $a;
    $b['dates'] = ['2026-10-25T00:00:00Z', '2026-10-25T01:00:00Z'];
    $GLOBALS['responses'] = [v2_response($a), v2_response($b)];
    $result = (new Client('test-token'))->get_traffic_report('123', 15);
    same(2, count($result['rows'])); same(37, $result['summary']['cars']);
    $b['data']['counts_legacy']['car_A_B'][0] = 123;
    $GLOBALS['responses'] = [v2_response($a), v2_response($b)];
    truth(is_wp_error((new Client('test-token'))->get_traffic_report('123', 15)));
};
$tests['client rejects missing input without HTTP calls'] = function (): void {
    same('qndrs_telraam_inzicht_missing_api_token', (new Client(' '))->get_traffic_report('123', 1)->get_error_code());
    same('qndrs_telraam_inzicht_missing_segment_id', (new Client('test-token'))->get_traffic_report('abc', 1)->get_error_code());
    truth(is_wp_error((new Client('test-token'))->get_traffic_report('99999999999999999999999', 1)));
    same(0, count($GLOBALS['calls']));
};
$tests['v2 sends integer IDs, a private header and contiguous UTC windows of up to 14 days'] = function (): void {
    foreach ([0 => 1, 7 => 7, 14 => 14, 15 => 15, 28 => 28, 30 => 30, 60 => 60, 90 => 90, 999 => 90] as $input => $days) {
        $GLOBALS['calls'] = [];
        truth(is_array((new Client('test-token'))->get_traffic_report('ab900-0010390', $input)));
        same((int) ceil($days / 14), count($GLOBALS['calls']));
        $end = null;
        $seconds = 0;
        foreach ($GLOBALS['calls'] as [$url, $args]) {
            same('https://telraam-api.net/v2/reports/traffic', $url);
            same(0, $args['redirection']);
            same('test-token', $args['headers']['X-Api-Key']);
            truth(! str_contains($args['body'], 'test-token'));
            $body = json_decode($args['body'], true);
            same(9000010390, $body['id']); same('segments', $body['level']); same('per-hour', $body['format']);
            if (null !== $end) { same($end, $body['time_start']); }
            $end = $body['time_end'];
            same(gmdate('Y-m-d\TH:i:s\Z', strtotime($end)), $end);
            $span = strtotime($end) - strtotime($body['time_start']);
            truth($span > 0 && $span <= 14 * 86400);
            $seconds += $span;
        }
        same($days * 86400, $seconds);
    }
};
$tests['multiple windows merge before averaging and cache only a complete compact report'] = function (): void {
    $a = v2_segment();
    $b = v2_segment();
    $b['dates'] = ['2026-10-21T12:00:00Z', '2026-10-22T12:00:00Z'];
    $b['data']['uptime'] = [null, 0];
    $repo = new Repository(new Client('test-token'), 60);
    $GLOBALS['responses'] = [v2_response($a), ['response' => ['code' => 403]]];
    truth(is_wp_error($repo->get_traffic_report('123', 30)));
    same(2, count($GLOBALS['calls'])); same([], $GLOBALS['transients']);
    $GLOBALS['responses'] = [v2_response($a), v2_response($b)];
    $report = $repo->get_traffic_report('123', 15);
    same(74, $report['summary']['cars']); same(4, count($report['rows']));
    same(0.6, $report['summary']['average_uptime']);
    same($report, $repo->get_traffic_report('123', 15));
    same(4, count($GLOBALS['calls']));
    truth(! str_contains(serialize($GLOBALS['transients']), 'car_v85'));
    truth(! str_contains(serialize($GLOBALS['transients']), 'test-token'));
};
$tests['a full 90-day report includes each of 2160 hours exactly once'] = function (): void {
    $time = strtotime('2026-03-01T00:00:00Z');
    foreach ([14, 14, 14, 14, 14, 14, 6] as $days) {
        $body = v2_segment();
        $body['dates'] = [];
        for ($i = 0; $i < $days * 24; ++$i) {
            $body['dates'][] = gmdate('c', $time);
            $time += 3600;
        }
        foreach ($body['data']['counts_legacy'] as $name => $values) {
            $body['data']['counts_legacy'][$name] = array_fill(0, $days * 24, 1);
        }
        $body['data']['uptime'] = array_fill(0, $days * 24, 1);
        unset($body['data']['car_v85']);
        $GLOBALS['responses'][] = v2_response($body);
    }
    $repo = new Repository(new Client('test-token'), 60);
    $report = $repo->get_traffic_report('123', 90);
    same(2160, count($report['rows']));
    same(4320, $report['summary']['cars']);
    same(1.0, $report['summary']['average_uptime']);
    same('2026-05-29T23:00:00+00:00', $report['rows'][2159]['time']);
    same($report, $repo->get_traffic_report('123', 90));
    same(7, count($GLOBALS['calls']));
};
$tests['prior v1 raw transients cannot be read as v2 reports'] = function (): void {
    $legacy = 'qndrs_telraam_inzicht_traffic_' . md5(wp_json_encode([
        'generation' => '1', 'segment_id' => '123', 'days' => 7, 'level' => 'segments', 'format' => 'per-hour',
    ]));
    set_transient($legacy, ['report' => [['car' => 9000]]], 3600);
    $GLOBALS['responses'] = [v2_response(v2_segment())];
    $result = (new Repository(new Client('test-token'), 60))->get_traffic_report('123', 7);
    same(37, $result['summary']['cars']); same(1, count($GLOBALS['calls']));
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
    $GLOBALS['responses'] = [$limited, v2_response(v2_segment())];
    same(37, (new Client('test-token'))->get_traffic_report('123', 7)['summary']['cars']);
    same($GLOBALS['calls'][0], $GLOBALS['calls'][1]);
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
        (new Repository(new Client('test-token'), $minutes))->get_traffic_report((string) ($minutes + 1), 1);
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
    same(16, count($GLOBALS['calls'])); same(['keep'], get_transient('unrelated'));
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
    foreach (['handle_clear_cache', 'handle_clear_api_token', 'handle_test_api'] as $handler) {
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
        $before = count($GLOBALS['calls']); $repo->get_traffic_report('456', 90); same($before + 7, count($GLOBALS['calls']));
    }
};
$tests['shortcode clamps days and table rows, sorts newest first and escapes headings'] = function (): void {
    $GLOBALS['options']['qndrs_telraam_inzicht_options'] = ['api_token' => 'test-token'];
    $GLOBALS['responses'] = [v2_response(v2_segment())];
    $html = Shortcodes::render_segment(['id' => 'abc123', 'days' => '999', 'view' => 'table', 'rows' => '1', 'title' => '<b>A & B</b>']);
    truth(str_contains($html, 'A &amp; B')); truth(! str_contains($html, '<b>'));
    truth(str_contains($html, 'last 90 days')); truth(str_contains($html, '2026-10-20T12:00:00+00:00'));
    truth(! str_contains($html, '2026-10-19T12:00:00+00:00'));
    foreach (['0' => 24, '999' => 500, 'all' => null, 'bad' => 24] as $value => $expected) {
        same($expected, (new ReflectionMethod(Shortcodes::class, 'parse_rows_limit'))->invoke(null, (string) $value));
    }
    truth(str_contains(Shortcodes::render_segment(['id' => '123', 'days' => '90', 'title' => '']), '__screen-reader-text'));
    same(7, count($GLOBALS['calls']));
};
$tests['admin test counts hourly rows, bypasses cached data and rejects invalid responses'] = function (): void {
    $GLOBALS['options']['qndrs_telraam_inzicht_options'] = ['api_token' => 'test-token', 'default_segment_id' => '123'];
    $GLOBALS['responses'] = [v2_response(v2_segment()), v2_response(['report' => []])];
    foreach (['success', 'error'] as $status) {
        try { SettingsPage::handle_test_api(); } catch (Redirect) {}
        $result = get_transient('qndrs_telraam_inzicht_api_test_17');
        same($status, $result['status']);
        if ('success' === $status) { same(2, $result['rows']); }
    }
    same(2, count($GLOBALS['calls']));
};
$tests['shortcode rejects missing segment without contacting Telraam'] = function (): void {
    truth(str_contains(Shortcodes::render_segment(['id' => 'abc']), 'role="alert"'));
    same([], $GLOBALS['calls']);
};

$tests['settings examples are literal, copyable and independent of the settings form'] = function (): void {
    $GLOBALS['options']['qndrs_telraam_inzicht_options'] = ['api_token' => 'test-token', 'default_segment_id' => '9876543210'];
    $options = SettingsPage::get_options();
    ob_start();
    (new ReflectionMethod(SettingsPage::class, 'render_shortcode_examples'))->invoke(null, $options['default_segment_id']);
    $html = (string) ob_get_clean();
    same(5, preg_match_all('~<code[^>]*>([^<]+)</code>~', $html, $matches));
    same([
        '[qndrs_telraam_segment]',
        '[qndrs_telraam_segment days="1" title="Traffic in our street"]',
        '[qndrs_telraam_segment days="7" view="table" rows="24"]',
        '[qndrs_telraam_segment id="9876543210" days="7" view="table" rows="all"]',
        '[qndrs_telraam_segment days="30" title=""]',
    ], array_map('html_entity_decode', $matches[1]));
    same(5, substr_count($html, 'type="button"'));
    same(5, substr_count($html, 'role="status"'));
    truth(! str_contains($html, 'test-token'));
    same($options, SettingsPage::get_options());
    same([], $GLOBALS['calls']);
};
$tests['fixed segment example only allows digits in its id'] = function (): void {
    ob_start();
    (new ReflectionMethod(SettingsPage::class, 'render_shortcode_examples'))->invoke(null, '12"><script>alert()</script>3');
    $html = html_entity_decode((string) ob_get_clean());
    truth(str_contains($html, 'id="123" days="7"'));
    truth(! str_contains($html, '<script>'));
};

$failures = 0;
foreach ($tests as $name => $test) {
    reset_test();
    try { $test(); echo "PASS $name\n"; }
    catch (Throwable $error) { ++$failures; fwrite(STDERR, "FAIL $name: {$error->getMessage()}\n"); }
}
echo count($tests) . " tests, $failures failures\n";
exit($failures > 0 ? 1 : 0);
