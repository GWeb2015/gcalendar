<?php

if (!defined('ABSPATH')) {
    exit;
}

class GCalendar {

    public function __construct() {
        $this->load_dependencies();
        $this->set_locale();
        $this->register_hooks();
    }

    private function load_dependencies() {
        require_once GCALENDAR_PLUGIN_DIR . 'includes/custom-post-type.php';
        require_once GCALENDAR_PLUGIN_DIR . 'includes/s3-helpers.php';
        require_once GCALENDAR_PLUGIN_DIR . 'includes/ical-helpers.php';
        require_once GCALENDAR_PLUGIN_DIR . 'includes/rest-api.php';
        require_once GCALENDAR_PLUGIN_DIR . 'includes/admin/class-gcalendar-admin.php';
        require_once GCALENDAR_PLUGIN_DIR . 'includes/admin/class-gcalendar-settings.php';
        require_once GCALENDAR_PLUGIN_DIR . 'includes/public/class-gcalendar-public.php';
        require_once GCALENDAR_PLUGIN_DIR . 'includes/shortcodes.php';
    }

    private function set_locale() {
        load_plugin_textdomain(
            'gcalendar',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }

    private function register_hooks() {
        add_action('init', array($this, 'register_post_type'));
        add_action('init', 'gcalendar_register_event_statuses');
        add_action('init', 'gcalendar_register_subscription_post_type');
        add_action('init', array($this, 'register_blocks'));
        add_action('admin_init', array($this, 'ensure_capabilities'));
        add_action('admin_init', array($this, 'initialize_admin_components'));
        add_action('save_post_gcalendar_event', array($this, 'clear_event_cache'));
        add_action('delete_post', array($this, 'clear_event_cache'));
        add_action('trash_post', array($this, 'clear_event_cache'));
        add_action('delete_post_gcalendar_event', array($this, 'cleanup_event_subscriptions'));

        $admin = new GCalendar_Admin();
        $admin->register_hooks();

        $public = new GCalendar_Public();
        $public->register_hooks();
    }

    public function initialize_admin_components() {
        new GCalendar_Settings();
    }

    public function ensure_capabilities() {
        if (class_exists('GCalendar_Activator') && method_exists('GCalendar_Activator', 'grant_capabilities')) {
            GCalendar_Activator::grant_capabilities();
        }
    }

    public function register_blocks() {
        if (!function_exists('register_block_type')) {
            return;
        }

        wp_register_script(
            'gcalendar-block-editor',
            GCALENDAR_PLUGIN_URL . 'assets/js/block.js',
            array('wp-blocks', 'wp-element', 'wp-editor', 'wp-i18n', 'wp-server-side-render'),
            GCALENDAR_VERSION,
            true
        );

        wp_register_style(
            'gcalendar-block-editor',
            GCALENDAR_PLUGIN_URL . 'assets/css/block.css',
            array('wp-edit-blocks'),
            GCALENDAR_VERSION
        );

        register_block_type('gcalendar/events-list', array(
            'editor_script' => 'gcalendar-block-editor',
            'editor_style' => 'gcalendar-block-editor',
            'render_callback' => 'gcalendar_render_events_block',
            'attributes' => array(
                'numberposts' => array('type' => 'number', 'default' => 10),
                'category' => array('type' => 'string', 'default' => ''),
            ),
        ));
    }

    public function clear_event_cache($post_id) {
        if (get_post_type($post_id) !== 'gcalendar_event') {
            return;
        }

        global $wpdb;
        $prefix = '_transient_gcalendar_events_';
        $wpdb->query($wpdb->prepare(
            "DELETE FROM $wpdb->options WHERE option_name LIKE %s",
            $prefix . '%'
        ));
    }

    public function cleanup_event_subscriptions($post_id) {
        // When an event is permanently deleted, remove related subscriptions
        $subscriptions = gcalendar_get_event_subscribers($post_id);

        foreach ($subscriptions as $sub) {
            wp_delete_post($sub['id'], true);
        }
    }

    public function run() {
        // Already hooked in constructor.
    }

    public function register_post_type() {
        gcalendar_register_event_post_type();
    }
}
