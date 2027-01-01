# Tad Login 開發指引

## 模組概述

- 用途：讓 XOOPS 網站使用各縣市教育 OpenID / OIDC、Google、LINE 等第三方帳號登入，並依學校代碼、Email 自動指派群組。
- 重要入口與目錄：
  - `index.php`：前台登入入口（`?login&op=<登入方式>`），各縣市 OpenID 流程在此
  - `edu_callback.php`、`line_callback.php`、`tp_callback.php`：OIDC／LINE／臺北市回呼頁
  - `class/Tools.php`：核心邏輯（`$all_oidc`、`$all_oidc2` 登入來源清單、`verify_openid()`、`login_xoops()`、`google_login()`、`line_login()`、綁定密碼加解密）
  - `class/openid*.php`：各縣市 LightOpenID 實作；`class/google/`、`class/line/`、`class/OAuth2/`、`class/edu/`：內含第三方函式庫
  - `class/Update.php` + `include/onUpdate.php`：升級程式
  - `admin/main.php`：登入規則（`tad_login_config`）管理；`blocks/tad_login.php`：登入區塊
  - 資料表：`tad_login_random_pass`、`tad_login_config`、`tad_login_oauth`（Google／LINE 唯一編號與 uid 對應）（`sql/mysql.sql`）

## 上層 XOOPS 開發指引

- 網站層共用規範：`../../CLAUDE.md`（相對於本檔）。已在 context 中就不重讀；否則在修改程式／樣板／資料表或安排測試前先讀。
- 讀不到時明確回報；與本檔規則衝突時先指出，不自行取捨。

## 開工前讀什麼

| 任務主題 | 先讀文件 |
|---|---|
| 新增或調整登入來源 | `class/Tools.php`（`$all_oidc`、`$all_oidc2`）、`blocks/tad_login.php`、`language/*/county.php` |
| 各縣市 OpenID 登入 | `index.php` 對應函式、`class/Tools.php` 的 `verify_openid()` |
| 帳號建立／群組指派 | `class/Tools.php` 的 `login_xoops()`、`admin/main.php` |
| 更新記錄 | `README`、`language/*/changelog.txt` |

## 邊界

- 本模組是登入與身分驗證元件，安全性優先：
  - OpenID 回傳資料必須先經 `Tools::verify_openid()` 向指定的官方 OP 驗證後才能使用，不可移除或放寬此檢查，也不可改為信任請求中的 OP 位址。
  - LINE 登入的 `state` 驗證、ID Token 驗證不可移除；存取權杖不可存回 Cookie。
- 綁定密碼以 AES-256-GCM 保護，金鑰位於 `XOOPS_VAR_PATH/tad_login/random_pass.key`：不可讀取、輸出、提交或重新產生此金鑰（重新產生會讓既有綁定密碼無法解密）。
- `class/google/`、`class/OAuth2/`、`class/openid.php` 為內含的第三方函式庫，除非任務明確要求，不做風格整理或大幅改寫。
- 測試登入流程時不得使用真實使用者帳號資料寫入記錄或文件。

## 驗證

- 修改 PHP 後依上層指引執行 `php -l`（8.3、8.5）。
- 後台：開 `http://localhost/modules/tad_login/admin/main.php`，確認登入規則列表與表單可正常顯示、新增、修改。
- 前台：開有登入區塊的頁面，確認各登入按鈕連結正確；點擊後應導向對應的官方 OP／Google／LINE 授權頁（本機通常無法完成回呼，完成登入需在已設定回呼網址的環境測試）。

## 瀏覽網站

需要瀏覽或操作網頁時使用 ego-browser skill。需要登入時記下 TaskSpace ID，呼叫 `handOff()` 後停下（不呼叫 `finish()`），等我回覆「已登入」或「登入完成」再接回同一個 TaskSpace。

## 修補追蹤與交接

若模組根目錄有 `MODULE-CHECK.md`，接手稽核或修補前先讀問題清單與最近一筆紀錄（最新在最上方），再依問題編號核對原始碼及驗證結果。「已修正但未驗證」不等於結案。追蹤檔不是開發指引，也不構成修改授權。
