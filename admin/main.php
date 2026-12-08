<?php
use Xmf\Request;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_login\Tools;
/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'tad_login_admin.tpl';
require_once __DIR__ . '/header.php';

/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$config_id = Request::getInt('config_id');

switch ($op) {

    //替換資料
    case 'replace_tad_login_config':
        replace_tad_login_config();
        header("location: {$_SERVER['PHP_SELF']}");
        exit;

    //新增資料
    case 'insert_tad_login_config':
        if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            exit;
        }
        $config_id = insert_tad_login_config();
        header("location: {$_SERVER['PHP_SELF']}");
        exit;

    //更新資料
    case 'update_tad_login_config':
        if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            exit;
        }
        update_tad_login_config($config_id);
        header("location: {$_SERVER['PHP_SELF']}");
        exit;

    //輸入表格
    case 'tad_login_config_form':
        tad_login_config_form($config_id);
        break;
    //刪除資料
    case 'delete_tad_login_config':
        if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
            exit;
        }
        delete_tad_login_config($config_id);
        header("location: {$_SERVER['PHP_SELF']}");
        exit;

    //預設動作
    default:
        if (empty($config_id)) {
            list_tad_login_config();
            $op = 'list_tad_login_config';
        } else {
            show_one_tad_login_config($config_id);
            $op = 'show_one_tad_login_config';
        }
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
require_once __DIR__ . '/footer.php';

/*-----------function區--------------*/

//tad_login_config編輯表單
function tad_login_config_form($config_id = '')
{
    global $xoopsDB, $xoopsTpl;
    require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';
    //抓取預設值
    if (!empty($config_id)) {
        $DBV = get_tad_login_config($config_id);
    } else {
        $DBV = [];
    }

    //預設值設定

    //設定「config_id」欄位預設值
    $config_id = !isset($DBV['config_id']) ? $config_id : $DBV['config_id'];
    $xoopsTpl->assign('config_id', $config_id);

    //設定「item」欄位預設值
    $item = !isset($DBV['item']) ? '' : $DBV['item'];
    $xoopsTpl->assign('item', $item);
    $type = ((false !== mb_strpos($item, '.')) or (false !== mb_strpos($item, '@'))) ? 'email' : 'schoolcode';
    $xoopsTpl->assign('type', $type);

    //設定「kind」欄位預設值
    $kind = !isset($DBV['kind']) ? '' : $DBV['kind'];
    $xoopsTpl->assign('kind', $kind);

    //設定「group_id」欄位預設值
    $group_id = !isset($DBV['group_id']) ? '' : $DBV['group_id'];
    $xoopsTpl->assign('group_id', $group_id);

    $op = (empty($config_id)) ? 'insert_tad_login_config' : 'update_tad_login_config';
    //$op="replace_tad_login_config";

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    $xoopsTpl->assign('action', $_SERVER['PHP_SELF']);
    $xoopsTpl->assign('next_op', $op);
    $xoopsTpl->assign('token_form', $GLOBALS['xoopsSecurity']->getTokenHTML());

    //群組
    $SelectGroup_name = new \XoopsFormSelectGroup('', 'group_id', true, $group_id, 6);
    $SelectGroup_name->setExtra("id='group_id' class='form-select'");
    $group_menu = $SelectGroup_name->render();
    $xoopsTpl->assign('group_menu', $group_menu);
}

