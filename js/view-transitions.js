/**
 * View Transitions 页面切换
 * 内容块逐个上浮入场，避免 VT 覆盖层与页面元素层叠冲突
 */
(function () {
  'use strict';

  // 防重复执行：VT 切换会重新执行 #content 内的 script（本文件也在其中），
  // 重复执行会导致多套点击监听、多次导航
  if (window.__inkVTLoaded) return;
  window.__inkVTLoaded = true;

  var hasVT = 'startViewTransition' in document;

  // —— 前进/后退方向追踪 ——
  var _vtSeq = (history.state && history.state.vt) || 0;

  function setVtDirection(dir) {
    document.documentElement.dataset.vtDirection = dir;
  }

  // —— 判断链接是否需要拦截 ——
  function shouldIntercept(link) {
    if (link.target === '_blank') return false;
    if (link.hasAttribute('download')) return false;
    var href = link.getAttribute('href') || '';
    if (href === '#' || href.startsWith('javascript:') || href.startsWith('mailto:')) return false;
    if (href.startsWith('#')) return false;
    if (!link.href || link.href === location.href) return false;

    // 同页锚点链接（目录、脚注等）不拦截
    // 先标准化路径再比较，规避尾斜杠不一致
    var linkPath = (link.pathname || '').replace(/\/+$/, '') || '/';
    var currPath = (location.pathname || '').replace(/\/+$/, '') || '/';
    if (link.hash && linkPath === currPath) return false;

    var a = document.createElement('a');
    a.href = href;
    // origin 判断兼容 localhost/127.0.0.1：
    // 首页链接可能是 localhost，页面用 127.0.0.1 打开的（或反过来），
    // 两者本质同机同端口，必须拦截，否则首次点击被浏览器吞掉
    var sameOrigin = a.origin === location.origin;
    if (!sameOrigin && a.port === location.port) {
      var aHost = a.hostname.replace(/^www\./, '');
      var curHost = location.hostname.replace(/^www\./, '');
      var loopback = ['localhost', '127.0.0.1', '::1'];
      if (loopback.indexOf(aHost) !== -1 && loopback.indexOf(curHost) !== -1) {
        sameOrigin = true;
      }
    }
    if (!sameOrigin) return false;

    var path = a.pathname.toLowerCase();
    if (/\.(xml|json|rss|atom|zip|pdf|docx?|xlsx?|pptx?|png|jpg|jpeg|gif|webp|svg|ico)$/.test(path)) return false;

    return true;
  }

  // —— 从 fetch 来的 HTML 里提取新内容+标题 ——
  function extractFromHTML(html) {
    var parser = new DOMParser();
    var doc = parser.parseFromString(html, 'text/html');
    var contentEl = doc.getElementById('content');
    return {
      contentHTML: contentEl ? contentEl.innerHTML : null,
      title: doc.title || ''
    };
  }

  // —— 标准化路径 ——
  function normPath(p) {
    p = p.replace(/\/+$/, '');
    if (p === '/index.php' || p === '') p = '/';
    return p;
  }

  // —— 更新导航栏高亮 ——
  function updateActiveNav(url) {
    var currentPath = normPath(decodeURIComponent(new URL(url, location.origin).pathname));

    document.querySelectorAll('#nav .a').forEach(function (a) {
      a.classList.remove('current');
      var href = a.getAttribute('href');
      if (!href) return;
      var linkPath = normPath(decodeURIComponent(new URL(href, location.origin).pathname));
      // 精确匹配优先；如果精确不匹配且不是首页，尝试包含关系
      if (currentPath === linkPath) {
        a.classList.add('current');
      } else if (linkPath !== '/' && currentPath !== '/' && currentPath.indexOf(linkPath) !== -1) {
        a.classList.add('current');
      }
    });
  }

  // —— 重执行内容区的 <script> 和 <style> ——
  function reExecuteScripts() {
    var content = document.getElementById('content');
    if (!content) return;

    var scripts = content.querySelectorAll('script');
    var list = [];
    scripts.forEach(function (s) {
      // 已全局初始化的 src 脚本（有 __inkXxxLoaded 保护标记）不必重新加载文件——
      // 重新执行会走一遍保护逻辑，但网络/解析成本能省则省
      var src = s.getAttribute('src') || '';
      var isModule = s.getAttribute('type') === 'module';
      var hasGuard = /(main|ux|view-transitions|instantpage)\.js/.test(src)
        || (src && (window.__inkMainLoaded !== undefined || window.__inkUxLoaded !== undefined));
      if (src && hasGuard) return; // 跳过：全局脚本由首帧已执行，VT 后不需要重复 fetch
      if (isModule && /instantpage/.test(src)) return; // module 预取脚本不需要重执行
      list.push(s);
    });

    // 串行重执行：内联脚本保持原顺序；外部 src 并行加载（不再串行排队）
    // 串行是为了防止「echarts 加载中内联已执行」竞态，但代价是几十个脚本排队
    // 折中：外链脚本并行（各自独立），内联脚本串行按原序（页面逻辑依赖顺序）
    var inlineList = [];
    var srcList = [];
    list.forEach(function (s) {
      if (s.getAttribute('src')) srcList.push(s);
      else inlineList.push(s);
    });

    // 内联脚本串行执行（保持页面逻辑顺序）
    (function runInline(i) {
      if (i >= inlineList.length) return;
      var oldScript = inlineList[i];
      var newScript = document.createElement('script');
      newScript.textContent = oldScript.textContent;
      oldScript.parentNode.replaceChild(newScript, oldScript);
      runInline(i + 1);
    })(0);

    // 外部 src 脚本并行加载（互不阻塞，全部 loading 后不再等待）
    srcList.forEach(function (oldScript) {
      var newScript = document.createElement('script');
      newScript.src = oldScript.src;
      newScript.async = true; // 并行，不等彼此
      oldScript.parentNode.replaceChild(newScript, oldScript);
    });

    var styles = content.querySelectorAll('style');
    var styleList = [];
    styles.forEach(function (s) { styleList.push(s); });
    styleList.forEach(function (oldStyle) {
      var newStyle = document.createElement('style');
      newStyle.textContent = oldStyle.textContent;
      oldStyle.parentNode.replaceChild(newStyle, oldStyle);
    });
  }

  // —— 关闭所有下拉菜单 ——
  function closeAllDropdowns() {
    var allDD = document.querySelectorAll('.dropdown-content');
    allDD.forEach(function (d) { d.style.display = 'none'; });
  }

  // —— 滚动入场：文章卡片/归档条目进入视口触发 ——
  function initScrollReveal() {
    if (!('IntersectionObserver' in window)) return;
    var items = document.querySelectorAll('.post-card-col, .archive-entry:not(.revealed)');
    if (items.length === 0) return;
    var observer = new IntersectionObserver(function(entries) {
      entries.forEach(function(entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    items.forEach(function(el) { observer.observe(el); });
  }

  // —— 块级入场动画（逐个上浮） ——
  function triggerEntrance(el) {
    // VT API 已经管了"淡出旧页 → 淡入新页"的视觉过渡。
    // 我们要做的只是触发内部的块级入场动画：先让 #content 进入"navigating 隐藏态"，
    // 强制 reflow，再加 page-entered 触发 transition。
    // 不主动重设 minHeight——VT API 处理期间元素已经被隐藏。
    el.classList.add('navigating');
    el.classList.remove('page-entered');
    // 强制 reflow，确保动画能从初始态开始
    void el.offsetWidth;
    el.classList.add('page-entered');
  }

  // —— 实际导航 ——
  var isNavigating = false;

  function navigate(url) {
    // 上轮导航未完成时：不吞点击，改用直接导航兜底
    // （避免 isNavigating 卡死导致后续点击无限被吞：点击无反应 / 要连点两下）
    if (isNavigating) {
      window.location.href = url;
      return;
    }
    isNavigating = true;

    // 兜底：无论 fetch/VT 结果如何，8 秒后必须释放锁，
    // 防止某次失败导致永久锁死（后续点击全被吞掉）
    var navTimer = setTimeout(function () {
      isNavigating = false;
    }, 8000);

    // 让 fetch 与 VT 淡出动画**并行**——点击瞬间就启动 fetch（不等 VT 回调）。
    // VT API 拍旧页快照后立刻开始 280ms 淡出，与 fetch 同时进行。
    // fetch 完成后立刻 innerHTML 替换触发 280ms 淡入。
    //
    // 关键：fetch promise 在 VT 回调之外，VT 回调只负责"返回 DOM 更新完成的信号"。
    // 通过一个外部 promise（fetchAndSwapPromise）来桥接。

    var fetchedHTML = null; // fetch 完成后存这里
    var fetchStarted = false;
    var fetchError = null;

    // 1. 启动 fetch（不等 VT）——缓存优先 + 6 秒超时钳制
    //    sw.js v4 已按 URL 缓存 HTML；这里先查缓存命中，命中即秒切，
    //    未命中才走网络（并顺手交给 sw 缓存）
    function startFetch() {
      if (fetchStarted) return;
      fetchStarted = true;

      function fetchFromNetwork() {
        var controller = new AbortController();
        var timer = setTimeout(function () { controller.abort(); }, 6000);
        return fetch(url, { signal: controller.signal })
          .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.text();
          })
          .then(function (html) {
            clearTimeout(timer);
            return html;
          })
          .catch(function (err) {
            clearTimeout(timer);
            throw err;
          });
      }

      // 有 SW 且能访问 Cache Storage → 先查缓存
      if ('caches' in window) {
        caches.match(url).then(function (cachedResp) {
          if (cachedResp) {
            return cachedResp.text().then(function (html) {
              fetchedHTML = html;
            });
          }
          return fetchFromNetwork().then(function (html) {
            fetchedHTML = html;
          }).catch(function (err) {
            fetchError = err;
          });
        }).catch(function () {
          // caches API 异常：直接网络
          fetchFromNetwork().then(function (html) {
            fetchedHTML = html;
          }).catch(function (err) {
            fetchError = err;
          });
        });
      } else {
        // 无 SW：直接网络
        fetchFromNetwork().then(function (html) {
          fetchedHTML = html;
        }).catch(function (err) {
          fetchError = err;
        });
      }
    }

    // 2. VT 回调：同步立即完成——让过渡动画**点击瞬间就开始播放**。
    //    startViewTransition 会等回调返回的 promise resolve 后才开始播放过渡；
    //    之前回调里 await fetch，导致动画被 fetch 阻塞：点击后页面静止“等待”。
    //    内容替换改由独立轮询负责（2b），动画播放与 fetch 真正并行。
    function vtCallback() {
      // 同步返回 undefined：浏览器立即拍新快照并开始播放过渡
      return;
    }

    // 2b. 独立轮询：fetch 完成 → doSwap（不依赖 VT 动画进度）
    function pollFetchThenSwap() {
      var pollTimer = setInterval(function () {
        if (fetchedHTML !== null) {
          clearInterval(pollTimer);
          doSwap(fetchedHTML);
        } else if (fetchError) {
          clearInterval(pollTimer);
          window.location.href = url;
        }
      }, 16);
    }

    // 3. 实际 DOM 替换 + 入场
    function doSwap(html) {
      var data = extractFromHTML(html);
      if (data.contentHTML === null) {
        window.location.href = url;
        return;
      }

      var contentEl = document.getElementById('content');
      var oldHeight = contentEl.offsetHeight;

      contentEl.innerHTML = data.contentHTML;
      contentEl.style.minHeight = oldHeight + 'px';
      document.title = data.title || document.title;
      updateActiveNav(url);
      window.scrollTo({ top: 0 });
      reExecuteScripts();
      closeAllDropdowns();

      triggerEntrance(contentEl);

      setTimeout(function () {
        contentEl.querySelectorAll('.post-card-col, .archive-entry').forEach(function (el) {
          el.classList.add('revealed');
        });
        contentEl.style.minHeight = '';
      }, 300);

      initScrollReveal();
    }

    if (hasVT) {
      // 点击瞬间：启动 fetch + 启动 VT 过渡（两者并行）
      // 过渡立即开播（回调同步返回），内容替换由 pollFetchThenSwap 完成
      startFetch();
      pollFetchThenSwap();
      var swapPromise = document.startViewTransition(vtCallback);
      swapPromise.finally(function () {
        clearTimeout(navTimer);
        isNavigating = false;
      }).catch(function () {
        clearTimeout(navTimer);
        isNavigating = false;
      });
    } else {
      // 不支持 VT：直接 fetch + 替换
      startFetch();
      var checkInterval = setInterval(function () {
        if (fetchedHTML !== null) {
          clearInterval(checkInterval);
          doSwap(fetchedHTML);
          clearTimeout(navTimer);
          isNavigating = false;
        } else if (fetchError) {
          clearInterval(checkInterval);
          window.location.href = url;
          clearTimeout(navTimer);
          isNavigating = false;
        }
      }, 16);
    }
  }

  // —— 悬停预取 ——
  var _prefetchTimer = null;
  document.addEventListener('mouseover', function (e) {
    var link = e.target.closest('a');
    if (!link || !shouldIntercept(link)) return;
    clearTimeout(_prefetchTimer);
    _prefetchTimer = setTimeout(function () {
      var existing = document.querySelector('link[rel="prefetch"][href="' + link.href.replace(/"/g, '') + '"]');
      if (!existing) {
        var prefetch = document.createElement('link');
        prefetch.rel = 'prefetch';
        prefetch.href = link.href;
        document.head.appendChild(prefetch);
      }
    }, 100);
  }, true);

  // —— 点击拦截 ——
  document.addEventListener('click', function (e) {
    var link = e.target.closest('a');
    if (!link || !shouldIntercept(link)) return;
    if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;

    closeAllDropdowns();
    e.preventDefault();
    var url = link.href;
    if (url !== location.href) {
      _vtSeq++;
      setVtDirection('forward');
      history.pushState({ vt: _vtSeq, url: url }, '', url);
    }
    navigate(url);
  });

  // —— 浏览器前进/后退 ——
  window.addEventListener('popstate', function (e) {
    var seq = (e.state && e.state.vt) || 0;
    if (seq < _vtSeq) {
      setVtDirection('back');
    } else {
      setVtDirection('forward');
    }
    _vtSeq = seq;
    navigate(location.href);
  });

})();
