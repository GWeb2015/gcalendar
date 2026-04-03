<?php

if (!defined('ABSPATH')) {
    exit;
}

class GCalendar_Admin {

    const META_NONCE = 'gcalendar_event_meta_nonce';

    public function register_hooks() {
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post_gcalendar_event', array($this, 'save_meta_boxes'), 10, 2);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    public function add_meta_boxes() {
        add_meta_box(
            'gcalendar_event_details',
            __('Event Details', 'gcalendar'),
            array($this, 'render_meta_box'),
            'gcalendar_event',
            'advanced',
            'default'
        );

        add_meta_box(
            'gcalendar_event_approval',
            __('Approval & Audit', 'gcalendar'),
            array($this, 'render_approval_meta_box'),
            'gcalendar_event',
            'side',
            'low'
        );
    }

    public function render_meta_box($post) {
        wp_nonce_field(self::META_NONCE, 'gcalendar_event_nonce');

        $defaults = array(
            'start_date' => '',
            'end_date' => '',
            'location' => '',
            'organizer' => '',
            'ticket_url' => '',
            's3_url' => '',
        );

        $meta = wp_parse_args((array) get_post_meta($post->ID), $defaults);

        // Convert UTC stored dates to local timezone for display
        $start_date = isset($meta['start_date'][0]) ? wp_date('Y-m-d\TH:i', strtotime($meta['start_date'][0])) : '';
        $end_date = isset($meta['end_date'][0]) ? wp_date('Y-m-d\TH:i', strtotime($meta['end_date'][0])) : '';
        $location = isset($meta['location'][0]) ? esc_attr($meta['location'][0]) : '';
        $organizer = isset($meta['organizer'][0]) ? esc_attr($meta['organizer'][0]) : '';
        $ticket_url = isset($meta['ticket_url'][0]) ? esc_url($meta['ticket_url'][0]) : '';
        $s3_url = isset($meta['s3_url'][0]) ? esc_url($meta['s3_url'][0]) : '';

        ?>
        <p>
            <label for="gcalendar_event_start_date"><?php esc_html_e('Start Date (Y-m-d H:i)', 'gcalendar'); ?></label><br>
            <input type="datetime-local" id="gcalendar_event_start_date" name="gcalendar_event_start_date" value="<?php echo $start_date; ?>" class="widefat">
        </p>
        <p>
            <label for="gcalendar_event_end_date"><?php esc_html_e('End Date (Y-m-d H:i)', 'gcalendar'); ?></label><br>
            <input type="datetime-local" id="gcalendar_event_end_date" name="gcalendar_event_end_date" value="<?php echo $end_date; ?>" class="widefat">
        </p>
        <p>
            <label for="gcalendar_event_location"><?php esc_html_e('Location', 'gcalendar'); ?></label><br>
            <input type="text" id="gcalendar_event_location" name="gcalendar_event_location" value="<?php echo $location; ?>" class="widefat">
        </p>
        <p>
            <label for="gcalendar_event_organizer"><?php esc_html_e('Organizer', 'gcalendar'); ?></label><br>
            <input type="text" id="gcalendar_event_organizer" name="gcalendar_event_organizer" value="<?php echo $organizer; ?>" class="widefat">
        </p>
        <p>
            <label for="gcalendar_event_ticket_url"><?php esc_html_e('Ticket URL', 'gcalendar'); ?></label><br>
            <input type="url" id="gcalendar_event_ticket_url" name="gcalendar_event_ticket_url" value="<?php echo $ticket_url; ?>" class="widefat">
        </p>
        <p>
            <label for="gcalendar_event_s3_url"><?php esc_html_e('AWS S3 URL (read-only/public)', 'gcalendar'); ?></label><br>
            <input type="url" id="gcalendar_event_s3_url" name="gcalendar_event_s3_url" value="<?php echo $s3_url; ?>" class="widefat">
        </p>
        <?php
    }
    public function render_approval_meta_box($post) {
        $status = get_post_status($post);

        $options = array(
            'draft' => __('Draft', 'gcalendar'),
            'pending' => __('Pending Review', 'gcalendar'),
            'pending_marketing' => __('Pending Marketing Review', 'gcalendar'),
            'pending_student_affairs' => __('Pending Student Affairs Review', 'gcalendar'),
            'approved' => __('Approved', 'gcalendar'),
            'publish' => __('Published (Legacy)', 'gcalendar'),
        );

        wp_nonce_field(self::META_NONCE, 'gcalendar_event_nonce');

        echo '<div class="gcalendar-approval-meta">';
        echo '<label>' . esc_html__('Approval Status', 'gcalendar') . '</label><br>';
        echo '<select id="gcalendar_event_status" name="gcalendar_event_status" class="widefat">';

        foreach ($options as $value => $label) {
            $selected = selected($status, $value, false);
            echo '<option value="' . esc_attr($value) . '" ' . $selected . '>' . esc_html($label) . '</option>';
        }

        echo '</select>';
        echo '</div>';

        $audit_log = get_post_meta($post->ID, 'gcalendar_audit_log', true);
        if (!empty($audit_log) && is_array($audit_log)) {
            echo '<hr><h4>' . esc_html__('Audit Trail', 'gcalendar') . '</h4>';
            echo '<ul class="gcalendar-audit-log">';
            foreach ($audit_log as $entry) {
                $timestamp = isset($entry['timestamp']) ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), intval($entry['timestamp'])) : '';
                $user = isset($entry['user']) ? esc_html($entry['user']) : esc_html__('Unknown', 'gcalendar');
                $action = isset($entry['action']) ? esc_html($entry['action']) : esc_html__('Unknown', 'gcalendar');
                $changes = isset($entry['changes']) ? esc_html($entry['changes']) : '';
                echo '<li><strong>' . $timestamp . ' - ' . $user . '</strong><br><small>' . $action . '</small><br><em>' . $changes . '</em></li>';
            }
            echo '</ul>';
        }
    }
    public function save_meta_boxes($post_id, $post) {
        if (!isset($_POST['gcalendar_event_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gcalendar_event_nonce'])), self::META_NONCE)) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $fields = array(
            'start_date' => 'gcalendar_event_start_date',
            'end_date' => 'gcalendar_event_end_date',
            'location' => 'gcalendar_event_location',
            'organizer' => 'gcalendar_event_organizer',
            'ticket_url' => 'gcalendar_event_ticket_url',
            's3_url' => 'gcalendar_event_s3_url',
        );

        foreach ($fields as $key => $field_name) {
            if (!isset($_POST[$field_name])) {
                continue;
            }

            $value = sanitize_text_field(wp_unslash($_POST[$field_name]));

            if (in_array($key, array('ticket_url', 's3_url'), true)) {
                $value = esc_url_raw($value);
            } elseif (in_array($key, array('start_date', 'end_date'), true) && !empty($value)) {
                // Convert local datetime to UTC for storage
                $local_timestamp = strtotime($value . ' ' . wp_timezone_string());
                $value = gmdate('Y-m-d H:i:s', $local_timestamp);
            }

            update_post_meta($post_id, $key, $value);
        }

        // Apply approval workflow based on user role and status field.
        $status = isset($_POST['gcalendar_event_status']) ? sanitize_text_field(wp_unslash($_POST['gcalendar_event_status'])) : $post->post_status;
        $approved = false;

        if (current_user_can('manage_gcalendar_approval')) {
            // Marketing/Student Affairs can approve events.
            if (in_array($status, array('approved', 'publish'), true)) {
                $approved = true;
            }
            wp_update_post(array('ID' => $post_id, 'post_status' => $status));
        } else {
            // Non-approvers submit for review depending on organization.
            if ($status === 'approved' || $status === 'publish') {
                $status = current_user_can('department_chair') ? 'pending_marketing' : 'pending_student_affairs';
            }
            wp_update_post(array('ID' => $post_id, 'post_status' => $status));
        }

        // Guardrails: Department chairs cannot change universe-level holiday events.
        $categories = wp_get_post_terms($post_id, 'gcalendar_event_category', array('fields' => 'slugs'));
        if (is_array($categories) && in_array('university-holiday', $categories, true) && !current_user_can('manage_options')) {
            wp_die(__('You are not allowed to modify the university-wide holiday schedule.', 'gcalendar'));
        }

        // Audit trail entry
        $this->add_audit_entry($post_id, array(
            'user' => wp_get_current_user()->display_name,
            'action' => $approved ? __('Approved event', 'gcalendar') : __('Saved event metadata', 'gcalendar'),
            'changes' => json_encode($fields),
            'timestamp' => current_time('timestamp'),
        ));

        // Event-specific validation: end date must be after start date if both are set.
        $start_date = get_post_meta($post_id, 'start_date', true);
        $end_date = get_post_meta($post_id, 'end_date', true);

        if ($start_date && $end_date && strtotime($end_date) < strtotime($start_date)) {
            add_filter('redirect_post_location', function ($location) {
                return add_query_arg('gcalendar_date_error', 1, $location);
            });
        }
    }

    public function enqueue_assets() {
        $screen = get_current_screen();

        if ('gcalendar_event' === $screen->post_type || 'settings_page_gcalendar-settings' === $screen->id) {
            wp_enqueue_style('gcalendar-admin', GCALENDAR_PLUGIN_URL . 'assets/css/gcalendar-admin.css', array(), GCALENDAR_VERSION);
            wp_enqueue_script('gcalendar-admin', GCALENDAR_PLUGIN_URL . 'assets/js/gcalendar-admin.js', array('jquery'), GCALENDAR_VERSION, true);
        }
    }

    private function add_audit_entry($post_id, $entry) {
        $existing = get_post_meta($post_id, 'gcalendar_audit_log', true);
        if (!is_array($existing)) {
            $existing = array();
        }

        $existing[] = array(
            'user' => isset($entry['user']) ? sanitize_text_field($entry['user']) : '',
            'action' => isset($entry['action']) ? sanitize_text_field($entry['action']) : '',
            'changes' => isset($entry['changes']) ? sanitize_text_field($entry['changes']) : '',
            'timestamp' => isset($entry['timestamp']) ? absint($entry['timestamp']) : current_time('timestamp'),
        );

        if (count($existing) > 100) {
            $existing = array_slice($existing, -100);
        }

        update_post_meta($post_id, 'gcalendar_audit_log', $existing);
    }
}

