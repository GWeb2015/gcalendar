<?php

if (!defined('ABSPATH')) {
    exit;
}

class GCalendar_Public {

    public function register_hooks() {
        add_shortcode('gcalendar_events', array($this, 'render_events_shortcode'));
        add_shortcode('gcalendar_fullcalendar', array($this, 'render_fullcalendar_shortcode'));
        add_shortcode('gcalendar_rss_feed', array($this, 'render_rss_feed_shortcode'));
        add_shortcode('gcalendar_subscribe_form', array($this, 'render_subscribe_form_shortcode'));
        add_shortcode('gcalendar_dashboard', array($this, 'render_dashboard_shortcode'));
        add_shortcode('gcalendar_ical_link', array($this, 'render_ical_link_shortcode'));
        add_filter('template_include', array($this, 'load_single_event_template'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_ajax_nopriv_gcalendar_fetch_events', array($this, 'ajax_fetch_events'));
        add_action('wp_ajax_gcalendar_fetch_events', array($this, 'ajax_fetch_events'));
        add_action('wp_ajax_nopriv_gcalendar_subscribe', array($this, 'ajax_subscribe'));
        add_action('wp_ajax_gcalendar_subscribe', array($this, 'ajax_subscribe'));
        add_action('wp_ajax_nopriv_gcalendar_download_ical', array($this, 'ajax_download_ical'));
        add_action('wp_ajax_gcalendar_download_ical', array($this, 'ajax_download_ical'));
        add_action('parse_request', array($this, 'handle_ical_download'));
    }

    public function render_events_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'numberposts' => 10,
                'category' => '',
            ),
            $atts,
            'gcalendar_events'
        );

        $meta_query = array(
            array(
                'key' => 'end_date',
                'value' => gmdate('Y-m-d H:i:s'), // UTC
                'compare' => '>=',
                'type' => 'DATETIME',
            ),
        );

        $query_args = array(
            'post_type' => 'gcalendar_event',
            'post_status' => array('approved', 'publish'),
            'posts_per_page' => absint($atts['numberposts']),
            'meta_key' => 'start_date',
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_query' => $meta_query,
            'tax_query' => array(),
            'no_found_rows' => true,
            'cache_results' => true,
        );

        if (!empty($atts['category'])) {
            $query_args['tax_query'][] = array(
                'taxonomy' => 'gcalendar_event_category',
                'field' => 'slug',
                'terms' => sanitize_text_field($atts['category']),
            );
        }

        $query_args = apply_filters('gcalendar_event_query_args', $query_args, $atts);

        $transient_key = 'gcalendar_events_' . md5( wp_json_encode($query_args) );
        $merge_key = 'gcalendar_events_cache_update';

        $cache = get_transient($transient_key);

        if (false === $cache) {
            $events = new WP_Query($query_args);

            if (!$events->have_posts()) {
                $no_events = '<p>' . esc_html__('No upcoming events found.', 'gcalendar') . '</p>';
                set_transient($transient_key, $no_events, HOUR_IN_SECONDS);
                return $no_events;
            }

            $cache = $this->generate_event_list_html($events);
            set_transient($transient_key, $cache, HOUR_IN_SECONDS);

            // store by key to clear all event caches on save or delete
            set_transient($merge_key, true, HOUR_IN_SECONDS);
            wp_reset_postdata();
        }

