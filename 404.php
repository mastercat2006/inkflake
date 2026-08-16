<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<!DOCTYPE html>
<html lang="zh-CN"> <!-- 改为中文更适配 -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <style>
       /* 404页面容器样式 - 适配灰度全局变量 */
       .col-mb-12.col-tb-8.col-tb-offset-2 {
            border: 1px solid var(--color-border); /* 替换原--geist-gray2 */
            padding: 2em;
            border-radius: 3px;
            box-shadow: var(--shadow); /* 继承全局阴影 */
            margin: 1px auto;
            max-width: 800px;
            margin: 50px auto;
            background-color: var(--backgroundgrid); /* 保留网格背景灰 */
            backdrop-filter: blur(7px); /* 增加毛玻璃，和全局风格统一 */
       }

       /* 404标题样式 */
       .error-page h2.post-title {
            color: var(--color-primary); /* 替换原--geist-important，用亮中灰 */
            font-size: 36px;
            text-align: center;
            border-bottom: 2px solid var(--color-border); /* 替换原--geist-gray2 */
            padding-bottom: 15px;
            margin-bottom: 20px;
       }

       /* 404文本样式 */
       .error-page p {
            color: var(--color-text-primary); /* 替换原--geist-black，用浅灰文本 */
            text-align: center;
            margin-top: 20px;
            line-height: 1.6; /* 增加行高，提升可读性 */
            font-size: 1em;
       }

       /* 搜索表单样式 */
       .error-page form {
            text-align: center;
            margin-top: 30px;
       }

       /* 搜索输入框样式 */
       .error-page input.text {
            width: 70%;
            padding: 10px;
            font-size: 16px;
            border: 1px solid var(--color-border); /* 替换原--geist-gray2 */
            border-radius: 5px;
            margin-bottom: 20px;
            background-color: var(--color-bg-tertiary); /* 深灰背景 */
            color: var(--color-text-primary); /* 浅灰文本 */
            transition: border-color 0.3s ease; /* 增加边框过渡 */
       }

       /* 输入框聚焦样式 */
       .error-page input.text:focus {
            outline: none;
            border-color: var(--color-primary); /* 聚焦时边框变极浅灰 */
            box-shadow: 0 0 8px rgba(var(--color-primary-rgb), 0.2); /* 轻微发光 */
       }

       /* 搜索按钮样式 */
       .error-page button.submit {
            background-color: var(--color-bg-tertiary); /* 替换原--geist-black，用深灰 */
            color: var(--color-text-primary); /* 替换原--geist-white，用浅灰文本 */
            padding: 10px 20px;
            font-size: 16px;
            border: 1px solid var(--color-border); /* 增加边框，更协调 */
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease; /* 全属性过渡 */
       }

       /* 按钮hover样式 */
       .error-page button.submit:hover {
            background-color: var(--color-primary); /* 替换原--geist-gray2，用极浅灰 */
            color: var(--color-bg-primary); /*  hover时文本变纯黑，对比更明显 */
            border-color: var(--color-primary);
       }

       /* 响应式适配 - 移动端优化 */
       @media (max-width:767px) {
            .error-page input.text {
                width: 90%; /* 移动端输入框更宽 */
            }
            .col-mb-12.col-tb-8.col-tb-offset-2 {
                padding: 1.5em;
                margin: 30px 10px;
            }
            .error-page h2.post-title {
                font-size: 28px;
            }
       }
    </style>
</head>

<body>
    <div class="col-mb-12 col-tb-8 col-tb-offset-2">
        <div class="error-page">
            <h2 class="post-title">404 - <?php _e('页面没找到'); ?></h2>
            <p><?php _e('你想查看的页面已被转移或删除了, 要不要搜索看看: '); ?></p>
            <form method="post" action="<?php $this->options->siteUrl(); ?>">
                <p><input type="text" name="s" class="text" autofocus /></p>
                <p>
                    <button type="submit" class="submit"><?php _e('搜索'); ?></button>
                </p>
            </form>
        </div>
    </div>
    <!-- end #content-->
    <?php $this->need('footer.php'); ?>
</body>

</html>