<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

// 主题配置
function themeConfig($form)
{
    $logoUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'logoUrl',
        null,
        null,
        _t('站点 LOGO 地址'),
        _t('在这里填入一个图片 URL 地址, 以在网站标题前加上一个 LOGO')
    );
    $form->addInput($logoUrl);

    $sidebarBlock = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'sidebarBlock',
        [
            'ShowRecentPosts'    => _t('显示最新文章'),
            'ShowRecentComments' => _t('显示最近回复'),
            'ShowCategory'       => _t('显示分类'),
            'ShowArchive'        => _t('显示归档'),
            'ShowOther'          => _t('显示其它杂项')
        ],
        ['ShowRecentPosts', 'ShowRecentComments', 'ShowCategory', 'ShowArchive', 'ShowOther'],
        _t('侧边栏显示')
    );
    $form->addInput($sidebarBlock->multiMode());
}

// 文章目录生成（强制初始化变量，避免未定义报错）
function createCatalog($content) {
    global $catalog;
    global $catalog_count;
    $catalog = []; // 强制初始化空数组
    $catalog_count = 0; // 强制初始化0
    
    $content = preg_replace_callback('/<h([1-6])(.*?)>(.*?)<\/h\1>/i', function ($matches) {
        global $catalog;
        global $catalog_count;
        $catalog_count++;
        $catalog[] = array(
            'text' => trim(strip_tags($matches[3])), 
            'depth' => $matches[1], 
            'count' => $catalog_count
        );
        return '<h'.$matches[1].$matches[2].'>'.$matches[3].'</h'.$matches[1].'>';
    }, $content);
    
    return $content;
}

// 输出目录
function getCatalog() {
    global $catalog;
    $index = '';
    if ($catalog) {
        $index = '<ul>' . "\n";
        $prev_depth = '';
        $to_depth = 0;
        foreach ($catalog as $catalog_item) {
            $catalog_depth = $catalog_item['depth'];
            if ($prev_depth) {
                if ($catalog_depth == $prev_depth) {
                    $index .= '</li>' . "\n";
                } elseif ($catalog_depth > $prev_depth) {
                    $to_depth++;
                    $index .= '<ul>' . "\n";
                } else {
                    $to_depth2 = ($to_depth > ($prev_depth - $catalog_depth)) ? ($prev_depth - $catalog_depth) : $to_depth;
                    if ($to_depth2) {
                        for ($i = 0; $i < $to_depth2; $i++) {
                            $index .= '</li>' . "\n" . '</ul>' . "\n";
                            $to_depth--;
                        }
                    }
                    $index .= '</li>';
                }
            }
            $index .= '<li><a href="#'. $catalog_item['text'] .'">' . $catalog_item['text'] . '</a>';
            $prev_depth = $catalog_depth;
        }
        for ($i = 0; $i <= $to_depth; $i++) {
            $index .= '</li>' . "\n" . '</ul>' . "\n";
        }
    }
    echo $index;
}

// Typecho 1.3.0 图片描述（最终修复版：只在文章页执行，跳过首页）
if (!function_exists('typecho_add_image_caption')) {
    function typecho_add_image_caption($content, $isSingle = false) {
        // 核心：只有文章详情页+包含img标签时才处理
        if (!$isSingle || empty($content) || strpos($content, '<img') === false) {
            return $content;
        }
        
        // 极简正则：只匹配标准img标签，避免误匹配首页内容
        $pattern = '/<img\s+src="([^"]+)"\s+alt="([^"]*)"\s*(title="([^"]*)")?\s*\/?>/i';
        $content = preg_replace_callback($pattern, function($matches) {
            $src = htmlspecialchars($matches[1]);
            $alt = htmlspecialchars($matches[2]);
            $title = $matches[4] ?? $alt; // PHP7.4+ 兼容写法
            return '<figure class="image-caption">'
                 . '<img src="' . $src . '" alt="' . $alt . '" title="' . htmlspecialchars($title) . '" loading="lazy">'
                 . '<figcaption>' . $title . '</figcaption>'
                 . '</figure>';
        }, $content);
        
        return $content;
    }
    
    // 文章内容懒加载：给没有图注的img也加上loading="lazy"
    function add_lazy_loading_to_content($content) {
        if (empty($content) || strpos($content, '<img') === false) {
            return $content;
        }
        // 只给还没加loading的img加
        return preg_replace('/<img(?![^>]*loading=)([^>]+)>/i', '<img$1 loading="lazy">', $content);
    }
}

