<?php /** 对外 API 文档页 /api —— 静态说明 + 代码示例（公开访问） */
use function App\Core\{__, e, url};


?>
<section class="page">
  <div class="wrap">
    <nav class="crumbs" aria-label="<?= e(__('api.crumb')) ?>">
      <a href="<?= url('/') ?>"><?= \App\Core\__('nav.home') ?></a>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" width="12" height="12"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span>API</span>
    </nav>
    <div class="pagehead">
      <div>
        <h1><?= \App\Core\__('api.title') ?></h1>
        <p class="lead"><?= \App\Core\__('api.subtitle') ?></p>
      </div>
      <div class="act"><a class="btn btn--primary" href="<?= url('/settings') ?>"><?= \App\Core\__('api.go_create_token') ?></a></div>
    </div>

    <div class="apidoc">

      <!-- ===== 基础信息 ===== -->
      <div class="pnl reveal">
        <h3><?= \App\Core\__('api.base_title') ?></h3>
        <div class="tw">
        <table class="apitbl">
          <tr><th><?= \App\Core\__('api.base_url_label') ?></th><td><code>https://dupeforums.net/api/v1</code></td></tr>
          <tr><th><?= \App\Core\__('api.base_format_label') ?></th><td><?= \App\Core\__('api.base_format_val') ?></td></tr>
          <tr><th><?= \App\Core\__('api.base_auth_label') ?></th><td><code>Authorization: Bearer &lt;token&gt;</code></td></tr>
          <tr><th><?= \App\Core\__('api.base_public_label') ?></th><td><?= \App\Core\__('api.base_public_val') ?></td></tr>
        </table>
        </div>
        <p style="margin-top:12px"><?= \App\Core\__('api.base_note') ?></p>
      </div>

      <!-- ===== 鉴权 ===== -->
      <div class="pnl reveal">
        <h3><?= \App\Core\__('api.auth_title') ?></h3>
        <p><?= \App\Core\__('api.auth_intro') ?></p>
        <ol>
          <li><?= \App\Core\__('api.auth_step1') ?></li>
          <li><?= \App\Core\__('api.auth_step2') ?></li>
          <li><?= \App\Core\__('api.auth_step3') ?></li>
        </ol>
        <pre>curl -H "Authorization: Bearer &lt;your_token&gt;" https://dupeforums.net/api/v1/me</pre>

        <h4><?= \App\Core\__('api.scope_title') ?></h4>
        <div class="tw">
        <table class="apitbl">
          <tr><th><?= \App\Core\__('api.scope_name') ?></th><th><?= \App\Core\__('api.scope_desc') ?></th></tr>
          <tr><td><code>read</code></td><td><?= \App\Core\__('api.scope_read_desc') ?></td></tr>
          <tr><td><code>upload</code></td><td><?= \App\Core\__('api.scope_upload_desc') ?></td></tr>
          <tr><td><code>delete</code></td><td><?= \App\Core\__('api.scope_delete_desc') ?></td></tr>
          <tr><td><code>all</code></td><td><?= \App\Core\__('api.scope_all_desc') ?></td></tr>
        </table>
        </div>

        <h4><?= \App\Core\__('api.auth_pwd_title') ?></h4>
        <p><?= \App\Core\__('api.auth_pwd_desc') ?></p>
      </div>

      <!-- ===== 端点 ===== -->
      <div class="pnl reveal">
        <h3><?= \App\Core\__('api.ep_title') ?></h3>
        <div class="ep"><span class="mth mth--post">POST</span><span class="ep__p">/api/v1/login</span><span class="sc">—</span><span class="ep__d"><?= \App\Core\__('api.ep_login_desc') ?></span></div>
        <div class="ep"><span class="mth mth--get">GET</span><span class="ep__p">/api/v1/me</span><span class="sc">read</span><span class="ep__d"><?= \App\Core\__('api.ep_me_desc') ?></span></div>
        <div class="ep"><span class="mth mth--get">GET</span><span class="ep__p">/api/v1/categories</span><span class="sc">read</span><span class="ep__d"><?= \App\Core\__('api.ep_categories_desc') ?></span></div>
        <div class="ep"><span class="mth mth--get">GET</span><span class="ep__p">/api/v1/resources</span><span class="sc sc--open"><?= \App\Core\__('api.pub_badge') ?></span><span class="ep__d"><?= \App\Core\__('api.ep_list_desc') ?></span></div>
        <div class="ep"><span class="mth mth--post">POST</span><span class="ep__p">/api/v1/resources</span><span class="sc">upload</span><span class="ep__d"><?= \App\Core\__('api.ep_create_desc') ?></span></div>
        <div class="ep"><span class="mth mth--get">GET</span><span class="ep__p">/api/v1/resources/{id}</span><span class="sc">read</span><span class="ep__d"><?= \App\Core\__('api.ep_show_desc') ?></span></div>
        <div class="ep"><span class="mth mth--post">POST</span><span class="ep__p">/api/v1/resources/{id}/delete</span><span class="sc">delete</span><span class="ep__d"><?= \App\Core\__('api.ep_delete_desc') ?></span></div>
        <div class="ep"><span class="mth mth--post">POST</span><span class="ep__p">/api/v1/logout</span><span class="sc">—</span><span class="ep__d"><?= \App\Core\__('api.ep_logout_desc') ?></span></div>
      </div>

      <!-- ===== 资源市场列表（公开，无需令牌） ===== -->
      <div class="pnl reveal">
        <h3><?= \App\Core\__('api.pub_title') ?></h3>
        <p><?= \App\Core\__('api.pub_intro') ?></p>
        <div class="tw">
        <table class="apitbl">
          <tr><th><?= \App\Core\__('api.pub_tbl_param') ?></th><th><?= \App\Core\__('api.pub_tbl_desc') ?></th></tr>
          <tr><td><code>q</code></td><td><?= \App\Core\__('api.pub_p_q') ?></td></tr>
          <tr><td><code>category_id</code></td><td><?= \App\Core\__('api.pub_p_category') ?></td></tr>
          <tr><td><code>price_type</code> / <code>is_free</code> / <code>currency</code> / <code>min_price</code> / <code>max_price</code></td><td><?= \App\Core\__('api.pub_p_price') ?></td></tr>
          <tr><td><code>tag</code></td><td><?= \App\Core\__('api.pub_p_tag') ?></td></tr>
          <tr><td><code>min_rating</code></td><td><?= \App\Core\__('api.pub_p_rating') ?></td></tr>
          <tr><td><code>mc_edition</code> / <code>mc_version</code> / <code>mc_platform</code></td><td><?= \App\Core\__('api.pub_p_mc') ?></td></tr>
          <tr><td><code>sort</code></td><td><?= \App\Core\__('api.pub_p_sort') ?></td></tr>
          <tr><td><code>page</code> / <code>per_page</code></td><td><?= \App\Core\__('api.pub_p_page') ?></td></tr>
        </table>
        </div>

        <h4><?= \App\Core\__('api.example_title') ?></h4>
        <pre>curl "https://dupeforums.net/api/v1/resources?q=iris&amp;sort=popular&amp;page=1&amp;per_page=20"</pre>
        <pre>{
  "code": 0,
  "message": "ok",
  "data": {
    "total": 123,
    "page": 1,
    "per_page": 20,
    "total_pages": 7,
    "resources": [
      {
        "id": 144,
        "title": "AxAuctions | All-In-One Auction House Plugin",
        "slug": "axauctions-all-in-one-auction-house-plugin-9869dd",
        "brief": "All-in-one auction house plugin.",
        "url": "https://dupeforums.net/resources/axauctions-….144",
        "category": { "id": 8, "name": "Model resources", "slug": "models" },
        "author": { "id": 85, "username": "Kimonomc" },
        "price": 0, "is_free": true, "currency": "gold",
        "discount_price": null, "discount_until": null,
        "cover": "https://dupeforums.net/uploads/covers/….jpg",
        "version": "1.4.3.1",
        "mc_edition": "java", "mc_version": ["1.21.1"], "mc_platform": ["paper"],
        "rating": 4.8, "rating_count": 12, "sales_count": 34,
        "featured": false,
        "tags": [ { "name": "Economy", "slug": "economy" } ],
        "created_at": "2026-10-07 21:00:00",
        "updated_at": "2026-10-07 21:00:00"
      }
    ]
  }
}</pre>

        <h4><?= \App\Core\__('api.pub_note_title') ?></h4>
        <p><?= \App\Core\__('api.pub_note') ?></p>
      </div>

      <!-- ===== 上传 ===== -->
      <div class="pnl reveal">
        <h3><?= \App\Core\__('api.payload_title') ?></h3>
        <p><?= \App\Core\__('api.payload_intro') ?></p>

        <h4><?= \App\Core\__('api.field_title2') ?></h4>
        <div class="tw">
        <table class="apitbl">
          <tr><th><?= \App\Core\__('api.tbl_field') ?></th><th><?= \App\Core\__('api.tbl_required') ?></th><th><?= \App\Core\__('api.tbl_desc') ?></th></tr>
          <tr><td><code>title</code></td><td><?= \App\Core\__('api.req_yes') ?></td><td><?= \App\Core\__('api.f_title') ?></td></tr>
          <tr><td><code>tagline</code></td><td><?= \App\Core\__('api.req_no') ?></td><td><?= \App\Core\__('api.f_tagline') ?></td></tr>
          <tr><td><code>description_html</code></td><td><?= \App\Core\__('api.req_yes') ?></td><td><?= \App\Core\__('api.f_desc') ?></td></tr>
          <tr><td><code>icon</code></td><td><?= \App\Core\__('api.req_no') ?></td><td><?= \App\Core\__('api.f_icon') ?></td></tr>
          <tr><td><code>version</code></td><td><?= \App\Core\__('api.req_no') ?></td><td><?= \App\Core\__('api.f_version') ?></td></tr>
          <tr><td><code>file.download_url</code></td><td><?= \App\Core\__('api.req_cond') ?></td><td><?= \App\Core\__('api.f_dlurl') ?></td></tr>
          <tr><td><code>file.name</code></td><td><?= \App\Core\__('api.req_no') ?></td><td><?= \App\Core\__('api.f_dlname') ?></td></tr>
          <tr><td><code>file</code> (multipart)</td><td><?= \App\Core\__('api.req_cond') ?></td><td><?= \App\Core\__('api.f_file') ?></td></tr>
          <tr><td><code>category_id</code></td><td><?= \App\Core\__('api.req_no') ?></td><td><?= \App\Core\__('api.f_category') ?></td></tr>
          <tr><td><code>price</code> / <code>is_free</code></td><td><?= \App\Core\__('api.req_no') ?></td><td><?= \App\Core\__('api.f_price') ?></td></tr>
          <tr><td><code>tags</code></td><td><?= \App\Core\__('api.req_no') ?></td><td><?= \App\Core\__('api.f_tags') ?></td></tr>
          <tr><td><code>mc_edition</code> / <code>mc_version</code> / <code>mc_platform</code></td><td><?= \App\Core\__('api.req_no') ?></td><td><?= \App\Core\__('api.f_mc') ?></td></tr>
        </table>
        </div>

        <h4><?= \App\Core\__('api.example_title') ?></h4>
        <pre>{
  "title": "Iris - Dimension Engine",
  "tagline": "A Beautiful, Incredibly fast world generator.",
  "description_html": "&lt;div class=\"bbWrapper\"&gt;…&lt;/div&gt;",
  "icon": "https://example.com/icons/725.jpg",
  "version": "4.3.0",
  "file": {
    "name": "Iris-4.3.0.jar",
    "download_url": "https://example.com/files/725/Iris-4.3.0.jar",
    "content_type": "application/octet-stream",
    "sha256": "3446…09f7",
    "size": 5683335
  },
  "id": "725",
  "url": "https://example.com/resources/iris.725/",
  "category_id": 8,
  "price": 50,
  "currency": "iron",
  "is_free": 0,
  "tags": "world,generator"
}</pre>
        <pre>curl -X POST https://dupeforums.net/api/v1/resources \
  -H "Authorization: Bearer &lt;your_token&gt;" \
  -H "Content-Type: application/json" \
  --data-binary @payload.json</pre>
        <pre>curl -X POST https://dupeforums.net/api/v1/resources \
  -H "Authorization: Bearer &lt;your_token&gt;" \
  -F "title=My Plugin" \
  --form-string "description_html=&lt;p&gt;desc&lt;/p&gt;" \
  -F "category_id=6" -F "is_free=1" \
  -F "file=@MyPlugin.jar"</pre>
        <p style="margin-top:12px"><?= \App\Core\__('api.payload_result') ?></p>
      </div>

      <!-- ===== 错误码 + 限流 ===== -->
      <div class="pnl reveal">
        <h3><?= \App\Core\__('api.errors_title') ?></h3>
        <div class="tw">
        <table class="apitbl">
          <tr><th><?= \App\Core\__('api.tbl_code') ?></th><th><?= \App\Core\__('api.tbl_meaning') ?></th></tr>
          <tr><td><code>401</code></td><td><?= \App\Core\__('api.err_401') ?></td></tr>
          <tr><td><code>403</code></td><td><?= \App\Core\__('api.err_403') ?></td></tr>
          <tr><td><code>404</code></td><td><?= \App\Core\__('api.err_404') ?></td></tr>
          <tr><td><code>409</code></td><td><?= \App\Core\__('api.err_409') ?></td></tr>
          <tr><td><code>422</code></td><td><?= \App\Core\__('api.err_422') ?></td></tr>
          <tr><td><code>429</code></td><td><?= \App\Core\__('api.err_429') ?></td></tr>
          <tr><td><code>500</code></td><td><?= \App\Core\__('api.err_500') ?></td></tr>
        </table>
        </div>
        <pre><?= \App\Core\__('ui2.ui_3bcb425a') ?></pre>

        <h4><?= \App\Core\__('api.rate_title') ?></h4>
        <p><?= \App\Core\__('api.rate_desc') ?></p>
      </div>

    </div>
  </div>
</section>