(function () {
    'use strict';

    // Calendar services configuration
    var calendarServices = {
        google: {
            name: 'Google Calendar',
            icon: '📅',
            action: 'google'
        },
        outlook: {
            name: 'Outlook / Microsoft 365',
            icon: '📊',
            action: 'outlook'
        },
        apple: {
            name: 'Apple Calendar',
            icon: '🍎',
            action: 'apple'
        },
        download: {
            name: 'Download (iCal/ICS)',
            icon: '⬇️',
            action: 'download'
        }
    };

    function getAjaxUrl() {
        if (typeof gcalendarModalParams !== 'undefined' && gcalendarModalParams.ajaxUrl) {
            return gcalendarModalParams.ajaxUrl;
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

    function initializeModal() {
        var btn = document.getElementById('gcalendar-add-calendar-btn');
        var modal = document.getElementById('gcalendar-calendar-modal');
        var closeBtn = document.querySelector('.gcalendar-modal-close');
        var backdrop = document.getElementById('gcalendar-modal-backdrop');

        if (!btn || !modal) return;

        // Open modal
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            modal.style.display = 'block';
            backdrop.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });

        // Close modal
        closeBtn.addEventListener('click', function () {
            closeModal();
        });

        backdrop.addEventListener('click', function () {
            closeModal();
        });

        // Prevent modal content click from closing
        modal.addEventListener('click', function (e) {
            // Only close if clicking the backdrop itself, not content
            if (e.target === backdrop) {
                closeModal();
            }
        });

        // Handle calendar service selections
        var serviceButtons = modal.querySelectorAll('.gcalendar-service-btn');
        serviceButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var service = this.getAttribute('data-service');
                handleCalendarAction(service, btn.parentElement.parentElement);
            });
        });

        // Keyboard support
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.style.display === 'block') {
                closeModal();
            }
        });
    }

    function closeModal() {
        var modal = document.getElementById('gcalendar-calendar-modal');
        var backdrop = document.getElementById('gcalendar-modal-backdrop');
        modal.style.display = 'none';
        backdrop.style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    function formatDateForGoogle(utcString) {
        // input e.g. "2026-04-02 13:00:00" (UTC)
        var date = new Date(utcString + ' UTC');
        if (isNaN(date.getTime())) {
            return '';
        }
        return date.toISOString().replace(/[-:\.]/g, '').replace(/Z$/, 'Z');
    }

    function formatDateForOutlook(utcString) {
        var date = new Date(utcString + ' UTC');
        if (isNaN(date.getTime())) {
            return '';
        }
        return date.toISOString();
    }

    function handleCalendarAction(service, button) {
        var btn = document.getElementById('gcalendar-add-calendar-btn');
        var postId = btn ? btn.getAttribute('data-post-id') : '';
        var nonce = (typeof gcalendarModalParams !== 'undefined' && gcalendarModalParams.ajaxNonce)
            ? gcalendarModalParams.ajaxNonce
            : (btn ? btn.getAttribute('data-nonce') : '');
        var ajaxUrl = getAjaxUrl();

        var eventTitle = btn ? btn.getAttribute('data-title') : '';
        if (!eventTitle && document.querySelector('.entry-title')) {
            eventTitle = document.querySelector('.entry-title').textContent;
        }
        var eventLocation = btn ? btn.getAttribute('data-location') : '';
        var eventDescription = btn ? btn.getAttribute('data-description') : '';
        var eventStartUtc = btn ? btn.getAttribute('data-start-date') : '';
        var eventEndUtc = btn ? btn.getAttribute('data-end-date') : '';

        if (!eventStartUtc || !eventEndUtc) {
            alert('Start and end date must be present to add to a calendar.');
            return;
        }

        if (service === 'google') {
            var dates = formatDateForGoogle(eventStartUtc) + '/' + formatDateForGoogle(eventEndUtc);
            var googleUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
                + '&text=' + encodeURIComponent(eventTitle)
                + '&dates=' + encodeURIComponent(dates)
                + '&details=' + encodeURIComponent(eventDescription)
                + '&location=' + encodeURIComponent(eventLocation)
                + '&sf=true&output=xml';

            window.open(googleUrl, '_blank');
            closeModal();
            return;
        }

        if (service === 'outlook') {
            var outlookUrl = 'https://outlook.live.com/owa/?path=/calendar/action/compose'
                + '&subject=' + encodeURIComponent(eventTitle)
                + '&startdt=' + encodeURIComponent(formatDateForOutlook(eventStartUtc))
                + '&enddt=' + encodeURIComponent(formatDateForOutlook(eventEndUtc))
                + '&location=' + encodeURIComponent(eventLocation)
                + '&body=' + encodeURIComponent(eventDescription);

            window.open(outlookUrl, '_blank');
            closeModal();
            return;
        }

        if (service !== 'apple' && service !== 'download') {
            console.warn('Unsupported calendar service:', service);
            closeModal();
            return;
        }

        // Generate ICS for download/apple.
        fetch(ajaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            credentials: 'same-origin',
            body: 'action=gcalendar_download_ical&post_id=' + encodeURIComponent(postId) + '&nonce=' + encodeURIComponent(nonce)
        })
        .then(function (response) {
            if (!response.ok) {
                return response.text().then(function (text) {
                    throw new Error('Server returned ' + response.status + ': ' + text);
                });
            }
            return response.json();
        })
        .then(function (data) {
            if (!data.success) {
                throw new Error('AJAX failure, message: ' + (data.data && data.data.message ? data.data.message : 'unknown'));
            }

            var icalData = data.data.ical;
            var filename = data.data.filename;

            if (service === 'apple') {
                handleAppleCalendar(icalData);
            } else {
                downloadIcal(icalData, filename);
            }

            closeModal();
        })
        .catch(function (error) {
            console.error('GCalendar modal action error:', error);
            alert('An error occurred while generating your calendar file. Please check console or try again.');
        });
    }

    function handleGoogleCalendar(icalData) {
        // For Google Calendar, create a data URI with the ICS content
        var blob = new Blob([icalData], { type: 'text/calendar' });
        var url = window.URL.createObjectURL(blob);
        
        // Open Google Calendar import (generic redirect)
        window.open('https://calendar.google.com/calendar/r/', '_blank');
        
        // Also trigger download so user can manually import
        downloadIcal(icalData, 'event.ics');
    }

    function handleOutlookCalendar(icalData) {
        // For Outlook, trigger download and provide instructions
        downloadIcal(icalData, 'event.ics');
        
        // Open Outlook
        window.open('https://outlook.office.com/calendar/', '_blank');
    }

    function handleAppleCalendar(icalData) {
        // For Apple/iCal, trigger download
        downloadIcal(icalData, 'event.ics');
        
        // Provide a data URI that might trigger Calendar app on macOS
        var blob = new Blob([icalData], { type: 'text/calendar;method=PUBLISH' });
        var url = window.URL.createObjectURL(blob);
        
        // Create hidden link and click it
        var link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', 'event.ics');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function downloadIcal(icalData, filename) {
        var blob = new Blob([icalData], { type: 'text/calendar;charset=utf-8' });
        var url = window.URL.createObjectURL(blob);
        
        var link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        window.URL.revokeObjectURL(url);
    }

    // Initialize when DOM is ready
    document.addEventListener('DOMContentLoaded', initializeModal);
})();
