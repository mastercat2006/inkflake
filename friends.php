<?php
/**
 * 友情链接
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

// 从页面内容解析友链
$raw = $this->content;
$raw = preg_replace('/<br\s*\/?>/i', "\n", $raw);
$raw = preg_replace('/<\/p>/i', "\n", $raw);
$raw = strip_tags($raw);
$lines = explode("\n", $raw);

$friends = [];
foreach ($lines as $line) {
  $line = trim($line);
  if (!$line) continue;
  $parts = explode('|', $line);
  $friends[] = [
    'name' => trim($parts[0]),
    'url' => trim($parts[1] ?? ''),
    'desc' => trim($parts[2] ?? ''),
    'avatar' => trim($parts[3] ?? ''),
  ];
}
?>
<style>
.friends-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 0.8rem;
  margin-top: 1rem;
}
.friend-card {
  cursor: default;
}
.friend-card a {
  text-decoration: none;
  color: inherit;
  display: flex;
  align-items: center;
  gap: 0.8rem;
}
.friend-card-avatar-wrap {
  width: 32px;
  height: 32px;
  flex-shrink: 0;
  position: relative;
}
.friend-card-avatar {
  width: 32px;
  height: 32px;
  border-radius: 3px;
  flex-shrink: 0;
  border: 1px solid var(--color-border);
  object-fit: cover;
  display: block;
}
.friend-card-avatar-letter {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 3px;
  background: var(--color-bg-tertiary);
  border: 1px solid var(--color-border);
  color: var(--color-text-tertiary);
  font-size: 0.95em;
  font-weight: bold;
  flex-shrink: 0;
}
.friend-card-info {
  flex: 1;
  min-width: 0;
}
.friend-card-name {
  display: block;
  font-weight: bold;
  font-size: 1em;
  color: var(--color-text-secondary);
  transition: color 0.3s ease;
}
.border-module:hover .friend-card-name {
  color: var(--color-primary);
}
.friend-card-desc {
  color: var(--color-text-tertiary);
  font-size: 0.8rem;
  line-height: 1.4;
  margin: 0.15rem 0 0 0;
}
@media (max-width: 767px) {
  .friends-grid {
    grid-template-columns: 1fr;
  }
}
</style>

<div class="archive-grid with-sidebar">
  <div class="archive-grid-main">
    <div class="block">
      <aside>
        <div>
          <div>
            <h2 class="archive-title">友情链接</h2>
          </div>
          <div>
            <p class="a-dsescription">共 <?php echo count($friends); ?> 个站点</p>
          </div>
        </div>
      </aside>
    </div>

    <?php if (!empty($friends)): ?>
    <div class="friends-grid">
      <?php foreach ($friends as $f):
        $domain = $f['url'] ? parse_url($f['url'], PHP_URL_HOST) : '';
        $avatar = $f['avatar'] ?: ($domain ? 'https://' . $domain . '/favicon.ico' : '');
        $letter = $f['name'] ? mb_substr(trim($f['name']), 0, 1, 'UTF-8') : '';
        // 本地代理：已填的 avatar 走 external 代理（base64 编码），未填走 favicon 代理
        if ($f['avatar']) {
            // 站内相对路径直出；外部 URL 走缓存代理
            if ($f['avatar'][0] === '/' && strncmp($f['avatar'], '//', 2) !== 0) {
                $localAvatar = $f['avatar'];
            } else {
                $localAvatar = '/avatar-cache.php?source=external&hash=' . rtrim(strtr(base64_encode($f['avatar']), '+/', '-_'), '=');
            }
        } elseif ($domain) {
            $localAvatar = '/avatar-cache.php?source=favicon&hash=' . $domain;
        } else {
            $localAvatar = '';
        }
      ?>
      <div class="border-module friend-card">
        <?php if ($f['url']): ?>
        <a href="<?php echo $f['url']; ?>" target="_blank" rel="noopener">
          <div class="friend-card-avatar-wrap">
            <?php if ($avatar): ?>
            <img class="friend-card-avatar" src="<?php echo $localAvatar ?: $avatar; ?>" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
            <?php endif; ?>
            <span class="friend-card-avatar-letter"<?php if ($avatar) echo ' style="display:none"'; ?>><?php echo htmlspecialchars($letter); ?></span>
          </div>
          <div class="friend-card-info">
            <span class="friend-card-name"><?php echo $f['name']; ?></span>
            <?php if ($f['desc']): ?>
            <p class="friend-card-desc"><?php echo $f['desc']; ?></p>
            <?php endif; ?>
          </div>
        </a>
        <?php else: ?>
          <div class="friend-card-avatar-wrap">
            <?php if ($avatar): ?>
            <img class="friend-card-avatar" src="<?php echo $localAvatar ?: $avatar; ?>" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
            <?php endif; ?>
            <span class="friend-card-avatar-letter"<?php if ($avatar) echo ' style="display:none"'; ?>><?php echo htmlspecialchars($letter); ?></span>
          </div>
          <div class="friend-card-info">
            <span class="friend-card-name"><?php echo $f['name']; ?></span>
            <?php if ($f['desc']): ?>
            <p class="friend-card-desc"><?php echo $f['desc']; ?></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <?php $this->need('components/sidebar.php'); ?>
</div>

<div class="block" style="margin-top: 1rem;">
  <?php $this->need('comments.php'); ?>
</div>

<?php $this->need('footer.php'); ?>
