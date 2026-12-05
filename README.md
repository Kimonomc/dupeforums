# DupeForums

Minecraft 资源社区论坛主站源码（PHP 8.3 自研 MVC + MySQL + Nginx）。

## 功能
- 资源发布 / 版本管理 / 分类浏览 / 搜索 / 购买与授权绑定
- 发布自动审查（LLM 判定 MC 相关性与违规内容，分类自动纠正）
- 上传后台预上传 + 进度条 + 文件安全扫描（压缩包结构检查 + ClamAV）
- 论坛 / 任务中心 / 钱包与货币 / 签到 / 徽章等级 / 站内通知
- 多语言（中 / 英）、API Token 开放接口、QQ 群播报对接

## 运行要求
- PHP >= 8.3（fpm），扩展：pdo_mysql、zip、gd、mbstring、curl
- MySQL >= 8.0
- Nginx（伪静态见部署配置，入口 public/index.php）
- 可选：ClamAV（clamd，文件病毒扫描）、cron 调用 bin/qq-broadcast-poll.php

## 安装
1. 复制 `.env.example` 为 `.env` 并填写数据库与站点配置；
2. 创建运行目录：`storage/cache`、`storage/logs`、`storage/templates`、`public/uploads`、`public/captcha`（Web 用户可写）；
3. 导入数据库结构（本仓库不含数据库结构与数据）；
4. Nginx 根目录指向 `public/`，PHP 入口 `public/index.php`。

## 说明
- 仓库不含 `.env`、用户上传文件、运行时缓存日志、附属服务（下载站 / 认证站等）与任何凭据；
- 密码存储采用 `password_hash` / `password_verify`（bcrypt）。

---
Main-site source of a Minecraft resource community (custom PHP MVC). Runtime dirs, uploads, secrets and sibling services are excluded; passwords use bcrypt via `password_hash`.
