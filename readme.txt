=== GCalendar Events ===
Contributors: auto-generated
Tags: calendar, events, post-type, shortcode, gutenberg
Requires at least: 5.0
Tested up to: 6.4
Stable tag: trunk
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A WordPress events calendar plugin built with WordPress coding standards, no custom tables, and minimal integration.

== Description ==

GCalendar Events is an event management plugin with:
* Custom post type `gcalendar_event` with REST API support
* Query Loop Block compatible (sortable, filterable queries)
* Featured image support on all events
* Gutenberg block (dynamic server-side rendered events list)
* Shortcode `[gcalendar_events]`, `[gcalendar_fullcalendar]`, `[gcalendar_ical_link]`
* FullCalendar-based JS calendar view with AJAX event loading
* iCal (ICS) downloads for Google Calendar, Outlook, Apple Calendar, etc.
* RSS feed shortcode `[gcalendar_rss_feed]`
* Subscription form shortcode `[gcalendar_subscribe_form]` with AJAX
* Timezone and DST support (stores UTC, displays in site timezone)
* security via nonces, capability checks, sanitization, escaping
* i18n ready with text domain `gcalendar`

== Installation ==

1. Upload the folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Create events in a new "Events" menu item.
4. Add `[gcalendar_events]` to output event list.
5. Add `[gcalendar_fullcalendar]` to output full calendar view.
6. Add `[gcalendar_rss_feed]` to output RSS feed link.
7. Add `[gcalendar_subscribe_form]` to output subscription form.
8. Use **Query Loop Block** (Gutenberg) for custom event queries with filtering and sorting. See `QUERY_LOOP_GUIDE.md` for details.

== Frequently Asked Questions ==

= Does this plugin require custom database tables? =
No. Events are stored as custom post type entries (`post_type = gcalendar_event`) and post meta.

= How do I configure S3? =
The plugin ships with optional `s3_url` meta field for external URLs; no direct S3 upload integration is included.

= Can I use Query Loop Block? =
Yes! The plugin is fully compatible with WordPress's Query Loop Block. See `QUERY_LOOP_GUIDE.md` for detailed instructions on filtering, sorting, and customizing event displays.

= Do featured images work? =
Yes. Set a featured image on any event and it displays on event lists and single pages. Featured images are also accessible via REST API.

== Changelog ==

= 0.1.0 =
* Initial release.
* CPT, meta boxes, shortcodes, block, fullcalendar, AJAX endpoint.
* Added RSS feed and subscription form shortcodes.
* Added composer.json for phpcs and phpunit.
* Added i18n .pot file.
* Added iCal/ICS download support for Google Calendar, Outlook, Apple Calendar, etc.
* Added featured image support with REST API exposure.
* Added Query Loop Block compatibility with all filterable meta fields.
* Added timezone and DST support globally.

== Upgrade Notice ==

= 0.1.0 =
First stable version.
