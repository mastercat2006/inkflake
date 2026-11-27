<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>
 
 
<style>

    /* 文章主体样式 - 适配全局变量 */
    .post {
  margin: 0 0;
        padding: 0.8rem;
        border-style: solid;
        border-width: 1px;
        border-color: var(--color-border); /* 替换原--geist-gray2，适配全局边框色 */
        box-shadow: var(--shadow); /* 继承全局阴影 */
        background-color: var(--translucent); /* 半透背景，贴合档案风格 */
        backdrop-filter: blur(7px);
        border-radius: 2px;
    }


/* 断点1：767px及以上 - 1200px以下（平板/小屏电脑） */
@media (min-width: 767px) and (max-width: 1199.98px) {
  .post {
    margin: 0 1rem; /* 左右1rem */
  }
}

/* 断点2：1200px及以上（大屏电脑） */
@media (min-width: 1200px) {
  .post {
    margin: 0 3rem; /* 左右3rem */
  }
}



    .post a:link {
        color: rgba(var(--color-primary-rgb), 0.9); /* 替换原--geist-important，适配暗金色 */
        font-style: italic !important;
        margin: 0 1px 0 -1px;
    }

    .post a:hover {
        color: rgba(var(--color-primary-rgb), 1); /* hover加深暗金 */
        text-decoration: underline;
        text-underline-offset: 2px;
    }

    /* 目录上下分隔线 - 替代hr，复古风格（缩小间距） */
    .catalog-divider {
        height: 1px;
        width: 80%;
        margin: 0rem auto; 
        background: linear-gradient(90deg, 
            transparent, 
            rgba(var(--color-primary-rgb), 1), 
            transparent);
        border: none;
        position: relative;
    }


    /* 目录样式优化 */
    .text {
        color: var(--color-text-primary) !important;
        font-size: 0.95em;
    }

    details summary {
        cursor: pointer;
        padding: 0.5rem 0;
        list-style: none; /* 隐藏默认三角 */
    }

    details summary::marker {
        display: none;
    }
details summary::before {
    content: "▶\FE0E";
    display: inline-block;
    width: 1em;
    text-align: center;
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    margin-right: 8px;
    font-size: 0.75em;
    color: rgba(var(--color-primary-rgb), 0.8);
}

details[open] summary::before {
    transform: rotate(90deg);
}


    /* 目录展开动画 */
    .catalog-content {
        max-height: 0;
        opacity: 0;
        overflow: hidden;
        transition: max-height 0.35s ease, opacity 0.3s ease;
    }
    details[open] .catalog-content {
        max-height: 2000px;
        opacity: 1;
    }

    /* 目录列表间距 */
    .catalog-list {
        list-style: none;
        padding: 0.2rem 0;
        margin: 0;
    }
    .catalog-item {
        margin: 0.15rem 0;
    }
    .catalog-link {
        display: block;
        padding: 0.15rem 0.4rem;
        color: var(--color-text-secondary);
        font-size: 0.9em;
        text-decoration: none;
        border-left: 2px solid transparent;
        transition: color 0.2s, border-color 0.2s;
    }
    .catalog-link:hover {
        color: var(--color-primary);
        border-left-color: var(--color-primary);
    }

    /* 锚点偏移，避免被导航栏挡住 */
    [id^="cat-"] {
        scroll-margin-top: 0;
    }

/* 前后文章链接颜色适配暗色模式 */
.post-near {
    list-style: none;
    padding: 0.4rem 0;
    color: var(--color-text-primary);
}
.post-near a {
    color: var(--color-primary);
    transition: color 0.2s;
}
.post-near a:hover {
    color: var(--color-primary);
}

</style>