// 阅读量统计
function Postviews($archive) {
    $db = \Typecho\Db::get();
    $cid = $archive->cid;
    $exist = $db->fetchRow($db->select('views')->from('table.contents')->where('cid = ?', $cid))['views'];
    if ($archive->is('single')) {
        $cookie = \Typecho\Cookie::get('contents_views');
        $cookie = $cookie ? explode(',', $cookie) : array();
        if (!in_array($cid, $cookie)) {
            $db->query($db->update('table.contents')
                ->rows(array('views' => (int)$exist+1))
                ->where('cid = ?', $cid));
            $exist = (int)$exist+1;
            array_push($cookie, $cid);
            $cookie = implode(',', $cookie);
            \Typecho\Cookie::set('contents_views', $cookie);
        }
    }
    echo $exist == 0 ? '暂无阅读' : $exist.' 次阅读';
}

// 获取阅读最多的文章（用于侧边栏）
function getPopularPosts($limit = 5) {
    $db = \Typecho\Db::get();
    // 先确保views列存在
    try {
        $rows = $db->fetchAll($db->select()->from('table.contents')
            ->where('type = ?', 'post')
            ->where('status = ?', 'publish')
            ->order('views', \Typecho\Db::SORT_DESC)
            ->limit($limit));
        return $rows;
    } catch (Exception $e) {
        return array();
    }
}

// 获取随机文章（用于侧边栏）
function getRandomPosts($limit = 3) {
    $db = \Typecho\Db::get();
    try {
        $rows = $db->fetchAll($db->select()->from('table.contents')
            ->where('type = ?', 'post')
            ->where('status = ?', 'publish')
            ->order('RAND()')
            ->limit($limit));
        return $rows;
    } catch (Exception $e) {
        return array();
    }
}

// 字数统计
function allOfCharacters() {
    $chars = 0;
    $db = \Typecho\Db::get();

    // 查询所有文章cid
    $selectAll = $db->select('cid')->from('table.contents');
    $allContents = $db->fetchAll($selectAll);

    // 排除带“不计入博客字数”标签的文章
    $excludeCids = [];
    $selectTags = $db->select('mid')->from('table.metas')->where('name = ?', '不计入博客字数');
    $tagRows = $db->fetchAll($selectTags);
    foreach ($tagRows as $tagRow) {
        $mid = $tagRow['mid'];
        $selectRelations = $db->select('cid')->from('table.relationships')->where('mid = ?', $mid);
        $relationRows = $db->fetchAll($selectRelations);
        foreach ($relationRows as $relationRow) {
            $excludeCids[] = $relationRow['cid'];
        }
    }

    // 过滤后统计
    $filteredCids = [];
    foreach ($allContents as $content) {
        if (!in_array($content['cid'], $excludeCids)) {
            $filteredCids[] = $content['cid'];
        }
    }

    if (!empty($filteredCids)) {
        $select = $db->select('text')->from('table.contents')->where('cid IN ?', $filteredCids);
        $rows = $db->fetchAll($select);
        foreach ($rows as $row) {
            $chars += mb_strlen(trim($row['text']), 'UTF-8');
        }
    }

    $unit = '';
    if ($chars >= 10000) {
        $chars /= 10000;
        $unit = 'w';
    } elseif ($chars >= 1000) {
        $chars /= 1000;
        $unit = 'k';
    }
    $out = sprintf('%.2lf %s', $chars, $unit);
    return $out;
}

// 评论@功能
function get_comment_at($coid)
{
    $db   = \Typecho\Db::get();
    $prow = $db->fetchRow($db->select('parent')->from('table.comments')->where('coid = ?', $coid));
    $parent = $prow['parent'];
    if (!empty($parent)) {
        $arow = $db->fetchRow($db->select('author')->from('table.comments')->where('coid = ? AND status = ?', $parent, 'approved'));
        if(!empty($arow['author'])){ 
            $author = $arow['author'];
            $href   = '<a href="#comment-' . $parent . '">@' . $author . '</a> ';
            return $href;
        } else { 
            return '';
        }
    } else {
        return '';
    }
}

