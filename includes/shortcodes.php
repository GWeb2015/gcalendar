<?php

if (!defined('ABSPATH')) {
    exit;
}

function gcalendar_events_shortcode($atts) {
    $public = new GCalendar_Public();

    return $public->render_events_shortcode($atts);
}

add_shortcode('gcalendar_events', 'gcalendar_events_shortcode');
