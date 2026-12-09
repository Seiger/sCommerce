@php use Seiger\sCommerce\Models\sAttribute; @endphp
<h3>{{(int)request()->input('i', 0) == 0 ? __('sCommerce::global.new_product') : ($product->pagetitle ?? __('sCommerce::global.no_text'))}}</h3>
<div class="split my-3"></div>

<div class="row-col col-12">
    <form id="form" name="form" method="post" enctype="multipart/form-data" action="{!!$moduleUrl!!}&get=prodattributesSave" onsubmit="documentDirty=false;">
    @csrf
        <input type="hidden" name="back" value="&get=prodattributes&i={{(int)request()->input('i', 0)}}{{request()->has('page') ? '&page=' . request()->page : ''}}" />
        <input type="hidden" name="i" value="{{(int)request()->input('i', 0)}}" />
        <div class="row form-row">
            @php($prefix = 'attribute__')
            @foreach($attributes as $attribute)
                @switch($attribute->type)
                    @case(sAttribute::TYPE_ATTR_NUMBER)
                        @include('sCommerce::partials.attributeNumber')
                        @break
                    @case(sAttribute::TYPE_ATTR_CHECKBOX)
                        @include('sCommerce::partials.attributeCheckbox')
                        @break
                    @case(sAttribute::TYPE_ATTR_SELECT)
                        @php($options = $attribute->values->pluck('base', 'avid')->toArray())
                        @include('sCommerce::partials.attributeSelect')
                        @break
                    @case(sAttribute::TYPE_ATTR_MULTISELECT)
                        @php($options = $attribute->values->pluck('base', 'avid')->toArray())
                        @php($value = is_array($attribute->value) ? $attribute->value : [])
                        @include('sCommerce::partials.attributeMultiselect')
                        @break
                    @case(sAttribute::TYPE_ATTR_TEXT)
                        @php($value = json_decode($attribute->value ?? '', true) ?? [])
                        @include('sCommerce::partials.attributeText')
                        @break
                    @case(sAttribute::TYPE_ATTR_COLOR)
                        @php($options = $attribute->values->pluck('base', 'avid')->toArray())
                        @php($colors = $attribute->values->pluck('code', 'avid')->toArray())
                        @include('sCommerce::partials.attributeColor')
                        @break
                    @case(sAttribute::TYPE_ATTR_CUSTOM)
                        @php(View::getFinder()->setPaths([EVO_BASE_PATH . 'assets/modules/scommerce/attribute']))
                        @include($attribute->alias)
                        @break
                    @case(sAttribute::TYPE_ATTR_PRICE_RANGE)
                        @include('sCommerce::partials.attributePriceRange')
                        @break
                @endswitch
            @endforeach
        </div>
    </form>
</div>
<div class="split my-3"></div>

@push('scripts.bot')
    <div id="actions">
        <div class="btn-group">
            <a id="Button5" class="btn btn-secondary" href="{!!$moduleUrl!!}&get=products{{request()->has('page') ? '&page=' . request()->page : ''}}">
                <i class="fa fa-times-circle"></i><span>@lang('sCommerce::global.to_list_products')</span>
            </a>
            @if(\Seiger\sCommerce\Services\ManagerAccess::allows('prodattributesSave'))
            <a id="Button1" class="btn btn-success" href="javascript:void(0);" onclick="saveForm('#form');">
                <i class="fa fa-floppy-o"></i>
                <span>@lang('global.save')</span>
            </a>
            @endif
            @if(\Seiger\sCommerce\Services\ManagerAccess::allows('productDelete'))
            <a id="Button3" class="btn btn-danger" data-href="{!!$moduleUrl!!}&get=productDelete&i={{$product->id}}" data-delete="{{$product->id}}" data-name="{{$product->pagetitle}}">
                <i class="fa fa-trash"></i> <span>@lang('global.remove')</span>
            </a>
            @endif
        </div>
    </div>
@endpush