// 文章缩略图（核心修复：解决DOMDocument传空报错）
function get_post_thumbnail($post) {
    // 修复1：先判断$post对象是否有效，避免空对象调用属性
    if (empty($post) || !is_object($post)) {
        return '/usr/uploads/2025/02/2895967436.webp';
    }

    // 1. 自定义字段优先（支持绝对URL或站内相对路径）
    $custom_thumbnail = $post->fields->thumbnail ?? ''; // PHP7.4+ 空值合并
    if (!empty($custom_thumbnail) &&
        (filter_var($custom_thumbnail, FILTER_VALIDATE_URL) || strpos($custom_thumbnail, '/usr/uploads/') === 0)) {
        return $custom_thumbnail;
    }

    // 2. 附件图片（增加空值判断）
    try {
        $attach = $post->attachments(1)->attachment;
        if ($attach && in_array($attach->type, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
            return $attach->url;
        }
    } catch (Exception $e) {
        // 附件获取失败时跳过，不报错
    }

    // 3. 内容中第一张图片（核心修复：空内容判断+错误抑制）
    $content = $post->content ?? '';
    if (!empty($content)) {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true); // 关闭HTML解析警告
        // 修复2：确保传入的内容非空，避免loadHTML传空
        $dom->loadHTML(mb_convert_encoding($content, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors(); // 清空错误缓存
        $images = $dom->getElementsByTagName('img');
        if ($images->length > 0) {
            $src = $images->item(0)->getAttribute('src');
            if (!empty($src)) {
                return $src;
            }
        }
    }

    // 4. 默认图（兜底，确保永远有返回值）
    return '/usr/uploads/2025/02/2895967436.webp'; 
}

// ====== 缩略图自动生成（PHP GD）======

/**
 * 生成缩略图URL（对本地图片resize并缓存）
 * @param string $imageUrl 原图URL
 * @param int $width 目标宽度（px）
 * @return string 缩略图URL，失败返回原图URL
 */
function get_thumbnail_url($imageUrl, $width = 900) {
    $options = Helper::options();
    $uploadUrl = rtrim($options->uploadUrl, '/');
    
    // 只处理本地上传的图片
    if (strpos($imageUrl, $uploadUrl) !== 0) {
        return $imageUrl;
    }
    
    $pathInfo = pathinfo($imageUrl);
    $ext = strtolower($pathInfo['extension'] ?? '');
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowedExts)) {
        return $imageUrl;
    }
    
    // 构造缩略图路径
    $thumbFilename = $pathInfo['filename'] . '_' . $width . 'w.' . $ext;
    $thumbUrl = $pathInfo['dirname'] . '/' . $thumbFilename;
    
    $rootDir = defined('__TYPECHO_ROOT_DIR__') ? rtrim(__TYPECHO_ROOT_DIR__, '/') : '';
    if (empty($rootDir)) {
        return $imageUrl;
    }
    $uploadDir = $rootDir . '/usr/uploads';
    $relativePath = preg_replace('#^https?://[^/]+/usr/uploads/?#', '', $imageUrl);
    $originalFile = $uploadDir . '/' . $relativePath;
    $thumbRelativePath = preg_replace('#^https?://[^/]+/usr/uploads/?#', '', $thumbUrl);
    $thumbFile = $uploadDir . '/' . $thumbRelativePath;
    
    // 缩略图已存在就直接用
    if (file_exists($thumbFile)) {
        return $thumbUrl;
    }
    
    // 尝试生成缩略图，失败就返回原图（永不问号）
    try {
        if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
            return $imageUrl;
        }
        
        // 获取原图尺寸
        list($origW, $origH) = @getimagesize($originalFile);
        if (!$origW || !$origH) {
            return $imageUrl;
        }
        
        // 如果原图比目标还小，直接返回原图
        if ($origW <= $width) {
            return $imageUrl;
        }
        
        $newW = $width;
        $newH = intval($origH * ($newW / $origW));
        
        // 预估内存：单张最大处理 2000px 宽，超大的原图先缩小
        if ($origW > 2000) {
            $tempW = 2000;
            $tempH = intval($origH * ($tempW / $origW));
            $tempImg = imagecreatetruecolor($tempW, $tempH);
            $srcImg = null;
            switch ($ext) {
                case 'jpg': case 'jpeg': $srcImg = @imagecreatefromjpeg($originalFile); break;
                case 'png':  $srcImg = @imagecreatefrompng($originalFile); break;
                case 'gif':  $srcImg = @imagecreatefromgif($originalFile); break;
                case 'webp': $srcImg = @imagecreatefromwebp($originalFile); break;
            }
            if (!$srcImg) return $imageUrl;
            imagecopyresampled($tempImg, $srcImg, 0, 0, 0, 0, $tempW, $tempH, $origW, $origH);
            imagedestroy($srcImg);
            // 再从中间图缩到目标尺寸
            $thumbImg = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($thumbImg, $tempImg, 0, 0, 0, 0, $newW, $newH, $tempW, $tempH);
            imagedestroy($tempImg);
        } else {
            $srcImg = null;
            switch ($ext) {
                case 'jpg': case 'jpeg': $srcImg = @imagecreatefromjpeg($originalFile); break;
                case 'png':  $srcImg = @imagecreatefrompng($originalFile); break;
                case 'gif':  $srcImg = @imagecreatefromgif($originalFile); break;
                case 'webp': $srcImg = @imagecreatefromwebp($originalFile); break;
            }
            if (!$srcImg) return $imageUrl;
            $thumbImg = imagecreatetruecolor($newW, $newH);
            if ($ext === 'png' || $ext === 'gif') {
                imagealphablending($thumbImg, false);
                imagesavealpha($thumbImg, true);
            }
            imagecopyresampled($thumbImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            imagedestroy($srcImg);
        }
        
        // 创建目录
        $thumbDir = dirname($thumbFile);
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0755, true);
        }
        
        // 保存
        switch ($ext) {
            case 'jpg': case 'jpeg': @imagejpeg($thumbImg, $thumbFile, 95); break;
            case 'png':  @imagepng($thumbImg, $thumbFile, 8); break;
            case 'gif':  @imagegif($thumbImg, $thumbFile); break;
            case 'webp': @imagewebp($thumbImg, $thumbFile, 80); break;
        }
        imagedestroy($thumbImg);
        
        if (file_exists($thumbFile)) {
            return $thumbUrl;
        }
    } catch (Throwable $e) {
        // 任何错误静默返回原图
    }
    
    return $imageUrl;
}

