<?php

use XoopsModules\Tad_login\Update;
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_login\Update')) {
    include dirname(__DIR__) . '/preloads/autoloader.php';
}
function xoops_module_update_tad_login()
{

    Update::fix_kh();
    Update::fix_ty();

    if (!Update::chk_chk1()) {
        Update::go_update1();
    }
    if (!Update::chk_chk2()) {
        Update::go_update2();
    }
    if (!Update::chk_chk3()) {
        Update::go_update3();
    }
    if (Update::chk_chk4()) {
        Update::go_update4();
    }
    if (!Update::chk_chk5()) {
        Update::go_update5();
    }
    if (!Update::chk_chk6()) {
        Update::go_update6();
    }

    return true;
}
