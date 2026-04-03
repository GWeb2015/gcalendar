<?php

if (!defined('ABSPATH')) {
    exit;
}

class GCalendar_Activator {

    public static function activate() {
        // Create event post type & statuses then setup capability mapping.
        gcalendar_register_event_post_type();
        gcalendar_register_event_statuses();
        self::grant_capabilities();
        flush_rewrite_rules();
    }

    public static function grant_capabilities() {
        $roles = array(
            'administrator' => array(
                'edit_gcalendar_event','read_gcalendar_event','delete_gcalendar_event',
                'edit_gcalendar_events','edit_others_gcalendar_events','publish_gcalendar_events','read_private_gcalendar_events',
                'delete_gcalendar_events','delete_private_gcalendar_events','delete_published_gcalendar_events','delete_others_gcalendar_events',
                'edit_private_gcalendar_events','edit_published_gcalendar_events',
                'manage_gcalendar_approval', 'manage_gcalendar_audit', 'manage_gcalendar_guardrails',
            ),
            'editor' => array(
                'edit_gcalendar_event','read_gcalendar_event','delete_gcalendar_event',
                'edit_gcalendar_events','edit_others_gcalendar_events','publish_gcalendar_events','read_private_gcalendar_events',
                'edit_private_gcalendar_events','edit_published_gcalendar_events',
                'manage_gcalendar_approval', 'manage_gcalendar_audit',
            ),
            'author' => array(
                'edit_gcalendar_event','read_gcalendar_event','delete_gcalendar_event',
                'edit_gcalendar_events','publish_gcalendar_events',
            ),
        );

        foreach ($roles as $role_name => $caps) {
            $role = get_role($role_name);
            if (!$role) {
                continue;
            }
            foreach ($caps as $cap) {
                $role->add_cap($cap);
            }
        }

        foreach (array('department_chair', 'gcalendar_marketing', 'gcalendar_student_affairs') as $role_name) {
            $role = get_role($role_name);
            if (!$role) {
                $role = add_role($role_name, ucwords(str_replace('_', ' ', $role_name)), array('read' => true));
            }
            if ($role) {
                $role->add_cap('edit_gcalendar_event');
                $role->add_cap('read_gcalendar_event');
                $role->add_cap('delete_gcalendar_event');
                $role->add_cap('edit_gcalendar_events');
                $role->add_cap('publish_gcalendar_events');
                if ($role_name === 'gcalendar_marketing' || $role_name === 'gcalendar_student_affairs') {
                    $role->add_cap('manage_gcalendar_approval');
                }
            }
        }
    }
}

