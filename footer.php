<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!-- ServiceWorker 静态资源缓存（sw.js 需放在 Typecho 根目录） -->
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function() {
    navigator.serviceWorker.register('/sw.js?v=9').catch(function() {});
  });
}
</script>
<!-- 交互增强：图片灯箱 / 阅读进度条 / 回到顶部 -->
<script src="/usr/themes/<?php echo $this->options->theme; ?>/js/ux.js" defer></script>
<!-- 滚动背景色调跟随（视口内图片主色平滑混入背景） -->
<script src="/usr/themes/<?php echo $this->options->theme; ?>/js/scroll-bg.js?v=20260907f" defer></script>
<br>

<footer style="font-size: 0.9em;" id="footer" role="contentinfo">
	

	<span>※ 全站采用 <a href="https://creativecommons.org/licenses/by-nc-sa/4.0/deed.zh-hans">CC
			BY-NC-SA 4.0 CN
		</a>进行许可</span> <br>
<span>
		©
		2022-<?php echo date('Y'); ?> <a id="a" href="<?php $this->options->siteUrl(); ?>">
			<?php $this->options->title(); ?></a> <span> 书写了 <?php  echo allOfCharacters(); ?>字</span>
		<?php _e('由 <a href="https://typecho.org">Typecho</a> 驱动'); ?> | <a href="https://fravilion.top/index.php/feed/">RSS 订阅
		</a>

	</span>
</footer><!-- end #footer -->




<!-- 展开折叠 -->
<script>
	function toggleContent(header) {
		const item = header.parentNode;
		const content = item.querySelector('.item-content');

		item.classList.toggle('expanded');
		const arrow = header.querySelector('.arrow');
		if (item.classList.contains('expanded')) {
			arrow.textContent = '−';
			// 先用 requestAnimationFrame 强制浏览器先画 0 状态，再设目标高度，让过渡生效
			requestAnimationFrame(() => {
				content.style.height = content.scrollHeight + 'px';
			});
		} else {
			arrow.textContent = '+';
			content.style.height = '0px';
		}
	}
</script>


<!-- 替换原来的滚动监听脚本 -->
<script>
window.addEventListener('DOMContentLoaded', function() {
    const header = document.getElementById('title');
    let lastScrollTop = 0;
    let accumulated = 0;
    let hidden = false;

    window.addEventListener('scroll', function() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

        // 顶部强制显示
        if (scrollTop <= 10) {
            if (hidden) { header.classList.remove('hide'); hidden = false; }
            accumulated = 0;
            lastScrollTop = scrollTop;
            return;
        }

        const diff = scrollTop - lastScrollTop;
        lastScrollTop = scrollTop;

        // 同方向累加，反方向重置
        if ((diff > 0 && accumulated >= 0) || (diff < 0 && accumulated <= 0)) {
            accumulated += diff;
        } else {
            accumulated = diff;
        }

        // 累计下滑超过60px才隐藏
        if (!hidden && accumulated > 60) {
            header.classList.add('hide');
            hidden = true;
            accumulated = 0;
        }
        // 累计上滑超过30px才显示（响应更快）
        else if (hidden && accumulated < -30) {
            header.classList.remove('hide');
            hidden = false;
            accumulated = 0;
        }
    }, { passive: true });
});
</script>

</div><!-- /#content -->

<!-- 复制弹窗（必须在 #content 外面，否则 translateZ 破坏 position:fixed） -->
<div id="popup">
	<h2>版权声明</h2>
	<p>除非特别注明，本站<b>所有文章</b>在<a href="https://creativecommons.org/licenses/by-nc-sa/4.0/deed.zh"> CC BY-NC-SA
			4.0
		</a>协议下授权</p>
	<p>您可以在<b>遵守本协议</b>的情况下自由使用本站内容，复制<b>默认</b>同意本协议。<br>点击确认关闭此窗口</p>
	<button id="confirmButton">确认</button>
</div>
<script>
// 版权弹窗 - 同意后不再弹出
document.addEventListener('copy', function() {
    if (localStorage.getItem('inkflake_copyright_ok')) return;
    var popup = document.getElementById('popup');
    popup.style.display = 'block';
    setTimeout(function() {
        popup.style.opacity = '1'
    }, 50)
});
document.getElementById('confirmButton').addEventListener('click', function() {
    var popup = document.getElementById('popup');
    popup.style.opacity = '0';
    setTimeout(function() {
        popup.style.display = 'none'
    }, 300);
    localStorage.setItem('inkflake_copyright_ok', 'true');
});
</script>



</div>
</div>
</body>
</html>