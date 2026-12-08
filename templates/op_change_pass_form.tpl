<h2><{$smarty.const._MD_TADLOGIN_CHANGE_PASSEOWD}></h2>
<form action="<{$xoops_url|escape}>/modules/tad_login/index.php" method="post" id="myForm" enctype="multipart/form-data">
    <{$token_form|default:''}>
    <div class="alert alert-info">
        <ol style="line-height: 2.5rem;">
            <{if !$hashed_date}>
                <li><{$smarty.const._MD_TADLOGIN_EDIT_PASSEOWD_DESC1}>
                    <div class="input-group input-group-lg">
                        <label for="newpass" class="input-group-text"><{$smarty.const._MD_TADLOGIN_EDIT_PASSEOWD}></label>
                        <input type="text" id="newpass" name="newpass" class="form-control validate[required]" placeholder="<{$set_password_placeholder|default:''|escape}>">
                        <input type="hidden" name="op" value="change_pass">
                        <button type="submit" class="btn btn-dark" style="min-height:44px;"><{$smarty.const._MD_TADLOGIN_COMPLETE_BINDING}></button>
                    </div>
                </li>
                <li><{$smarty.const._MD_TADLOGIN_EDIT_PASSEOWD_DESC2}></li>
                <li>
                    <{$smarty.const._MD_TADLOGIN_AFTER_BINDING}>
                    <img src="<{$xoops_url|escape}>/modules/tad_login/images/tad_login1.png" alt="<{$smarty.const._MD_TADLOGIN_LOGIN_ICON}>" style="display: block; float:right; margin:6px;">
                    <ul>
                        <li><{$smarty.const._MD_TADLOGIN_EDIT_PASSEOWD_DESC3}></li>
                        <li><{$edit_password_desc4|default:''}></li>
                        <li><{$smarty.const._MD_TADLOGIN_EDIT_PASSEOWD_DESC5}><br><a href="<{$xoops_url|escape}>/modules/tad_login/"><{$xoops_url|escape}>/modules/tad_login/</a></li>
                    </ul>
                </li>
                <li><{$smarty.const._MD_TADLOGIN_EDIT_PASSEOWD_DESC6}></li>
            <{else}>
                <li><{$smarty.const._MD_TADLOGIN_EDIT_PASSEOWD_DESC7}><{$hashed_date|default:''|escape}>
                    <div class="input-group input-group-lg">
                        <label for="newpass" class="input-group-text"><{$smarty.const._MD_TADLOGIN_MODIFY_PASSEOWD}></label>
                        <input type="text" id="newpass" name="newpass" class="form-control validate[required]" placeholder="">
                        <input type="hidden" name="op" value="change_pass">
                        <button type="submit" class="btn btn-dark" style="min-height:44px;"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._MD_TADLOGIN_COMPLETE_MODIFY}></button>
                    </div>
                </li>
                <li><{$edit_password_desc8|default:''}></li>
            <{/if}>
        </ol>
    </div>
</form>