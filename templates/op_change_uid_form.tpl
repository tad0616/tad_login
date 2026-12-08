<h3 class="my"><{$smarty.const._MA_TADLOGIN_ABOUT_CHANGE_UID}></h3>
<div class="alert alert-info">
    <{$smarty.const._MA_TADLOGIN_ABOUT_CHANGE_UID_DESC}>
</div>

<h3 class="my"><{$smarty.const._MA_TADLOGIN_PICK_TWO_UESER}></h3>
<div class="alert alert-success">
    <{$smarty.const._MA_TADLOGIN_ABOUT_CHANGE_UID_TODO}>
</div>
<form action="change_uid.php" method="post" enctype="multipart/form-data" class="mb-3">
    <div class="input-group">
        <label for="change_uid_keyword" class="input-group-text"><{$smarty.const._MA_TADLOGIN_REAL_NAME_SEARCH}></label>
        <input type="text" id="change_uid_keyword" name="keyword" class="form-control" value="<{$keyword|default:''|escape}>" placeholder="<{$smarty.const._MA_TADLOGIN_KEYWORD_REAL_NAME}>">
        <button type="submit" class="btn btn-primary"><{$smarty.const._TAD_SEARCH}></button>
    </div>
</form>

<form action="change_uid.php" method="post" id="myForm" enctype="multipart/form-data">
    <{$token_form|default:''}>
    <table class="table table-bordered table-hover table-striped table-sm">
        <caption class="visually-hidden"><{$smarty.const._MA_TADLOGIN_PICK_TWO_UESER}></caption>
        <thead>
            <tr>
                <th scope="col">uid</th>
                <th scope="col"><{$smarty.const._MA_TADLOGIN_NAME}></th>
                <th scope="col"><{$smarty.const._MA_TADLOGIN_UNAME}></th>
                <th scope="col">Email</th>
                <th scope="col"><{$smarty.const._MA_TADLOGIN_LAST_LOGIN}></th>
                <th scope="col"><{$smarty.const._MA_TADLOGIN_SCHOOLCODE}></th>
            </tr>
        </thead>
        <tbody>
        <{foreach from=$data key=k item=user name=data}>
            <tr>
                <td>
                    <div class="form-check form-check-inline" style="position: relative;">
                        <input class="form-check-input validate[required, minCheckbox[2], maxCheckbox[2]]" type="checkbox" name="change_uid[]" id="change_uid_<{$user.uid|escape}>" value="<{$user.uid|escape}>">
                        <label class="form-check-label" for="change_uid_<{$user.uid|escape}>"><{$user.uid|escape}></label>
                    </div>
                </td>
                <td><{$user.name|escape}></td>
                <td><{$user.uname|escape}></td>
                <td><{$user.email|escape}></td>
                <td><{$user.last_login_text|default:''|escape}></td>
                <td><{$user.user_intrest|escape}></td>
            </tr>
        <{/foreach}>
        </tbody>
    </table>
    <div class="bar">
        <input type="hidden" name="op" value="change_uid">
        <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SUBMIT}></button>
    </div>
</form>
<{$bar|default:''}>
