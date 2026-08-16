<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<div class="archive-grid<?php echo $this->is('search') ? ' with-sidebar' : ''; ?>">
  <div class="archive-grid-main">
    <div class="block">
      <aside>
        <div>
          <div>
            <h2 class="archive-title">
              <?php $this->archiveTitle([
                'category' => _t(' %s '),
                'search'   => _t('包含关键字 %s 的文章'),
                'tag'      => _t('标签 %s 下的文章'),
                'author'   => _t('%s 发布')
              ], '', ''); ?>
            </h2>
          </div>
          <?php if (!$this->is('tag')): ?>
            <?php $desc = $this->getDescription(); ?>
            <?php if ($desc): ?>
            <div>
              <p class="a-dsescription"><?php echo $desc; ?></p>
            </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </aside>
    </div>

    <?php $this->need('components/post-card.php'); ?>
    <?php renderPostCards($this, true, $this->is('search')); ?>
  </div>

  <?php if ($this->is('search')): ?>
    <?php $this->need('components/sidebar.php'); ?>
  <?php endif; ?>
</div>

<?php $this->pageNav('&laquo; 前一页', '后页 &raquo;'); ?>
<?php $this->need('footer.php'); ?>
