<?php
/**
 * Admin settings page.
 *
 * @package Qndrs_Telraam_Inzicht
 */

declare(strict_types=1);

namespace Qndrs\TelraamInzicht\Admin;

use Qndrs\TelraamInzicht\Api\Client;
use Qndrs\TelraamInzicht\Api\TrafficReportRepository;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Registers and renders the plugin settings page.
 */
final class SettingsPage
{
    private const OPTION_NAME = 'qndrs_telraam_inzicht_options';
    private const SETTINGS_GROUP = 'qndrs_telraam_inzicht_settings';
    private const PAGE_SLUG = 'qndrs-traffic-display-for-telraam';

    /**
     * Register WordPress hooks.
     */
    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'add_options_page']);
        add_action('admin_init', [self::class, 'register_settings']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_admin_assets']);
        add_action('admin_post_qndrs_telraam_inzicht_test_api', [self::class, 'handle_test_api']);
        add_action('admin_post_qndrs_telraam_inzicht_clear_cache', [self::class, 'handle_clear_cache']);
        add_action('admin_post_qndrs_telraam_inzicht_clear_api_token', [self::class, 'handle_clear_api_token']);
    }

    /**
     * Return normalized plugin options.
     *
     * @return array{
     *     api_token: string,
     *     default_segment_id: string,
     *     default_days: int,
     *     cache_duration_minutes: int
     * }
     */
    public static function get_options(): array
    {
        $options = get_option(self::OPTION_NAME, []);

        if (! is_array($options)) {
            $options = [];
        }

        return array_merge(self::get_default_options(), $options);
    }

    /**
     * Add the settings page below Settings.
     */
    public static function add_options_page(): void
    {
        add_options_page(
            __('Qndrs Traffic Display for Telraam', 'qndrs-traffic-display-for-telraam'),
            __('Qndrs Traffic Display for Telraam', 'qndrs-traffic-display-for-telraam'),
            'manage_options',
            self::PAGE_SLUG,
            [self::class, 'render_page']
        );
    }

    /**
     * Register settings, sections and fields.
     */
    public static function register_settings(): void
    {
        register_setting(
            self::SETTINGS_GROUP,
            self::OPTION_NAME,
            [
                'type' => 'array',
                'sanitize_callback' => [self::class, 'sanitize_options'],
                'default' => self::get_default_options(),
            ]
        );
    }

    /**
     * Load the example copy buttons and styling on this settings page only.
     */
    public static function enqueue_admin_assets(string $hook_suffix): void
    {
        if ('settings_page_' . self::PAGE_SLUG !== $hook_suffix) {
            return;
        }

        wp_enqueue_style(
            'qndrs-traffic-display-for-telraam-admin',
            QNDRS_TELRAAM_INZICHT_PLUGIN_URL . 'assets/css/admin.css',
            [],
            QNDRS_TELRAAM_INZICHT_VERSION
        );
        wp_enqueue_script(
            'qndrs-traffic-display-for-telraam-examples',
            QNDRS_TELRAAM_INZICHT_PLUGIN_URL . 'assets/js/admin-examples.js',
            [],
            QNDRS_TELRAAM_INZICHT_VERSION,
            true
        );
    }

    /**
     * Sanitize settings before storing them.
     *
     * @param mixed $input Raw option input.
     * @return array{
     *     api_token: string,
     *     default_segment_id: string,
     *     default_days: int,
     *     cache_duration_minutes: int
     * }
     */
    public static function sanitize_options(mixed $input): array
    {
        $existing = self::get_options();

        if (! is_array($input)) {
            $input = [];
        }

        if (! empty($input['_clear_api_token'])) {
            $api_token = '';
        } elseif (isset($input['api_token']) && '' !== trim((string) $input['api_token'])) {
            $api_token = sanitize_text_field(wp_unslash((string) $input['api_token']));
        } else {
            $api_token = $existing['api_token'];
        }

        $default_segment_id = $existing['default_segment_id'];
        if (isset($input['default_segment_id'])) {
            $default_segment_id = preg_replace('/[^0-9]/', '', sanitize_text_field(wp_unslash((string) $input['default_segment_id'])));
            $default_segment_id = '' !== $default_segment_id ? $default_segment_id : self::get_default_options()['default_segment_id'];
        }

        $default_days = $existing['default_days'];
        if (isset($input['default_days'])) {
            $default_days = self::clamp(absint($input['default_days']), 1, 90);
        }

        $cache_duration_minutes = $existing['cache_duration_minutes'];
        if (isset($input['cache_duration_minutes'])) {
            $cache_duration_minutes = self::clamp(absint($input['cache_duration_minutes']), 5, 1440);
        }

        return [
            'api_token' => $api_token,
            'default_segment_id' => $default_segment_id,
            'default_days' => $default_days,
            'cache_duration_minutes' => $cache_duration_minutes,
        ];
    }

    /**
     * Render the settings page.
     */
    public static function render_page(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage Telraam settings.', 'qndrs-traffic-display-for-telraam'));
        }

        $options = self::get_options();
        $has_api_token = '' !== $options['api_token'];
        $option_prefix = self::OPTION_NAME;
        $settings_form_id = 'qndrs-traffic-display-for-telraam-settings-form';
        $test_api_form_id = 'qndrs-traffic-display-for-telraam-test-api-form';
        $clear_api_token_form_id = 'qndrs-traffic-display-for-telraam-clear-api-token-form';
        $clear_cache_form_id = 'qndrs-traffic-display-for-telraam-clear-cache-form';

        ?>
        <div class="wrap qndrs-telraam-admin">
            <div class="qndrs-telraam-admin__header">
                <div>
                    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
                    <p>
                        <?php esc_html_e('Configure the Telraam API connection and default display settings for traffic statistics.', 'qndrs-traffic-display-for-telraam'); ?>
                    </p>
                </div>
                <span class="qndrs-telraam-admin__status-badge <?php echo esc_attr($has_api_token ? 'qndrs-telraam-admin__status-badge--success' : 'qndrs-telraam-admin__status-badge--warning'); ?>">
                    <?php echo esc_html($has_api_token ? __('API token saved.', 'qndrs-traffic-display-for-telraam') : __('No API token saved.', 'qndrs-traffic-display-for-telraam')); ?>
                </span>
            </div>

            <?php self::render_admin_notices(); ?>

            <form id="<?php echo esc_attr($settings_form_id); ?>" class="qndrs-telraam-admin__form" action="options.php" method="post">
                <?php settings_fields(self::SETTINGS_GROUP); ?>

                <section class="qndrs-telraam-admin__panel" aria-labelledby="qndrs-traffic-display-for-telraam-api-heading">
                    <div class="qndrs-telraam-admin__panel-header">
                        <h2 id="qndrs-traffic-display-for-telraam-api-heading"><?php esc_html_e('Telraam API', 'qndrs-traffic-display-for-telraam'); ?></h2>
                        <p><?php esc_html_e('Enter your Telraam API token and choose sensible defaults for frontend shortcodes.', 'qndrs-traffic-display-for-telraam'); ?></p>
                    </div>

                    <div class="qndrs-telraam-admin__fields">
                        <div class="qndrs-telraam-admin__field qndrs-telraam-admin__field--wide">
                            <label for="<?php echo esc_attr($option_prefix); ?>_api_token"><?php esc_html_e('API token', 'qndrs-traffic-display-for-telraam'); ?></label>
                            <div class="qndrs-telraam-admin__control-row">
                                <input
                                    type="password"
                                    id="<?php echo esc_attr($option_prefix); ?>_api_token"
                                    name="<?php echo esc_attr($option_prefix); ?>[api_token]"
                                    value=""
                                    class="regular-text"
                                    autocomplete="off"
                                />
                                <button type="submit" form="<?php echo esc_attr($test_api_form_id); ?>" class="button button-secondary">
                                    <?php esc_html_e('Test API connection', 'qndrs-traffic-display-for-telraam'); ?>
                                </button>
                                <button
                                    type="submit"
                                    form="<?php echo esc_attr($clear_api_token_form_id); ?>"
                                    class="button qndrs-telraam-admin__button-delete"
                                    <?php disabled(! $has_api_token); ?>
                                >
                                    <?php esc_html_e('Clear API token', 'qndrs-traffic-display-for-telraam'); ?>
                                </button>
                            </div>
                            <p class="description">
                                <?php
                                if ($has_api_token) {
                                    esc_html_e('An API token is currently saved. Leave this field empty to keep the existing token.', 'qndrs-traffic-display-for-telraam');
                                } else {
                                    esc_html_e('Paste your Telraam API token. It will not be shown on the frontend.', 'qndrs-traffic-display-for-telraam');
                                }
                                ?>
                            </p>
                        </div>

                        <div class="qndrs-telraam-admin__field">
                            <label for="<?php echo esc_attr($option_prefix); ?>_default_segment_id"><?php esc_html_e('Default segment ID', 'qndrs-traffic-display-for-telraam'); ?></label>
                            <input
                                type="text"
                                id="<?php echo esc_attr($option_prefix); ?>_default_segment_id"
                                name="<?php echo esc_attr($option_prefix); ?>[default_segment_id]"
                                value="<?php echo esc_attr($options['default_segment_id']); ?>"
                                class="regular-text"
                                inputmode="numeric"
                                pattern="[0-9]+"
                            />
                            <p class="description"><?php esc_html_e('Default Telraam segment ID used when a shortcode does not specify an ID.', 'qndrs-traffic-display-for-telraam'); ?></p>
                        </div>

                        <div class="qndrs-telraam-admin__field">
                            <label for="<?php echo esc_attr($option_prefix); ?>_default_days"><?php esc_html_e('Default period', 'qndrs-traffic-display-for-telraam'); ?></label>
                            <div class="qndrs-telraam-admin__inline-unit">
                                <input
                                    type="number"
                                    id="<?php echo esc_attr($option_prefix); ?>_default_days"
                                    name="<?php echo esc_attr($option_prefix); ?>[default_days]"
                                    value="<?php echo esc_attr((string) $options['default_days']); ?>"
                                    class="small-text"
                                    min="1"
                                    max="90"
                                    step="1"
                                />
                                <span><?php esc_html_e('days', 'qndrs-traffic-display-for-telraam'); ?></span>
                            </div>
                            <p class="description"><?php esc_html_e('Choose 1 to 90 days. The plugin requests up to 14 days at a time from Telraam API v2.', 'qndrs-traffic-display-for-telraam'); ?></p>
                        </div>

                        <div class="qndrs-telraam-admin__field qndrs-telraam-admin__field--wide">
                            <label for="<?php echo esc_attr($option_prefix); ?>_cache_duration_minutes"><?php esc_html_e('Cache duration', 'qndrs-traffic-display-for-telraam'); ?></label>
                            <div class="qndrs-telraam-admin__control-row">
                                <div class="qndrs-telraam-admin__inline-unit">
                                    <input
                                        type="number"
                                        id="<?php echo esc_attr($option_prefix); ?>_cache_duration_minutes"
                                        name="<?php echo esc_attr($option_prefix); ?>[cache_duration_minutes]"
                                        value="<?php echo esc_attr((string) $options['cache_duration_minutes']); ?>"
                                        class="small-text"
                                        min="5"
                                        max="1440"
                                        step="1"
                                    />
                                    <span><?php esc_html_e('minutes', 'qndrs-traffic-display-for-telraam'); ?></span>
                                </div>
                                <button type="submit" form="<?php echo esc_attr($clear_cache_form_id); ?>" class="button button-secondary">
                                    <?php esc_html_e('Clear cache', 'qndrs-traffic-display-for-telraam'); ?>
                                </button>
                            </div>
                            <p class="description"><?php esc_html_e('Caching protects your Telraam API quota. The Telraam API allows limited request rates.', 'qndrs-traffic-display-for-telraam'); ?></p>
                        </div>
                    </div>

                    <div class="qndrs-telraam-admin__panel-footer">
                        <?php submit_button(__('Save settings', 'qndrs-traffic-display-for-telraam'), 'primary', 'submit', false); ?>
                    </div>
                </section>
            </form>

            <?php self::render_shortcode_examples((string) $options['default_segment_id']); ?>
            <?php self::render_action_forms($test_api_form_id, $clear_api_token_form_id, $clear_cache_form_id); ?>
        </div>
        <?php
    }

    /**
     * Render literal examples outside the settings form. Opening this panel
     * must never run a shortcode or send a request to Telraam.
     */
    private static function render_shortcode_examples(string $segment_id): void
    {
        $segment_id = preg_replace('/[^0-9]/', '', $segment_id) ?: self::get_default_options()['default_segment_id'];
        /* translators: Example heading inside a shortcode. Use plain text without quotes or brackets. */
        $title = __('Traffic in our street', 'qndrs-traffic-display-for-telraam');
        $title = str_replace(['"', '[', ']'], '', wp_strip_all_tags($title));

        $examples = [
            [
                __('Totals using the saved settings', 'qndrs-traffic-display-for-telraam'),
                '[qndrs_telraam_segment]',
            ],
            [
                __('Last 24 hours with a custom title', 'qndrs-traffic-display-for-telraam'),
                sprintf('[qndrs_telraam_segment days="1" title="%s"]', $title),
            ],
            [
                __('Weekly totals and the 24 most recent hourly rows', 'qndrs-traffic-display-for-telraam'),
                '[qndrs_telraam_segment days="7" view="table" rows="24"]',
            ],
            [
                __('All hourly rows for one week on a fixed segment', 'qndrs-traffic-display-for-telraam'),
                sprintf('[qndrs_telraam_segment id="%s" days="7" view="table" rows="all"]', $segment_id),
            ],
            [
                __('Totals for 30 days without a visible title', 'qndrs-traffic-display-for-telraam'),
                '[qndrs_telraam_segment days="30" title=""]',
            ],
        ];

        ?>
        <section class="qndrs-telraam-admin__panel qndrs-telraam-admin__examples" aria-labelledby="qndrs-telraam-examples-heading">
            <div class="qndrs-telraam-admin__panel-header">
                <h2 id="qndrs-telraam-examples-heading"><?php esc_html_e('Shortcode examples', 'qndrs-traffic-display-for-telraam'); ?></h2>
                <p><?php esc_html_e('Copy an example into a Shortcode block on a page or post. Omit the segment ID to follow the saved default.', 'qndrs-traffic-display-for-telraam'); ?></p>
            </div>
            <ul class="qndrs-telraam-admin__examples-list">
                <?php foreach ($examples as $index => [$label, $shortcode]) : ?>
                    <li class="qndrs-telraam-admin__example">
                        <div>
                            <strong id="qndrs-telraam-example-<?php echo esc_attr((string) $index); ?>"><?php echo esc_html($label); ?></strong>
                            <code dir="ltr"><?php echo esc_html($shortcode); ?></code>
                        </div>
                        <button
                            type="button" class="button button-secondary qndrs-telraam-admin__copy" hidden
                            aria-describedby="qndrs-telraam-example-<?php echo esc_attr((string) $index); ?>"
                            data-copied="<?php esc_attr_e('Copied', 'qndrs-traffic-display-for-telraam'); ?>"
                            data-manual="<?php esc_attr_e('The shortcode is selected. Use your device’s copy command.', 'qndrs-traffic-display-for-telraam'); ?>"
                        ><?php esc_html_e('Copy', 'qndrs-traffic-display-for-telraam'); ?></button>
                        <span class="qndrs-telraam-admin__copy-status" role="status"></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="qndrs-telraam-admin__panel-footer">
                <p class="description"><?php esc_html_e('Choose 1 to 90 days. The row limit only affects the table. The totals always cover the entire period.', 'qndrs-traffic-display-for-telraam'); ?></p>
            </div>
        </section>
        <?php
    }

    /**
     * Clear the saved Telraam API token.
     */
    public static function handle_clear_api_token(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to clear the Telraam API token.', 'qndrs-traffic-display-for-telraam'));
        }

        check_admin_referer('qndrs_telraam_inzicht_clear_api_token');

        $options = self::get_options();
        $options['api_token'] = '';
        $options['_clear_api_token'] = true;

        update_option(self::OPTION_NAME, $options);
        TrafficReportRepository::delete_all_cache();

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => self::PAGE_SLUG,
                    'api-token-cleared' => '1',
                    'notice-nonce' => wp_create_nonce('qndrs_telraam_inzicht_api_token_notice'),
                ],
                admin_url('options-general.php')
            )
        );
        exit;
    }

    /**
     * Render hidden action forms used by buttons in the settings panel.
     */
    private static function render_action_forms(string $test_api_form_id, string $clear_api_token_form_id, string $clear_cache_form_id): void
    {
        ?>
        <div class="qndrs-telraam-admin__action-forms" hidden>
            <form id="<?php echo esc_attr($test_api_form_id); ?>" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                <?php wp_nonce_field('qndrs_telraam_inzicht_test_api'); ?>
                <input type="hidden" name="action" value="qndrs_telraam_inzicht_test_api" />
            </form>
            <form id="<?php echo esc_attr($clear_api_token_form_id); ?>" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                <?php wp_nonce_field('qndrs_telraam_inzicht_clear_api_token'); ?>
                <input type="hidden" name="action" value="qndrs_telraam_inzicht_clear_api_token" />
            </form>
            <form id="<?php echo esc_attr($clear_cache_form_id); ?>" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                <?php wp_nonce_field('qndrs_telraam_inzicht_clear_cache'); ?>
                <input type="hidden" name="action" value="qndrs_telraam_inzicht_clear_cache" />
            </form>
        </div>
        <?php
    }

    /**
     * Test the configured Telraam API connection.
     */
    public static function handle_test_api(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to test the Telraam API connection.', 'qndrs-traffic-display-for-telraam'));
        }

        check_admin_referer('qndrs_telraam_inzicht_test_api');

        $options = self::get_options();
        $repository = new TrafficReportRepository(
            new Client($options['api_token']),
            $options['cache_duration_minutes']
        );

        $report = $repository->get_traffic_report($options['default_segment_id'], 1, true);

        if (is_wp_error($report)) {
            self::store_api_test_result(
                [
                    'status' => 'error',
                    'message' => $report->get_error_message(),
                ]
            );
        } else {
            self::store_api_test_result(
                [
                    'status' => 'success',
                    'rows' => count($report['rows']),
                ]
            );
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => self::PAGE_SLUG,
                    'api-tested' => '1',
                    'notice-nonce' => wp_create_nonce('qndrs_telraam_inzicht_api_test_notice'),
                ],
                admin_url('options-general.php')
            )
        );
        exit;
    }

    /**
     * Invalidate cached traffic data for every segment and period.
     */
    public static function handle_clear_cache(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to clear the Telraam cache.', 'qndrs-traffic-display-for-telraam'));
        }

        check_admin_referer('qndrs_telraam_inzicht_clear_cache');

        TrafficReportRepository::delete_all_cache();

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => self::PAGE_SLUG,
                    'cache-cleared' => '1',
                    'notice-nonce' => wp_create_nonce('qndrs_telraam_inzicht_cache_notice'),
                ],
                admin_url('options-general.php')
            )
        );
        exit;
    }

    /**
     * Render admin notices for settings actions.
     */
    private static function render_admin_notices(): void
    {
        self::render_api_test_notice();
        self::render_cache_notice();
        self::render_api_token_notice();
    }

    /**
     * Render API test result notice.
     */
    private static function render_api_test_notice(): void
    {
        if (! isset($_GET['api-tested'], $_GET['notice-nonce'])) {
            return;
        }

        if (! wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_GET['notice-nonce'])), 'qndrs_telraam_inzicht_api_test_notice')) {
            return;
        }

        if ('1' !== sanitize_text_field(wp_unslash((string) $_GET['api-tested']))) {
            return;
        }

        $result = self::get_api_test_result();

        if ([] === $result) {
            return;
        }

        if ('success' === ($result['status'] ?? '')) {
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html(
                    sprintf(
                        /* translators: %d: total number of hourly measurements in the test report. Each row represents one hour. */
                        __('The Telraam API v2 connection works. Total number of hourly measurements received: %d.', 'qndrs-traffic-display-for-telraam'),
                        absint($result['rows'] ?? 0)
                    )
                )
            );
            return;
        }

        printf(
            '<div class="notice notice-error is-dismissible"><p>%s</p></div>',
            esc_html(
                sprintf(
                    /* translators: %s: public-safe API error message. */
                    __('The Telraam API connection test failed: %s', 'qndrs-traffic-display-for-telraam'),
                    (string) ($result['message'] ?? __('Unknown error.', 'qndrs-traffic-display-for-telraam'))
                )
            )
        );
    }

    /**
     * Render cache action notice.
     */
    private static function render_cache_notice(): void
    {
        if (! isset($_GET['cache-cleared'], $_GET['notice-nonce'])) {
            return;
        }

        if (! wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_GET['notice-nonce'])), 'qndrs_telraam_inzicht_cache_notice')) {
            return;
        }

        if ('1' !== sanitize_text_field(wp_unslash((string) $_GET['cache-cleared']))) {
            return;
        }

        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('The Telraam cache has been cleared.', 'qndrs-traffic-display-for-telraam') . '</p></div>';
    }

    /**
     * Render API token management notice.
     */
    private static function render_api_token_notice(): void
    {
        if (! isset($_GET['api-token-cleared'], $_GET['notice-nonce'])) {
            return;
        }

        if (! wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_GET['notice-nonce'])), 'qndrs_telraam_inzicht_api_token_notice')) {
            return;
        }

        if ('1' !== sanitize_text_field(wp_unslash((string) $_GET['api-token-cleared']))) {
            return;
        }

        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('The Telraam API token has been cleared.', 'qndrs-traffic-display-for-telraam') . '</p></div>';
    }

    /**
     * Render section introduction.
     */
    public static function render_api_section(): void
    {
        echo '<p>' . esc_html__('Enter your Telraam API token and choose sensible defaults for frontend shortcodes.', 'qndrs-traffic-display-for-telraam') . '</p>';
    }

    /**
     * Render API token field.
     */
    public static function render_api_token_field(): void
    {
        $options = self::get_options();
        ?>
        <p>
            <strong><?php esc_html_e('API token status:', 'qndrs-traffic-display-for-telraam'); ?></strong>
            <?php if ('' !== $options['api_token']) : ?>
                <span aria-label="<?php echo esc_attr__('API token saved', 'qndrs-traffic-display-for-telraam'); ?>">
                    <?php esc_html_e('API token saved.', 'qndrs-traffic-display-for-telraam'); ?>
                </span>
            <?php else : ?>
                <span aria-label="<?php echo esc_attr__('No API token saved', 'qndrs-traffic-display-for-telraam'); ?>">
                    <?php esc_html_e('No API token saved.', 'qndrs-traffic-display-for-telraam'); ?>
                </span>
            <?php endif; ?>
        </p>
        <input
            type="password"
            id="<?php echo esc_attr(self::OPTION_NAME); ?>_api_token"
            name="<?php echo esc_attr(self::OPTION_NAME); ?>[api_token]"
            value=""
            class="regular-text"
            autocomplete="off"
        />
        <p class="description">
            <?php
            if ('' !== $options['api_token']) {
                esc_html_e('An API token is currently saved. Leave this field empty to keep the existing token.', 'qndrs-traffic-display-for-telraam');
            } else {
                esc_html_e('Paste your Telraam API token. It will not be shown on the frontend.', 'qndrs-traffic-display-for-telraam');
            }
            ?>
        </p>
        <?php
    }

    /**
     * Render default segment ID field.
     */
    public static function render_default_segment_id_field(): void
    {
        $options = self::get_options();
        ?>
        <input
            type="text"
            id="<?php echo esc_attr(self::OPTION_NAME); ?>_default_segment_id"
            name="<?php echo esc_attr(self::OPTION_NAME); ?>[default_segment_id]"
            value="<?php echo esc_attr($options['default_segment_id']); ?>"
            class="regular-text"
            inputmode="numeric"
            pattern="[0-9]+"
        />
        <p class="description">
            <?php esc_html_e('Default Telraam segment ID used when a shortcode does not specify an ID.', 'qndrs-traffic-display-for-telraam'); ?>
        </p>
        <?php
    }

    /**
     * Render default period field.
     */
    public static function render_default_days_field(): void
    {
        $options = self::get_options();
        ?>
        <input
            type="number"
            id="<?php echo esc_attr(self::OPTION_NAME); ?>_default_days"
            name="<?php echo esc_attr(self::OPTION_NAME); ?>[default_days]"
            value="<?php echo esc_attr((string) $options['default_days']); ?>"
            class="small-text"
            min="1"
            max="90"
            step="1"
        />
        <span><?php esc_html_e('days', 'qndrs-traffic-display-for-telraam'); ?></span>
        <p class="description">
            <?php esc_html_e('Choose 1 to 90 days. The plugin requests up to 14 days at a time from Telraam API v2.', 'qndrs-traffic-display-for-telraam'); ?>
        </p>
        <?php
    }

    /**
     * Render cache duration field.
     */
    public static function render_cache_duration_field(): void
    {
        $options = self::get_options();
        ?>
        <input
            type="number"
            id="<?php echo esc_attr(self::OPTION_NAME); ?>_cache_duration_minutes"
            name="<?php echo esc_attr(self::OPTION_NAME); ?>[cache_duration_minutes]"
            value="<?php echo esc_attr((string) $options['cache_duration_minutes']); ?>"
            class="small-text"
            min="5"
            max="1440"
            step="1"
        />
        <span><?php esc_html_e('minutes', 'qndrs-traffic-display-for-telraam'); ?></span>
        <p class="description">
            <?php esc_html_e('Caching protects your Telraam API quota. The Telraam API allows limited request rates.', 'qndrs-traffic-display-for-telraam'); ?>
        </p>
        <?php
    }

    /**
     * Default plugin options.
     *
     * @return array{
     *     api_token: string,
     *     default_segment_id: string,
     *     default_days: int,
     *     cache_duration_minutes: int
     * }
     */
    private static function get_default_options(): array
    {
        return [
            'api_token' => '',
            'default_segment_id' => '9000010390',
            'default_days' => 7,
            'cache_duration_minutes' => 60,
        ];
    }

    /**
     * Store the API test result for the current user.
     *
     * @param array<string, mixed> $result Test result data.
     */
    private static function store_api_test_result(array $result): void
    {
        set_transient(
            self::get_api_test_result_transient_key(),
            $result,
            5 * MINUTE_IN_SECONDS
        );
    }

    /**
     * Get and delete the API test result for the current user.
     *
     * @return array<string, mixed>
     */
    private static function get_api_test_result(): array
    {
        $key = self::get_api_test_result_transient_key();
        $result = get_transient($key);
        delete_transient($key);

        return is_array($result) ? $result : [];
    }

    /**
     * Get the current user's API test result transient key.
     */
    private static function get_api_test_result_transient_key(): string
    {
        return 'qndrs_telraam_inzicht_api_test_' . get_current_user_id();
    }

    /**
     * Clamp an integer between a minimum and maximum.
     */
    private static function clamp(int $value, int $minimum, int $maximum): int
    {
        return max($minimum, min($maximum, $value));
    }
}
