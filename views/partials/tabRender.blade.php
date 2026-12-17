<div class="tab-page {{$tabId}}Tab" id="{{$tabId}}Tab">
    <h2 class="tab">
        @if(!\Seiger\sCommerce\Services\ManagerAccess::isRead($tabId) && str_starts_with($fullUrl, \Seiger\sCommerce\Facades\sCommerce::moduleUrl()))
        <a href="#" data-url="{{$fullUrl}}" onclick="submitManagerAction(this.dataset.url); return false;">
        @else
        <a onclick="tabSave(@js($saveUri));" href="{{$fullUrl}}">
        @endif
            <span><i class="{{$tabIcon}}" data-tooltip="{!!$tabHelp!!}"></i> {{$tabName}}</span>
        </a>
    </h2>
    <script>tpResources.addTabPage(document.getElementById('{{$tabId}}Tab'));</script>
    @if($tabTpl && $get == $tabId)@includeIf($tabTpl)@endif
</div>
