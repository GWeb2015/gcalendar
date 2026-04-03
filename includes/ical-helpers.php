<?php

if (!defined('ABSPATH')) {
    exit;
}

function gcalendar_get_ical_events($post_ids = array()) {
    if (empty($post_ids)) {
        $args = array(
            'post_type' => 'gcalendar_event',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => 'end_date',
                    'value' => gmdate('Y-m-d H:i:s'),
                    'compare' => '>=',
                    'type' => 'DATETIME',
                ),
            ),
        );
        $query = new WP_Query($args);
        $posts = $query->posts;
    } else {
        $post_ids = array_map('absint', $post_ids);
        $posts = get_posts(array(
            'post__in' => $post_ids,
            'post_type' => 'gcalendar_event',
        ));
    }

    $events = array();

    foreach ($posts as $post) {
        $start = get_post_meta($post->ID, 'start_date', true);
        $end = get_post_meta($post->ID, 'end_date', true);
        $location = get_post_meta($post->ID, 'location', true);
        $organizer = get_post_meta($post->ID, 'organizer', true);

        if (!$start || !$end) {
            continue;
        }

        $events[] = array(
            'uid' => 'gcalendar-' . $post->ID . '@' . parse_url(get_home_url(), PHP_URL_HOST),
            'title' => $post->post_title,
            'description' => wp_strip_all_tags($post->post_content),
            'start' => $start,
            'end' => $end,
            'location' => $location,
            'organizer' => $organizer,
            'url' => get_permalink($post->ID),
            'dtstamp' => gmdate('Ymd\THis\Z', strtotime($post->post_modified_gmt)),
            'created' => gmdate('Ymd\THis\Z', strtotime($post->post_date_gmt)),
        );
    }

    return $events;
}

function gcalendar_generate_ical($events = array()) {
    $ical = "BEGIN:VCALENDAR\r\n";
    $ical .= "VERSION:2.0\r\n";
    $ical .= "PRODID:-//GCalendar//GCalendar v0.1.0//EN\r\n";
    $ical .= "CALSCALE:GREGORIAN\r\n";
    $ical .= "METHOD:PUBLISH\r\n";
    $ical .= "X-WR-CALNAME:" . esc_html(get_bloginfo('name')) . "\r\n";
    $ical .= "X-WR-TIMEZONE:" . esc_html(wp_timezone_string()) . "\r\n";

    foreach ($events as $event) {
        $ical .= "BEGIN:VEVENT\r\n";
        $ical .= "UID:" . esc_html($event['uid']) . "\r\n";
        $ical .= "DTSTAMP:" . esc_html($event['dtstamp']) . "\r\n";
        $ical .= "CREATED:" . esc_html($event['created']) . "\r\n";
        $ical .= "LAST-MODIFIED:" . esc_html($event['dtstamp']) . "\r\n";
        $ical .= "SUMMARY:" . gcalendar_ical_escape_text($event['title']) . "\r\n";

        if (!empty($event['description'])) {
            $ical .= "DESCRIPTION:" . gcalendar_ical_escape_text($event['description']) . "\r\n";
        }

        $ical .= "DTSTART:" . gcalendar_format_ical_datetime($event['start']) . "\r\n";
        $ical .= "DTEND:" . gcalendar_format_ical_datetime($event['end']) . "\r\n";

        if (!empty($event['location'])) {
            $ical .= "LOCATION:" . gcalendar_ical_escape_text($event['location']) . "\r\n";
        }

        if (!empty($event['organizer'])) {
            $ical .= "ORGANIZER;CN=" . gcalendar_ical_escape_text($event['organizer']) . ":mailto:admin@" . parse_url(get_home_url(), PHP_URL_HOST) . "\r\n";
        }

        $ical .= "URL:" . esc_url($event['url']) . "\r\n";
        $ical .= "STATUS:CONFIRMED\r\n";
        $ical .= "END:VEVENT\r\n";
    }

    $ical .= "END:VCALENDAR\r\n";

    return $ical;
}

function gcalendar_format_ical_datetime($datetime_str) {
    $timestamp = strtotime($datetime_str);

    return gmdate('Ymd\THis\Z', $timestamp);
}

function gcalendar_ical_escape_text($text) {
    $text = esc_html($text);
    $text = str_replace("\r\n", '\\n', $text);
    $text = str_replace("\n", '\\n', $text);
    $text = str_replace(';', '\\;', $text);
    $text = str_replace(',', '\\,', $text);

    return $text;
}
