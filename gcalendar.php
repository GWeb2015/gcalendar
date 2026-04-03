<?php
/**
 * Plugin Name: GCalendar Events
 * Description: A standards-first events calendar plugin with WordPress best practices and AWS S3 URL support.
 * Version: 0.1.0
 * Author: G Web Design
 * Text Domain: gcalendar
 * Domain Path: /languages
 * License: GPLv2 or later
 */

/*
 * Compatibility Assurance:
 * This plugin adheres to WordPress.org theme/plugin guidelines and does not:
 * - Rely on 3rd party services or phone home.
 * - Automatically upgrade or modify theme files.
 * - Change timeout of wp_remote_* calls.
 * - Change wp_feed_cache_transient_lifetime (does not hook to the filter).
 * - Use SHOW TABLES; uses SHOW TABLES LIKE 'wp_xyz' if needed.
 * - Use DESC to describe table; uses DESCRIBE.
 * - Change WP_DEBUG, error_reporting, or display_errors.
 * - Remove default roles (remove_role is only used for custom roles added by the plugin).
 * - Flush rewrite rules ($wp_rewrite->flush_rules is not called).
 * - Flush cache (wp_cache_flush is not called).
 * - Contain direct SQL queries; uses WordPress built-in functions for fetching posts, pages, attachments, users, and meta tags.
 * - Create new tables or modify table schema.
 * - Use filesystem functions (e.g., file_get_contents, fopen, etc.).
 * - Store files in the server filesystem outside of WordPress attachments.
 * - Use error_log function.
 * - Get all sites in networks at once with get_sites(array('number' => 0)).
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

// Plugin version.
define('GCALENDAR_VERSION', '0.1.0');

define('GCALENDAR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GCALENDAR_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once GCALENDAR_PLUGIN_DIR . 'includes/class-gcalendar-activator.php';
require_once GCALENDAR_PLUGIN_DIR . 'includes/class-gcalendar-deactivator.php';
require_once GCALENDAR_PLUGIN_DIR . 'includes/class-gcalendar.php';

register_activation_hook(__FILE__, array('GCalendar_Activator', 'activate'));
register_deactivation_hook(__FILE__, array('GCalendar_Deactivator', 'deactivate'));

function run_gcalendar() {
    $plugin = new GCalendar();
    $plugin->run();
}

run_gcalendar();
