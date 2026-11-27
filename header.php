<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
// 只把真正的站点首页当作首页；/index.php/blog/ 是归档，不要再被当成首页
$ink_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$ink_path = trim(urldecode($ink_path), '/');
$ink_is_front = in_array($ink_path, ['', 'index.php', 'index.html', 'index.php/index.html'], true);
?>
<!DOCTYPE html>
<html lang="zh-CN">
	<head>
		<meta charset="<?php $this->options->charset(); ?>">
		<meta name="renderer" content="webkit">
		<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
		<!-- 浏览器界面（Safari 顶栏/标签条）颜色跟随主题：系统切深浅时顶栏即时同步，无需刷新。
		     缺这组 meta 时 Safari 拿首次加载的画布色画顶栏，切深色会留米白带（2026-09-13） -->
		<!-- 声明页面支持深浅双模式：这是 Safari 响应 prefers-color-scheme 自动更新
		     顶栏 theme-color 的必要条件（缺它则深→浅不重算，2026-09-13；与 09-04 控制面板同理） -->
		<meta name="color-scheme" content="light dark">
		<meta name="theme-color" media="(prefers-color-scheme: light)" content="#FDFDF3">
		<meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0D0C0A">
		<!-- 作者声明：公开笔名，不含真实姓名与联系方式 -->
		<meta name="author" content="猫大人">
		<meta name="copyright" content="猫大人">
		<link rel="author" href="https://fravilion.top/">
		<?php if ($this->is('post')): ?>
		<meta property="article:author" content="https://fravilion.top/">
		<meta property="article:published_time" content="<?php $this->date('c'); ?>">
		<?php endif; ?>

		<script type="application/ld+json">
		{
			"@context": "https://schema.org",
			"@graph": [
				{
					"@type": "WebSite",
					"@id": "https://fravilion.top/#website",
					"url": "https://fravilion.top/",
					"name": "楼船 INKFLAKE",
					"inLanguage": "zh-CN",
					"author": { "@id": "https://fravilion.top/#person" }
				},
				{
					"@type": "Person",
					"@id": "https://fravilion.top/#person",
					"name": "猫大人",
					"alternateName": ["INKFLAKE", "楼船"],
					"url": "https://fravilion.top/",
					"description": "个人博客与学习笔记"
				}
				<?php if ($ink_is_front): ?>,
				{
					"@type": "CollectionPage",
					"@id": "https://fravilion.top/#webpage",
					"url": "https://fravilion.top/",
					"name": "楼船 INKFLAKE",
					"isPartOf": { "@id": "https://fravilion.top/#website" },
					"about": { "@id": "https://fravilion.top/#person" },
					"author": { "@id": "https://fravilion.top/#person" },
					"inLanguage": "zh-CN"
				}
				<?php endif; ?>
			]
		}
		</script>

		<?php if ($this->is('post')): ?>
		<script type="application/ld+json">
		<?php
		ob_start(); $this->title(); $post_title = trim(ob_get_clean());
		ob_start(); $this->permalink(); $post_url = trim(ob_get_clean());
		ob_start(); $this->date('c'); $post_date = trim(ob_get_clean());
		echo json_encode([
			'@context' => 'https://schema.org',
			'@type' => 'BlogPosting',
			'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $post_url],
			'headline' => $post_title,
			'url' => $post_url,
			'datePublished' => $post_date,
			'dateModified' => $post_date,
			'author' => ['@id' => 'https://fravilion.top/#person'],
			'publisher' => ['@id' => 'https://fravilion.top/#person'],
			'inLanguage' => 'zh-CN'
		], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		?>
		</script>
		<?php endif; ?>

		<?php
		// 统一 SEO / Open Graph 元数据：只由主题输出一套，避免与 Typecho 自带标签重复
		ob_start(); $this->options->title(); $ink_site_title = trim(ob_get_clean());
		ob_start(); $this->options->siteUrl(); $ink_site_url = trim(ob_get_clean());

		$ink_default_desc = '猫大人的个人博客，记录摄影、数码折腾、Typecho 与学习笔记。';
		$ink_title = $ink_site_title;
		$ink_desc = $ink_default_desc;
		$ink_url = $ink_site_url;

		if (!$ink_is_front) {
			$archive_title = trim((string) $this->getArchiveTitle());
			$archive_desc = trim((string) $this->getDescription());
			$request_url = explode('?', (string) $this->request->getRequestUrl(), 2)[0];
			if ($archive_title !== '') $ink_title = $archive_title;
			if ($archive_desc !== '') $ink_desc = $archive_desc;
			if ($request_url !== '') $ink_url = $request_url;
		}

		$ink_desc = trim(preg_replace('/\s+/u', ' ', strip_tags($ink_desc)));
		if ($ink_desc === '') $ink_desc = $ink_default_desc;

		$ink_og_type = $this->is('post') ? 'article' : 'website';
		$ink_image = isset($this->fields->thumbnail) && $this->fields->thumbnail
			? $this->fields->thumbnail
			: $ink_site_url . 'usr/themes/inkflake/img/og-cover.png';
		?>
		<?php if ($ink_is_front): ?>
		<link rel="canonical" href="<?php echo htmlspecialchars($ink_site_url, ENT_QUOTES, 'UTF-8'); ?>">
		<?php elseif (!$this->is('single') && http_response_code() !== 404): ?>
		<link rel="canonical" href="<?php echo htmlspecialchars($ink_url, ENT_QUOTES, 'UTF-8'); ?>">
		<?php endif; ?>
		<meta name="description" content="<?php echo htmlspecialchars($ink_desc, ENT_QUOTES, 'UTF-8'); ?>">
		<meta property="og:type" content="<?php echo $ink_og_type; ?>">
		<meta property="og:url" content="<?php echo htmlspecialchars($ink_url, ENT_QUOTES, 'UTF-8'); ?>">
		<meta property="og:title" content="<?php echo htmlspecialchars($ink_title, ENT_QUOTES, 'UTF-8'); ?>">
		<meta property="og:description" content="<?php echo htmlspecialchars($ink_desc, ENT_QUOTES, 'UTF-8'); ?>">
		<meta property="og:site_name" content="<?php echo htmlspecialchars($ink_site_title, ENT_QUOTES, 'UTF-8'); ?>">
		<meta property="og:locale" content="zh_CN">
		<meta property="og:image" content="<?php echo htmlspecialchars($ink_image, ENT_QUOTES, 'UTF-8'); ?>">
		<meta property="og:image:alt" content="<?php echo htmlspecialchars($ink_title, ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="twitter:card" content="summary_large_image">
		<meta name="twitter:title" content="<?php echo htmlspecialchars($ink_title, ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="twitter:description" content="<?php echo htmlspecialchars($ink_desc, ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="twitter:image" content="<?php echo htmlspecialchars($ink_image, ENT_QUOTES, 'UTF-8'); ?>">
		<meta name="twitter:domain" content="<?php echo htmlspecialchars((string) $this->options->siteDomain, ENT_QUOTES, 'UTF-8'); ?>">

		<!-- 字体：Spectral 本地 woff2 + Noto Serif SC 本地 woff2（jsdelivr 下载 8081 本地） -->
		<!-- 本地 Noto Serif SC 字体（本地 woff2） -->
		<style>
		@font-face {
			font-family: 'Noto Serif SC';
			font-style: normal;
			font-weight: 400;
			font-display: swap;
			src: url('/usr/themes/inkflake/fonts/NotoSerifSC/NotoSerifSC-Regular.woff2') format('woff2');
		}
		@font-face {
			font-family: 'Noto Serif SC';
			font-style: normal;
			font-weight: 700;
			font-display: swap;
			src: url('/usr/themes/inkflake/fonts/NotoSerifSC/NotoSerifSC-Bold.woff2') format('woff2');
		}
		</style>

				<title><?php $this->archiveTitle([
        'category' => _t('分类 %s 下的文章'),
        'search'   => _t('包含关键字 %s 的文章'),
        'tag'      => _t('标签 %s 下的文章'),
        'author'   => _t('%s 发布的文章')
    ], '', ' - '); ?><?php $this->options->title(); ?></title>

		<!-- 绝对路径加载CSS，确保所有页面生效 -->
		<link rel="stylesheet" href="/usr/themes/<?php echo $this->options->theme; ?>/normalize.css">
								<link rel="stylesheet" href="/usr/themes/<?php echo $this->options->theme; ?>/style.css?v=20261124a">
		<link rel="shortcut icon" href="/usr/themes/<?php echo $this->options->theme; ?>/img/favicon.png" type="image/x-icon" />

		<script src="/usr/themes/<?php echo $this->options->theme; ?>/js/main.js?v=20260907e" defer></script>

		<!-- 确保header输出在最后，样式优先级正确 -->
		<!-- 首帧即标记 JS 在场：入场动画（ink-js 门槛）从第一帧就确定生效，不等 defer 脚本 -->
		<script>document.documentElement.className += ' ink-js';</script>
		<?php $this->header('description=&social='); ?>
	</head>
	<body class="themianshadow">
		<div id="deskmain">
			<div id="themain">
				<header id="header" on-swipe-up="onSwipeUp()" on-swipe-down="onSwipeDown()">
					<div id="height"></div>
					<div class="title ptitle" id="title">
						<h1>
							<a href="<?php $this->options->siteUrl(); ?>" class="hoverlink">
								<?php $this->options->title() ?>
							</a>
						</h1>
						<div id="titlenav" class="div flex">
							<p id="p"><?php $this->options->description() ?></p>
							<p id="nav">
								<!-- 首页导航 -->
								<a <?php if ($this->is('index')): ?> class="a current" <?php else: ?> class="a"
									<?php endif; ?> href="<?php $this->options->siteUrl(); ?>">
									<?php _e('首页'); ?>
								</a>

								<!-- 独立页面导航 -->
								<?php \Widget\Contents\Page\Rows::alloc()->to($pages); ?>
								<?php while ($pages->next()): ?>
								<?php if ($pages->slug === 'bronze') continue; // 青铜器图鉴：隐藏于导航，URL 直达 ?>
								<a <?php if ($this->is('page', $pages->slug)): ?> class="a current" <?php else: ?>
									class="a" <?php endif; ?> href="<?php $pages->permalink(); ?>"
									title="<?php $pages->title(); ?>">
									<?php $pages->title(); ?>
								</a>
								<?php endwhile; ?>

								<!-- 分类导航（套用成功的数据库查询逻辑，不改动其他） -->
								<?php 
                                                        // 成功的核心逻辑：纯数据库查询
                                                        $db = \Typecho\Db::get();
                                                        $parentCats = $db->fetchAll(
                                                            $db->select()->from('table.metas')
                                                            ->where('type = ?', 'category')
                                                            ->where('parent = ?', 0)
                                                            ->order('order', \Typecho\Db::SORT_ASC)
                                                        );
                                                        
                                                        foreach ($parentCats as $categorys):
                                                            // 查询子分类
                                                            $children = $db->fetchAll(
                                                                $db->select()->from('table.metas')
                                                                ->where('type = ?', 'category')
                                                                ->where('parent = ?', $categorys['mid'])
                                                                ->order('order', \Typecho\Db::SORT_ASC)
                                                            );
                                                            
                                                            // 保留你原有高亮逻辑
                                                            $isCurrentCat = $this->is('category', $categorys['slug']) || 
                                                                            (isset($this->category) && $this->category->parent == $categorys['mid']);
                                                            
                                                            // 生成兼容你的路由的链接
                                                            $permalink = $this->options->siteUrl . 'index.php/category/' . $categorys['slug'] . '/';
                                                        ?>
								<?php if (empty($children)) { ?>
								<span class="dropdown">
									<a <?php if ($isCurrentCat): ?> class="a current dropbtn" <?php else: ?>
										class="a dropbtn" <?php endif; ?> href="<?php echo $permalink; ?>">
										<?php echo $categorys['name']; ?>
									</a>
								</span>
								<?php } else { ?>
								<span class="dropdown">
									<a <?php if ($isCurrentCat): ?> class="a current dropbtn" <?php else: ?>
										class="a dropbtn" <?php endif; ?> href="<?php echo $permalink; ?>">
										<?php echo $categorys['name']; ?>
									</a>
									<span class="dropdown-content">
										<?php foreach ($children as $child) { ?>
										<?php $child_permalink = $this->options->siteUrl . 'index.php/category/' . $child['slug'] . '/'; ?>
										<a class="a" href="<?php echo $child_permalink ?>">
											<?php echo $child['name']; ?>
										</a>
										<?php } ?>
									</span>
								</span>
								<?php } ?>
								<?php endforeach; ?>

								<!-- 开往链接 -->
								<a class="a" href="https://www.travellings.cn/go.html" target="_blank" rel="noopener"
									title="开往-友链接力">开往</a>

								<!-- 归档导航 - 极简固定HTTPS链接方案（核心修改） -->
								<a <?php if (strpos($_SERVER['REQUEST_URI'], '/index.php/blog/') !== false): ?>
									class="a current" <?php else: ?> class="a" <?php endif; ?>
									href="https://fravilion.top/index.php/blog/">
									归档
								</a>
							</p>
						</div>
					</div>
				</header>

				<!-- View Transitions content container -->
				<div id="content">
