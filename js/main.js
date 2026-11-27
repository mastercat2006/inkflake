/* 楼船 inkflake - 全局交互（原 header.php 内联脚本，提取为独立文件可缓存） */
(function() {
  'use strict';

  // JS 真正跑起来了才允许 CSS 隐藏入场元素（main.js 加载失败/被墙时页面照常可见，杜绝白屏）
  document.documentElement.classList.add('ink-js');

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

  // 入场动画全部由 style.css 纯 CSS animation 驱动（确定性逐块，无 JS 依赖）

})();
