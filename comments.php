<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; 
?>

<?php if ($this->allow('comment')): ?>
<script type="text/javascript">
var TypechoComment = {
    dom: function(id) { return document.getElementById(id); },
    create: function(tag, attr) {
        var el = document.createElement(tag);
        for (var key in attr) el.setAttribute(key, attr[key]);
        return el;
    },
    reply: function(cid, coid) {
        var comment = this.dom(cid),
            response = this.dom('<?php $this->respondId(); ?>'),
            input = this.dom('comment-parent'),
            form = this.dom('comment-form'),
            textarea = this.dom('textarea');

        if (null == input) {
            input = this.create('input', {
                'type': 'hidden', 'name': 'parent', 'id': 'comment-parent'
            });
            form.appendChild(input);
        }
        input.value = coid;

        if (!this.dom('comment-form-place-holder')) {
            var holder = this.create('div', {'id': 'comment-form-place-holder'});
            response.parentNode.insertBefore(holder, response);
        }

        comment.appendChild(response);
        
        // 回复动画：重新触发淡入下滑
        response.classList.remove('comment-form-replying');
        void response.offsetWidth;
        response.classList.add('comment-form-replying');
        
        // 获取被回复者名字，修改 placeholder
        var authorEl = comment.querySelector('.comment-author');
        var authorName = authorEl ? authorEl.textContent.trim() : '';
        textarea.placeholder = '请输入您回复「' + authorName + '」的内容';
        
        // 隐藏评论数量标题
        var title = response.querySelector('.section-title');
        if (title) title.style.display = 'none';
        
        // 显示取消回复按钮
        this.dom('cancel-comment-reply-link').style.display = 'inline';
        textarea.focus();
        return false;
    },
    cancelReply: function() {
        var response = this.dom('<?php $this->respondId(); ?>'),
            holder = this.dom('comment-form-place-holder'),
            input = this.dom('comment-parent');

        if (input) input.parentNode.removeChild(input);
        if (holder) {
            holder.parentNode.insertBefore(response, holder);
            holder.parentNode.removeChild(holder);
        }
        
        // 恢复 placeholder
        var textarea = this.dom('textarea');
        textarea.placeholder = '说点什么…';
        
        // 恢复评论数量标题
        var title = response.querySelector('.section-title');
        if (title) title.style.display = '';
        
        this.dom('cancel-comment-reply-link').style.display = 'none';
        return false;
    }
};
</script>
<?php endif; ?>

<?php
// 评论 @ 回复函数
if (!function_exists('get_comment_at')) {
    function get_comment_at($coid) {
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('author')->from('table.comments')->where('coid = ?', $coid));
        return $row ? '@'.$row['author'].' ' : '';
    }
}

// 评论渲染函数
function threadedComments($comments, $options) {
    $commentClass = 'comment-item';
    if ($comments->authorId) {
        $commentClass .= ($comments->authorId == $comments->ownerId) ? ' comment-by-author' : ' comment-by-user';
    }
    if ($comments->levels > 0) {
        $commentClass .= ' comment-child';
    } else {
        $commentClass .= ' comment-parent';
    }
?>
<li class="<?php echo $commentClass; ?>" id="<?php $comments->theId(); ?>">
    <div class="comment-card">
        <div class="comment-row">
            <div class="comment-avatar">
                <?php
                $mail = trim($comments->mail);
                $letter = $comments->author ? mb_substr(trim($comments->author), 0, 1, 'UTF-8') : '';
                if ($mail) {
                    if (preg_match('/^(\d+)@qq\.com$/i', $mail, $m)) {
                        // qlogo 接口只支持特定尺寸（40/100/140/640 等），96 会 400
                        $avatarUrl = 'https://q1.qlogo.cn/g?b=qq&nk=' . $m[1] . '&s=100';
                    } else {
                        $avatarUrl = 'https://cravatar.cn/avatar/' . md5(strtolower($mail)) . '?s=96&d=identicon';
                    }
                    echo '<img class="avatar" src="' . $avatarUrl . '" alt="' . htmlspecialchars($comments->author, ENT_QUOTES, 'UTF-8') . '" width="40" height="40" loading="lazy" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'flex\';">';
                    // 头像加载失败时显示首字母
                    echo '<span class="comment-avatar-letter" style="display:none">' . htmlspecialchars($letter) . '</span>';
                } else {
                    // 没填邮箱：直接显示首字母头像
                    echo '<span class="comment-avatar-letter">' . htmlspecialchars($letter) . '</span>';
                }
                ?>
            </div>
            <div class="comment-body">
                <span class="comment-author">
                    <?php if ($comments->url): ?>
                        <a href="<?php $comments->url(); ?>" target="_blank" rel="noopener"><?php $comments->author(); ?></a>
                    <?php else: ?>
                        <?php $comments->author(); ?>
                    <?php endif; ?>
                </span>
                <div class="comment-content">
                    <?php
                    $content = preg_replace('/<p>(.*)/', '<p>'.get_comment_at($comments->coid).'$1', $comments->content);
                    echo $content;
                    ?>
                    <?php if ('waiting' == $comments->status): ?>
                        <span class="comment-awaiting">（评论待审核）</span>
                    <?php endif; ?>
                </div>
                <div class="comment-footer">
                    <span class="comment-date"><?php $comments->date('Y-m-d'); ?></span>
                    <span class="comment-reply">
                        <button onclick="TypechoComment.reply('<?php $comments->theId(); ?>', <?php $comments->coid(); ?>); return false;">回复</button>
                    </span>
                </div>
            </div>
        </div>
    </div>
    <?php if ($comments->children): ?>
        <div class="comment-children">
            <?php $comments->threadedComments($options); ?>
        </div>
    <?php endif; ?>
</li>
<?php
}
?>

