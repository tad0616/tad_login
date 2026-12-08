<?php
use Xmf\Request;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
$GLOBALS['xoopsOption']['template_main'] = 'tad_login_admin.tpl';
require_once __DIR__ . '/header.php';
/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$change_uid = Request::getArray('change_uid');
$keyword = Request::getString('keyword');

switch ($op) {
    case 'change_uid':
        if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            exit;
        }
        change_uid($change_uid);
        // header('location: change_uid.php');
        break;

    //預設動作
    default:
        user_list($keyword);
        $op = 'change_uid_form';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
require_once __DIR__ . '/footer.php';

/*-----------function區--------------*/
function user_list($keyword = '')
{
    global $xoopsTpl, $xoopsDB, $xoopsModule;
    $xoopsTpl->assign('mid', $xoopsModule->mid());

    $and_keyword = '' === $keyword ? '' : 'AND b.`name` = ' . $xoopsDB->quote($keyword);

    $sql = "SELECT a.*, b.* FROM `" . $xoopsDB->prefix('tad_login_random_pass') . "` AS a
    JOIN `" . $xoopsDB->prefix('users') . "` AS b ON a.uname = b.uname WHERE 1 $and_keyword ORDER BY b.name, b.email, b.uid DESC";

    $PageBar = Utility::getPageBar($sql, 50, 10);
    $sql     = $PageBar['sql'];
    $bar     = $PageBar['bar'];
    $total   = $PageBar['total'];

    $xoopsTpl->assign('bar', $bar);
    $xoopsTpl->assign('total', $total);

    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    $data   = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $last_login             = (int) ($all['last_login'] ?? 0);
        $all['last_login_text'] = $last_login > 0 ? date('Y-m-d H:i:s', $last_login) : '';
        $data[]                 = $all;
    }
    $xoopsTpl->assign('data', $data);
    $xoopsTpl->assign('keyword', $keyword);
    $xoopsTpl->assign('token_form', $GLOBALS['xoopsSecurity']->getTokenHTML());

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    return $data;

}

function change_uid($change_uid = [])
{
    global $xoopsDB;
    if (!is_array($change_uid) || 2 !== count($change_uid)) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADLOGIN_PICK_TWO_UESER);
        exit;
    }
    $uids = array_values($change_uid);
    $uid1 = (int) $uids[0];
    $uid2 = (int) $uids[1];
    if ($uid1 <= 0 || $uid2 <= 0 || $uid1 === $uid2) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADLOGIN_PICK_TWO_UESER);
        exit;
    }

    $sql    = 'SELECT MAX(`uid`) FROM `' . $xoopsDB->prefix('users') . '`';
    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    list($max_uid) = $xoopsDB->fetchRow($result);
    $max_uid       = (int) $max_uid + 100;

    $sql = 'UPDATE `' . $xoopsDB->prefix('users') . '` SET `uid` = ? WHERE `uid` = ?';
    Utility::query($sql, 'ii', [$max_uid, $uid1]) or Utility::web_error($sql, __FILE__, __LINE__);
    Utility::query($sql, 'ii', [$uid1, $uid2]) or Utility::web_error($sql, __FILE__, __LINE__);
    Utility::query($sql, 'ii', [$uid2, $max_uid]) or Utility::web_error($sql, __FILE__, __LINE__);

    $sql    = 'SELECT `uid`, `uname` FROM `' . $xoopsDB->prefix('users') . '` WHERE `uid` = ?';
    $result = Utility::query($sql, 'i', [$uid1]) or Utility::web_error($sql, __FILE__, __LINE__);
    list($uidA, $unameA) = $xoopsDB->fetchRow($result);

    $result = Utility::query($sql, 'i', [$uid2]) or Utility::web_error($sql, __FILE__, __LINE__);
    list($uidB, $unameB) = $xoopsDB->fetchRow($result);

    redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MA_TADLOGIN_CHANGE_OK, $unameA, $uidA, $unameB, $uidB));
}
