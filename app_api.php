<?php
use Xmf\Request;
require_once __DIR__ . '/header.php';

header('Content-Type: application/json; charset=utf-8');

if ('POST' !== Request::getMethod()) {
    http_response_code(405);
    header('Allow: POST');
    die(json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE));
}

/*-----------執行動作判斷區----------*/
$op    = Request::getString('op', '', 'POST');
$uname = Request::getString('uname', '', 'POST');
$pass  = Request::getString('pass', '', 'POST');

switch ($op) {
    case 'login':
        die(json_encode(login($uname, $pass), JSON_UNESCAPED_UNICODE));
    default:
        http_response_code(400);
        die(json_encode(['error' => 'Invalid action'], JSON_UNESCAPED_UNICODE));
}

function login($uname = '', $pass = '')
{
    global $xoopsConfig;
    $uname = trim((string) $uname);
    $pass  = trim((string) $pass);

    if ('' === $uname || '' === $pass) {
        return ['error' => _MD_TNOPENID_INCORRECTLOGIN];
    }

    $memberHandler = xoops_getHandler('member');

    if ($memberHandler->getUserCount(new \Criteria('uname', $uname)) > 0) {
        xoops_loadLanguage('auth');

        require_once $GLOBALS['xoops']->path('class/auth/authfactory.php');

        $xoopsAuth = \XoopsAuthFactory::getAuthConnection($uname);
        //自動登入
        $user = $xoopsAuth->authenticate($uname, $pass);

        //若登入成功
        if (false !== $user) {
            if (0 == $user->getVar('level')) {
                return ['error' => _MD_TNOPENID_NOACTTPADM];
            }

            //若網站關閉
            if (1 == $xoopsConfig['closesite']) {
                $allowed = false;
                foreach ($user->getGroups() as $group) {
                    if (in_array($group, $xoopsConfig['closesite_okgrp']) || XOOPS_GROUP_ADMIN == $group) {
                        $allowed = true;
                        break;
                    }
                }
                if (!$allowed) {
                    return ['error' => _MD_TNOPENID_NOPERM];
                }
            }

            //設定最後登入時間
            $user->setVar('last_login', time());

            $memberHandler->insertUser($user, true);

            $login_user = [
                'uname'      => $user->uname(),
                'name'       => $user->name(),
                'groups'     => $user->getGroups(),
                'uid'        => $user->uid(),
                'email'      => $user->email(),
                'schoolcode' => $user->getVar('user_intrest'),
                'role'       => $user->getVar('user_icq'),
            ];

            return ['user' => $login_user];
        } else {
            return ['error' => $xoopsAuth->getHtmlErrors()];
        }
    } else {
        return ['error' => _MD_TNOPENID_NO_USER];
    }
}
