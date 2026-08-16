<?php
/**
 * 楼船/inkflake
 * @package 楼船/inkflake
 * @author TRUTTTY
 * @version 1.7.6
 * @link https://fravilion.top/
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<main>
<div class="archive-grid with-sidebar">
  <div class="archive-grid-main">
    <div class="block archive-all">
      <aside>
        <div>
          <div>
            <h2 class="archive-title">归档</h2>
            <?php $this->widget('Widget_Stat')->to($stat); ?>
          </div>
          <div>
            <p class="a-dsescription">共 <?php echo $stat->publishedPostsNum(); ?> 篇文章</p>
          </div>
        </div>
      </aside>

      <?php
      $year = null;
      while ($this->next()):
        $year_tmp = date('Y', $this->created);
        if ($year !== $year_tmp):
          if ($year !== null) echo '</div></div>';
          echo '<div class="archive-era">'
             . '<div class="archive-era-label">' . $year_tmp . '</div>'
             . '<div class="archive-era-body">';
          $year = $year_tmp;
        endif;
      ?>
        <div class="archive-entry">
          <span class="archive-entry-date"><?php $this->date('m-d'); ?></span>
          <a href="<?php $this->permalink() ?>" class="archive-entry-link"><?php $this->title() ?></a>
          <span class="archive-entry-cat"><?php $this->category(','); ?></span>
        </div>
      <?php endwhile; ?>
      <?php if ($year !== null): echo '</div></div>'; endif; ?>
    </div>
    <?php $this->pageNav('&laquo; 前一页', '后一页 &raquo;'); ?>
  </div>

  <?php $this->need('components/sidebar.php'); ?>
</div>
</main>

<?php $this->need('footer.php'); ?>
