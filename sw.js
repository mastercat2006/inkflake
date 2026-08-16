/* 楼船 inkflake ServiceWorker
 * 注意：此文件必须放在 Typecho 根目录（与 index.php 同级），
 * 才能控制全站页面。主题目录里的这份只是打包模板。
 */
const CACHE = 'inkflake-v1';

self.addEventListener('install', function(e) {
  e.waitUntil(
    caches.open(CACHE).then(function(c) {
      return c.addAll([
        '/usr/themes/inkflake/style.css',
        '/usr/themes/inkflake/normalize.css',
        '/usr/themes/inkflake/js/view-transitions.js',
        '/usr/themes/inkflake/js/instantpage.min.js'
      ]);
    }).then(function() { return self.skipWaiting(); })
  );
});

self.addEventListener('activate', function(e) {
  e.waitUntil(
    caches.keys().then(function(keys) {
      return Promise.all(
        keys.filter(function(k) { return k !== CACHE; })
            .map(function(k) { return caches.delete(k); })
      );
    }).then(function() { return self.clients.claim(); })
  );
});

self.addEventListener('fetch', function(e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // 静态资源（css/js/字体/图片）：缓存优先，后台更新
  if (/\.(css|js|woff2?|ttf|png|jpe?g|webp|gif|svg|ico)(\?.*)?$/.test(url.pathname)) {
    e.respondWith(
      caches.match(req).then(function(hit) {
        if (hit) return hit;
        return fetch(req).then(function(res) {
          if (res && res.status === 200 && res.type === 'basic') {
            var copy = res.clone();
            caches.open(CACHE).then(function(c) { c.put(req, copy); });
          }
          return res;
        });
      })
    );
    return;
  }

  // 页面/接口：网络优先，离线时回退缓存
  e.respondWith(
    fetch(req).then(function(res) {
      if (res && res.status === 200 && res.type === 'basic') {
        var copy = res.clone();
        caches.open(CACHE).then(function(c) { c.put(req, copy); });
      }
      return res;
    }).catch(function() {
      return caches.match(req).then(function(hit) { return hit || caches.match('/'); });
    })
  );
});
