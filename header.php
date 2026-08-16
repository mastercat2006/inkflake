<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!DOCTYPE html>
<html>
	<head>
		<meta charset="<?php $this->options->charset(); ?>">
		<meta name="renderer" content="webkit">
		<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
		<meta name="generator" content="Typecho">
		<?php if ($this->is('post') || $this->is('page')): ?>
		<meta name="description" content="<?php $this->description(); ?>">
		<?php else: ?>
		<meta name="description" content="<?php $this->options->description(); ?>">
		<?php endif; ?>

		<!-- Open Graph（社交分享卡片） -->
		<meta property="og:site_name" content="<?php $this->options->title(); ?>">
		<?php if ($this->is('index')): ?>
		<meta property="og:title" content="<?php $this->options->title(); ?>">
		<?php else: ?>
		<meta property="og:title" content="<?php $this->archiveTitle([], '', ''); ?>">
		<?php endif; ?>
		<?php if ($this->is('post')): ?>
		<meta property="og:type" content="article">
		<meta property="og:url" content="<?php $this->permalink(); ?>">
		<meta property="og:description" content="<?php $this->description(); ?>">
		<?php else: ?>
		<meta property="og:type" content="website">
		<meta property="og:url" content="<?php $this->options->siteUrl(); ?>">
		<?php endif; ?>
		<?php if ($this->fields->thumbnail): ?>
		<meta property="og:image" content="<?php echo $this->fields->thumbnail; ?>">
		<?php else: ?>
		<meta property="og:image" content="<?php $this->options->siteUrl(); ?>usr/themes/inkflake/img/og-cover.png">
		<?php endif; ?>

		<!-- 字体：Spectral 本地化（中文走系统宋体 Songti SC/SimSun，零下载） -->

				<title><?php $this->archiveTitle([
        'category' => _t('分类 %s 下的文章'),
        'search'   => _t('包含关键字 %s 的文章'),
        'tag'      => _t('标签 %s 下的文章'),
        'author'   => _t('%s 发布的文章')
    ], '', ' - '); ?><?php $this->options->title(); ?></title>

		<!-- 绝对路径加载CSS，确保所有页面生效 -->
		<link rel="stylesheet" href="/usr/themes/<?php echo $this->options->theme; ?>/normalize.css">
				<link rel="stylesheet" href="/usr/themes/<?php echo $this->options->theme; ?>/style.css">
		<link rel="shortcut icon" href="/usr/themes/<?php echo $this->options->theme; ?>/img/favicon.png" type="image/x-icon" />

		<script src="/usr/themes/<?php echo $this->options->theme; ?>/js/main.js" defer></script>

		<!-- 确保header输出在最后，样式优先级正确 -->
		<?php $this->header(); ?>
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
                                                        $db = Typecho_Db::get();
                                                        $parentCats = $db->fetchAll(
                                                            $db->select()->from('table.metas')
                                                            ->where('type = ?', 'category')
                                                            ->where('parent = ?', 0)
                                                            ->order('order', Typecho_Db::SORT_ASC)
                                                        );
                                                        
                                                        foreach ($parentCats as $categorys):
                                                            // 查询子分类
                                                            $children = $db->fetchAll(
                                                                $db->select()->from('table.metas')
                                                                ->where('type = ?', 'category')
                                                                ->where('parent = ?', $categorys['mid'])
                                                                ->order('order', Typecho_Db::SORT_ASC)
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
				<div id="content" class="navigating">
