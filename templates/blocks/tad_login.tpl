<{if $block.mode=='login'}>
    <{foreach from=$block.auth_method item=openid}>
        <{if $openid|default:false}>
            <{if $block.use_big!='1'}>
                <{if $block.show_text=='1'}><div class="d-grid gap-2"><{/if}>
                    <a href="<{$openid.url|escape}>" <{if $block.show_text!='1'}>aria-label="<{$openid.text|escape}>" title="<{$openid.text|escape}>"<{/if}> style="<{if $block.show_text=='1'}>width: 100%;<{elseif $block.show_btn=='1'}>width: 58px;<{else}>width: 48px;<{/if}> min-height: 48px; margin: 4px 2px; vertical-align: middle;<{if $block.show_btn!='1'}>display:inline-block;<{/if}>" <{if $block.show_btn=='1'}>class="btn btn-outline-dark <{if $block.show_text=='1'}>w-100<{/if}>"<{/if}>><img src="<{$openid.logo|escape}>" alt="" style="width: 32px; height: 32px; <{if $block.show_text=='1'}>float: left; margin-right:4px; white-space: normal;<{else}>margin:0;<{/if}>">
                    <{if $block.show_text=='1'}><span style="display:block; padding-top:6px;"><{$openid.text|escape}></span><span style="display:block; clear: both;"></span><{/if}>
                    </a>
                <{if $block.show_text=='1'}></div><{/if}>
            <{else}>
                <{if $block.show_btn!='1'}>
                    <div class="text-center mb-2">
                        <a href="<{$openid.url|escape}>" class="d-inline-block text-decoration-none">
                            <img src="<{$openid.logo|escape}>" alt="" class="img-fluid">
                            <div class="fw-bold mt-1"><{$openid.text|escape}></div>
                        </a>
                    </div>
                <{else}>
                    <div class="d-grid gap-2">
                        <a href="<{$openid.url|escape}>" <{if $block.show_text!='1'}>aria-label="<{$openid.text|escape}>" title="<{$openid.text|escape}>"<{/if}> class="btn btn-outline-dark w-100 bg-light text-dark">
                            <img src="<{$openid.logo|escape}>" alt="" class="img-fluid">
                            <{if $block.show_text=='1'}><span class="d-block text-center"><{$openid.text|escape}></span><{/if}>
                        </a>
                    </div>
                <{/if}>
            <{/if}>
        <{/if}>
    <{/foreach}>
<{/if}>
