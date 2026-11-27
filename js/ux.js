/* 楼船 inkflake - 轻量交互增强（原生JS，零依赖）
 * 1. 图片灯箱：FLIP 打开动画 + 滚轮锚点缩放 + 拖拽平移 + 双击放大 + 双指捏合（跟手）
 * 2. 阅读进度条：文章页顶部进度（细线）
 * 3. 回到顶部按钮
 */
(function() {
  'use strict';
  // 防重复执行：VT 切换会重新执行 #content 内的 script，
  // 若无此保护会创建多个灯箱实例，导致点 X 要多次才能关闭
  if (window.__inkUxLoaded) return;
  window.__inkUxLoaded = true;

  /* ---------- 1. 图片灯箱（跟手缩放/拖拽） ---------- */
  var lb = null, lbImg = null;
  var state = {
    scale: 1, tx: 0, ty: 0,
    dragging: false, startX: 0, startY: 0, startTx: 0, startTy: 0,
    pinchDist: 0, pinchScale: 1, pinchMidX: 0, pinchMidY: 0, pinchStartTx: 0, pinchStartTy: 0
  };

  function clamp(v, min, max) { return v < min ? min : (v > max ? max : v); }
  function dist(a, b) { return Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY); }

  function ensureLightbox() {
    if (lb) return lb;
    lb = document.createElement('div');
    lb.id = 'ink-lightbox';
    lb.innerHTML =
      '<div class="ink-lightbox-stage"><img class="ink-lightbox-img" alt=""></div>' +
      '<span class="ink-lightbox-close" aria-label="关闭">&times;</span>' +
      '<div class="ink-lightbox-brand">fravilion图片灯箱</div>';
    lb.style.display = 'none';
    document.body.appendChild(lb);
    lbImg = lb.querySelector('.ink-lightbox-img');

    // 关闭：点击背景 / X 按钮 / ESC
    // X 用 mousedown + click 双通道（mousedown 立即关闭，避免放大状态下
    // 点击穿透到下层图片导致灯箱被重新打开）
    lb.addEventListener('click', function(e) {
      if (e.target === lb) closeLightbox();
    });
    var closeBtn = lb.querySelector('.ink-lightbox-close');
    closeBtn.addEventListener('mousedown', function(e) {
      e.stopPropagation();
      e.preventDefault();
      closeLightbox();
    });
    closeBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      closeLightbox();
    });

    // 鼠标拖拽（mousedown 不 preventDefault，避免吞掉 click）
    lbImg.addEventListener('mousedown', function(e) {
      if (e.button !== 0) return;
      state.dragging = true;
      state.startX = e.clientX; state.startY = e.clientY;
      state.startTx = state.tx; state.startTy = state.ty;
      lbImg.style.cursor = 'grabbing';
    });
    document.addEventListener('mousemove', function(e) {
      if (!state.dragging) return;
      e.preventDefault();
      state.tx = state.startTx + (e.clientX - state.startX);
      state.ty = state.startTy + (e.clientY - state.startY);
      applyTransform(false);
    });
    document.addEventListener('mouseup', function() {
      if (!state.dragging) return;
      state.dragging = false;
      lbImg.style.cursor = '';
      snapBack();
    });

    // 触摸：单指拖拽 + 双指捏合
    lbImg.addEventListener('touchstart', function(e) {
      if (e.touches.length === 1) {
        var t = e.touches[0];
        state.dragging = true;
        state.startX = t.clientX; state.startY = t.clientY;
        state.startTx = state.tx; state.startTy = state.ty;
      } else if (e.touches.length === 2) {
        state.dragging = false;
        state.pinchDist = dist(e.touches[0], e.touches[1]);
        state.pinchScale = state.scale;
        state.pinchMidX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
        state.pinchMidY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
        state.pinchStartTx = state.tx; state.pinchStartTy = state.ty;
      }
    }, { passive: true });
    lbImg.addEventListener('touchmove', function(e) {
      if (e.touches.length === 1 && state.dragging) {
        var t = e.touches[0];
        state.tx = state.startTx + (t.clientX - state.startX);
        state.ty = state.startTy + (t.clientY - state.startY);
        applyTransform(false);
      } else if (e.touches.length === 2) {
        var d = dist(e.touches[0], e.touches[1]);
        if (state.pinchDist > 0) {
          var ns = clamp(state.pinchScale * (d / state.pinchDist), 1, 8);
          var rect = lb.getBoundingClientRect();
          var cx = state.pinchMidX - rect.left - rect.width / 2;
          var cy = state.pinchMidY - rect.top - rect.height / 2;
          state.tx = cx - (cx - state.pinchStartTx) * (ns / state.pinchScale);
          state.ty = cy - (cy - state.pinchStartTy) * (ns / state.pinchScale);
          state.scale = ns;
          applyTransform(false);
        }
      }
    }, { passive: true });
    lbImg.addEventListener('touchend', function() {
      state.dragging = false;
      snapBack();
    });

    // 滚轮缩放（以光标为锚点，跟手）
    lbImg.addEventListener('wheel', function(e) {
      e.preventDefault();
      var rect = lb.getBoundingClientRect();
      var cx = e.clientX - rect.left - rect.width / 2;
      var cy = e.clientY - rect.top - rect.height / 2;
      var factor = e.deltaY < 0 ? 1.15 : 1 / 1.15;
      var ns = clamp(state.scale * factor, 1, 8);
      if (ns === state.scale) return;
      state.tx = cx - (cx - state.tx) * (ns / state.scale);
      state.ty = cy - (cy - state.ty) * (ns / state.scale);
      state.scale = ns;
      applyTransform(true);
    }, { passive: false });

    // 双击：放大 2x / 还原
    lbImg.addEventListener('dblclick', function(e) {
      if (state.scale > 1.001) {
        state.scale = 1; state.tx = 0; state.ty = 0;
      } else {
        var rect = lb.getBoundingClientRect();
        var cx = e.clientX - rect.left - rect.width / 2;
        var cy = e.clientY - rect.top - rect.height / 2;
        state.scale = 2;
        state.tx = -cx;
        state.ty = -cy;
      }
      applyTransform(true);
    });

    return lb;
  }

  function applyTransform(animate) {
    lbImg.style.transition = animate ? 'transform 0.3s cubic-bezier(0.22, 1, 0.36, 1)' : 'none';
    lbImg.style.transform = 'translate(' + state.tx + 'px, ' + state.ty + 'px) scale(' + state.scale + ')';
  }

  // 松手后边界回弹
  function snapBack() {
    if (state.scale <= 1.001) {
      if (state.tx !== 0 || state.ty !== 0) { state.tx = 0; state.ty = 0; applyTransform(true); }
      return;
    }
    var rect = lbImg.getBoundingClientRect();
    var maxTx = Math.max((rect.width * state.scale - rect.width) / 2, 0);
    var maxTy = Math.max((rect.height * state.scale - rect.height) / 2, 0);
    var tx = clamp(state.tx, -maxTx, maxTx);
    var ty = clamp(state.ty, -maxTy, maxTy);
    if (tx !== state.tx || ty !== state.ty) { state.tx = tx; state.ty = ty; applyTransform(true); }
  }

  // FLIP 打开：从原图位置放大到全屏居中（scale=1 = 适配视口）
  function openLightbox(src, alt, thumb) {
    ensureLightbox();
    // 取消可能 pending 的关闭动画，恢复不透明
    clearTimeout(closeTimer);
    lb.dataset.closing = '';
    lb.style.transition = '';
    lb.style.opacity = '1';
    var vw = window.innerWidth, vh = window.innerHeight;
    var img = new Image();
    img.onload = function() {
      var iw = img.naturalWidth || vw, ih = img.naturalHeight || vh;
      // 适配视口的基础显示尺寸（scale=1 时正好铺满视口，不超屏）
      var fit = Math.min((vw - 48) / iw, (vh - 48) / ih, 1);
      lbImg.style.width = (iw * fit) + 'px';
      lbImg.style.height = 'auto';
      var r = thumb ? thumb.getBoundingClientRect() : null;
      if (r && r.width > 0 && r.height > 0) {
        var from = Math.min(r.width / (iw * fit), r.height / (ih * fit));
        state.scale = from;
        state.tx = (r.left + r.width / 2) - vw / 2;
        state.ty = (r.top + r.height / 2) - vh / 2;
      } else {
        state.scale = 0.9;
        state.tx = 0; state.ty = 0;
      }
      lbImg.src = src;
      lbImg.alt = alt || '';
      applyTransform(false);
      lb.style.display = 'flex';
      // 锁定页面滚动（拦截 wheel/touchmove/键盘，滚动条保持常驻 → 宽度不跳）
      lockPageScroll();
      requestAnimationFrame(function() {
        requestAnimationFrame(function() {
          state.scale = 1; state.tx = 0; state.ty = 0;
          applyTransform(true);
        });
      });
    };
    img.src = src;
  }

  function closeLightbox() {
    if (!lb) return;
    if (lb.dataset.closing) return; // 防重复关闭
    lb.dataset.closing = '1';
    // 淡出后再隐藏：关闭瞬间鼠标/触摸事件落在灯箱上，不会穿透到下层图片重开灯箱
    lb.style.transition = 'opacity 0.25s ease';
    lb.style.opacity = '0';
    closeTimer = setTimeout(function() {
      lb.style.display = 'none';
      lb.style.opacity = '';
      lb.style.transition = '';
      unlockPageScroll();
      lbImg.style.width = '';
      lbImg.style.height = '';
      state.scale = 1; state.tx = 0; state.ty = 0;
      lb.dataset.closing = '';
      // 防点击穿透：关闭后短暂抑制图片点击（兜底，双保险）
      suppressImgClickUntil = Date.now() + 300;
    }, 250);
  }

  // —— 锁定/解锁页面滚动（不隐藏滚动条 → 页面宽度不变，无顿挫）——
  function preventScroll(e) { e.preventDefault(); }
  function preventScrollKeys(e) {
    if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].indexOf(e.key) !== -1) e.preventDefault();
  }
  function lockPageScroll() {
    window.addEventListener('wheel', preventScroll, { passive: false });
    window.addEventListener('touchmove', preventScroll, { passive: false });
    window.addEventListener('keydown', preventScrollKeys);
  }
  function unlockPageScroll() {
    window.removeEventListener('wheel', preventScroll);
    window.removeEventListener('touchmove', preventScroll);
    window.removeEventListener('keydown', preventScrollKeys);
  }

  var suppressImgClickUntil = 0;
  var closeTimer = null;

  document.addEventListener('click', function(e) {
    if (Date.now() < suppressImgClickUntil) return;
    var img = e.target;
    if (!img || img.tagName !== 'IMG') return;
    if (img.closest('#ink-lightbox')) return;
    var inContent = img.closest('.post-content');
    if (!inContent) return;
    if (!img.src || !/\.(jpe?g|png|webp|gif)(\?|$)/i.test(img.src.split('#')[0])) return;
    e.preventDefault();
    openLightbox(img.currentSrc || img.src, img.alt, img);
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeLightbox();
  });

  /* ---------- 2. 图片加载失败优雅降级（避免浏览器破图图标） ---------- */
  document.addEventListener('error', function(e) {
    var img = e.target;
    if (!img || img.tagName !== 'IMG') return;
    if (!img.closest('.post-content')) return;
    if (img.closest('#ink-lightbox')) return;
    if (img.dataset.errHandled) return;
    img.dataset.errHandled = '1';
    // 隐藏破图，在图片位置插入占位块（保留 figure/figcaption 结构）
    var ph = document.createElement('span');
    ph.className = 'img-placeholder';
    ph.textContent = '图片加载失败';
    img.parentNode.insertBefore(ph, img);
    img.style.display = 'none';
  }, true);

  /* ---------- 3. 「文章合集」按钮兜底：空分类链接 → 归档页（全部文章）
     惰性修复：鼠标进入时检查，VT 切换后的新 DOM 也自动生效 ---------- */
  function fixArticleListLink(a) {
    if (a && a.textContent.indexOf('文章合集') !== -1 &&
        a.href.indexOf('/index.php/blog/') === -1) {
      a.href = '/index.php/blog/';
    }
  }
  // 初次加载时修复一遍
  document.querySelectorAll('a.content-button[href*="/category/"]').forEach(fixArticleListLink);

  /* ---------- 4. tooltip：body 级元素（fixed 定位，脱离模块层叠上下文，永不遮挡） ---------- */
  var tipEl = null;
  var hideTimer = null;
  var scrollHideTimer = null;
  function ensureTip() {
    if (tipEl) return tipEl;
    tipEl = document.createElement('div');
    tipEl.className = 'ink-tooltip';
    document.body.appendChild(tipEl);
    return tipEl;
  }
  function showTip(btn) {
    clearTimeout(hideTimer); // 取消挂起的隐藏：按钮间切换时 tooltip 不闪没
    clearTimeout(scrollHideTimer); // 取消挂起的滚动隐藏（VT 切换滚动后 hover 立即恢复）
    var tip = ensureTip();
    // 先设置文本，再量尺寸（否则 offsetWidth 是上一次内容的宽度，位置会偏）
    tip.textContent = btn.getAttribute('data-tooltip') || '';
    var r = btn.getBoundingClientRect();
    var tw = tip.offsetWidth, th = tip.offsetHeight;
    var x = r.left + r.width / 2 - tw / 2;
    // 底部空间不够时向上弹出
    var up = (r.bottom + th + 16 > window.innerHeight);
    var y = up ? r.top - th - 10 : r.bottom + 10;
    tip.classList.toggle('up', up);
    if (tip.classList.contains('show')) {
      // 按钮间切换：位置平滑滑动到新按钮 + 内容轻微淡入
      tip.classList.add('moving');
      tip.style.left = Math.max(8, Math.min(x, window.innerWidth - tw - 8)) + 'px';
      tip.style.top = y + 'px';
      tip.classList.remove('text-fade');
      void tip.offsetWidth;
      tip.classList.add('text-fade');
    } else {
      // 首次显示：正常淡入（无位置动画）
      tip.style.left = Math.max(8, Math.min(x, window.innerWidth - tw - 8)) + 'px';
      tip.style.top = y + 'px';
      void tip.offsetWidth; // 强制 reflow，确保从初始状态开始过渡
      tip.classList.add('show');
    }
  }
  function hideTip() {
    clearTimeout(hideTimer);
    // 延迟 150ms 再隐藏：鼠标快速在按钮间移动时不触发"消失→再出现"
    hideTimer = setTimeout(function() {
      if (tipEl) {
        tipEl.classList.remove('show', 'moving', 'text-fade');
      }
    }, 150);
  }
  // 事件委托绑定（VT 切换替换 DOM 后依然生效，无需重新绑定）
  document.addEventListener('mouseover', function(e) {
    // 惰性修复文章合集链接（VT 后新 DOM 也生效）
    var link = e.target && e.target.closest ? e.target.closest('a.content-button[href*="/category/"]') : null;
    if (link) fixArticleListLink(link);
    var btn = e.target && e.target.closest ? e.target.closest('.content-button') : null;
    if (btn) showTip(btn);
  });
  document.addEventListener('mouseout', function(e) {
    var from = e.target && e.target.closest ? e.target.closest('.content-button') : null;
    if (!from) return;
    var to = e.relatedTarget;
    if (to && to.closest && to.closest('.content-button')) return; // 移到另一个按钮，不隐藏
    hideTip();
  });
  // 键盘焦点（VT 后同样生效）
  document.addEventListener('focusin', function(e) {
    var btn = e.target && e.target.closest ? e.target.closest('.content-button') : null;
    if (btn) showTip(btn);
  });
  document.addEventListener('focusout', function(e) {
    var from = e.target && e.target.closest ? e.target.closest('.content-button') : null;
    if (!from) return;
    var to = e.relatedTarget;
    if (to && to.closest && to.closest('.content-button')) return;
    hideTip();
  });
  // 滚动/窗口变化时隐藏：加防抖，避免 VT 切换的 scrollTo 误伤刚显示的 tooltip
  window.addEventListener('scroll', function() {
    clearTimeout(scrollHideTimer);
    scrollHideTimer = setTimeout(function() {
      clearTimeout(hideTimer);
      if (tipEl) tipEl.classList.remove('show');
    }, 80);
  }, true);
  window.addEventListener('resize', function() {
    clearTimeout(hideTimer);
    clearTimeout(scrollHideTimer);
    if (tipEl) tipEl.classList.remove('show');
  });

  /* ---------- 2. 回到顶部 ---------- */
  var topBtn = document.createElement('button');
  topBtn.id = 'ink-back-top';
  topBtn.innerHTML = '↑';
  topBtn.setAttribute('aria-label', '回到顶部');
  document.body.appendChild(topBtn);
  topBtn.addEventListener('click', function() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
  function updateTop() {
    if (window.scrollY > 300) topBtn.classList.add('show');
    else topBtn.classList.remove('show');
  }
  updateTop();
  window.addEventListener('scroll', updateTop, { passive: true });

  /* ---------- 4. 图片细边框主色自适应 ----------
     每张 <img> 用自己的主色调（压暗+降饱和）生成专属边框色，
     通过 CSS 变量 --img-border-color 传给样式（style.css 里 border 已回退默认）。
     VT 切换后新图片由 MutationObserver 自动处理。 */
  function clamp01(v, lo, hi) { return v < lo ? lo : (v > hi ? hi : v); }

  function rgbToHsl(r, g, b) {
    r /= 255; g /= 255; b /= 255;
    var max = Math.max(r, g, b), min = Math.min(r, g, b);
    var h = 0, s = 0, l = (max + min) / 2;
    if (max !== min) {
      var d = max - min;
      s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
      if (max === r) h = ((g - b) / d + (g < b ? 6 : 0)) / 6;
      else if (max === g) h = ((b - r) / d + 2) / 6;
      else h = ((r - g) / d + 4) / 6;
    }
    return [h, s, l];
  }

  function hslToRgb(h, s, l) {
    var r, g, b;
    function hue2p(p, q, t) {
      if (t < 0) t += 1;
      if (t > 1) t -= 1;
      if (t < 1 / 6) return p + (q - p) * 6 * t;
      if (t < 1 / 2) return q;
      if (t < 2 / 3) return p + (q - p) * (2 / 3 - t) * 6;
      return p;
    }
    if (s === 0) { r = g = b = l; }
    else {
      var q = l < 0.5 ? l * (1 + s) : l + s - l * s;
      var p = 2 * l - q;
      r = hue2p(p, q, h + 1 / 3);
      g = hue2p(p, q, h);
      b = hue2p(p, q, h - 1 / 3);
    }
    return [Math.round(r * 255), Math.round(g * 255), Math.round(b * 255)];
  }

  function extractMainColor(img) {
    var w = img.naturalWidth, h = img.naturalHeight;
    if (!w || !h) return null;
    var canvas = document.createElement('canvas');
    var size = 24; // 采样尺寸足够，成本忽略
    canvas.width = size; canvas.height = size;
    var ctx = canvas.getContext('2d');
    var ratio = Math.max(w / size, h / size, 1);
    var dw = w / ratio, dh = h / ratio;
    ctx.drawImage(img, (size - dw) / 2, (size - dh) / 2, dw, dh);
    var data;
    try { data = ctx.getImageData(0, 0, size, size).data; }
    catch (e) { return null; } // 跨域 taint，跳过（保持默认边框）
    var r = 0, g = 0, b = 0, n = 0;
    for (var i = 0; i < data.length; i += 4) {
      var a = data[i + 3];
      if (a < 128) continue; // 透明像素不算
      var rr = data[i], gg = data[i + 1], bb = data[i + 2];
      var lum = 0.299 * rr + 0.587 * gg + 0.114 * bb;
      if (lum > 245 || lum < 15) continue; // 跳过纯白/纯黑背景
      r += rr; g += gg; b += bb; n++;
    }
    if (!n) return null;
    var hsl = rgbToHsl(r / n, g / n, b / n);
    // 默认边框：降饱和 45%，明度压到 12%-38%（细边框低饱和深色，与画面协调不抢眼）
    var rgb = hslToRgb(hsl[0], hsl[1] * 0.45, clamp01(hsl[2] * 0.62, 0.12, 0.38));
    // hover 边框：同色更深的版本（明度再压 20%，饱和略降）
    var rgbHover = hslToRgb(hsl[0], hsl[1] * 0.4, clamp01(hsl[2] * 0.45, 0.08, 0.30));
    return {
      normal: 'rgb(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ')',
      hover: 'rgb(' + rgbHover[0] + ',' + rgbHover[1] + ',' + rgbHover[2] + ')'
    };
  }

  function applyImgBorderColor(img) {
    if (img.dataset.inkBorderDone) return;
    // 只处理正文图片（头像 / 专辑封面 / 灯箱图不算）
    if (!img.closest('.post-content') || img.closest('[class*="avatar"], .album-cover, #ink-lightbox')) return;
    img.dataset.inkBorderDone = '1';
    function apply() {
      var colors = extractMainColor(img);
      if (colors) {
        img.style.setProperty('--img-border-color', colors.normal);
        img.style.setProperty('--img-border-hover', colors.hover);
      }
    }
    if (img.complete && img.naturalWidth) {
      apply();
    } else {
      img.addEventListener('load', apply, { once: true });
    }
  }

  function initImgBorderColors() {
    // 首屏图立即处理；其余等浏览器空闲分批处理，避免切换后大批 canvas 阻塞渲染
    var imgs = Array.prototype.slice.call(document.querySelectorAll('.post-content img'));
    var done = false;
    function processBatch() {
      var processed = 0;
      while (imgs.length && processed < 12) {
        applyImgBorderColor(imgs.shift());
        processed++;
      }
      if (imgs.length) {
        if ('requestIdleCallback' in window) {
          requestIdleCallback(processBatch, { timeout: 1500 });
        } else {
          setTimeout(processBatch, 30);
        }
      }
    }
    processBatch();
  }

  // VT 切换替换 #content 后，新图也要上色（observer 观察 body 子节点变化）
  var borderObserver = new MutationObserver(function(muts) {
    var newImgs = [];
    for (var i = 0; i < muts.length; i++) {
      var nodes = muts[i].addedNodes;
      if (!nodes || !nodes.length) continue;
      for (var j = 0; j < nodes.length; j++) {
        var n = nodes[j];
        if (!n.querySelectorAll) continue;
        var imgs = n.querySelectorAll && n.querySelectorAll('.post-content img');
        if (imgs && imgs.length) {
          for (var k = 0; k < imgs.length; k++) newImgs.push(imgs[k]);
        }
        if (n.matches && n.matches('.post-content img')) newImgs.push(n);
      }
    }
    if (newImgs.length) {
      // 分批处理，避免大量图阻塞
      var idx = 0;
      (function nextBatch() {
        var processed = 0;
        while (idx < newImgs.length && processed < 12) {
          applyImgBorderColor(newImgs[idx++]);
          processed++;
        }
        if (idx < newImgs.length) {
          if ('requestIdleCallback' in window) {
            requestIdleCallback(nextBatch, { timeout: 1500 });
          } else {
            setTimeout(nextBatch, 30);
          }
        }
      })();
    }
  });
  borderObserver.observe(document.body, { childList: true, subtree: true });
  initImgBorderColors();

})();
