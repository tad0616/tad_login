<script type="text/javascript">
    $(function(){
        <{if $type=="email"}>
            $("#kind_schoolcode").hide();
            $("#kind_email").show();
        <{else}>
            $("#kind_schoolcode").show();
            $("#kind_email").hide();
        <{/if}>

        $("#type").on('change', function() {
            if($("#type").val()=="email"){
                $("#kind_schoolcode").hide();
                $("#kind_email").show();
            }else{
                $("#kind_schoolcode").show();
                $("#kind_email").hide();
            }
        });
    });
</script>

<form action="<{$action|default:''|escape}>" method="post" id="myForm" enctype="multipart/form-data">

    <!--學校代碼或Email-->
    <div class="row mb-3">
        <div class="col-sm-2">
            <label for="type" class="visually-hidden"><{$smarty.const._MA_TADLOGIN_ITEM}></label>
            <select name="type" id="type" class="form-select">
                <option value="email" <{if $type=="email"}>selected<{/if}>><{$smarty.const._MA_TADLOGIN_EMAIL}></option>
                <option value="schoolcode" <{if $type!="email"}>selected<{/if}>><{$smarty.const._MA_TADLOGIN_SCHOOLCODE}></option>
            </select>
        </div>

        <div class="col-sm-2" id="kind_schoolcode">
            <label for="item_schoolcode" class="visually-hidden"><{$smarty.const._MA_TADLOGIN_SCHOOLCODE}></label>
            <input type="text" name="item_schoolcode" id="item_schoolcode" class="form-control" value="<{$item|default:''|escape}>" placeholder="<{$smarty.const._MA_TADLOGIN_SCHOOLCODE}>">
        </div>

        <div class="col-sm-2" id="kind_email">
            <label for="item_email" class="visually-hidden"><{$smarty.const._MA_TADLOGIN_EMAIL}></label>
            <textarea name="item_email" id="item_email" rows="3" class="form-control" placeholder="<{$smarty.const._MA_TADLOGIN_EMAIL_DESC}>"><{$item|default:''|escape}></textarea>
        </div>

        <label for="kind_schoolcode_select" class="col-sm-1 col-form-label text-end">
            <{$smarty.const._MA_TADLOGIN_JOB}>
        </label>
        <div class="col-sm-2">
            <select name="kind_schoolcode" id="kind_schoolcode_select" class="form-select">
                <option value="" <{if $kind=="email" or $kind==""}>selected<{/if}>></option>
                <option value="teacher" <{if $kind=="teacher"}>selected<{/if}>><{$smarty.const._MA_TADLOGIN_TEACHER}></option>
                <option value="student" <{if $kind=="student"}>selected<{/if}>><{$smarty.const._MA_TADLOGIN_STUDENT}></option>
            </select>
        </div>

        <!--群組-->
        <label for="group_id" class="col-sm-1 col-form-label text-end">
            <{$smarty.const._MA_TADLOGIN_GROUP_ID}>
        </label>
        <div class="col-sm-3">
            <{$group_menu|default:''}>
        </div>

        <div class="col-sm-1 text-center">
            <!--編號-->
            <{$token_form|default:''}>
            <input type="hidden" name="config_id" value="<{$config_id|default:''|escape}>">
            <input type="hidden" name="op" value="<{$next_op|default:''|escape}>">
            <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-disk" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}></button>
        </div>
    </div>
</form>