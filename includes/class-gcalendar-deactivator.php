<?php

if (!defined('ABSPATH')) {
    exit;
}

class GCalendar_Deactivator {

    public static function deactivate() {
        // Cleanup transient and custom rewrite rules
        flush_rewrite_rules();
    }

    public static function uninstall() {
        remove_role('department_chair');
        remove_role('gcalendar_marketing');
        remove_role('gcalendar_student_affairs');
    }
}
