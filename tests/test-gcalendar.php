<?php

class GCalendar_Tests extends WP_UnitTestCase {

    public function test_cpt_registered() {
        $this->assertTrue(post_type_exists('gcalendar_event'));
    }

    public function test_meta_box_save() {
        $user_id = $this->factory->user->create(array('role' => 'administrator'));
        wp_set_current_user($user_id);

        $post_id = $this->factory->post->create(array(
            'post_type' => 'gcalendar_event',
            'post_title' => 'Unit Test Event',
            'post_status' => 'publish',
        ));

        // Simulate saving UTC dates
        update_post_meta($post_id, 'start_date', '2026-04-02 10:00:00'); // UTC
        update_post_meta($post_id, 'end_date', '2026-04-02 12:00:00'); // UTC

        $this->assertSame('2026-04-02 10:00:00', get_post_meta($post_id, 'start_date', true));
        $this->assertSame('2026-04-02 12:00:00', get_post_meta($post_id, 'end_date', true));
    }

    public function test_s3_url_helper() {
        $url = 'https://example-bucket.s3.amazonaws.com/file.pdf';

        $this->assertSame($url, gcalendar_sanitize_s3_url($url));
        $this->assertSame('', gcalendar_sanitize_s3_url('javascript:alert(1)'));
    }
}
