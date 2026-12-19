=== Qndrs Traffic Display for Telraam ===
Contributors: qndrs
Tags: traffic, statistics, mobility, shortcode, data
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display Telraam traffic statistics on your WordPress website using a shortcode.

== Description ==

Qndrs Traffic Display for Telraam displays traffic statistics from the Telraam API on a WordPress website.

The plugin currently provides a shortcode for showing traffic totals for a Telraam segment. It uses the WordPress HTTP API for requests and WordPress transients for caching, to reduce Telraam API requests.

Frontend output uses semantic HTML with labelled sections, summary data, accessible table captions, and a neutral responsive base style.

Current shortcode:

`[qndrs_telraam_segment]`

With attributes:

`[qndrs_telraam_segment id="9000010390" days="7"]`

Set `days` to a value from 1 to 90. The default is 7 days. The public Telraam API v2 accepts up to 14 days per request. A 30-day report needs three requests on a cache miss, and a 90-day report needs seven. A longer report can take several seconds to load. Repeated views use the cached result.

Table view:

`[qndrs_telraam_segment id="9000010390" days="7" view="table"]`

Limit table rows:

`[qndrs_telraam_segment id="9000010390" days="7" view="table" rows="24"]`

Table rows are shown from newest to oldest. Use `rows="all"` to show all returned rows. The default is `24`.

Customize or visually hide the plugin heading:

`[qndrs_telraam_segment title="Traffic in our street"]`

`[qndrs_telraam_segment title=""]`

The plugin requires a Telraam API token. You can configure the token and default segment settings in Settings > Qndrs Traffic Display for Telraam.

The settings page includes five examples you can copy into a Shortcode block. The example with an explicit ID uses your saved segment when you copy it. Examples without an ID follow future changes to the default segment.

The settings page includes an API connection test. The test uses the saved token and default segment ID, but never displays the token.

The saved API token can be cleared from the settings page without entering a replacement token.

The settings page uses a compact card layout with token and cache actions next to the related fields.

Clear cache invalidates all cached traffic reports, including shortcode-specific segments and periods. Clearing the saved API token also invalidates all reports. Invalidated transients expire after their original cache duration.

Live API calls are coordinated across concurrent visitors on the same WordPress site. If another request is in progress or cooling down, a shortcode without cached data shows a temporary busy message. Calls from other sites or applications using the same API token are outside this protection.

### External services

This plugin connects to the Telraam API to retrieve traffic statistics for the Telraam segment configured by the site administrator or provided in a shortcode.

The plugin sends an HTTPS POST request to `https://telraam-api.net/v2/reports/traffic` when cached data is not available, when the API connection test is used, or when the cache is manually refreshed. The request includes the configured Telraam API token in the `X-Api-Key` header and a JSON body containing the requested segment ID, start time, end time, report level, and report format. The plugin does not send WordPress user data or visitor data to Telraam.

Traffic data returned by Telraam is displayed on the site frontend and may be cached in WordPress transients for the configured cache duration.

Telraam service: https://telraam.net/

Telraam API documentation: https://faq.telraam.net/en/api-v2

Telraam terms of use: https://telraam.net/en/terms-of-use

Telraam privacy policy: https://telraam.net/en/privacy-policy

Telraam data licensing overview: https://telraam.net/en/network

This plugin is not affiliated with or endorsed by Telraam. Telraam API use is subject to Telraam's own terms, rate limits, and data licensing conditions.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/qndrs-traffic-display-for-telraam`.
2. Activate Qndrs Traffic Display for Telraam through the WordPress Plugins screen.
3. Go to Settings > Qndrs Traffic Display for Telraam.
4. Enter your Telraam API token.
5. Configure a default Telraam segment ID and cache duration.
6. Use the API connection test to verify the token and segment.
7. Add the shortcode to a post or page.

== Frequently Asked Questions ==

= Do I need a Telraam API token? =

Yes. The plugin uses the Telraam API and needs a valid API token.

= Do I need to change anything when upgrading from 0.3.5? =

Keep your existing API token, settings and shortcodes. The plugin refreshes v1 reports automatically on first use. If you also use a page cache, clear it after upgrading.

= How are hourly counts calculated? =

For each category, the plugin adds both directions before rounding to a whole number for each hour. The totals add those hourly values. Night traffic stays separate. If neither direction has a measurement, the value is shown as unknown. Report times follow your WordPress time zone.

= Does the plugin store my API token? =

Yes. The token is stored as a WordPress option. It is not shown on the frontend and can be cleared from the settings page.

= Does the plugin call an external service? =

Yes. The plugin sends requests to the Telraam API endpoint at `https://telraam-api.net`.

= Why is caching enabled? =

Telraam API access is rate limited. Caching reduces repeated API requests and protects your API quota.

= Can I use a public Telraam location URL instead of a segment ID? =

Not yet. This is planned for a later version.

= Is the plugin translation-ready? =

Yes. The plugin uses the `qndrs-traffic-display-for-telraam` text domain and is prepared for WordPress.org language packs.

== Changelog ==

= 0.4.1 =

* Add five copyable shortcode examples to the settings page, including a fixed segment and a custom title.
* Explain how the table row limit affects the display and refresh the translation template.

= 0.4.0 =

* Migrate traffic reports and the connection test to Telraam API v2.
* Preserve existing shortcodes and reporting periods up to 90 days by combining requests of up to 14 days.
* Validate hourly counts and keep missing measurements separate from zero counts.
* Cache complete reports only and coordinate API requests across visitors. Clearing the cache or removing the API token now invalidates all segments and periods.

= 0.3.5 =

* Confirmed compatibility with WordPress 7.1.

= 0.3.4 =

* Replaced an unavailable Telraam data licensing link with a working official Telraam page.

= 0.3.3 =

* Renamed the plugin to Qndrs Traffic Display for Telraam for clearer third-party service naming.
* Changed the plugin slug and text domain to `qndrs-traffic-display-for-telraam`.
* Removed the private GitHub Plugin URI from the plugin header.
* Removed packaged Dutch `.po` and `.mo` files in favor of WordPress.org language packs.
* Changed table output to show the newest traffic rows first.

= 0.3.2 =

* Added Telraam S2 night traffic counts as a separate traffic category.
* Improved Telraam API rate-limit handling during cold-cache page renders.
* Refined responsive summary card breakpoints for narrow and wide containers.
* Added a `title` shortcode attribute, including `title=""` to visually hide the plugin heading.

= 0.3.1 =

* Improved sidebar display for compact layouts.
* Prevented duplicate settings saved notices.
* Shortened frontend labels for compact placements.

= 0.3.0 =

* Added a `rows` shortcode attribute for table output.
* Improved frontend table timestamps.
* Added a neutral responsive frontend base style.
* Improved settings page layout and admin styling.
* Fixed API token clearing so the saved token is actually removed.
* Clear cached segment traffic data when the API token is removed.

= 0.2.0 =

* Added visible API token status without exposing the token.
* Added API token clearing action.
* Added API connection test.
* Added traffic report normalizer.
* Improved accessible frontend HTML structure.

= 0.1.0 =

* Initial plugin scaffold.
* Added settings page.
* Added Telraam API client.
* Added transient caching.
* Added `[qndrs_telraam_segment]` shortcode.
* Prepared internationalization.
