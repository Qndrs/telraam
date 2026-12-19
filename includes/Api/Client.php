<?php
/**
 * Telraam API client.
 *
 * @package Qndrs_Telraam_Inzicht
 */

declare(strict_types=1);

namespace Qndrs\TelraamInzicht\Api;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Handles requests to the Telraam API.
 */
final class Client
{
    private const TRAFFIC_REPORT_ENDPOINT = 'https://telraam-api.net/v2/reports/traffic';
    private const REQUEST_TIMEOUT = 15;
    private const MAX_DAYS = 90;
    private const WINDOW_DAYS = 14;
    private const REQUEST_LOCK_OPTION = 'qndrs_telraam_inzicht_request_lock';
    private const REQUEST_LOCK_SECONDS = 60;
    private const RATE_LIMIT_RETRY_DELAY_MICROSECONDS = 1100000;

    /**
     * Timestamp of the last live API request in this PHP request.
     */
    private static float $last_request_time = 0.0;

    /**
     * Telraam API token.
     */
    private string $api_token;

    /**
     * @param string $api_token Telraam API token.
     */
    public function __construct(string $api_token)
    {
        $this->api_token = trim($api_token);
    }

    /**
     * Fetch traffic report data for a segment.
     *
     * @param string $segment_id Telraam segment ID.
     * @param int    $days Number of days to request.
     * @return array<string, mixed>|\WP_Error
     */
    public function get_traffic_report(string $segment_id, int $days): array|\WP_Error
    {
        $segment_id = preg_replace('/[^0-9]/', '', $segment_id) ?? '';
        $days = max(1, min(self::MAX_DAYS, $days));

        if ('' === $this->api_token) {
            return new \WP_Error(
                'qndrs_telraam_inzicht_missing_api_token',
                __('The Telraam API token is missing.', 'qndrs-traffic-display-for-telraam')
            );
        }

        $id = filter_var(ltrim($segment_id, '0'), FILTER_VALIDATE_INT);
        if (false === $id) {
            return new \WP_Error(
                'qndrs_telraam_inzicht_missing_segment_id',
                __('Provide a valid Telraam segment ID.', 'qndrs-traffic-display-for-telraam')
            );
        }

        // Freeze both bounds once. Telraam includes time_start and excludes
        // time_end, so adjacent UTC windows also work across DST changes.
        $end = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $start = $end->modify(sprintf('-%d days', $days));
        $rows = [];

        while ($start < $end) {
            $stop = min($end, $start->modify(sprintf('+%d days', self::WINDOW_DAYS)));
            $window = $this->fetch_window($id, $start, $stop);
            if (is_wp_error($window)) {
                // Never pass a truncated report to the cache or the shortcode.
                return $window;
            }
            foreach ($window as $timestamp => $row) {
                if (isset($rows[$timestamp]) && $rows[$timestamp] !== $row) {
                    return TrafficReportNormalizer::invalid_report();
                }
                $rows[$timestamp] = $row;
            }
            $start = $stop;
        }

        return TrafficReportNormalizer::summarize($rows);
    }

    /**
     * @return array<int, array<string, mixed>>|\WP_Error
     */
    private function fetch_window(int $segment_id, \DateTimeImmutable $start, \DateTimeImmutable $end): array|\WP_Error
    {
        $response = $this->send_traffic_report_request([
            'id' => $segment_id,
            'time_start' => $start->format('Y-m-d\TH:i:s\Z'),
            'time_end' => $end->format('Y-m-d\TH:i:s\Z'),
            'level' => 'segments',
            'format' => 'per-hour',
        ]);

        if (is_wp_error($response)) {
            if ('qndrs_telraam_inzicht_request_busy' === $response->get_error_code()) {
                return $response;
            }

            return new \WP_Error(
                'qndrs_telraam_inzicht_request_failed',
                __('The Telraam API request failed.', 'qndrs-traffic-display-for-telraam'),
                [
                    'reason' => $response->get_error_message(),
                ]
            );
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($status_code < 200 || $status_code >= 300) {
            return new \WP_Error(
                'qndrs_telraam_inzicht_unexpected_status',
                sprintf(
                    /* translators: %d: HTTP response status code. */
                    __('The Telraam API returned an unexpected HTTP status: %d.', 'qndrs-traffic-display-for-telraam'),
                    $status_code
                ),
                [
                    'status_code' => $status_code,
                ]
            );
        }

        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            return new \WP_Error(
                'qndrs_telraam_inzicht_invalid_json',
                __('The Telraam API returned invalid JSON.', 'qndrs-traffic-display-for-telraam')
            );
        }

        return TrafficReportNormalizer::hourly_rows($decoded, $segment_id);
    }

