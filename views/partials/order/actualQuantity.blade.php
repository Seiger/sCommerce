@if(isset($product['actual_quantity']))
    <div class="small">@lang('sCommerce::global.actual_quantity'): <b>{{\Seiger\sCommerce\Services\MeasuredQuantity::label(\Seiger\sCommerce\Services\MeasuredQuantity::effective($product), $lineRules)}}</b></div>
@endif
@if(!empty($actualQuantityNonce) && is_string($product['line_key'] ?? null))
    <div class="small mt-1 product-actual" data-line-key="{{$product['line_key']}}" data-nonce="{{$actualQuantityNonce}}" data-order="{{(int)$item->id}}"
         data-url="{{sCommerce::moduleUrl()}}&get=orderActualQuantitySave">
        <label class="mb-0" data-tooltip="@lang('sCommerce::global.actual_quantity_help')">@lang('sCommerce::global.actual_quantity'):
            <input type="number" class="form-control d-inline-block product-actual-amount" style="width: 100px;" min="0"
                   step="{{\Seiger\sCommerce\Services\MeasuredQuantity::toPriceUnits(1, $lineRules->unitFactor)}}"
                   value="{{isset($product['actual_quantity']) ? \Seiger\sCommerce\Services\MeasuredQuantity::toPriceUnits((int)$product['actual_quantity'], $lineRules->unitFactor) : ''}}"></label>
        <label class="mb-0 ms-1"><input type="checkbox" class="product-actual-over"> @lang('sCommerce::global.actual_quantity_over_tolerance')</label>
        <button type="button" class="btn btn-sm btn-secondary product-actual-save">@lang('sCommerce::global.actual_quantity_save')</button>
    </div>
@endif