<div id="comments" class="comments-section">
    <?php $this->comments()->to($comments); ?>

    <!-- 评论表单 -->
    <?php if ($this->allow('comment')): ?>
    <div id="<?php $this->respondId(); ?>" class="comment-form-wrap">
        <h3 class="section-title"><?php $this->commentsNum('暂无评论', '1 条评论', '%d 条评论'); ?></h3>
        <form method="post" action="<?php $this->commentUrl() ?>" id="comment-form">
            <?php if ($this->user->hasLogin()): ?>
                <p class="login-notice">
                    登录身份：<a href="<?php $this->options->profileUrl(); ?>"><?php $this->user->screenName(); ?></a>
                    <a href="<?php $this->options->logoutUrl(); ?>">退出 &raquo;</a>
                </p>
            <?php endif; ?>
            <div class="textarea-group" style="position:relative;">
                <textarea name="text" id="textarea" rows="4" required placeholder="说点什么…"><?php $this->remember('text'); ?></textarea>
                <button id="cancel-comment-reply-link" style="display:none" onclick="return TypechoComment.cancelReply();">取消</button>
            </div>
            <?php if (!$this->user->hasLogin()): ?>
            <div class="comment-extra">
            <div class="comment-inputs">
                <div class="input-group">
                    <input type="text" name="author" id="author" value="<?php $this->remember('author'); ?>" placeholder="输入您的称呼 *" required>
                </div>
                <div class="input-group">
                    <input type="email" name="mail" id="mail" value="<?php $this->remember('mail'); ?>" placeholder="输入您的邮箱 *" required>
                </div>
                <div class="input-group">
                    <input type="url" name="url" id="url" value="<?php $this->remember('url'); ?>" placeholder="输入您的网站">
                </div>
            </div>
            <div class="submit-group">
                <button type="submit" class="comment-submit">提交评论</button>
            </div>
            </div>
            <?php else: ?>
            <div class="comment-extra">
            <div class="submit-group">
                <button type="submit" class="comment-submit">提交评论</button>
            </div>
            </div>
            <?php endif; ?>
        </form>
    </div>
    <?php else: ?>
        <div class="comment-closed">评论已关闭</div>
    <?php endif; ?>

    <!-- 评论列表 -->
    <?php if ($comments->have()): ?>
        <ol class="comment-list">
            <?php $comments->listComments(); ?>
        </ol>
        <div class="comment-pagination">
            <?php
            $npattern = '/\<li.*?class=\"next\"><a.*?\shref\=\"(.*?)\"[^>]*>/i';
            $ppattern = '/\<li.*?class=\"prev\"><a.*?\shref\=\"(.*?)\"[^>]*>/i';
            ob_start();
            $comments->pageNav();
            $con = ob_get_clean();
            preg_match_all($npattern, $con, $nextlink);
            preg_match_all($ppattern, $con, $prevlink);
            $nextlink = isset($nextlink[1][0]) ? $nextlink[1][0] : false;
            $prevlink = isset($prevlink[1][0]) ? $prevlink[1][0] : false;
            ?>
            <?php if ($prevlink): ?>
                <a href="<?php echo $prevlink; ?>" class="pagination-btn">&laquo; 上一页</a>
            <?php endif; ?>
            <?php if ($nextlink): ?>
                <a href="<?php echo $nextlink; ?>" class="pagination-btn">下一页 &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>