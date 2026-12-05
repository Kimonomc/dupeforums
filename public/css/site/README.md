# DupeForums 统一样式目录

以后改样式只需要看这个目录，不要再改 `public/assets/*.css` 或各页面视图里的内联 `<style>`。

## 文件说明

- `base.css`：全站基础层，原 `assets/site.css + inner.css + account.css` 合并。
- `app.css`：应用组件层，原 `public/app.css`。
- `layout.css`：前台布局层，顶部进度条、施工横幅、QQ 群弹窗。
- `admin.css`：后台基础层，原 `assets/site.css + admin.css`。
- `admin-layout.css`：后台布局层，顶部进度条。
- `pages/*.css`：页面级样式。文件名由模板路径转换而来，例如：
  - `disputes/list` -> `pages/disputes__list.css`
  - `admin/users` -> `pages/admin__users.css`
- `dupe-intelligence.css`：AI 助手样式，由 `partials/ai_assistant.php` 引用。
- `legacy-rich-content.css`：历史富文本样式，当前未加载，仅归档。

## 加载规则

- 前台布局：`base.css` -> CDN 字体/图标 -> `app.css` -> `layout.css` -> AI 助手样式 -> 当前页面 `pages/*.css`。
- 后台布局：`admin.css` -> CDN 图标 -> `app.css` -> `admin-layout.css` -> 当前页面 `pages/*.css`。
- 页面样式由 `View::pageStyle($layoutTemplate)` 自动加载，视图里不需要再写 `<link>` 或 `pushStyle`。
- PJAX 换页时，`app.js` 会替换 `<!--dfcss:start-->…<!--dfcss:end-->` 区域，页面 CSS 会跟着切换。

## 新增/修改页面样式

1. 在 `pages/` 新建对应模板文件（模板路径的 `/` 换成 `__`）。
2. 直接写 CSS，不需要 `<style>` 标签。
3. 不要改页面视图的 `<style>`；如果看到旧的内联样式，说明还没迁完，应迁到本目录。

## 旧文件

`public/assets/site.css`、`inner.css`、`account.css`、`admin.css` 和 `public/app.css` 是改造前备份，已不再被布局引用。保留用于回滚，不要继续修改。