    /**
     * Send a traffic report request with basic rate-limit protection.
     *
     * Space calls within this render and use a database lease across visitors.
     * Contending cold-cache requests fail without calling Telraam; cached
     * reports remain available. Retry one HTTP 429 response.
     *
     * @param array<string, int|string> $payload One public v2 request.
     * @return array<string, mixed>|\WP_Error
     */
    private function send_traffic_report_request(array $payload): array|\WP_Error
    {
        $response = null;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            if ($attempt > 0) {
                usleep(self::RATE_LIMIT_RETRY_DELAY_MICROSECONDS);
            }

            self::wait_for_request_slot();

            $lease = self::acquire_request_lease();

            if (null === $lease) {
                return new \WP_Error(
                    'qndrs_telraam_inzicht_request_busy',
                    __('The Telraam API is busy. Please try again shortly.', 'qndrs-traffic-display-for-telraam')
                );
            }

            try {
                $response = wp_remote_post(
                    self::TRAFFIC_REPORT_ENDPOINT,
                    [
                        'timeout' => self::REQUEST_TIMEOUT,
                        'redirection' => 0,
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'X-Api-Key' => $this->api_token,
                        ],
                        'body' => wp_json_encode($payload),
                    ]
                );
            } finally {
                self::finish_request_lease($lease);
            }

            if (is_wp_error($response)) {
                return $response;
            }

            if (429 !== wp_remote_retrieve_response_code($response)) {
                return $response;
            }
        }

        return is_array($response) ? $response : new \WP_Error(
            'qndrs_telraam_inzicht_request_failed',
            __('The Telraam API request failed.', 'qndrs-traffic-display-for-telraam')
        );
    }

    /**
     * Atomically claim a site-wide lease, independent of the object cache.
     *
     * INSERT IGNORE relies on the unique option_name index. A transient or a
     * get_option()/update_option() pair cannot provide atomic exclusion.
     * The lease outlives the HTTP timeout and recovers after an interrupted PHP
     * process. Never read this internal row through the options cache.
     */
    private static function acquire_request_lease(): ?string
    {
        global $wpdb;

        $now = microtime(true);
        $lease = sprintf('%.6F', $now + self::REQUEST_LOCK_SECONDS);

        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name = %s AND CAST(option_value AS DECIMAL(20,6)) <= %f",
            self::REQUEST_LOCK_OPTION,
            $now
        ));

        $inserted = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
            self::REQUEST_LOCK_OPTION,
            $lease
        ));

        return 1 === $inserted ? $lease : null;
    }

    /**
     * Retain a short cooldown after completion; only change our own lease.
     */
    private static function finish_request_lease(string $lease): void
    {
        global $wpdb;

        self::$last_request_time = microtime(true);
        $cooldown = sprintf('%.6F', self::$last_request_time + self::RATE_LIMIT_RETRY_DELAY_MICROSECONDS / 1000000);
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
            $cooldown,
            self::REQUEST_LOCK_OPTION,
            $lease
        ));
    }

    /**
     * Wait until the next API request slot in the current PHP request.
     */
    private static function wait_for_request_slot(): void
    {
        if (0.0 !== self::$last_request_time) {
            $elapsed_microseconds = (int) ((microtime(true) - self::$last_request_time) * 1000000);

            if ($elapsed_microseconds < self::RATE_LIMIT_RETRY_DELAY_MICROSECONDS) {
                // Allow for microsecond rounding in the persisted cooldown.
                usleep(self::RATE_LIMIT_RETRY_DELAY_MICROSECONDS - $elapsed_microseconds + 1000);
            }
        }

        self::$last_request_time = microtime(true);
    }
}
