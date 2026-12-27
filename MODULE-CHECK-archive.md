# XOOPS 模組修補追蹤（封存紀錄）

### 2026-12-08 08:35｜全模組資安、相容性（XOOPS 2.7.4 / PHP 8.3～8.5 / Smarty 3～5 / jQuery 4.0 / Bootstrap 5）、無障礙 AAA 與 MySQL 靜態稽核

- 新發現：MC-001 ～ MC-016（共 16 項，含 6 項高風險資安、2 項高風險相容性、6 項中風險、2 項低風險／待決定）。
- 已修正：MC-001、MC-002、MC-003、MC-004、MC-005、MC-006、MC-007、MC-008、MC-009、MC-010（部分）、MC-011、MC-012、MC-013、MC-014、MC-015（語意與標籤）。變更檔案：`admin/main.php`、`admin/oidc.php`、`admin/ps_tool.php`、`admin/ajax.php`、`admin/change_uid.php`、`admin/header.php`、`blocks/tad_login.php`、`class/Tools.php`、`class/Update.php`、`edu_callback.php`、`index.php`、`tp_callback.php`、`xoops_version.php`、`templates/blocks/tad_login.tpl`、`templates/op_change_pass_form.tpl`、`templates/op_change_uid_form.tpl`、`templates/op_edu_login_config_form.tpl`、`templates/op_google.tpl`、`templates/op_line.tpl`、`templates/op_list_login.tpl`、`templates/op_list_tad_login_config.tpl`、`templates/op_passwd_list.tpl`、`templates/op_show_one_tad_login_config.tpl`、`templates/op_tad_login_config_form.tpl`。
- 已驗證：
  - PHP 8.3.36 / 8.4.27 / 8.5.12 全部 208 檔及 13 個修改檔 `php -l` 皆 0 失敗。
  - Smarty 4/5 規則重掃（`xoops-smarty-template-fix`）：0 筆違規。
  - 本機 XOOPS 2.7.4（jQuery 4.0.0 + Bootstrap 5.3.8）以 `ego-browser` 實測前後台 8 個頁面全部正常渲染、0 PHP/Smarty 警告、所有表單均含 `XOOPS_TOKEN_REQUEST`。
  - 防禦性回歸測試：GET 呼叫 `admin/main.php?op=delete_tad_login_config` 被阻擋；GET 及無 Token POST 呼叫 `admin/ajax.php` 回傳 HTTP 403。
- 重新開啟：無。
- 未執行的驗證與原因：
  - 第三方登入實際回呼（MC-006 臺北市 OAuth、MC-007 Google OAuth、MC-011 `add2group`）：本機 `localhost` 未設定外部 OAuth 回呼網址。
  - MySQL `SHOW INDEX` / `EXPLAIN`（MC-016）：本機 `local.json` `mysql.database` 為 `null` 且無 `.xoops-check.local.json`，依規則不猜測資料庫。
  - WCAG 2.1 AAA 7:1 對比度與全頁鍵盤焦點流實測（MC-015）：僅完成靜態語意與 HTML 結構修正。
- 建議接手順序：
  1. 確認是否調整 `app_api.php`（MC-010：改為僅允許 POST 並修補回傳結構）以及是否新增 `README` 新版本號記錄。
  2. 提供測試資料庫名稱後進行 MC-016 的 `SHOW INDEX` / `EXPLAIN` 驗證，評估是否為 `tad_login_random_pass.hashed_date` 建立索引與處理 MySQL 8 零值日期。
  3. 於具備外部回呼設定之測試站實測 MC-006、MC-007、MC-011，以及完成 MC-015 對比度與鍵盤實測。
