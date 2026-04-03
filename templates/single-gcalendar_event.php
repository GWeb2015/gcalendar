<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header();

if (have_posts()) :
    while (have_posts()) : the_post();
        $start_date = esc_html(get_post_meta(get_the_ID(), 'start_date', true));
        $end_date = esc_html(get_post_meta(get_the_ID(), 'end_date', true));
        $location = esc_html(get_post_meta(get_the_ID(), 'location', true));
        $organizer = esc_html(get_post_meta(get_the_ID(), 'organizer', true));
        $ticket_url = esc_url(get_post_meta(get_the_ID(), 'ticket_url', true));
        $s3_url = gcalendar_get_s3_url(get_the_ID());
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class('gcalendar-event-single'); ?>>
            <header class="entry-header">
                <?php if (has_post_thumbnail()) : ?>
                    <div class="gcalendar-event-featured-image">
                        <?php the_post_thumbnail('large'); ?>
                    </div>
                <?php endif; ?>
                <h1 class="entry-title"><?php the_title(); ?></h1>
            </header>

            <div class="gcalendar-event-meta">
                <?php if ($start_date) : ?>
                    <div class="gcalendar-event-start"><?php echo esc_html__('Start:', 'gcalendar') . ' ' . wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($start_date)); ?></div>
                <?php endif; ?>

                <?php if ($end_date) : ?>
                    <div class="gcalendar-event-end"><?php echo esc_html__('End:', 'gcalendar') . ' ' . wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($end_date)); ?></div>
                <?php endif; ?>

                <?php if ($location) : ?>
                    <div class="gcalendar-event-location"><?php echo esc_html__('Location:', 'gcalendar') . ' ' . $location; ?></div>
                <?php endif; ?>

                <?php if ($organizer) : ?>
                    <div class="gcalendar-event-organizer"><?php echo esc_html__('Organizer:', 'gcalendar') . ' ' . $organizer; ?></div>
                <?php endif; ?>

                <?php if ($ticket_url) : ?>
                    <div class="gcalendar-event-ticket"><a href="<?php echo esc_url($ticket_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Buy tickets', 'gcalendar'); ?></a></div>
                <?php endif; ?>

                <?php if ($s3_url) : ?>
                    <div class="gcalendar-event-s3-url"><a href="<?php echo esc_url($s3_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Download attachment', 'gcalendar'); ?></a></div>
                <?php endif; ?>

                <?php $event_description = wp_strip_all_tags(get_the_content()); ?>
                <div class="gcalendar-event-ical">
                    <button type="button" class="gcalendar-calendar-btn" id="gcalendar-add-calendar-btn"
                        data-post-id="<?php echo esc_attr(get_the_ID()); ?>"
                        data-nonce="<?php echo esc_attr(wp_create_nonce('gcalendar_ical_download')); ?>"
                        data-start-date="<?php echo esc_attr($start_date); ?>"
                        data-end-date="<?php echo esc_attr($end_date); ?>"
                        data-location="<?php echo esc_attr($location); ?>"
                        data-description="<?php echo esc_attr($event_description); ?>"
                        data-title="<?php echo esc_attr(get_the_title()); ?>"
                    >
                        📅 <?php esc_html_e('Add to Calendar', 'gcalendar'); ?>
                    </button>
                </div>

                <div class="gcalendar-event-subscribe">
                    <h3><?php esc_html_e('Subscribe for Event Updates', 'gcalendar'); ?></h3>
                    <?php echo do_shortcode('[gcalendar_subscribe_form]'); ?>
                </div>
            </div>

            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        </article>

        <!-- Calendar Import Modal -->
        <div id="gcalendar-modal-backdrop"></div>
        <div id="gcalendar-calendar-modal">
            <div class="gcalendar-modal-header">
                <h2><?php esc_html_e('Add to Calendar', 'gcalendar'); ?></h2>
                <button type="button" class="gcalendar-modal-close" aria-label="<?php esc_attr_e('Close modal', 'gcalendar'); ?>">&times;</button>
            </div>
            <div class="gcalendar-modal-body">
                <p><?php esc_html_e('Choose your preferred calendar service to add this event:', 'gcalendar'); ?></p>
                <div class="gcalendar-services-grid">
                    <div class="gcalendar-service-item">
                        <button type="button" class="gcalendar-service-btn" data-service="google" aria-label="<?php esc_attr_e('Add to Google Calendar', 'gcalendar'); ?>">
                            <span class="gcalendar-service-icon">📅</span>
                            <span class="gcalendar-service-name"><?php esc_html_e('Google Calendar', 'gcalendar'); ?></span>
                        </button>
                    </div>
                    <div class="gcalendar-service-item">
                        <button type="button" class="gcalendar-service-btn" data-service="outlook" aria-label="<?php esc_attr_e('Add to Outlook', 'gcalendar'); ?>">
                            <span class="gcalendar-service-icon">📧</span>
                            <span class="gcalendar-service-name"><?php esc_html_e('Outlook', 'gcalendar'); ?></span>
                        </button>
                    </div>
                    <div class="gcalendar-service-item">
                        <button type="button" class="gcalendar-service-btn" data-service="apple" aria-label="<?php esc_attr_e('Add to Apple Calendar', 'gcalendar'); ?>">
                            <span class="gcalendar-service-icon">🍎</span>
                            <span class="gcalendar-service-name"><?php esc_html_e('Apple Calendar', 'gcalendar'); ?></span>
                        </button>
                    </div>
                    <div class="gcalendar-service-item">
                        <button type="button" class="gcalendar-service-btn" data-service="download" aria-label="<?php esc_attr_e('Download iCal file', 'gcalendar'); ?>">
                            <span class="gcalendar-service-icon">⬇️</span>
                            <span class="gcalendar-service-name"><?php esc_html_e('Download', 'gcalendar'); ?></span>
                        </button>
                    </div>
                </div>
            </div>
            <div class="gcalendar-modal-footer">
                <p><?php esc_html_e('The calendar file will be downloaded or opened in your selected service', 'gcalendar'); ?></p>
            </div>
        </div>
        <!-- End Calendar Import Modal -->

        <?php
    endwhile;
endif;

get_footer();
