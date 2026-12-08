<?php
use Xmf\Request;
use XoopsModules\Tadtools\Bootstrap3Editable;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_login\Tools;
/*-----------引入檔案區--------------*/
$GLOBALS['xoopsOption']['template_main'] = 'tad_login_admin.tpl';
require_once __DIR__ . '/header.php';
/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$passwd = Request::getString('passwd');
$keyword = Request::getString('keyword');

switch ($op) {
    case 'change_all_pass':
        if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            exit;
        }
        change_all_pass($passwd);
        header('location: ps_tool.php');
        exit;

    //預設動作
    default:
        passwd_list($keyword);
        $op = 'passwd_list';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
require_once __DIR__ . '/footer.php';

/*-----------function區--------------*/
function passwd_list($keyword = '')
{
    global $xoopsTpl, $xoopsDB, $xoopsModule;
    $mid = $xoopsModule->mid();
    $xoopsTpl->assign('mid', $mid);
    $xoopsTpl->assign('bind_desc5', sprintf(_MA_TADLOGIN_BIND_DESC5, $mid));

    $escaped_keyword = $xoopsDB->escape($keyword);
    $and_keyword     = '' === $keyword ? '' : "AND (b.`name` LIKE '%{$escaped_keyword}%' OR b.`uname` LIKE '%{$escaped_keyword}%' OR b.`email` LIKE '%{$escaped_keyword}%')";

    $sql    = "SELECT COUNT(*) FROM `" . $xoopsDB->prefix('tad_login_random_pass') . "` AS a
    JOIN `" . $xoopsDB->prefix('users') . "` AS b ON a.uname = b.uname WHERE a.hashed_date = '0000-00-00 00:00:00' $and_keyword";
    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    $row    = $xoopsDB->fetchRow($result);
    $count  = is_array($row) ? (int) $row[0] : 0;
    $xoopsTpl->assign('count', $count);
    $xoopsTpl->assign('bind_all_id_label', sprintf(_MA_TADLOGIN_BIND_ALL_ID, $count));

    $sql = "SELECT a.*, b.* FROM `" . $xoopsDB->prefix('tad_login_random_pass') . "` AS a
    JOIN `" . $xoopsDB->prefix('users') . "` AS b ON a.uname = b.uname WHERE 1 $and_keyword";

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
    $xoopsTpl->assign('ajax_token', $GLOBALS['xoopsSecurity']->createToken());

    $BootstrapEditable     = new Bootstrap3Editable();
    $BootstrapEditableCode = $BootstrapEditable->render('.editable', XOOPS_URL . '/modules/tad_login/admin/ajax.php');
    $xoopsTpl->assign('BootstrapEditableCode', $BootstrapEditableCode);

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    return $data;
}

function change_all_pass($passwd)
{
    global $xoopsDB;

    $sql = 'SELECT `uname` FROM `' . $xoopsDB->prefix('tad_login_random_pass') . '` WHERE `hashed_date`=?';
    $result = Utility::query($sql, 's', ['0000-00-00 00:00:00']) or Utility::web_error($sql, __FILE__, __LINE__);

    while (list($uname) = $xoopsDB->fetchRow($result)) {
        Tools::change_pass($passwd, $uname, false);
    }
}
