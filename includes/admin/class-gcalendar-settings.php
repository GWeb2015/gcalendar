<?php

if (!defined('ABSPATH')) {
    exit;
}

class GCalendar_Settings {

    public function __construct() {
        add_action('admin_menu', array($this, 'register_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('network_admin_edit_gcalendar_network_settings', array($this, 'save_network_settings'));
    }

    public function register_menu() {
        if (is_multisite()) {
            // Network-level settings
            add_submenu_page(
                'settings.php',
                __('GCalendar Network Settings', 'gcalendar'),
                __('GCalendar Network', 'gcalendar'),
                'manage_network_options',
                'gcalendar-network-settings',
                array($this, 'render_network_settings_page')
            );
            
            // Site-level settings
            add_options_page(
                __('GCalendar Settings', 'gcalendar'),
                __('GCalendar', 'gcalendar'),
                'manage_options',
                'gcalendar-settings',
                array($this, 'render_settings_page')
            );
        } else {
            // Single site settings
            add_options_page(
                __('GCalendar Settings', 'gcalendar'),
                __('GCalendar', 'gcalendar'),
                'manage_options',
                'gcalendar-settings',
                array($this, 'render_settings_page')
            );
        }
    }

    public function register_settings() {
        // Register settings for both network and site levels in multisite
        if (is_multisite()) {
            $this->register_network_settings();
            $this->register_site_settings();
        } else {
            $this->register_site_settings();
        }
    }

    private function register_network_settings() {
        $network_settings = array(
            'gcalendar_network_primary_color',
            'gcalendar_network_secondary_color',
            'gcalendar_network_enable_subscriptions',
            'gcalendar_network_enable_rss',
            'gcalendar_network_enable_ical_downloads',
        );

        foreach ($network_settings as $setting) {
            register_setting('gcalendar_network_settings', $setting, array('sanitize_callback' => 'sanitize_text_field'));
        }

        add_settings_section(
            'gcalendar_network_display_section',
            __('Network Display Settings', 'gcalendar'),
            array($this, 'network_display_section_callback'),
            'gcalendar_network_settings'
        );

        add_settings_field(
            'gcalendar_network_primary_color',
            __('Network Primary Color', 'gcalendar'),
            array($this, 'field_network_primary_color'),
            'gcalendar_network_settings',
            'gcalendar_network_display_section'
        );

        add_settings_field(
            'gcalendar_network_secondary_color',
            __('Network Secondary Color', 'gcalendar'),
            array($this, 'field_network_secondary_color'),
            'gcalendar_network_settings',
            'gcalendar_network_display_section'
        );

        add_settings_field(
            'gcalendar_network_enable_subscriptions',
            __('Enable Network Subscriptions', 'gcalendar'),
            array($this, 'field_network_enable_subscriptions'),
            'gcalendar_network_settings',
            'gcalendar_network_display_section'
        );

        add_settings_field(
            'gcalendar_network_enable_rss',
            __('Enable Network RSS Feeds', 'gcalendar'),
            array($this, 'field_network_enable_rss'),
            'gcalendar_network_settings',
            'gcalendar_network_display_section'
        );

        add_settings_field(
            'gcalendar_network_enable_ical_downloads',
            __('Enable Network iCal Downloads', 'gcalendar'),
            array($this, 'field_network_enable_ical_downloads'),
            'gcalendar_network_settings',
            'gcalendar_network_display_section'
        );
    }

    private function register_site_settings() {
        $settings = array(
            'gcalendar_items_per_page',
            'gcalendar_excerpt_length',
            'gcalendar_fullcalendar_default_view',
            'gcalendar_thumbnail_size',
            'gcalendar_primary_color',
            'gcalendar_secondary_color',
            'gcalendar_enable_subscriptions',
            'gcalendar_enable_rss',
            'gcalendar_enable_ical_downloads',
        );

        $args = is_multisite() ? array('sanitize_callback' => 'sanitize_text_field') : array();

        foreach ($settings as $setting) {
            register_setting('gcalendar_settings', $setting, $args);
        }

        add_settings_section(
            'gcalendar_display_section',
            __('Display Settings', 'gcalendar'),
            array($this, 'display_section_callback'),
            'gcalendar_settings'
        );

        add_settings_field(
            'gcalendar_items_per_page',
            __('Events Per Page', 'gcalendar'),
            array($this, 'field_items_per_page'),
            'gcalendar_settings',
            'gcalendar_display_section'
        );

        add_settings_field(
            'gcalendar_excerpt_length',
            __('Excerpt Length (words)', 'gcalendar'),
            array($this, 'field_excerpt_length'),
            'gcalendar_settings',
            'gcalendar_display_section'
        );

        add_settings_field(
            'gcalendar_thumbnail_size',
            __('Thumbnail Size', 'gcalendar'),
            array($this, 'field_thumbnail_size'),
            'gcalendar_settings',
            'gcalendar_display_section'
        );

        add_settings_section(
            'gcalendar_calendar_section',
            __('Calendar Settings', 'gcalendar'),
            array($this, 'calendar_section_callback'),
            'gcalendar_settings'
        );

        add_settings_field(
            'gcalendar_fullcalendar_default_view',
            __('Default Calendar View', 'gcalendar'),
            array($this, 'field_calendar_view'),
            'gcalendar_settings',
            'gcalendar_calendar_section'
        );

        add_settings_section(
            'gcalendar_style_section',
            __('Style Settings', 'gcalendar'),
            array($this, 'style_section_callback'),
            'gcalendar_settings'
        );

        add_settings_field(
            'gcalendar_primary_color',
            __('Primary Color', 'gcalendar'),
            array($this, 'field_primary_color'),
            'gcalendar_settings',
            'gcalendar_style_section'
        );

        add_settings_field(
            'gcalendar_secondary_color',
            __('Secondary Color', 'gcalendar'),
            array($this, 'field_secondary_color'),
            'gcalendar_settings',
            'gcalendar_style_section'
        );

        add_settings_section(
            'gcalendar_features_section',
            __('Features', 'gcalendar'),
            array($this, 'features_section_callback'),
            'gcalendar_settings'
        );

        add_settings_field(
            'gcalendar_enable_subscriptions',
            __('Enable Email Subscriptions', 'gcalendar'),
            array($this, 'field_enable_subscriptions'),
            'gcalendar_settings',
            'gcalendar_features_section'
        );

        add_settings_field(
            'gcalendar_enable_rss',
            __('Enable RSS Feed', 'gcalendar'),
            array($this, 'field_enable_rss'),
            'gcalendar_settings',
            'gcalendar_features_section'
        );

        add_settings_field(
            'gcalendar_enable_ical_downloads',
            __('Enable iCal Downloads', 'gcalendar'),
            array($this, 'field_enable_ical'),
            'gcalendar_settings',
            'gcalendar_features_section'
        );
    }

    public function render_settings_page() {
        // For multisite, this is site-level settings, so use manage_options
        $capability = 'manage_options';
        
        // Allow access if user has manage_options OR can edit posts (for custom capability users)
        if (!current_user_can($capability) && !current_user_can('edit_posts')) {
            wp_die(__('Sorry, you are not allowed to access this page.', 'gcalendar'));
        }
        
        ?>
        <div class="wrap gcalendar-settings-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('gcalendar_settings');
                do_settings_sections('gcalendar_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public function render_network_settings_page() {
        if (!current_user_can('manage_network_options')) {
            wp_die(__('Sorry, you are not allowed to access this page.', 'gcalendar'));
        }
        
        ?>
        <div class="wrap gcalendar-settings-wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form method="post" action="edit.php?action=gcalendar_network_settings">
                <?php
                settings_fields('gcalendar_network_settings');
                do_settings_sections('gcalendar_network_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public function save_network_settings() {
        if (!current_user_can('manage_network_options')) {
            wp_die(__('Sorry, you are not allowed to access this page.', 'gcalendar'));
        }

        // Save network settings
        $network_settings = array(
            'gcalendar_network_primary_color',
            'gcalendar_network_secondary_color', 
            'gcalendar_network_enable_subscriptions',
            'gcalendar_network_enable_rss',
            'gcalendar_network_enable_ical_downloads',
        );

        foreach ($network_settings as $setting) {
            if (isset($_POST[$setting])) {
                update_site_option($setting, sanitize_text_field($_POST[$setting]));
            }
        }

        // Redirect back to network settings page
        wp_redirect(add_query_arg(array('page' => 'gcalendar-network-settings', 'updated' => 'true'), network_admin_url('settings.php')));
        exit;
    }

    public function display_section_callback() {
        echo '<p>' . esc_html__('Configure how events are displayed on your site.', 'gcalendar') . '</p>';
    }

    public function calendar_section_callback() {
        echo '<p>' . esc_html__('Customize the full calendar view.', 'gcalendar') . '</p>';
    }

    public function style_section_callback() {
        echo '<p>' . esc_html__('Choose colors for your event displays.', 'gcalendar') . '</p>';
    }

    public function features_section_callback() {
        echo '<p>' . esc_html__('Enable or disable plugin features.', 'gcalendar') . '</p>';
    }

    public function field_items_per_page() {
        $value = $this->get_option('gcalendar_items_per_page', 10);
        ?>
        <input type="number" name="gcalendar_items_per_page" value="<?php echo esc_attr($value); ?>" min="1" max="100">
        <p class="description"><?php esc_html_e('Number of events to display per page in event lists.', 'gcalendar'); ?></p>
        <?php
    }

    public function field_excerpt_length() {
        $value = $this->get_option('gcalendar_excerpt_length', 150);
        ?>
        <input type="number" name="gcalendar_excerpt_length" value="<?php echo esc_attr($value); ?>" min="10" max="500">
        <p class="description"><?php esc_html_e('Number of words to display from event content in lists.', 'gcalendar'); ?></p>
        <?php
    }

    public function field_thumbnail_size() {
        $value = $this->get_option('gcalendar_thumbnail_size', 'thumbnail');
        $sizes = array(
            'thumbnail' => __('Thumbnail (150px)', 'gcalendar'),
            'medium' => __('Medium (300px)', 'gcalendar'),
            'large' => __('Large (1024px)', 'gcalendar'),
        );
        ?>
        <select name="gcalendar_thumbnail_size">
            <?php foreach ($sizes as $k => $v) : ?>
                <option value="<?php echo esc_attr($k); ?>" <?php selected($value, $k); ?>>
                    <?php echo esc_html($v); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description"><?php esc_html_e('Size of event thumbnails in event lists.', 'gcalendar'); ?></p>
        <?php
    }

    public function field_calendar_view() {
        $value = $this->get_option('gcalendar_fullcalendar_default_view', 'dayGridMonth');
        $views = array(
            'dayGridMonth' => __('Month View', 'gcalendar'),
            'timeGridWeek' => __('Week View', 'gcalendar'),
            'timeGridDay' => __('Day View', 'gcalendar'),
            'listMonth' => __('List View', 'gcalendar'),
        );
        ?>
        <select name="gcalendar_fullcalendar_default_view">
            <?php foreach ($views as $k => $v) : ?>
                <option value="<?php echo esc_attr($k); ?>" <?php selected($value, $k); ?>>
                    <?php echo esc_html($v); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description"><?php esc_html_e('Default view when full calendar loads.', 'gcalendar'); ?></p>
        <?php
    }

    public function field_primary_color() {
        $value = $this->get_option('gcalendar_primary_color', '#0073aa');
        ?>
        <input type="color" name="gcalendar_primary_color" value="<?php echo esc_attr($value); ?>">
        <p class="description"><?php esc_html_e('Primary accent color for event titles and links.', 'gcalendar'); ?></p>
        <?php
    }

    public function field_secondary_color() {
        $value = $this->get_option('gcalendar_secondary_color', '#f0f0f0');
        ?>
        <input type="color" name="gcalendar_secondary_color" value="<?php echo esc_attr($value); ?>">
        <p class="description"><?php esc_html_e('Secondary background color for event cards.', 'gcalendar'); ?></p>
        <?php
    }

    public function field_enable_subscriptions() {
        $value = $this->get_option('gcalendar_enable_subscriptions', 1);
        ?>
        <label>
            <input type="checkbox" name="gcalendar_enable_subscriptions" value="1" <?php checked($value, 1); ?>>
            <?php esc_html_e('Allow visitors to subscribe to event updates', 'gcalendar'); ?>
        </label>
        <?php
    }

    public function field_enable_rss() {
        $value = $this->get_option('gcalendar_enable_rss', 1);
        ?>
        <label>
            <input type="checkbox" name="gcalendar_enable_rss" value="1" <?php checked($value, 1); ?>>
            <?php esc_html_e('Enable RSS feed for events', 'gcalendar'); ?>
        </label>
        <?php
    }

    public function field_enable_ical() {
        $value = $this->get_option('gcalendar_enable_ical_downloads', 1);
        ?>
        <label>
            <input type="checkbox" name="gcalendar_enable_ical_downloads" value="1" <?php checked($value, 1); ?>>
            <?php esc_html_e('Enable iCal downloads for events', 'gcalendar'); ?>
        </label>
        <?php
    }

    private function get_option($option_name, $default = false) {
        if (is_multisite()) {
            return get_site_option($option_name, $default);
        }
        return get_option($option_name, $default);
    }

    private function update_option($option_name, $value) {
        if (is_multisite()) {
            return update_site_option($option_name, $value);
        }
        return update_option($option_name, $value);
    }

    // Network settings field methods
    public function field_network_primary_color() {
        $value = get_site_option('gcalendar_network_primary_color', '#0073aa');
        ?>
        <input type="color" name="gcalendar_network_primary_color" value="<?php echo esc_attr($value); ?>">
        <p class="description"><?php esc_html_e('Network-wide primary accent color for event titles and links.', 'gcalendar'); ?></p>
        <?php
    }

    public function field_network_secondary_color() {
        $value = get_site_option('gcalendar_network_secondary_color', '#005177');
        ?>
        <input type="color" name="gcalendar_network_secondary_color" value="<?php echo esc_attr($value); ?>">
        <p class="description"><?php esc_html_e('Network-wide secondary accent color.', 'gcalendar'); ?></p>
        <?php
    }

    public function field_network_enable_subscriptions() {
        $value = get_site_option('gcalendar_network_enable_subscriptions', 1);
        ?>
        <label>
            <input type="checkbox" name="gcalendar_network_enable_subscriptions" value="1" <?php checked($value, 1); ?>>
            <?php esc_html_e('Enable email subscriptions network-wide', 'gcalendar'); ?>
        </label>
        <?php
    }

    public function field_network_enable_rss() {
        $value = get_site_option('gcalendar_network_enable_rss', 1);
        ?>
        <label>
            <input type="checkbox" name="gcalendar_network_enable_rss" value="1" <?php checked($value, 1); ?>>
            <?php esc_html_e('Enable RSS feeds network-wide', 'gcalendar'); ?>
        </label>
        <?php
    }

    public function field_network_enable_ical_downloads() {
        $value = get_site_option('gcalendar_network_enable_ical_downloads', 1);
        ?>
        <label>
            <input type="checkbox" name="gcalendar_network_enable_ical_downloads" value="1" <?php checked($value, 1); ?>>
            <?php esc_html_e('Enable iCal downloads network-wide', 'gcalendar'); ?>
        </label>
        <?php
    }

    // Section callbacks
    public function network_display_section_callback() {
        echo '<p>' . esc_html__('Configure network-wide display settings for the GCalendar plugin.', 'gcalendar') . '</p>';
    }
}
