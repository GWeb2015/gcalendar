<?php

if (!defined('ABSPATH')) {
    exit;
}

function gcalendar_register_event_post_type() {
    $labels = array(
        'name' => __('Events', 'gcalendar'),
        'singular_name' => __('Event', 'gcalendar'),
        'menu_name' => __('Events', 'gcalendar'),
        'name_admin_bar' => __('Event', 'gcalendar'),
        'add_new' => __('Add New', 'gcalendar'),
        'add_new_item' => __('Add New Event', 'gcalendar'),
        'edit_item' => __('Edit Event', 'gcalendar'),
        'new_item' => __('New Event', 'gcalendar'),
        'view_item' => __('View Event', 'gcalendar'),
        'search_items' => __('Search Events', 'gcalendar'),
        'not_found' => __('No events found', 'gcalendar'),
        'not_found_in_trash' => __('No events found in Trash', 'gcalendar'),
        'all_items' => __('All Events', 'gcalendar'),
    );

    $capabilities = array(
        'edit_post' => 'edit_gcalendar_event',
        'read_post' => 'read_gcalendar_event',
        'delete_post' => 'delete_gcalendar_event',
        'edit_posts' => 'edit_gcalendar_events',
        'edit_others_posts' => 'edit_others_gcalendar_events',
        'publish_posts' => 'publish_gcalendar_events',
        'read_private_posts' => 'read_private_gcalendar_events',
        'delete_posts' => 'delete_gcalendar_events',
        'delete_private_posts' => 'delete_private_gcalendar_events',
        'delete_published_posts' => 'delete_published_gcalendar_events',
        'delete_others_posts' => 'delete_others_gcalendar_events',
        'edit_private_posts' => 'edit_private_gcalendar_events',
        'edit_published_posts' => 'edit_published_gcalendar_events',
        'create_posts' => 'edit_gcalendar_events',
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'event'),
        'capability_type' => array('gcalendar_event', 'gcalendar_events'),
        'map_meta_cap' => true,
        'capabilities' => $capabilities,
        'has_archive' => true,
        'hierarchical' => false,
        'menu_position' => 20,
        'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'comments', 'revisions'),
        'show_in_rest' => true,
        'rest_base' => 'gcalendar_events',
        'menu_icon' => 'dashicons-calendar-alt',
    );

    register_post_type('gcalendar_event', $args);

    // Optional category taxonomy.
    $tax_labels = array(
        'name' => __('Event Categories', 'gcalendar'),
        'singular_name' => __('Event Category', 'gcalendar'),
        'search_items' => __('Search Event Categories', 'gcalendar'),
        'all_items' => __('All Event Categories', 'gcalendar'),
        'parent_item' => __('Parent Event Category', 'gcalendar'),
        'parent_item_colon' => __('Parent Event Category:', 'gcalendar'),
        'edit_item' => __('Edit Event Category', 'gcalendar'),
        'update_item' => __('Update Event Category', 'gcalendar'),
        'add_new_item' => __('Add New Event Category', 'gcalendar'),
        'new_item_name' => __('New Event Category Name', 'gcalendar'),
        'menu_name' => __('Event Categories', 'gcalendar'),
    );

    $tax_args = array(
        'hierarchical' => true,
        'labels' => $tax_labels,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'event-category'),
        'show_in_rest' => true,
    );

    register_taxonomy('gcalendar_event_category', array('gcalendar_event'), $tax_args);
}

function gcalendar_register_subscription_post_type() {
    $labels = array(
        'name' => __('Event Subscriptions', 'gcalendar'),
        'singular_name' => __('Event Subscription', 'gcalendar'),
        'menu_name' => __('Subscriptions', 'gcalendar'),
        'add_new' => __('Add New', 'gcalendar'),
        'add_new_item' => __('Add New Subscription', 'gcalendar'),
        'edit_item' => __('Edit Subscription', 'gcalendar'),
        'new_item' => __('New Subscription', 'gcalendar'),
        'view_item' => __('View Subscription', 'gcalendar'),
        'search_items' => __('Search Subscriptions', 'gcalendar'),
        'not_found' => __('No subscriptions found', 'gcalendar'),
        'not_found_in_trash' => __('No subscriptions found in Trash', 'gcalendar'),
        'all_items' => __('All Subscriptions', 'gcalendar'),
    );

    $args = array(
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => 'edit.php?post_type=gcalendar_event',
        'query_var' => false,
        'rewrite' => false,
        'capability_type' => 'post',
        'map_meta_cap' => false,
        'capabilities' => array(
            'edit_post' => 'manage_options',
            'read_post' => 'manage_options',
            'delete_post' => 'manage_options',
            'edit_posts' => 'manage_options',
            'delete_posts' => 'manage_options',
            'publish_posts' => 'manage_options',
        ),
        'hierarchical' => false,
        'supports' => array('title'),
        'show_in_rest' => false,
        'menu_icon' => 'dashicons-email-alt',
    );

    register_post_type('gcalendar_subscription', $args);
}

function gcalendar_get_event_subscribers($event_id = 0) {
    $args = array(
        'post_type' => 'gcalendar_subscription',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'fields' => 'ids',
    );

    if ($event_id) {
        $args['meta_query'] = array(
            array(
                'key' => 'event_id',
                'value' => absint($event_id),
                'compare' => '=',
            ),
        );
    }

    $query = new WP_Query($args);
    $subscribers = array();

    foreach ($query->posts as $sub_id) {
        $email = get_post_meta($sub_id, 'email', true);
        if ($email) {
            $subscribers[] = array(
                'id' => $sub_id,
                'email' => $email,
                'event_id' => get_post_meta($sub_id, 'event_id', true),
                'date_subscribed' => get_the_date('Y-m-d H:i:s', $sub_id),
            );
        }
    }

    return $subscribers;
}

function gcalendar_register_event_statuses() {
    register_post_status('pending_marketing', array(
        'label' => _x('Pending Marketing Review', 'post status', 'gcalendar'),
        'public' => false,
        'show_in_admin_all_list' => true,
        'show_in_admin_status_list' => true,
        'label_count' => _n_noop('Pending Marketing <span class="count">(%s)</span>', 'Pending Marketing <span class="count">(%s)</span>', 'gcalendar'),
    ));

    register_post_status('pending_student_affairs', array(
        'label' => _x('Pending Student Affairs Review', 'post status', 'gcalendar'),
        'public' => false,
        'show_in_admin_all_list' => true,
        'show_in_admin_status_list' => true,
        'label_count' => _n_noop('Pending Student Affairs <span class="count">(%s)</span>', 'Pending Student Affairs <span class="count">(%s)</span>', 'gcalendar'),
    ));

    register_post_status('approved', array(
        'label' => _x('Approved', 'post status', 'gcalendar'),
        'public' => true,
        'exclude_from_search' => false,
        'show_in_admin_all_list' => true,
        'show_in_admin_status_list' => true,
        'label_count' => _n_noop('Approved <span class="count">(%s)</span>', 'Approved <span class="count">(%s)</span>', 'gcalendar'),
    ));
}

function gcalendar_render_events_block($attributes = array()) {
    $public = new GCalendar_Public();

    return $public->render_events_shortcode($attributes);
}
