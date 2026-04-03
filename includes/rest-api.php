<?php

if (!defined('ABSPATH')) {
    exit;
}

function gcalendar_register_meta_fields() {
    $meta_fields = array(
        'start_date' => array(
            'description' => __('Event start date and time in UTC', 'gcalendar'),
            'type' => 'string',
            'single' => true,
        ),
        'end_date' => array(
            'description' => __('Event end date and time in UTC', 'gcalendar'),
            'type' => 'string',
            'single' => true,
        ),
        'location' => array(
            'description' => __('Event location', 'gcalendar'),
            'type' => 'string',
            'single' => true,
        ),
        'organizer' => array(
            'description' => __('Event organizer name', 'gcalendar'),
            'type' => 'string',
            'single' => true,
        ),
        'ticket_url' => array(
            'description' => __('URL to purchase tickets', 'gcalendar'),
            'type' => 'string',
            'single' => true,
        ),
        's3_url' => array(
            'description' => __('AWS S3 URL for attachment', 'gcalendar'),
            'type' => 'string',
            'single' => true,
        ),
    );

    foreach ($meta_fields as $field_name => $field_args) {
        $args = array_merge(
            $field_args,
            array(
                'sanitize_callback' => 'sanitize_text_field',
                'show_in_rest' => true,
                'object_subtype' => 'gcalendar_event',
            )
        );

        register_post_meta('gcalendar_event', $field_name, $args);
    }
}

add_action('init', 'gcalendar_register_meta_fields', 11);
