/* 楼船 inkflake - 滚动背景色调跟随
 * 视口内可见图片的主色按可见比例加权，rAF 平滑插值应用到 body 背景色。
 * 图片滑入/滑出视口时背景连续渐变，不瞬间跳转。
 * 暗色/浅色模式自动适配；弱混合强度，不抢正文可读性。
 */
(function () {
  'use strict';
  if (window.__inkScrollBgLoaded) return;
  window.__inkScrollBgLoaded = true;

  // 混合强度暗/亮统一（不再分别调值，避免暗色偏重亮色偏轻）
  var MIX_DARK = 0.14;
  var MIX_LIGHT = 0.14;
  // 只在文章页启用：列表页染出的 body 底色会从卡片间隙露出色带（首页顶部灰带根因），彻底关闭
  var isPostPage = /\/archives\/\d+/.test(location.pathname);
  var PAGE_SCALE = isPostPage ? 0.55 : 0;
  // 每帧插值因子：约 0.3s 平滑收敛
  var LERP = 0.10;

  var images = []; // {img, rgb:{r,g,b}, ready}
  var isDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;

  // 基色从 CSS 实际计算值读取（主题暗/浅色变量说了算），
  // 不再由 JS 猜测硬编码——避免与浏览器实际渲染的模式错位
  function readBase() {
    var c = getComputedStyle(document.body).backgroundColor;
    var m = /rgba?\((\d+),\s*(\d+),\s*(\d+)/.exec(c);
    return m ? { r: +m[1], g: +m[2], b: +m[3] } : { r: 13, g: 12, b: 10 };
  }

  var base = readBase();
  var cur = { r: base.r, g: base.g, b: base.b };
  var pending = false;

  // —— 采样图片主色（复用图片边框同款 canvas 思路，输出原始平均主色）——
  function extractMain(img) {
    var w = img.naturalWidth, h = img.naturalHeight;
    if (!w || !h) return null;
    var canvas = document.createElement('canvas');
    var size = 24;
    canvas.width = size; canvas.height = size;
    var ctx = canvas.getContext('2d');
    var ratio = Math.max(w / size, h / size, 1);
    var dw = w / ratio, dh = h / ratio;
    ctx.drawImage(img, (size - dw) / 2, (size - dh) / 2, dw, dh);
    var data;
    try { data = ctx.getImageData(0, 0, size, size).data; }
    catch (e) { return null; } // 跨域 taint，跳过
    var r = 0, g = 0, b = 0, n = 0;
    for (var i = 0; i < data.length; i += 4) {
      if (data[i + 3] < 128) continue; // 透明不算
      var rr = data[i], gg = data[i + 1], bb = data[i + 2];
      var lum = 0.299 * rr + 0.587 * gg + 0.114 * bb;
      if (lum > 245 || lum < 15) continue; // 跳过纯白/纯黑
      r += rr; g += gg; b += bb; n++;
    }
    if (!n) return null;
    return { r: Math.round(r / n), g: Math.round(g / n), b: Math.round(b / n) };
  }

  // —— 视口内可见比例（0-1）：滑入滑出连续变化 ——
  function visibleRatio(img) {
    var rect = img.getBoundingClientRect();
    if (rect.height <= 0) return 0;
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var vis = Math.min(rect.bottom, vh) - Math.max(rect.top, 0);
    if (vis <= 0) return 0;
    return Math.min(vis / rect.height, 1);
  }

  // —— 加权目标色：当前可见图片主色按可见占比混合 ——
  function computeTarget() {
    var tr = 0, tg = 0, tb = 0, tw = 0;
    for (var i = 0; i < images.length; i++) {
      var it = images[i];
      if (!it.ready || !it.rgb) continue;
      var w = visibleRatio(it.img);
      if (w <= 0) continue;
      tr += it.rgb.r * w; tg += it.rgb.g * w; tb += it.rgb.b * w; tw += w;
    }
    var strength = Math.min(tw, 1);
    if (tw > 0) { tr /= tw; tg /= tw; tb /= tw; }
    var mix = (isDark ? MIX_DARK : MIX_LIGHT) * PAGE_SCALE;
    return {
      r: Math.round(base.r + (tr - base.r) * mix * strength),
      g: Math.round(base.g + (tg - base.g) * mix * strength),
      b: Math.round(base.b + (tb - base.b) * mix * strength)
    };
  }

  function apply(c) {
    // 基色来自 CSS 实际计算值，写入即最终色——不再出现模式错位残影
    document.body.style.backgroundColor =
      'rgb(' + Math.round(c.r) + ',' + Math.round(c.g) + ',' + Math.round(c.b) + ')';
  }

  // —— rAF 循环：cur 平滑逼近 target，收敛后停止 ——
  function tick() {
    pending = false;
    var t = computeTarget();
    var dist = Math.abs(cur.r - t.r) + Math.abs(cur.g - t.g) + Math.abs(cur.b - t.b);
    if (dist < 3) {
      cur.r = t.r; cur.g = t.g; cur.b = t.b;
      apply(cur);
      return;
    }
    cur.r += (t.r - cur.r) * LERP;
    cur.g += (t.g - cur.g) * LERP;
    cur.b += (t.b - cur.b) * LERP;
    apply(cur);
    pending = true;
    requestAnimationFrame(tick);
  }

  function schedule() {
    if (!pending) {
      pending = true;
      requestAnimationFrame(tick);
    }
  }

  function init() {
    if (!PAGE_SCALE) return; // 列表页零染色，body 背景永远是 CSS 本色
    var imgs = document.querySelectorAll('.post-content img, .post-card img');
    if (!imgs.length) return; // 无图文内容的页面不启用

    Array.prototype.forEach.call(imgs, function (img) {
      var item = { img: img, rgb: null, ready: false };
      function onReady() {
        item.rgb = extractMain(img);
        item.ready = true;
        schedule();
      }
      if (img.complete && img.naturalWidth) {
        onReady();
      } else {
        img.addEventListener('load', onReady, { once: true });
      }
      images.push(item);
    });

    // 基色以 CSS 实际值为准（DOMContentLoaded 时样式已生效）
    base = readBase();
    isDark = (base.r + base.g + base.b) / 3 < 128;
    cur = { r: base.r, g: base.g, b: base.b };

    // 明暗模式切换：重读 CSS 基色
    if (window.matchMedia) {
      var mq = window.matchMedia('(prefers-color-scheme: dark)');
      var onChange = function (e) {
        isDark = e.matches;
        base = readBase();
        schedule();
      };
      if (mq.addEventListener) mq.addEventListener('change', onChange);
      else if (mq.addListener) mq.addListener(onChange);
    }

    // 滚动 / 窗口缩放时更新
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });

    // 初始算一次（首屏图片）
    schedule();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
