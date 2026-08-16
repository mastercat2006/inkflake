<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!-- 通用侧边栏：搜索 + 阅读最多 + 随便看看（归档页 / 友链页共用） -->
<div class="archive-grid-side">

  <div class="border-module">
    <span class="sidebar-label">搜索</span>
    <form class="sidebar-search" action="<?php $this->options->siteUrl(); ?>" method="post" role="search">
      <input type="text" name="s" placeholder="搜索文章…" value="<?php echo htmlspecialchars($this->request->get('keywords', $this->request->s ?? '')); ?>">
      <button type="submit">搜索</button>
    </form>
  </div>

  <div class="border-module">
    <span class="sidebar-label">阅读最多</span>
    <?php $popular = getPopularPosts(10); if (!empty($popular)): ?>
    <div>
      <?php foreach ($popular as $p):
        $permalink = $this->options->siteUrl . 'index.php/archives/' . $p['cid'] . '/';
      ?>
      <div class="sidebar-row">
        <a href="<?php echo $permalink; ?>"><?php echo $p['title']; ?></a>
        <span><?php echo ($p['views'] ?? 0); ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="border-module">
    <span class="sidebar-label">随便看看</span>
    <?php $random = getRandomPosts(5); if (!empty($random)): ?>
    <div>
      <?php foreach ($random as $r):
        $permalink = $this->options->siteUrl . 'index.php/archives/' . $r['cid'] . '/';
      ?>
      <div class="sidebar-row">
        <a href="<?php echo $permalink; ?>"><?php echo $r['title']; ?></a>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

</div>