        return $cache;
    }

    public function render_fullcalendar_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'category' => '',
                'default_view' => 'dayGridMonth',
            ),
            $atts,
            'gcalendar_fullcalendar'
        );

        $this->enqueue_fullcalendar_assets();

        $attrs = array(
            'category' => sanitize_text_field($atts['category']),
            'default_view' => sanitize_text_field($atts['default_view']),
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('gcalendar_fetch_events'),
            'timezone' => wp_timezone_string(),
        );

        wp_localize_script('gcalendar-fullcalendar-script', 'gcalendarFullcalendarData', $attrs);

        return '<div id="gcalendar-fullcalendar"></div>';
    }

    public function ajax_fetch_events() {
        check_ajax_referer('gcalendar_fetch_events', 'nonce');

        $category = isset($_GET['category']) ? sanitize_text_field(wp_unslash($_GET['category'])) : '';

        $query_args = array(
            'post_type' => 'gcalendar_event',
            'posts_per_page' => -1,
            'meta_key' => 'start_date',
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_query' => array(
                array(
                    'key' => 'end_date',
                    'value' => gmdate('Y-m-d H:i:s'), // UTC
                    'compare' => '>=',
                    'type' => 'DATETIME',
                ),
            ),
        );

        if ($category) {
            $query_args['tax_query'] = array(
                array(
                    'taxonomy' => 'gcalendar_event_category',
                    'field' => 'slug',
                    'terms' => $category,
                ),
            );
        }

        $events = new WP_Query($query_args);

        $data = array();

        if ($events->have_posts()) {
            while ($events->have_posts()) {
                $events->the_post();
                $data[] = array(
                    'id' => get_the_ID(),
                    'title' => get_the_title(),
                    'start' => get_post_meta(get_the_ID(), 'start_date', true), // UTC
                    'end' => get_post_meta(get_the_ID(), 'end_date', true), // UTC
                    'url' => get_permalink(),
                );
            }
            wp_reset_postdata();
        }

        wp_send_json_success($data);
    }

    public function enqueue_fullcalendar_assets() {
        wp_enqueue_style('fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css', array(), '6.1.8');
        wp_enqueue_script('fullcalendar', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js', array('jquery'), '6.1.8', true);
        wp_enqueue_script('gcalendar-fullcalendar-script', GCALENDAR_PLUGIN_URL . 'assets/js/gcalendar-fullcalendar.js', array('fullcalendar'), GCALENDAR_VERSION, true);
    }

    public function render_rss_feed_shortcode($atts) {
        $atts = shortcode_atts(array(), $atts, 'gcalendar_rss_feed');

        $rss_url = get_post_type_archive_feed_link('gcalendar_event');

        if (!$rss_url) {
            return '';
        }

        return '<a href="' . esc_url($rss_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Subscribe to Events RSS Feed', 'gcalendar') . '</a>';
    }

    public function render_subscribe_form_shortcode($atts) {
        $atts = shortcode_atts(array(), $atts, 'gcalendar_subscribe_form');

        wp_enqueue_script('gcalendar-subscribe', GCALENDAR_PLUGIN_URL . 'assets/js/gcalendar-subscribe.js', array('jquery'), GCALENDAR_VERSION, true);
        wp_localize_script('gcalendar-subscribe', 'gcalendarSubscribeParams', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
        ));

        $nonce = wp_create_nonce('gcalendar_subscribe');

        ob_start();
        ?>
        <form id="gcalendar-subscribe-form" method="post">
            <label for="gcalendar-subscribe-email"><?php esc_html_e('Email Address:', 'gcalendar'); ?></label>
            <input type="email" id="gcalendar-subscribe-email" name="email" required>
            <input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>">
            <button type="submit"><?php esc_html_e('Subscribe to Event Updates', 'gcalendar'); ?></button>
            <div id="gcalendar-subscribe-message"></div>
        </form>
        <?php
        return ob_get_clean();
    }

    public function render_dashboard_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'view' => 'student',
                'numberposts' => 10,
            ),
            $atts,
            'gcalendar_dashboard'
        );

        $view = sanitize_key($atts['view']);
        $numberposts = absint($atts['numberposts']);

        if (!in_array($view, array('student', 'faculty', 'public'), true)) {
            $view = 'student';
        }

        if ($view === 'student' && !is_user_logged_in()) {
            return '<div class="gcalendar-dashboard-message">' . esc_html__('Please log in to see your student dashboard.', 'gcalendar') . '</div>';
        }

        if ($view === 'faculty' && !current_user_can('edit_posts')) {
            return '<div class="gcalendar-dashboard-message">' . esc_html__('Faculty dashboard is only accessible to faculty or staff users.', 'gcalendar') . '</div>';
        }

        $sections = array();
        if ($view === 'student') {
            $title = esc_html__('Student Dashboard', 'gcalendar');
            $sections = array(
                'classes' => esc_html__('Classes', 'gcalendar'),
                'club-events' => esc_html__('Club Events', 'gcalendar'),
                'deadlines' => esc_html__('Deadlines', 'gcalendar'),
                'appointments' => esc_html__('Appointments', 'gcalendar'),
            );
        } elseif ($view === 'faculty') {
            $title = esc_html__('Faculty Teaching Dashboard', 'gcalendar');
            $sections = array(
                'roster' => esc_html__('Roster Links', 'gcalendar'),
                'grading' => esc_html__('Grading Deadlines', 'gcalendar'),
                'office-hours' => esc_html__('Office Hours', 'gcalendar'),
            );
        } else {
            $title = esc_html__('Campus & Community Calendar', 'gcalendar');
            $sections = array(
                'campus-tours' => esc_html__('Campus Tours', 'gcalendar'),
                'guest-lectures' => esc_html__('Guest Lectures', 'gcalendar'),
                'athletics' => esc_html__('Athletic Events', 'gcalendar'),
            );
        }

        $output = '<div class="gcalendar-dashboard gcalendar-dashboard-' . esc_attr($view) . '">';
        $output .= '<h2>' . esc_html($title) . '</h2>';

        foreach ($sections as $slug => $heading) {
            $output .= '<section class="gcalendar-dashboard-section gcalendar-dashboard-section-' . esc_attr($slug) . '">';
            $output .= '<h3>' . esc_html($heading) . '</h3>';
            $output .= do_shortcode('[gcalendar_events numberposts=' . $numberposts . ' category=' . esc_attr($slug) . ']');
            $output .= '</section>';
        }

        $output .= '</div>';

        return $output;
    }

    public function ajax_subscribe() {
        check_ajax_referer('gcalendar_subscribe', 'nonce');

        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

        if (!is_email($email)) {
            wp_send_json_error(__('Invalid email address.', 'gcalendar'));
        }

        // Check if subscription already exists
        $existing = new WP_Query(array(
            'post_type' => 'gcalendar_subscription',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'meta_query' => array(
                array(
                    'key' => 'email',
                    'value' => $email,
                    'compare' => '=',
                ),
            ),
        ));

        if ($existing->have_posts()) {
            wp_send_json_error(__('This email is already subscribed.', 'gcalendar'));
        }

        // Create subscription post
        $post_id = wp_insert_post(array(
            'post_type' => 'gcalendar_subscription',
            'post_title' => sanitize_text_field($email),
            'post_status' => 'publish',
            'post_content' => '',
        ));

        if (is_wp_error($post_id)) {
            wp_send_json_error(__('Failed to create subscription.', 'gcalendar'));
        }

        // Store email as meta
        update_post_meta($post_id, 'email', $email);

        // Add user ID if logged in
        if (is_user_logged_in()) {
            update_post_meta($post_id, 'user_id', get_current_user_id());
        }

        // Hook for form plugin integration
        do_action('gcalendar_user_subscribed', $email);

        wp_send_json_success(__('Successfully subscribed!', 'gcalendar'));
    }

    private function get_option($option_name, $default = false) {
        if (is_multisite()) {
            return get_site_option($option_name, $default);
        }
        return get_option($option_name, $default);
    }

    private function generate_event_list_html($events) {
        $output = '<ul class="gcalendar-events-list">';
        $excerpt_length = $this->get_option('gcalendar_excerpt_length', 150);

        while ($events->have_posts()) {
            $events->the_post();
            $start_date_utc = esc_html(get_post_meta(get_the_ID(), 'start_date', true));
            $end_date_utc = esc_html(get_post_meta(get_the_ID(), 'end_date', true));
            $location = esc_html(get_post_meta(get_the_ID(), 'location', true));
            $event_link = esc_url(get_permalink());

            // Convert UTC to local for display
            $start_date = $start_date_utc ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($start_date_utc)) : '';
            $end_date = $end_date_utc ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($end_date_utc)) : '';

            $output .= '<li class="gcalendar-event-item">';

            if (has_post_thumbnail()) {
                $output .= '<div class="gcalendar-event-thumbnail">';
                $output .= get_the_post_thumbnail(get_the_ID(), 'thumbnail', array('class' => 'gcalendar-event-image'));
                $output .= '</div>';
            }

            $output .= '<div class="gcalendar-event-content" role="article" tabindex="0">';
            $output .= '<a href="' . $event_link . '" class="gcalendar-event-title" aria-label="' . esc_attr(sprintf(__('Open event details for %s', 'gcalendar'), get_the_title())) . '">' . esc_html(get_the_title()) . '</a>';
            
            if (has_excerpt() || get_the_content()) {
                $excerpt = get_the_excerpt();
                if (!$excerpt) {
                    $excerpt = wp_trim_words(get_the_content(), absint($excerpt_length), '...');
                }
                $output .= '<div class="gcalendar-event-excerpt">' . wp_kses_post($excerpt) . '</div>';
            }

            $output .= '<div class="gcalendar-meta">' . esc_html($start_date);

            if ($end_date) {
                $output .= ' &ndash; ' . esc_html($end_date);
            }

            if ($location) {
                $output .= ' | ' . esc_html($location);
            }

            $output .= '</div>';
            $output .= '</div>';
            $output .= '</li>';
        }

        wp_reset_postdata();

        $output .= '</ul>';

        return wp_kses($output, array(
            'ul' => array('class' => array()),
            'li' => array('class' => array()),
            'a' => array('href' => array(), 'class' => array()),
            'div' => array('class' => array()),
            'img' => array('src' => array(), 'alt' => array(), 'class' => array(), 'width' => array(), 'height' => array()),
            'p' => array('class' => array()),
            'strong' => array(),
            'em' => array(),
            'br' => array(),
        ));
    }

    public function load_single_event_template($template) {
        if (is_singular('gcalendar_event')) {
            $theme_template = locate_template(array('single-gcalendar_event.php'));

            if ($theme_template) {
                return $theme_template;
            }

            return GCALENDAR_PLUGIN_DIR . 'templates/single-gcalendar_event.php';
        }

        return $template;
    }

    public function enqueue_assets() {
        wp_enqueue_style('gcalendar-public', GCALENDAR_PLUGIN_URL . 'assets/css/gcalendar-public.css', array(), GCALENDAR_VERSION);
        wp_enqueue_style('gcalendar-calendar-modal', GCALENDAR_PLUGIN_URL . 'assets/css/gcalendar-calendar-modal.css', array(), GCALENDAR_VERSION);

        // Enqueue modal JS
        wp_enqueue_script('gcalendar-calendar-modal', GCALENDAR_PLUGIN_URL . 'assets/js/gcalendar-calendar-modal.js', array('jquery'), GCALENDAR_VERSION, true);

        // Register service worker support script
        wp_enqueue_script('gcalendar-sw-register', GCALENDAR_PLUGIN_URL . 'assets/js/gcalendar-sw-register.js', array(), GCALENDAR_VERSION, true);

        // Pass AJAX URL, security, and service worker path
        wp_localize_script('gcalendar-calendar-modal', 'gcalendarModalParams', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'ajaxNonce' => wp_create_nonce('gcalendar_ical_download'),
            'swUrl' => GCALENDAR_PLUGIN_URL . 'assets/js/gcalendar-sw.js',
        ));

        wp_localize_script('gcalendar-sw-register', 'gcalendarModalParams', array(
            'swUrl' => GCALENDAR_PLUGIN_URL . 'assets/js/gcalendar-sw.js',
        ));

        // Add custom colors from settings
        $primary_color = $this->get_option('gcalendar_primary_color', '#0073aa');
        $secondary_color = $this->get_option('gcalendar_secondary_color', '#f0f0f0');

        $custom_css = "
            :root {
                --gcalendar-primary: {$primary_color};
                --gcalendar-secondary: {$secondary_color};
            }
        ";

        wp_add_inline_style('gcalendar-public', $custom_css);
    }

    public function render_ical_link_shortcode($atts) {
        $atts = shortcode_atts(
            array(
                'text' => __('Download Calendar (iCal)', 'gcalendar'),
                'target' => '_blank',
            ),
            $atts,
            'gcalendar_ical_link'
        );

        $ical_url = add_query_arg(
            array(
                'gcalendar_ical' => '1',
                'nonce' => wp_create_nonce('gcalendar_ical_download'),
            ),
            home_url()
        );

        return '<a href="' . esc_url($ical_url) . '" target="' . esc_attr($atts['target']) . '" class="gcalendar-ical-link">' . esc_html($atts['text']) . '</a>';
    }

    public function handle_ical_download($wp) {
        if (!isset($_GET['gcalendar_ical'])) {
            return;
        }

        $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';

        if (!wp_verify_nonce($nonce, 'gcalendar_ical_download')) {
            wp_die('Invalid nonce.');
        }

        $post_id = isset($_GET['post_id']) ? absint(wp_unslash($_GET['post_id'])) : 0;

        if ($post_id) {
            $events = gcalendar_get_ical_events(array($post_id));
            $filename = sanitize_file_name(get_the_title($post_id)) . '.ics';
        } else {
            $events = gcalendar_get_ical_events();
            $filename = 'events-' . gmdate('Y-m-d') . '.ics';
        }

        $ical = gcalendar_generate_ical($events);

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . esc_attr($filename) . '"');
        header('Content-Length: ' . strlen($ical));
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $ical;

        exit;
    }

    public function ajax_download_ical() {
        check_ajax_referer('gcalendar_ical_download', 'nonce');

        $post_id = isset($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;

        if ($post_id) {
            $events = gcalendar_get_ical_events(array($post_id));
        } else {
            $events = gcalendar_get_ical_events();
        }

        $ical = gcalendar_generate_ical($events);

        wp_send_json_success(array(
            'ical' => $ical,
            'filename' => $post_id ? sanitize_file_name(get_the_title($post_id)) . '.ics' : 'events-' . gmdate('Y-m-d') . '.ics',
        ));
    }
}
