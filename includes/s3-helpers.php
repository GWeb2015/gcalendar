<?php

if (!defined('ABSPATH')) {
    exit;
}

function gcalendar_sanitize_s3_url($url) {
    $url = trim($url);

    if (empty($url)) {
        return '';
    }

    $url = esc_url_raw($url);

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }

    return $url;
}

function gcalendar_get_s3_url($post_id = 0) {
    $post_id = absint($post_id);

    if (0 === $post_id) {
        $post_id = get_the_ID();
    }

    $url = get_post_meta($post_id, 's3_url', true);

    return esc_url($url ? gcalendar_sanitize_s3_url($url) : '');
}

add_filter('gcalendar_s3_url', 'gcalendar_get_s3_url', 10, 1);