/**
 * 全局内容过滤钩子：目录、懒加载、图注
 */
function themeContentFilter($content, $widget, $lastResult) {
    // 文章详情页才执行目录 + 图片描述
    if ($widget->is('single')) {
        $content = createCatalog($content);
        $content = add_lazy_loading_to_content($content);
        $content = typecho_add_image_caption($content, true);
    }
    return $content;
}

// 注册内容过滤钩子
\Typecho\Plugin::factory('Widget_Abstract_Contents')->contentEx = 'themeContentFilter';

// 主题初始化（最终版：完全隔离首页）
function themeInit($archive)
{
    // 0. 搜索页处理：禁用 canonical 301 + 修复中文搜索（Typecho safeUrl 的 parse_url 会破坏中文关键词）
    if ($archive->is('search')) {
        $archive->parameter->checkPermalink = false;

        // themeInit 在 searchHandle 之后、query 之前执行：此时注册 query 钩子。
        // Typecho 1.3 的 Plugin::call 只要存在注册的钩子就跳过默认 fetchAll（signal=true），
        // 所以所有搜索词（中英文）都必须在这里自己查询并 push 结果。
        // 注意：非搜索页的 handle（index/category/post 等）自己 push 结果，不会走到 query()，钩子只影响搜索页。
        \Typecho\Plugin::factory('Widget_Archive')->query = function ($archive2, $select) {
            if (!$archive2->is('search')) {
                return null;
            }
            $kw = $archive2->getArchiveKeywords();
            $raw = trim((string)($archive2->request->get('keywords') ?? ''));
            if ($kw === '' || $kw === null) {
                // 中文关键词被 Typecho safeUrl(parse_url) 破坏成空 → 用原始值
                $decoded = urldecode($raw);
            } else {
                // 英文等正常关键词直接用
                $decoded = $kw;
            }
            if ($decoded === '') {
                return null;
            }
            $like = '%' . str_replace(' ', '%', $decoded) . '%';
            $db = \Typecho\Db::get();
            $rows = $db->fetchAll($db->select()->from('table.contents')
                ->where('table.contents.type = ?', 'post')
                ->where('table.contents.status = ?', 'publish')
                ->where("(table.contents.password IS NULL OR table.contents.password = '')")
                ->where('(table.contents.title LIKE ? OR table.contents.text LIKE ?)', $like, $like)
                ->order('table.contents.created', \Typecho\Db::SORT_DESC));
            $archive2->pushAll($rows);
            $archive2->setTotal(count($rows));
            $archive2->setArchiveTitle($decoded);
            $archive2->setArchiveKeywords($decoded);
            $archive2->setArchiveSlug($decoded);
            return true;
        };
    }

    // 1. 文章内容处理（懒加载、图片描述）——bronze 图鉴页跳过（内容自带完整结构）
    if ($archive->is('single') && !$archive->is('page', 'bronze')) {
        $archive->text = typecho_add_image_caption($archive->text, true);
        $archive->text = add_lazy_loading_to_content($archive->text);
        
        // 目录：必须用渲染后的HTML才能匹配到<h1>~<h6>
        // 先访问content触发contentEx钩子（含createCatalog），填充$catalog
        $_catalog_content = $archive->content;
    }

    // 2. 评论配置（全局生效，无冲突）
    Helper::options()->commentsPageDisplay = 'first';
    Helper::options()->commentsOrder= 'DESC';
    Helper::options()->commentsMaxNestingLevels = 999;

    // 3. 分类分页配置（只在分类页生效）
    if ($archive->is('category', '过去的事')) {
        $archive->parameter->pageSize = 8;
    } elseif($archive->is('category', '刀锋')){
        $archive->parameter->pageSize = 8;
    } elseif($archive->is('category', '随记')){
        $archive->parameter->pageSize = 8;
    }
    
    // 4. RSS 输出所有文章
    if ($archive->is('feed')) {
        $archive->parameter->pageSize = 999;
    }
}
