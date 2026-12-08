<?php
use Xmf\Request;
use XoopsModules\Tad_login\Tools;
require_once 'header.php';

if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check(false)) {
    http_response_code(403);
    exit('Invalid security token');
}

header('HTTP/1.1 200 OK');

$op    = Request::getString('op', '', 'POST');
$pass  = Request::getString('value', '', 'POST');
$uname = Request::getString('pk', '', 'POST');

switch ($op) {
    case 'change_pass':
        echo Tools::change_pass($pass, $uname, false);
        break;
}
