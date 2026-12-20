@php
    use Seiger\sCommerce\Services\ContainerDeposit;
    use Seiger\sCommerce\Services\MeasuredQuantity;
    use Seiger\sCommerce\Services\OrderCostRecalculator;
    use Seiger\sCommerce\Services\OrderDetails;
    $deposit = ContainerDeposit::total($lines);
    $productCost = OrderCostRecalculator::productsCost($lines, $currency) - $deposit;
    $excise = array_sum(array_column($lines, 'retail_excise_amount'));
    $included = $shipping['payer'] === 'order' ? $shipping['cost'] : 0;
    $discount = abs((float)($item->totals['discount_gross'] ?? 0));
    $zeroDiscount = str_replace(number_format(0, (int)$currencyInfo['exp'], $currencyInfo['decimals'], ''), '0', $money(0));
    $other = round($item->cost - $productCost - $deposit + $discount - $included, 2);
    $columns = ['price' => __('sCommerce::global.price'), 'quantity' => __('sCommerce::global.quantity'), 'stock' => __('sCommerce::global.inventory'), 'discount' => __('sCommerce::order.discount'), 'sum' => __('sCommerce::global.sum')];
@endphp
<section class="sc-card so-products">
    <div class="so-bar">
        <h3>@lang('sCommerce::global.products_in_order')</h3>
        @if($canEdit)<button type="button" class="so-btn" data-open="products" aria-label="@lang('sCommerce::global.add_product')">@svg('tabler-plus')@lang('sCommerce::global.add')</button>@endif
    </div>
    <table id="order-products-table">
        <thead><tr>
            <th>@lang('sCommerce::global.product')</th>
            @foreach($columns as $key => $label)<th class="so-col-{{$key}}">{{$label}}</th>@endforeach
            @if($canEdit)<th class="so-col-delete">@lang('sCommerce::order.action')</th>@endif
        </tr></thead>
        <tbody>
            @foreach($lines as $index => $product)
                @include('sCommerce::partials.order.line')
            @endforeach
        </tbody>
    </table>
    <div class="so-empty" @if($lines) hidden @endif>@lang('sCommerce::global.no_data_found')</div>
    @if($canEdit)
        <template data-new-line><table><tbody>@include('sCommerce::partials.order.line', ['product' => ['quantity'=>1,'priceNumber'=>0], 'index' => -1])</tbody></table></template>
    @endif
    <div class="so-tail">
        @if($existing && !$item->deleted_at)
            <div class="so-documents">
                <h3>@lang('sCommerce::order.documents')</h3>
                <div class="so-inline">
                    <button type="button" class="so-btn" data-print>@svg('tabler-printer')@lang('sCommerce::order.print')</button>
                    @foreach((array)($item->manager_info['documents'] ?? []) as $title => $url)
                        @if(OrderDetails::url($url))<a class="so-btn" href="{{$url}}" target="_blank" rel="noopener noreferrer">@svg('tabler-download'){{$title}}</a>@endif
                    @endforeach
                </div>
            </div>
        @endif
        <div class="so-totals">
            <div class="so-row"><span>@lang('sCommerce::global.products')</span><span data-products-total>{{$money($productCost)}}</span></div>
            <div class="so-row"><span>@lang('sCommerce::order.discount')</span><span data-discount="{{$discount}}">{{$money(-$discount)}}</span></div>
            <div class="so-row"><span>@lang('sCommerce::global.delivery')</span><span data-shipping-total>{{$money($included)}}</span></div>
            <div class="so-row" data-deposit-row @if(!$deposit) hidden @endif><span>@lang('sCommerce::global.container_deposit')</span><span data-deposit>{{$money($deposit)}}</span></div>
            @if($excise > 0)<div class="so-row" data-order-retail-excise><span>@lang('sCommerce::global.retail_excise_included')</span><span data-excise="{{$excise}}">{{$money($excise)}}</span></div>@endif
            <div class="so-row" data-other-row @if(!$other) hidden @endif><span>@lang('sCommerce::order.adjustment')</span><span data-other data-base="{{$other}}">{{$money($other)}}</span></div>
            <div class="so-row so-grand"><strong>@lang('sCommerce::order.total')</strong><strong class="so-amount" data-total id="order-total">{{$money($item->cost)}}</strong></div>
        </div>
    </div>
</section>