//新增資料到tad_login_config中
function insert_tad_login_config()
{
    global $xoopsDB;

    $type     = Request::getString('type', '', 'POST');
    $group_id = Request::getInt('group_id', 0, 'POST');
    $kind     = Request::getString('kind_schoolcode', '', 'POST');
    if ('email' === $type) {
        $item = Request::getString('item_email', '', 'POST');
    } else {
        $item = Request::getString('item_schoolcode', '', 'POST');
    }

    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_login_config') . '` (`item`, `kind`, `group_id`) VALUES (?, ?, ?)';
    Utility::query($sql, 'ssi', [$item, $kind, $group_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $config_id = $xoopsDB->getInsertId();

    return $config_id;
}

//更新tad_login_config某一筆資料
function update_tad_login_config($config_id = '')
{
    global $xoopsDB;

    $type      = Request::getString('type', '', 'POST');
    $group_id  = Request::getInt('group_id', 0, 'POST');
    $kind      = Request::getString('kind_schoolcode', '', 'POST');
    $config_id = (int) $config_id;
    if ('email' === $type) {
        $item = Request::getString('item_email', '', 'POST');
    } else {
        $item = Request::getString('item_schoolcode', '', 'POST');
    }

    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_login_config') . '` SET
    `item` = ? ,
    `kind` = ? ,
    `group_id` = ?
    WHERE `config_id` = ?';

    Utility::query($sql, 'ssii', [$item, $kind, $group_id, $config_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    return $config_id;
}

//列出所有tad_login_config資料
function list_tad_login_config()
{
    global $xoopsDB, $xoopsTpl, $xoTheme;
    $xoTheme->addStylesheet('modules/tadtools/css/vtable.css');

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('groups') . '`';
    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $groups = [];
    $i = 0;
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        foreach ($all as $k => $v) {
            $$k = $v;
        }
        $groups[$groupid] = $name;
    }

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_login_config') . '`';
    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $all_content = [];
    $i = 0;
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        //以下會產生這些變數： $config_id , $item , $group_id
        foreach ($all as $k => $v) {
            $$k = $v;
        }

        $all_content[$i]['config_id'] = (int) $config_id;
        $all_content[$i]['kind']      = '';
        if ('teacher' === $kind) {
            $all_content[$i]['kind'] = _MA_TADLOGIN_TEACHER;
        } elseif ('email' === $kind) {
            $all_content[$i]['kind'] = '';
        } elseif ('student' === $kind) {
            $all_content[$i]['kind'] = _MA_TADLOGIN_STUDENT;
        }
        $all_content[$i]['item']       = $item;
        $all_content[$i]['group_id']   = $group_id;
        $all_content[$i]['group_name'] = $groups[$group_id] ?? '';
        $i++;
    }

    if (empty($all_content)) {
        header('location: main.php?op=tad_login_config_form');
        exit;
    }

    $xoopsTpl->assign('action', $_SERVER['PHP_SELF']);
    $xoopsTpl->assign('all_content', $all_content);
    $SweetAlert = new SweetAlert2();
    $SweetAlert->setVar('method', 'post');
    $SweetAlert->render(
        'delete_tad_login_config_func',
        'main.php',
        [
            'op'                  => 'delete_tad_login_config',
            'XOOPS_TOKEN_REQUEST' => $GLOBALS['xoopsSecurity']->createToken(),
            'config_id',
        ]
    );
}

//以流水號取得某筆tad_login_config資料
function get_tad_login_config($config_id = '')
{
    global $xoopsDB;
    if (empty($config_id)) {
        return;
    }
    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_login_config') . '` WHERE `config_id` = ?';
    $result = Utility::query($sql, 'i', [$config_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $data = $xoopsDB->fetchArray($result);

    return $data;
}

//刪除tad_login_config某筆資料資料
function delete_tad_login_config($config_id = '')
{
    global $xoopsDB;
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_login_config') . '` WHERE `config_id` = ?';
    Utility::query($sql, 'i', [$config_id]) or Utility::web_error($sql, __FILE__, __LINE__);
}

//以流水號秀出某筆tad_login_config資料內容
function show_one_tad_login_config($config_id = '')
{
    global $xoopsDB, $xoopsTpl;

    if (empty($config_id)) {
        return;
    }
    $config_id = (int) ($config_id);

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_login_config') . '` WHERE `config_id` = ?';
    $result = Utility::query($sql, 'i', [$config_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $all = $xoopsDB->fetchArray($result);
    if (!is_array($all)) {
        return;
    }

    //以下會產生這些變數： $config_id , $item , $group_id
    foreach ($all as $k => $v) {
        $$k = $v;
    }

    $xoopsTpl->assign('config_id', $config_id);
    $xoopsTpl->assign('item', $item);
    $xoopsTpl->assign('group_id', $group_id);

    $xoopsTpl->assign('title', '');
}
