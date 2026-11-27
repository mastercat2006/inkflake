# 楼船 INKFLAKE

Typecho 主题，我自己博客在用的主题，边用边改。当前公开版本 **1.7.6（2026-11-24 更新）**。

博客：[楼船 INKFLAKE](https://fravilion.top/)

## 当前版本

- `1.7.6`：2026-11-24 的线上版；暖黑 / 米白双主题、滚动背景、结构化数据与本地字体。

## 特性

- 暗色 / 浅色自适应，跟随系统
- 页面切换带块级入场动画（JS 实现，不依赖 View Transitions API）
- 毛玻璃卡片（.block / .border-module）
- 文章内嵌 ECharts 图表，库本地化，不依赖 CDN
- 图片灯箱：滚轮缩放、拖拽、双击放大
- 文章目录（TOC），中文标题自动生成锚点
- 评论区：QQ 头像 / Cravatar 头像，B站式回复缩进
- 归档页 / 友链页 / 自定义首页模板
- 中文字体 Noto Serif SC 本地打包，西文 Spectral 本地打包，不依赖外部字体 CDN
- 图片懒加载 + GD 缩略图
- 暖黑 / 米白双主题 token，滚动背景层，JSON-LD 结构化数据
- 首页、归档、文章、页面模板统一到 1.7.6 版式

## 安装

1. 把 `inkflake` 文件夹放进 Typecho 的 `usr/themes/` 目录
2. 后台「控制台 → 外观」启用主题
3. 可选：新建页面时选择「友情链接」模板（friends.php）、「自定义首页」模板（HELLO.php）

## 环境

- Typecho 1.3.0+
- PHP 8.0+
- PHP GD 扩展（缩略图功能需要）

## 说明

- `js/china.json`、`js/china_cities.json` 是 ECharts 中国地图数据，用于文章内嵌路线图。文章里不用地图的话可以删掉，省约 4MB
- `sw.js` 是 Service Worker 模板，要放到 Typecho 根目录（与 index.php 同级）才能缓存全站，主题目录里的这份只是打包模板
- 主题的静态资源路径用 root-relative（`/usr/themes/inkflake/...`），换域名不用改文件

## 维护状态

主题目前在个人博客稳定使用，最近一次主题更新为 **2026-11-24**。仓库保留完整主题文件、两套本地字体与 ECharts 地图数据；如果只使用基础样式，可以按上面的说明删掉不用的地图资源。
