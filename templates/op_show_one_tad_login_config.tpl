
<h2 class="text-center"><{$title|default:''|escape}></h2>
<hr>

<div class="row mb-3">
    <!--群組-->
    <div class="col-sm-3 text-end">
        <{$smarty.const._MA_TADLOGIN_GROUP_ID}>
    </div>
    <div class="col-sm-9">
        <{$group_id|default:''|escape}>
    </div>
</div>

<div class="row mb-3">
    <!--學校代碼或Email-->
    <div class="col-sm-3 text-end">
        <{$smarty.const._MA_TADLOGIN_ITEM}>
    </div>
    <div class="col-sm-9">
        <div class="p-3 bg-light border rounded">
            <{$item|default:''|escape}>
        </div>
    </div>
</div>