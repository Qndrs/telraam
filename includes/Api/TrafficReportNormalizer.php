<?php
/**
 * Normalizes Telraam v2 traffic reports.
 *
 * @package Qndrs_Telraam_Inzicht
 */

declare(strict_types=1);

namespace Qndrs\TelraamInzicht\Api;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Convert column-oriented v2 traffic data to the plugin's hourly rows.
 */
final class TrafficReportNormalizer
{
    private const MODES = [
        'pedestrians' => 'pedestrian',
        'two_wheelers' => 'two-wheeler',
        'cars' => 'car',
        'heavy_vehicles' => 'heavy-vehicle',
        'night' => 'night-object',
    ];

    /**
     * Validate a full window before it can enter the cache. Use Unix seconds
     * as keys so a repeated boundary hour cannot inflate the totals.
     *
     * @param array<string, mixed> $report Decoded v2 segment report.
     * @return array<int, array<string, mixed>>|\WP_Error
     */
    public static function hourly_rows(array $report, int $segment_id): array|\WP_Error
    {
        $dates = $report['dates'] ?? null;
        $data = $report['data'] ?? null;
        $reported_id = $report['segment_id'] ?? $segment_id;

        if (! is_array($dates) || ! array_is_list($dates) || ! is_array($data)
            || 'ok' !== ($report['message'] ?? 'ok')
            || 'segment' !== ($report['level'] ?? 'segment')
            || ($segment_id !== $reported_id && (string) $segment_id !== $reported_id)) {
            return self::invalid_report();
        }

        $size = count($dates);
        $counts = $data['counts_legacy'] ?? null;
        $uptime = $data['uptime'] ?? null;

        if (0 === $size && [] === ($counts ?? []) && [] === ($uptime ?? [])) {
            return [];
        }

        if (! is_array($counts) || ! self::valid_column($uptime, $size, 1)) {
            return self::invalid_report();
        }

        foreach (self::MODES as $mode) {
            $forward = $mode . '_A_B';
            $reverse = $mode . '_B_A';
            if ('night-object' === $mode && ! array_key_exists($forward, $counts) && ! array_key_exists($reverse, $counts)) {
                // Older sensors have no night measurements.
                continue;
            }
            if (! self::valid_column($counts[$forward] ?? null, $size)
                || ! self::valid_column($counts[$reverse] ?? null, $size)) {
                return self::invalid_report();
            }
        }

        $rows = [];
        foreach ($dates as $index => $date) {
            if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $date)) {
                return self::invalid_report();
            }

            $timestamp = strtotime($date);
            if (false === $timestamp || date_parse($date)['warning_count'] > 0) {
                return self::invalid_report();
            }

            $row = ['time' => gmdate('c', $timestamp), 'uptime' => $uptime[$index]];
            foreach (self::MODES as $key => $mode) {
                $forward = $counts[$mode . '_A_B'][$index] ?? null;
                $reverse = $counts[$mode . '_B_A'][$index] ?? null;
                // Counts are already uptime-corrected. Round once per hour,
                // after adding both directions. An unmeasured class stays null.
                $row[$key] = null === $forward && null === $reverse
                    ? null
                    : (int) round(($forward ?? 0) + ($reverse ?? 0));
            }

            if (isset($rows[$timestamp]) && $rows[$timestamp] !== $row) {
                return self::invalid_report();
            }
            $rows[$timestamp] = $row;
        }

        return $rows;
    }

    /**
     * @param array<int, array<string, mixed>> $rows Hourly rows from all windows.
     * @return array{rows: list<array<string, mixed>>, summary: array<string, int|float|null>}
     */
    public static function summarize(array $rows): array
    {
        $summary = array_fill_keys(array_keys(self::MODES), null);
        $uptime_sum = 0.0;
        $uptime_count = 0;
        foreach ($rows as $row) {
            foreach (self::MODES as $key => $mode) {
                if (null !== $row[$key]) {
                    $summary[$key] = ($summary[$key] ?? 0) + $row[$key];
                }
            }

            if (null !== $row['uptime']) {
                $uptime_sum += $row['uptime'];
                ++$uptime_count;
            }
        }
        $summary['average_uptime'] = $uptime_count > 0 ? $uptime_sum / $uptime_count : null;

        return ['rows' => array_values($rows), 'summary' => $summary];
    }

    private static function valid_column(mixed $column, int $size, ?int $maximum = null): bool
    {
        if (! is_array($column) || ! array_is_list($column) || count($column) !== $size) {
            return false;
        }
        foreach ($column as $value) {
            if (null !== $value && ((! is_int($value) && ! is_float($value))
                || ! is_finite($value) || $value < 0 || $value > PHP_INT_MAX / 2 || (null !== $maximum && $value > $maximum))) {
                return false;
            }
        }
        return true;
    }

    public static function invalid_report(): \WP_Error
    {
        return new \WP_Error(
            'qndrs_telraam_inzicht_invalid_report',
            __('The Telraam API returned an unexpected traffic report. Please try again later.', 'qndrs-traffic-display-for-telraam')
        );
    }
}
