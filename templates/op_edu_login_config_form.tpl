<div class="alert alert-info">
    redirect uri: <{$xoops_url|escape}>/modules/tad_login/edu_callback.php
</div>

<form action="oidc.php" method="post" id="myForm" enctype="multipart/form-data">
    <{foreach from=$all_oidc key=unit item=oidc}>
        <div class="row mb-3">
            <label for="oidc_<{$unit|escape}>_clientid" class="col-form-label text-md-end col-sm-2">
                <{$oidc.title|escape}>
            </label>
            <div class="col-sm-5">
                <input type="text" id="oidc_<{$unit|escape}>_clientid" name="oidc[<{$unit|escape}>][clientid]" class="form-control" value="<{$oidc_setup.$unit.clientid|default:''|escape}>" placeholder="<{$oidc.title|escape}> <{$smarty.const._MA_TADLOGIN_CLIENTID}>" aria-label="<{$oidc.title|escape}> <{$smarty.const._MA_TADLOGIN_CLIENTID}>">
            </div>
            <div class="col-sm-5">
                <input type="text" id="oidc_<{$unit|escape}>_clientsecret" name="oidc[<{$unit|escape}>][clientsecret]" class="form-control" value="<{$oidc_setup.$unit.clientsecret|default:''|escape}>" placeholder="<{$oidc.title|escape}> <{$smarty.const._MA_TADLOGIN_CLIENTSECRET}>" aria-label="<{$oidc.title|escape}> <{$smarty.const._MA_TADLOGIN_CLIENTSECRET}>">
            </div>
        </div>
    <{/foreach}>
    <{foreach from=$all_oidc2 key=unit item=oidc}>
        <!--學校代碼或Email-->
        <div class="row mb-3">
            <label for="oidc_<{$unit|escape}>_clientid" class="col-form-label text-md-end col-sm-2">
                <{$oidc.title|escape}>
            </label>
            <div class="col-sm-5">
                <input type="text" id="oidc_<{$unit|escape}>_clientid" name="oidc[<{$unit|escape}>][clientid]" class="form-control" value="<{$oidc_setup.$unit.clientid|default:''|escape}>" placeholder="<{$oidc.title|escape}> <{$smarty.const._MA_TADLOGIN_CLIENTID}>" aria-label="<{$oidc.title|escape}> <{$smarty.const._MA_TADLOGIN_CLIENTID}>">
            </div>
            <div class="col-sm-5">
                <input type="text" id="oidc_<{$unit|escape}>_clientsecret" name="oidc[<{$unit|escape}>][clientsecret]" class="form-control" value="<{$oidc_setup.$unit.clientsecret|default:''|escape}>" placeholder="<{$oidc.title|escape}> <{$smarty.const._MA_TADLOGIN_CLIENTSECRET}>" aria-label="<{$oidc.title|escape}> <{$smarty.const._MA_TADLOGIN_CLIENTSECRET}>">
            </div>
        </div>
    <{/foreach}>
    <div class="text-center">
        <!--編號-->
        <{$token_form|default:''}>
        <input type="hidden" name="op" value="save_tad_login_edu_config">
        <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}></button>
    </div>
</form>