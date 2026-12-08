<{$BootstrapEditableCode|default:''}>
<h2><{$smarty.const._MA_TADLOGIN_MANAGE_PASSWORD}></h2>

<div class="alert alert-info mt-2">
    <ol>
        <li><{$smarty.const._MA_TADLOGIN_BIND_DESC1}></li>
        <li><{$smarty.const._MA_TADLOGIN_BIND_DESC2}></li>
        <li><{$smarty.const._MA_TADLOGIN_BIND_DESC3}></li>
        <li><{$smarty.const._MA_TADLOGIN_BIND_DESC4}></li>
        <li><{$bind_desc5|default:''}></li>
    </ol>
</div>
<div class="row g-2">
    <div class="col-sm-7">
        <{if $count|default:0 > 0}>
            <form action="ps_tool.php" method="post" id="myForm" enctype="multipart/form-data">
                <{$token_form|default:''}>
                <div class="input-group">
                    <label for="passwd" class="input-group-text"><{$bind_all_id_label|default:''|escape}></label>
                    <input type="text" id="passwd" name="passwd" class="form-control validate[required]" placeholder="<{$smarty.const._MA_TADLOGIN_SET_PASSWORD}>">
                    <button type="submit" class="btn btn-warning" name="op" value="change_all_pass"><{$smarty.const._MA_TADLOGIN_BIND_ID}></button>
                </div>
            </form>
        <{/if}>
    </div>
    <div class="col-sm-5">
        <form action="ps_tool.php" method="post" id="searchForm" enctype="multipart/form-data">
            <div class="input-group">
                <label for="keyword" class="input-group-text"><{$smarty.const._MA_TADLOGIN_KEYWORD}></label>
                <input type="text" id="keyword" name="keyword" class="form-control" value="<{$keyword|default:''|escape}>" placeholder="<{$smarty.const._MA_TADLOGIN_KEYWORD_DESC}>">
                <button type="submit" class="btn btn-primary"><{$smarty.const._TAD_SEARCH}></button>
            </div>
        </form>
    </div>
</div>

<table class="table table-bordered table-hover table-striped table-sm mt-3">
    <caption class="visually-hidden"><{$smarty.const._MA_TADLOGIN_MANAGE_PASSWORD}></caption>
    <thead>
        <tr>
            <th scope="col"><{$smarty.const._MA_TADLOGIN_NAME}></th>
            <th scope="col"><{$smarty.const._MA_TADLOGIN_UNAME}></th>
            <th scope="col">Email</th>
            <th scope="col"><{$smarty.const._MA_TADLOGIN_LAST_LOGIN}></th>
            <th scope="col"><{$smarty.const._MA_TADLOGIN_HASHED_DATE}></th>
            <th scope="col"><{$smarty.const._MA_TADLOGIN_SCHOOLCODE}></th>
        </tr>
    </thead>
    <tbody>
    <{foreach from=$data key=k item=user name=data}>
        <tr>
            <td><{$user.name|escape}></td>
            <td><{$user.uname|escape}></td>
            <td><{$user.email|escape}></td>
            <td><{$user.last_login_text|default:''|escape}></td>
            <td>
                <{if $user.hashed_date=='0000-00-00 00:00:00'}>
                    <i class="fa fa-pen-to-square" aria-hidden="true"></i>
                    <span class="c n editable" data-type="text" data-pk="<{$user.uname|escape}>" data-params="{op: 'change_pass', XOOPS_TOKEN_REQUEST: '<{$ajax_token|default:''|escape}>'}" data-value=""><{$smarty.const._MA_TADLOGIN_CHANGE_BINDING_PASSWORD}></span>
                <{else}>
                    <{$user.hashed_date|escape}>
                    <i class="fa fa-pen-to-square" aria-hidden="true"></i>
                    <span class="c n editable" data-type="text" data-pk="<{$user.uname|escape}>" data-params="{op: 'change_pass', XOOPS_TOKEN_REQUEST: '<{$ajax_token|default:''|escape}>'}" data-value=""><{$smarty.const._MA_TADLOGIN_MODIFY_PASSWORD}></span>
                <{/if}>
            </td>
            <td><{$user.user_intrest|escape}></td>
        </tr>
    <{/foreach}>
    </tbody>
</table>
<{$bar|default:''}>
