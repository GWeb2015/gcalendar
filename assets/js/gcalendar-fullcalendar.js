(function () {
    'use strict';

    function renderCalendar(config) {
        var calendarEl = document.getElementById('gcalendar-fullcalendar');

        if (!calendarEl || !window.FullCalendar) {
            return;
        }

        var calendar = new window.FullCalendar.Calendar(calendarEl, {
            initialView: config.default_view || 'dayGridMonth',
            timeZone: config.timezone || 'local',
            events: function (info, successCallback, failureCallback) {
                var params = new URLSearchParams();

                if (config.category) {
                    params.append('category', config.category);
                }
                params.append('action', 'gcalendar_fetch_events');
                params.append('nonce', config.nonce);

                fetch(config.ajax_url + '?' + params.toString(), {
                    method: 'GET',
                    credentials: 'same-origin',
                })
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (data) {
                        if (data.success) {
                            successCallback(data.data);
                        } else {
                            failureCallback('Error fetching events');
                        }
                    })
                    .catch(function (error) {
                        failureCallback(error);
                    });
            },
            eventClick: function (info) {
                if (info.event.url) {
                    info.jsEvent.preventDefault();
                    window.location.href = info.event.url;
                }
            },
        });

        calendar.render();
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof gcalendarFullcalendarData !== 'undefined') {
            renderCalendar(gcalendarFullcalendarData);
        }
    });
})();
