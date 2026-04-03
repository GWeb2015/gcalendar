(function () {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', function () {
        var swUrl = '/wp-content/plugins/gcalendar/assets/js/gcalendar-sw.js';

        if (typeof gcalendarModalParams !== 'undefined' && gcalendarModalParams.swUrl) {
            swUrl = gcalendarModalParams.swUrl;
        }

        navigator.serviceWorker.register(swUrl)
            .then(function (registration) {
                console.log('GCalendar Service Worker registered with scope:', registration.scope);
            })
            .catch(function (error) {
                console.warn('GCalendar Service Worker registration failed:', error);
            });
    });
})();
