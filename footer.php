<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!-- 悬停预加载（instant.page：鼠标悬停链接时预取页面，体感提速） -->
<script type="module" src="/usr/themes/<?php echo $this->options->theme; ?>/js/instantpage.min.js"></script>
<!-- ServiceWorker 静态资源缓存（sw.js 需放在 Typecho 根目录） -->
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function() {
    navigator.serviceWorker.register('/sw.js').catch(function() {});
  });
}
</script>
<!-- 交互增强：图片灯箱 / 阅读进度条 / 回到顶部 -->
<script src="/usr/themes/<?php echo $this->options->theme; ?>/js/ux.js" defer></script>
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
			content.style.height = content.scrollHeight + 'px';
		} else {
			arrow.textContent = '+';
			content.style.height = '0px';
		}
	}
</script>


<!-- 替换原来的滚动监听脚本 -->
<script>
    // 改进善的滚动监听逻辑

window.addEventListener('DOMContentLoaded', function() {
    const header = document.getElementById('title');
    // 添加平滑过渡效果
    header.style.transition = 'top 0.2s ease-out';
    // 调整阈值为更适合触控板的3px（变量名修正：SCROLLThreshold）
    const scrollThreshold = 3;  // 修复：原变量名多了一个D，导致后续判断失效
    let lastScrollTop = 0;
    // 记录表头初始位置
    const headerInitialTop = '5px';
    const headerHiddenTop = '-200px';
    
    window.addEventListener('scroll', function () {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        // 滚动到顶部时强制显示
        if (scrollTop <= 10) {
            header.style.top = headerInitialTop;
            lastScrollTop = scrollTop;
            return;
        }
        
        // 计算滚动差值
        const scrollDiff = scrollTop - lastScrollTop;
        
        // 向下滚动且超过阈值 - 隐藏表头（变量名已统一）
        if (scrollDiff > 0 && scrollDiff > scrollThreshold) {
            header.style.top = headerHiddenTop;
            lastScrollTop = scrollTop;
        }
        // 向上滚动且超过阈值 - 显示表头（变量名已统一）
        else if (scrollDiff < 0 && Math.abs(scrollDiff) > scrollThreshold) {
            header.style.top = headerInitialTop;
            lastScrollTop = scrollTop;
        }
    });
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

<!-- View Transitions 页面切换（js/view-transitions.js） -->
<script src="/usr/themes/<?php echo $this->options->theme; ?>/js/view-transitions.js"></script>

<!-- ===== ECharts 图表渲染（按需加载：无图表页面不下载 1MB JS，支持 VT） ===== -->
<script>
(function(){
  var _rendered = false;
  var _loading = false;
  var _queue = [];

  // 动态加载 echarts.min.js，避免每页白下载 1MB
  function loadEcharts(callback) {
    if (window.echarts) { callback(); return; }
    if (_loading) { _queue.push(callback); return; }
    _loading = true;
    var s = document.createElement('script');
    s.src = '/usr/themes/<?php echo $this->options->theme; ?>/js/echarts.min.js';
    s.onload = function() {
      _loading = false;
      var q = _queue; _queue = [];
      q.forEach(function(fn) { try { fn(); } catch(e){} });
      callback();
    };
    s.onerror = function() { _loading = false; };
    document.head.appendChild(s);
  }

  function render(cId, dId) {
    var el = document.getElementById(cId);
    var dataEl = document.getElementById(dId);
    if (!el || !dataEl) return false;
    var data;
    try { data = JSON.parse(dataEl.getAttribute('data-json')); } catch(e) { return false; }

    var root = document.getElementById('hermes-api-chart') || el.parentElement;
    var style = getComputedStyle(root);
    var c = {
      bg:    style.getPropertyValue('--color-bg-tertiary').trim() || '#1E1E1E',
      split: style.getPropertyValue('--color-border').trim() || '#333',
      text:  style.getPropertyValue('--color-text-primary').trim() || '#E0E0E0',
      s2:    style.getPropertyValue('--color-text-secondary').trim() || '#CCC',
      s3:    style.getPropertyValue('--color-text-tertiary').trim() || '#999',
    };

    var chart = echarts.getInstanceByDom(el) || echarts.init(el);
    chart.setOption({
      backgroundColor: c.bg,
      tooltip: { trigger:'axis',axisPointer:{type:'shadow'},backgroundColor:c.bg,borderColor:c.split,textStyle:{color:c.text},
        formatter: function(p){
          var d = data.find(function(x){return x.l===p[0].axisValue;});
          if(!d)return'';
          return '<strong>'+d.l+'</strong><br/>请求: '+d.r+'次<br/>命中缓存: '+d.h.toFixed(2)+'M<br/>未命中缓存: '+d.m.toFixed(2)+'M<br/>总计Token: '+(d.h+d.m).toFixed(2)+'M<br/>金额: ¥'+d.c.toFixed(2);
        }
      },
      legend: {data:['命中缓存Token','未命中缓存Token','消费金额(元)'],left:'center',textStyle:{color:c.s2},top:-2},
      grid: {left:'3%',right:'4%',bottom:'3%',top:'22%',containLabel:true},
      xAxis: {type:'category',data:data.map(function(d){return d.l;}),axisLabel:{color:c.s3,rotate:45,fontSize:11},axisLine:{lineStyle:{color:c.split}},axisTick:{lineStyle:{color:c.split}},boundaryGap:'30%'},
      yAxis: [
        {type:'value',name:'Token 消耗量(M)',nameTextStyle:{color:c.s3},splitLine:{lineStyle:{color:c.split}},axisLabel:{color:c.s3},min:0,max:412},
        {type:'value',name:'金额(¥)',nameTextStyle:{color:c.s3},splitLine:{show:false},axisLabel:{color:c.s3},min:0,max:24}
      ],
      series: [
        {name:'命中缓存Token',type:'bar',stack:'token',barWidth:'22%',data:data.map(function(d){return d.h;}),itemStyle:{color:'#6E93B5',borderRadius:[2,2,0,0]}},
        {name:'未命中缓存Token',type:'bar',stack:'token',barWidth:'22%',data:data.map(function(d){return d.m;}),itemStyle:{color:'#7FA98F',borderRadius:[2,2,0,0]}},
        {name:'消费金额(元)',type:'bar',yAxisIndex:1,barWidth:'22%',data:data.map(function(d){return d.c;}),itemStyle:{color:'#C8903F',borderRadius:[2,2,0,0]}}
      ]
    });
  }

  function init() {
    var el = document.getElementById('chart-oc');
    // 没有图表的页面，继续轮询（等 VT 切到有图表的页面）
    if (!el) return false;

    if (_rendered && !el.querySelector('canvas')) _rendered = false;
    if (_rendered) return true;

    if (!document.getElementById('hermes-api-chart')) return false;

    // 有图表才动态加载 echarts
    loadEcharts(function() {
      render('chart-oc', 'data-oc');
      render('chart-hm', 'data-hm');
      _rendered = true;
    });
    return true;
  }

  document.addEventListener('DOMContentLoaded', function() { init(); });
  setInterval(function() { init(); }, 400);

})();
</script>

</div>
</body>
</html>