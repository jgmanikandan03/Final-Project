self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open('boss-hospital-v1').then(function(cache) {
      return cache.addAll(['/index.php', '/images/logo.png']);
    })
  );
});

self.addEventListener('fetch', function(event) {
  event.respondWith(
    caches.match(event.request).then(function(response) {
      return response || fetch(event.request);
    })
  );
});
