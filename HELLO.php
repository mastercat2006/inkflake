<?php
/**
* HELLO首页页面
*
* @package custom 
*/
; ?> 

<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<!-- 1. 引入通用卡片组件（路径根据你实际的组件存放位置调整） -->
<?php $this->need('components/post-card.php'); ?>

<!-- 2. 调用通用组件，只渲染4个卡片（显示分类） -->
<?php
// pageSize=4 控制只显示4个卡片
$this->widget('Widget_Contents_Post_Recent', 'pageSize=4')->to($posts);
// 第二个参数true：首页显示分类（和你原有逻辑一致）
renderPostCards($posts, true);
?>

<!-- 保留你原有首页的content部分（不改动） -->
<div role="main">
    <div class="post" itemscope itemtype="http://schema.org/BlogPosting">
        <div class="" itemprop="articleBody">
           <?php $this->content(); ?>
        </div>
    </div>
</div><!-- end #main-->

<?php $this->need('footer.php'); ?>
