@php
    use Seiger\sCommerce\Services\MeasuredQuantity;
    use Seiger\sCommerce\Services\OrderDetails;
    $lineRules = MeasuredQuantity::fromLine($product);
    $measured = $lineRules->isMeasured();
    $factor = $measured ? $lineRules->unitFactor : 1;
    $qty = (int)$product['quantity'];
    $price = $product['priceNumber'] ?? $product['priceAsFloat'] ?? (is_numeric($product['price'] ?? null) ? $product['price'] : sCommerce::convertPriceNumber($product['price'] ?? 0, $currency, $currency));
    $stock = $orderInventory[$product['id'] ?? 0] ?? null;
    $lineDiscount = (float)($product['discount_amount'] ?? 0);
    $link = OrderDetails::url($product['link'] ?? '');
    $unit = $measured ? MeasuredQuantity::translate('unit_'.$lineRules->priceUnit) : __('sCommerce::global.pcs');
@endphp
<tr data-product-index="{{$index}}">
    <td class="so-item">
        <div class="so-line">
            <img src="{{OrderDetails::url($product['coverSrc'] ?? '') ?: '/assets/images/noimage.png'}}" alt="" width="40" height="40">
            <div>
                <a @if($link) href="{{$link}}" @endif target="_blank" rel="noopener" data-product-name>{{$product['title'] ?? '—'}}</a>
                @if($showSku)<div class="so-muted" data-sku>{{$product['sku'] ?? ''}}</div>@endif
                @foreach($product as $key => $option)
                    @if($key !== 'allocation' && is_array($option) && isset($option['title']))
                        <div class="so-muted">{{$option['title']}} · {{$option['label'] ?? ''}}</div>
                    @endif
                @endforeach
                @if(!empty($product['part_label']))<div data-product-part>{{$product['part_label']}}</div>@endif
                @if(($product['deposit_unit'] ?? 0) > 0)
                    <div data-product-deposit>@lang('sCommerce::global.container_deposit') <span data-line-deposit>{{$money($product['deposit_amount'] ?? 0)}}</span>
                        <label>@lang('sCommerce::global.container_exchange') <input type="number" min="0" max="{{$qty}}" step="1" class="product-exchange" value="{{(int)($product['exchange_quantity'] ?? 0)}}" @disabled(!$canEdit)></label>
                        @if(!empty($product['deposit_returned_quantity']))@lang('sCommerce::global.container_returned') {{(int)$product['deposit_returned_quantity']}}@endif
                    </div>
                @endif
                @if($measured)@include('sCommerce::partials.order.actualQuantity')@endif
            </div>
        </div>
    </td>
    <td class="so-col-price" data-label="{{$columns['price']}}"><span @if($measured) data-unit-price="{{MeasuredQuantity::unitPriceLabel('{price}', $lineRules)}}" @endif>{{$measured ? MeasuredQuantity::unitPriceLabel($money($price), $lineRules) : $money($price)}}</span></td>
    <td class="so-col-quantity" data-label="{{$columns['quantity']}}">
        <div>
            <div class="so-qty">
                @if($canEdit)<button type="button" data-step="-1" aria-label="−">@svg('tabler-minus')</button>@endif
                <input type="number" class="{{$measured ? 'product-amount' : 'product-quantity'}}" aria-label="{{$columns['quantity']}}"
                    data-factor="{{$factor}}" value="{{MeasuredQuantity::toPriceUnits($qty, $factor)}}"
                    min="{{MeasuredQuantity::toPriceUnits($measured ? $lineRules->min : 1, $factor)}}"
                    step="{{MeasuredQuantity::toPriceUnits($measured ? $lineRules->step : 1, $factor)}}" @disabled(!$canEdit)>
                @if($canEdit)<button type="button" data-step="1" aria-label="+">@svg('tabler-plus')</button>@endif
            </div>
            <small data-unit>{{$measured ? $unit : ''}}</small>
        </div>
    </td>
    <td class="so-col-stock" data-label="{{$columns['stock']}}"><span>{{isset($stock) ? MeasuredQuantity::toPriceUnits((int)$stock, $factor).' '.$unit : '—'}}</span></td>
    <td class="so-col-discount" data-label="{{$columns['discount']}}"><span>{{$lineDiscount === 0.0 ? $zeroDiscount : $money($lineDiscount)}}</span></td>
    <td class="so-col-sum" data-label="{{$columns['sum']}}"><span class="product-sum">{{$money(MeasuredQuantity::lineSum($product, (float)$price))}}</span></td>
    @if($canEdit)<td class="so-col-delete"><button type="button" class="so-link remove-product" aria-label="@lang('global.delete')" title="@lang('global.delete')">@svg('tabler-trash')</button></td>@endif
</tr>
