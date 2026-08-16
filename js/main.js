/* 楼船 inkflake - 全局交互（原 header.php 内联脚本，提取为独立文件可缓存） */
(function() {
  'use strict';

  // 检测触屏设备
  var isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0;

  document.addEventListener('DOMContentLoaded', function() {
    var dropdowns = document.querySelectorAll('.dropdown');

    // 下拉菜单事件委托
    document.body.addEventListener('click', function(event) {
      var target = event.target;
      // 点击下拉按钮时切换显示状态
      if (target.closest('.dropbtn')) {
        var dropdownContent = target.closest('.dropdown').querySelector('.dropdown-content');
        dropdownContent.style.display = dropdownContent.style.display === 'block' ? 'none' : 'block';
        // 触屏设备：只切换菜单，不导航（stopPropagation阻止VT）
        // 桌面设备：让VT接管导航
        if (isTouchDevice) {
          event.stopPropagation();
          event.preventDefault();
        } else {
          event.preventDefault();
        }
      }
      // 点击其他区域关闭所有下拉菜单
      else if (!target.closest('.dropdown')) {
        dropdowns.forEach(function(dropdown) {
          var content = dropdown.querySelector('.dropdown-content');
          if (content && content.style.display === 'block') {
            content.style.display = 'none';
          }
        });
      }
    });
  });

  // 滚动/滑动时自动收起下拉菜单（手机端交互优化）
  var scrollCloseTimer = null;
  function closeAllDropdownsNow() {
    document.querySelectorAll('.dropdown-content').forEach(function(d) {
      d.style.display = 'none';
    });
  }
  // touchmove：手指滑动时立即收起，不等滚动结束
  document.addEventListener('touchmove', closeAllDropdownsNow, { passive: true });
  // scroll：桌面端滚动时收起，加 150ms 防抖
  window.addEventListener('scroll', function() {
    var openDD = document.querySelector('.dropdown-content[style*="block"]');
    if (openDD) {
      clearTimeout(scrollCloseTimer);
      scrollCloseTimer = setTimeout(closeAllDropdownsNow, 150);
    }
  }, { passive: true });

  // 优化横向滚动逻辑，增加兼容性
  window.addEventListener('load', function() {
    var container = document.querySelector('.scrollable-container');
    if (container) {
      container.addEventListener('wheel', function(event) {
        if (container.scrollWidth > container.clientWidth) {
          event.preventDefault();
          container.scrollLeft += event.deltaY;
        }
      });
    }
  });

  // 首页加载后触发块级入场动画
  document.addEventListener('DOMContentLoaded', function() {
    requestAnimationFrame(function() {
      var content = document.getElementById('content');
      if (content) content.classList.add('page-entered');
    });

    // 滚动入场：文章卡片/条目进入视口时逐个淡入上浮
    if ('IntersectionObserver' in window) {
      var revealItems = document.querySelectorAll('.post-card-col, .archive-entry');
      if (revealItems.length > 0) {
        var observer = new IntersectionObserver(function(entries) {
          entries.forEach(function(entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add('revealed');
              observer.unobserve(entry.target);
            }
          });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
        revealItems.forEach(function(el) { observer.observe(el); });
      }
    }
  });

})();