<div class="col-mb-12 col-8" id="main" role="main">
    <article style=' font-size: 1em !important;' class="post" itemscope itemtype="http://schema.org/BlogPosting">
        <h1 class="post-title" itemprop="name headline">
            <?php $this->title() ?>
        </h1>

        <!-- 替换hr为自定义分隔线 -->
        <div class="catalog-divider"></div>

        <details class="text">
            <summary>展开目录 <span style="float: right;">on <?php $this->date('M j, Y'); ?>. <?php Postviews($this); ?></span></summary>
            <div class="catalog-content">
            <?php 
            // 生成目录：带层级缩进
            $_c = $this->content;
            preg_match_all('/<h([1-6])([^>]*)>([^<]+)<\/h\1>/i', $_c, $_c_matches, PREG_SET_ORDER);
            if (!empty($_c_matches)) {
                echo '<ul class="catalog-list">';
                $_prev_depth = '';
                foreach ($_c_matches as $_c_m) {
                    $_c_txt = trim(strip_tags($_c_m[3]));
                    $_c_depth = $_c_m[1];
                    if ($_c_txt !== '') {
                        // 用和标题ID一样的清洗逻辑
                        $_c_id = preg_replace('/[^a-zA-Z0-9\\x{4e00}-\\x{9fff}\\x{3040}-\\x{309f}\\x{30a0}-\\x{30ff}-]/u', '', $_c_txt);
                        $_c_id = preg_replace('/\\s+/u', '-', $_c_id);
                        // 层级管理
                        if ($_prev_depth !== '') {
                            if ($_c_depth == $_prev_depth) {
                                echo '</li>' . "\n";
                            } elseif ($_c_depth > $_prev_depth) {
                                echo '<ul>' . "\n";
                            } else {
                                $diff = $_prev_depth - $_c_depth;
                                for ($i = 0; $i < $diff; $i++) {
                                    echo '</li>' . "\n" . '</ul>' . "\n";
                                }
                                echo '</li>' . "\n";
                            }
                        }
                        echo '<li class="catalog-item"><a class="catalog-link" href="#cat-' . $_c_id . '">' . $_c_txt . '</a>';
                        $_prev_depth = $_c_depth;
                    }
                }
                // 关闭所有未关闭的标签
                for ($i = 0; $i < $_prev_depth; $i++) {
                    echo '</li>' . "\n" . '</ul>' . "\n";
                }
                echo '</ul>';
            }
            ?>
            </div>
        </details>

        <!-- 替换hr为自定义分隔线 -->
        <div class="catalog-divider"></div>

        <div class="post-content" itemprop="articleBody">
            <main>
                <?php
                // 先去掉标题已有的id，避免冲突
                $clean_content = preg_replace('/<h([1-6])\s+id\s*=\s*"[^"]*"\s*/i', '<h$1 ', $this->content);
                $clean_content = preg_replace('/<h([1-6])\s+id\s*=\s*[^\s>]+\s*/i', '<h$1 ', $clean_content);
                $content = preg_replace_callback(
                    '#<h([1-6])([^>]*)>([^<]+)</h\1>#i',
                    function($m) {
                        $_c_txt = trim(strip_tags($m[3]));
                        $_c_id = preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fff}\x{3040}-\x{309f}\x{30a0}-\x{30ff}-]/u', '', $_c_txt);
                        $_c_id = preg_replace('/\s+/u', '-', $_c_id);
                        return '<h' . $m[1] . $m[2] . ' id="cat-' . $_c_id . '">' . $m[3] . '</h' . $m[1] . '>';
                    },
                    $clean_content
                );
                // 文章正文性能改写（不动 DB 原文）：
                // 1) 正文图片一律 loading="lazy"——大游记 40MB+ 图片不再开局全量预载
                // 2) 正文重复外链脚本去重（317 的 echarts 被引两遍，1MB 下载两次）
                //    注意：外链脚本不能加 defer——317 内联地图脚本紧跟其后同步检查
                //    window.echarts 存在性，defer 会让检查先于加载执行 → 地图挂
                $content = preg_replace('#<img(?![^>]*loading=)#i', '<img loading="lazy"', $content);
                $_seen_src = array();
                $content = preg_replace_callback(
                    '#<script\s+src="([^"]+)"[^>]*>\s*</script>#i',
                    function ($m) use (&$_seen_src) {
                        $key = preg_replace('/\?v=[^\'"]*/', '', $m[1]);
                        if (in_array($key, $_seen_src, true)) { return ''; }
                        $_seen_src[] = $key;
                        return $m[0];
                    },
                    $content
                );
                echo $content;
                ?>
            </main>
        </div>
        <br>
        <p itemprop="keywords" class="tags"><?php _e('<b>标签: </b>'); ?><?php $this->tags(', ', true, 'none'); ?></p>
    </article>
    <br>
    <div class="block">
        <?php $this->need('comments.php'); ?>
    </div>
    <ul class="post-near">
        <li>上一篇: <?php $this->thePrev('%s', '没有了'); ?></li>
        <li>下一篇: <?php $this->theNext('%s', '没有了'); ?></li>
    </ul>
</div><!-- end #main-->



<script>
// 目录链接点击 → 手动滚动到标题，留出偏移
document.querySelector('.catalog-list') && document.querySelector('.catalog-list').addEventListener('click', function(e) {
    var link = e.target.closest('.catalog-link');
    if (!link) return;
    e.preventDefault();
    var id = link.getAttribute('href').slice(1);
    var target = document.getElementById(id);
    if (target) {
        var top = target.getBoundingClientRect().top + window.scrollY - 80;
        window.scrollTo({ top: top, behavior: 'smooth' });
    }
});

// 图片描述（浏览器端生成，不依赖 PHP 钩子）
document.querySelectorAll('.post-content img[title]').forEach(function(img) {
    if (img.closest('.image-caption')) return;
    var fig = document.createElement('figure');
    fig.className = 'image-caption';
    var cap = document.createElement('figcaption');
    cap.textContent = img.title;
    img.parentNode.insertBefore(fig, img);
    fig.appendChild(img);
    fig.appendChild(cap);
});
// 图片懒加载
document.querySelectorAll('.post-content img:not([loading])').forEach(function(img) {
    img.setAttribute('loading', 'lazy');
});
</script>

<?php $this->need('footer.php'); ?>