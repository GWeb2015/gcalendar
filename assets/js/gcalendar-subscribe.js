(function ($) {
    'use strict';

    function getAjaxUrl() {
        if (typeof gcalendarSubscribeParams !== 'undefined' && gcalendarSubscribeParams.ajaxUrl) {
            return gcalendarSubscribeParams.ajaxUrl;
        }

        // Fallback: extract WordPress base path from current URL
        var currentPath = window.location.pathname;
        var wpContentIndex = currentPath.indexOf('/wp-content/');
        var basePath = wpContentIndex > -1 ? currentPath.substring(0, wpContentIndex) : '';

        if (!basePath) {
            basePath = currentPath.split('/').slice(0, -1).join('/');
        }

        return window.location.origin + basePath + '/wp-admin/admin-ajax.php';
    }

    $('#gcalendar-subscribe-form').on('submit', function (e) {
        e.preventDefault();

        var form = $(this);
        var email = form.find('input[name="email"]').val();
        var nonce = form.find('input[name="nonce"]').val();
        var messageDiv = form.find('#gcalendar-subscribe-message');

        var ajaxUrl = getAjaxUrl();

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'gcalendar_subscribe',
                email: email,
                nonce: nonce
            },
            success: function (response) {
                if (response.success) {
                    messageDiv.html('<p style="color: #28a745; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; padding: 0.75rem;">' + response.data + '</p>').show();
                    form.find('input[name="email"]').val('');
                } else {
                    messageDiv.html('<p style="color: #dc3545; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; padding: 0.75rem;">' + response.data + '</p>').show();
                }
            },
            error: function () {
                messageDiv.html('<p style="color: #dc3545; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; padding: 0.75rem;">An error occurred. Please try again.</p>').show();
            }
        });
    });
})(jQuery);
