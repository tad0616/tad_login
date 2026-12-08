<!-- 上標下格 -->
<div class="vtable">
    <ul class="vhead">
        <li><{$smarty.const._MA_TADLOGIN_ITEM}></li>
        <li><{$smarty.const._MA_TADLOGIN_JOB}></li>
        <li><{$smarty.const._MA_TADLOGIN_GROUP_ID}></li>
        <li><{$smarty.const._TAD_FUNCTION}></li>
    </ul>

    <{foreach from=$all_content item=data}>
        <ul>
            <li class="vcell"><{$smarty.const._MA_TADLOGIN_ITEM}></li>
            <li class="vm"><{$data.item|escape}></li>
            <li class="vcell"><{$smarty.const._MA_TADLOGIN_JOB}></li>
            <li class="vm"><{$data.kind|escape}></li>
            <li class="vcell"><{$smarty.const._MA_TADLOGIN_GROUP_ID}></li>
            <li class="vm"><span class="badge text-bg-dark me-1"><{$data.group_id|escape}></span><{$data.group_name|escape}></li>
            <li class="vcell"><{$smarty.const._TAD_FUNCTION}></li>
            <li class="vm">
                <button type="button" onclick="delete_tad_login_config_func(<{$data.config_id|escape}>);" class="btn btn-sm btn-danger" aria-label="<{$smarty.const._TAD_DEL}> <{$data.item|escape}>"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                <a href="<{$action|default:''|escape}>?op=tad_login_config_form&amp;config_id=<{$data.config_id|escape}>" class="btn btn-sm btn-warning" aria-label="<{$smarty.const._TAD_EDIT}> <{$data.item|escape}>"><i class="fa fa-pencil" aria-hidden="true"></i> <{$smarty.const._TAD_EDIT}></a>
            </li>
        </ul>
    <{/foreach}>
</div>


<div class="text-center" style="margin: 30px;">
    <a href="<{$action|default:''|escape}>?op=tad_login_config_form" class="btn btn-primary"><i class="fa fa-square-plus" aria-hidden="true"></i> <{$smarty.const._TAD_ADD}></a>
</div>
