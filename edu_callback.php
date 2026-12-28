<?php
use XoopsModules\Tad_login\Tools;
require_once '../../mainfile.php';
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (file_exists(__DIR__ . '/preloads/autoloader.php')) {
    require_once __DIR__ . '/preloads/autoloader.php';
}
require_once 'class/edu/auth.php';

//verified idtoken
$claims = $oidc->getVerifiedClaims();
$claims = json_decode(json_encode($claims), true);
// var_dump($claims);

//userinfo
$userinfo = [];
if (!isset($oidc_arr['ignore_userinfo']) || $oidc_arr['ignore_userinfo'] !== true) {
    try {
        $userinfo = $oidc->requestUserInfo();
    } catch (\Throwable $e) {
        Tools::oidc_fail($auth_method, $e->getMessage());
    }
    $userinfo = json_decode(json_encode($userinfo), true);
}

//accesstoken
$accesstoken = $oidc->getAccessToken();
// var_dump($accesstoken);

//get eduinfo
$eduinfo = [];
if (isset($oidc_arr['eduinfoep']) && !empty($oidc_arr['eduinfoep']) && in_array('eduinfo', $oidc_arr['scope'])) {
    $eduinfo = Tools::requestProtectedApi($oidc_arr['eduinfoep'], $accesstoken, true, $oidc_arr['gzipenable']);
}

//sanitizer object
$myts = \MyTextSanitizer::getInstance();

//default values
$url = '';
$from = '';
$sig = '';
$occ = '';
$bio = "";

// 登入主機沒有回傳可識別的帳號時不可繼續，否則不同使用者會共用只有後綴的同一個帳號
if ($auth_method === "kh_oidc") {
    $account = trim(!empty($claims['email']) ? explode('@', (string) $claims['email'])[0] : (string) ($claims['name'] ?? ''));
} else {
    $account = trim((string) (!empty($userinfo['email']) ? ($userinfo['sub'] ?? '') : ($claims['preferred_username'] ?? '')));
}
if ('' === $account) {
    Tools::oidc_fail($auth_method, 'no account identifier returned');
}

if ($auth_method === "kh_oidc") {
    //高雄市例外處理
    $name  = $myts->addSlashes((string) ($claims['name'] ?? '')); //視有無申請真實完整姓名，沒有的話為<姓+老師/學生>
    $email = (string) ($claims['email'] ?? ''); //每個人不一定有mail，沒有為空白字串
    if ($email) {
        list($uname, $domain) = explode('@', $email);
    } else {
        $uname = $name;
    }
    $uname      = $uname . '_' . $oidc_arr['tail']; //視有無申請真實帳號，沒有的話為hash值(即sub使用pairwaise)
    $SchoolCode = $myts->addSlashes((string) ($claims['kh_profile']['schoolid'] ?? '')); //教育部6位學校代碼
    $JobName    = (isset($claims['gender'])) ? 'student' : 'teacher';
    $from       = $oidc_arr['from'];
    $bio        = json_encode($claims, 256);
} else if (!empty($userinfo['email'])) {
    $uname        = ($userinfo['sub'] ?? '') . '_' . $oidc_arr['tail'];
    $name         = $myts->addSlashes((string) ($userinfo['name'] ?? ''));
    $email        = (string) $userinfo['email'];
    $SchoolCode   = $myts->addSlashes((string) ($eduinfo['schoolid'] ?? ''));
    $eduinfo_json = json_encode($eduinfo, 256);
    $JobName      = false !== mb_strpos($eduinfo_json, '教師') ? 'teacher' : 'student';
    $bio          = $eduinfo_json;
    $from         = $oidc_arr['from'];
} else {
    $uname        = ($claims['preferred_username'] ?? '') . '_edu';
    $name         = $myts->addSlashes((string) ($userinfo['name'] ?? ($claims['name'] ?? '')));
    $email        = (string) ($claims['email'] ?? '');
    $SchoolCode   = $myts->addSlashes((string) ($eduinfo['schoolid'] ?? ''));
    $eduinfo_json = json_encode($eduinfo, 256);
    $JobName      = strpos($eduinfo_json, '教師') !== false ? "teacher" : "student";
    $bio          = $eduinfo_json;
}

Tools::login_xoops($uname, $name, $email, $SchoolCode, $JobName, $url, $from, $sig, $occ, $bio);
