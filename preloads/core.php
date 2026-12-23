<?php
/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
*/
/**
 * @copyright       XOOPS Project (https://xoops.org)
 * @license         GNU GPL 2 (http://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
 * @author          XOOPS Project <www.xoops.org> <www.xoops.ir>
 */
defined('XOOPS_ROOT_PATH') || die('Restricted access.');

/**
 * Class Tad_loginCorePreload
 */
class Tad_loginCorePreload extends XoopsPreloadItem
{
    // to add PSR-4 autoloader

    /**
     * @param $args
     */
    public static function eventCoreIncludeCommonEnd($args)
    {
        require __DIR__ . '/autoloader.php';
        self::lockIdentityFields();
    }

    /**
     * 會員自行編輯個人資料時，學校代碼（user_intrest）與身分（user_icq）保留資料庫原值，註冊時則不接受自填，
     * 這兩個欄位由 OpenID 登入寫入，並被其他模組當作權限依據；後台管理員仍可修改。
     */
    private static function lockIdentityFields()
    {
        global $xoopsUser;

        if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '')) {
            return;
        }

        // 以實際檔案路徑判斷，涵蓋核心與 profile 模組的 edituser.php、register.php
        $script = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $page   = false === $script ? '' : strtolower(basename($script));
        $fields = ['user_intrest', 'user_icq'];

        if ('register.php' === $page) {
            foreach ($fields as $field) {
                unset($_POST[$field], $_REQUEST[$field]);
            }
            return;
        }

        if ('edituser.php' !== $page || !is_object($xoopsUser)) {
            return;
        }

        foreach ($fields as $field) {
            $value            = (string) $xoopsUser->getVar($field, 'n');
            $_POST[$field]    = $value;
            $_REQUEST[$field] = $value;
        }
    }
}
