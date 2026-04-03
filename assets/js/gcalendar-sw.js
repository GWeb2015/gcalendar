self.addEventListener('install', function (event) {
    var cacheName = 'gcalendar-sw-cache-v1';
    var cacheFiles = [
        '/wp-content/plugins/gcalendar/assets/css/gcalendar-public.css',
        '/wp-content/plugins/gcalendar/assets/css/gcalendar-calendar-modal.css',
    ];

    event.waitUntil(
        caches.open(cacheName).then(function (cache) {
            return cache.addAll(cacheFiles).catch(function (error) {
                console.warn('GCalendar SW cache.addAll failed:', error);
                return Promise.resolve();
            });
        })
    );
});

self.addEventListener('fetch', function (event) {
    var requestUrl = new URL(event.request.url);

    if (requestUrl.pathname.indexOf('/wp-json/') === 0 || requestUrl.pathname.indexOf('/wp-admin/admin-ajax.php') !== -1) {
        event.respondWith(
            fetch(event.request)
                .then(function (response) {
                    return caches.open('gcalendar-sw-cache-v1').then(function (cache) {
                        cache.put(event.request, response.clone());
                        return response;
                    });
                })
                .catch(function () {
                    return caches.match(event.request);
                })
        );
        return;
    }

    event.respondWith(
        caches.match(event.request).then(function (response) {
            return response || fetch(event.request);
        })
    );
});
