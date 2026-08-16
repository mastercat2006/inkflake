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
    if (a.origin !== location.origin) return false;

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
    scripts.forEach(function (s) { list.push(s); });

    // 串行重执行：src 脚本等加载执行完成后再跑下一个（内联脚本保持原顺序），
    // 避免「文章内 <script src> 加载中，内联 JS 已执行」的竞态（如 echarts 首次加载失败）
    (function runNext(i) {
      if (i >= list.length) return;
      var oldScript = list[i];
      var newScript = document.createElement('script');
      if (oldScript.src) {
        newScript.src = oldScript.src;
        newScript.async = false;
        var done = false;
        function next() { if (!done) { done = true; runNext(i + 1); } }
        newScript.onload = next;
        newScript.onerror = next; // 加载失败也继续，避免卡死后续脚本
        oldScript.parentNode.replaceChild(newScript, oldScript);
      } else {
        newScript.textContent = oldScript.textContent;
        oldScript.parentNode.replaceChild(newScript, oldScript);
        runNext(i + 1);
      }
    })(0);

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
    el.classList.add('navigating');
    el.classList.remove('page-entered');
    void el.offsetWidth;
    el.classList.add('page-entered');
  }

  // —— 实际导航 ——
  var isNavigating = false;

  function navigate(url) {
    if (isNavigating) return;
    isNavigating = true;

    fetch(url)
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.text();
      })
      .then(function (html) {
        var data = extractFromHTML(html);
        if (data.contentHTML === null) {
          window.location.href = url;
          return;
        }

        var contentEl = document.getElementById('content');
        var oldHeight = contentEl.offsetHeight;

        // 直接替换内容
        contentEl.innerHTML = data.contentHTML;
        contentEl.style.minHeight = oldHeight + 'px';
        document.title = data.title || document.title;
        updateActiveNav(url);
        window.scrollTo({ top: 0 });
        reExecuteScripts();
        closeAllDropdowns();

        // 触发块级入场（#content 的直接子元素先上浮）
        triggerEntrance(contentEl);

        // 等块级入场动画跑完后再显露卡片/条目，
        // 让它们用自己的滚动入场动画逐个淡入
        setTimeout(function () {
          contentEl.querySelectorAll('.post-card-col, .archive-entry').forEach(function (el) {
            el.classList.add('revealed');
          });
          // 块级入场高度锁定可以释放了
          contentEl.style.minHeight = '';
        }, 650);

        // 同时启动滚动观察，给新插入的未 .revealed 卡片绑定 observer
        //（滚动才进入视口的条目不受 setTimeout 影响）
        initScrollReveal();

        isNavigating = false;
      })
      .catch(function () {
        window.location.href = url;
      });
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
