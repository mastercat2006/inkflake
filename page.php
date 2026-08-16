<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<?php if ($this->slug === 'bronze'): ?>
<!-- 青铜器图鉴：全宽独立布局（导航隐藏，URL 直达）
     注意：不走 content()，直接输出原始 text，避免 autoP/Markdown 破坏 <style> -->
<div id="main" role="main" class="bronze-page-main">
    <?php echo $this->text; ?>
</div>
<?php else: ?>

<div class="col-mb-12 col-8"  role="main">
    <div class="post" itemscope itemtype="http://schema.org/BlogPosting">
        <div class="" itemprop="articleBody">
           <?php $this->content(); ?>
        </div>
    </div>
<div class="block">
    <?php $this->need('comments.php'); ?>
</div></div><!-- end #main-->

<?php endif; ?>

<?php $this->need('footer.php'); ?>
