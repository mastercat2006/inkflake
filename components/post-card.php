<?php
// 通用文章卡片组件
// 参数：$posts - Typecho文章对象；$showCategory = true - 是否显示分类（可选）；$singleCol = false - 是否单列（搜索结果页用）
function renderPostCards($posts, $showCategory = true, $singleCol = false) {
    if (!$posts->have()) {
        echo '<article class="post" style="width: 100%;"><h2 class="post-title">没有找到内容</h2></article>';
        return;
    }

    // 分类辅助函数（卡片内返回<span>避免嵌套<a>）
    function showFinalSubcategory($post) {
        $categories = $post->categories;
        if (!empty($categories)) {
            foreach ($categories as $category) {
                $children = \Typecho\Widget::widget('Widget_Metas_Category_List')->getAllChildren($category['mid']);
                if (empty($children)) {
                    return '<span class="post-card-category-link">' . $category['name'] . '</span>';
                }
            }
        }
        return '';
    }
?>
<div class="post-card-container<?php echo $singleCol ? ' single-col' : ''; ?>">
    <div class="post-card-row">
        <?php while ($posts->next()): ?>
            <?php $thumbnail = get_thumbnail_url(get_post_thumbnail($posts), 1200); ?>
            <?php $finalCategory = showFinalSubcategory($posts); ?>
            <div class="post-card-col">
                <a href="<?php $posts->permalink(); ?>" class="post-card-link">
                    <div class="post-card">
                        <?php if ($thumbnail) :?>
                            <img src="<?php echo $thumbnail;?>" alt="<?php $posts->title();?>" class="post-card-thumbnail" loading="lazy">
                        <?php endif;?>
                        <h2 class="post-card-title"><?php $posts->title();?></h2>
                        <p class="post-card-meta">
                            作者: <?php $posts->author();?> |
                            日期: <?php $posts->date('Y - m - d');?> 
                            <?php if ($showCategory && $finalCategory): ?>
                                | 分类: <?php echo $finalCategory;?>
                            <?php endif;?>
                        </p>
                        <p class="post-card-excerpt"><?php 
                            $_excerpt = trim(strip_tags($posts->content));
                            if (empty($_excerpt)) {
                                static $__db = null;
                                if ($__db === null) $__db = \Typecho\Db::get();
                                $__row = $__db->fetchRow($__db->select('text')
                                    ->from('table.contents')
                                    ->where('cid = ?', $posts->cid));
                                if ($__row && !empty($__row['text'])) {
                                    $_excerpt = trim(strip_tags($__row['text']));
                                }
                            }
                            $maxLen = 50;
                            $isTruncated = mb_strlen($_excerpt) > $maxLen;
                            echo $isTruncated ? mb_substr($_excerpt, 0, $maxLen) . ' . . .' : $_excerpt;
                        ?></p>
                    </div>
                </a>
            </div>
        <?php endwhile;?>
    </div>
</div>
<?php
}
?>
