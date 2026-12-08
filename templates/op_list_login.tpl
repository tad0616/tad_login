<div class="d-flex flex-wrap gap-2">
<{foreach from=$auth_method item=openid}>
    <{if $openid|default:false}>
        <a href="<{$openid.url|escape}>" class="btn btn-outline-dark d-inline-flex flex-column align-items-center justify-content-between p-2" style="width:140px; min-height:180px;">
            <img src="<{$openid.logo|escape}>" alt="" class="img-fluid">
            <span class="text-center mt-2" style="white-space: normal;"><{$openid.text|escape}></span>
        </a>
    <{/if}>
<{/foreach}>
</div>
