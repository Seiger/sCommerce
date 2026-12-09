@php
    use Seiger\sCommerce\Models\sOrder;

    $userInfo = $item->user_info ?? [];
    if (!is_array($userInfo)) {
        $userInfo = json_decode((string)$userInfo, true);
    }
    $userInfo = is_array($userInfo) ? $userInfo : [];

    $userFullName = preg_replace('/\s+/u', ' ', trim(html_entity_decode(implode(' ', [$userInfo['first_name'] ?? '', $userInfo['middle_name'] ?? '', $userInfo['last_name'] ?? '']), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $userId = (int)($item?->user_id ?? 0);
    // Read-only `meta` as dotted key/value pairs, e.g. booking.date or integration.environment.
    $metaRows = [];
    $flattenMeta = static function (array $values, string $prefix) use (&$flattenMeta, &$metaRows): void {
        foreach ($values as $key => $value) {
            $path = $prefix === '' ? (string)$key : $prefix . '.' . $key;
            if (is_array($value) && $value !== [] && !array_is_list($value)) {
                $flattenMeta($value, $path);
            } else {
                $metaRows[$path] = is_array($value) ? implode(', ', array_map(static fn ($v) => is_scalar($v) ? (string)$v : json_encode($v), $value))
                    : (is_bool($value) ? ($value ? 'true' : 'false') : (string)($value ?? ''));
            }
        }
    };
    $flattenMeta(is_array($item->meta ?? null) ? $item->meta : [], '');
    $isTestOrder = $item->exists && $item->isTest();
@endphp
<form id="form" name="form" method="post" enctype="multipart/form-data" action="{{sCommerce::moduleUrl()}}&get={{isset($repeatSourceId) ? 'orderRepeatSave' : 'orderSave'}}" onsubmit="documentDirty=false;">
    @csrf
    @isset($repeatSourceId)
        <input type="hidden" name="repeat_from" value="{{$repeatSourceId}}">
        <input type="hidden" name="repeat_token" value="{{$repeatToken}}">
        <div class="alert alert-info">{{__('sCommerce::global.repeat_draft', ['number' => $repeatSourceId])}}</div>
        <p data-repeat-feedback role="status" hidden></p>
    @endisset
    <input type="hidden" name="back" value="&get=order&i={{(int)request()->input('i', 0)}}"/>
    <input type="hidden" name="i" value="{{(int)request()->input('i', 0)}}"/>
    <input type="hidden" name="products_data" id="products-data" value="{{json_encode($item->products)}}"/>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md">
                <h3>
                    <b>@if($item->exists)#{{$item->order_number ?? $item->id}}@else @lang('sCommerce::global.order') @endif</b>
                    @if($item->is_quick) <span class="badge bg-super bg-seigerit"><i class="fas fa-clock"></i> @lang('sCommerce::global.one_click')</span>@endif
                    @if($isTestOrder) <span class="badge bg-warning text-dark" data-order-environment="test">@lang('sCommerce::global.test_badge')</span>@endif
                    <b>{{$userFullName}} {{$userInfo['phone'] ?? ''}}</b>
                </h3>
                @if(isset($domains[$item->domain]))
                    <p>
                        <span @class(['badge', 'domain-badge']) @style(['font-size:100%;', 'line-height:inherit;', 'background-color:'.($domains[$item->domain]->site_color ?? '#60a5fa')])>
                            {{$domains[$item->domain]->domain}}
                        </span>
                    </p>
                @endif
                @if($item->exists)
                <p>
                    <strong>@lang('sCommerce::global.created'):</strong>
                    @include('sCommerce::partials.orderStatus', ['status' => (int) $item->status, 'orderStatusLabel' => $item->created_at . ' — ' . sOrder::getOrderStatusName($item->status)])
                </p>
                @endif
                <p>
                    <strong>@lang('sCommerce::global.sum'):</strong>
                    <span @class(['badge', 'bg-paid' => $item->payment_status == sOrder::PAYMENT_STATUS_PAID, 'bg-pending' => $item->payment_status != sOrder::PAYMENT_STATUS_PAID])>
                        {{sCommerce::convertPrice($item->cost, $item->currency)}} &mdash; {{sOrder::getPaymentStatusName($item->payment_status)}}
                    </span>
                </p>
                @if(trim($item->comment ?? ''))
                    <p><strong>@lang('sCommerce::global.comment_to_order'):</strong> {{$item->comment}}</p>
                @endif
                @if(!empty($item->marketing))
                    @foreach($item->marketing as $tagKey => $tagValue)
                        <p><strong>{{sCommerce::marketingFields()[$tagKey] ?? $tagKey}}:</strong> {{$tagValue}}</p>
                    @endforeach
                @endif
                @if($metaRows)
                    <div data-order-meta>
                        <p class="mb-1"><strong>@lang('sCommerce::global.order_meta'):</strong></p>
                        @foreach($metaRows as $metaKey => $metaValue)
                            <p class="mb-1"><code>{{$metaKey}}</code>: {{$metaValue}}</p>
                        @endforeach
                    </div>
                @endif
                <p>
                    <strong>@lang('sCommerce::global.order_status'):</strong>
                    <select name="status" @disabled(isset($repeatSourceId) || ((int)$item->status === sOrder::ORDER_STATUS_DELETED && !\Seiger\sCommerce\Services\ManagerAccess::has('settings'))) @style(['display:inline-block', 'width:auto', 'margin-left:10px', 'padding:5px'])>
                        @foreach(sOrder::listOrderStatuses() as $sId => $sName)
                            @if((int)$sId !== sOrder::ORDER_STATUS_DELETED || (int)$item->status === (int)$sId || \Seiger\sCommerce\Services\ManagerAccess::has('settings'))
                            <option value="{{$sId}}" @if($sId == $item->status) selected @endif>{{$sName}}</option>
                            @endif
                        @endforeach
                    </select>
                </p>
                <div class="split my-3"></div>
            </div>
            <div class="col-md">
                <h3>@lang('sCommerce::global.payment_information')</h3>
                <p></p>
                <p><strong>@lang('sCommerce::global.order_currency'):</strong> {{$item->currency}}</p>
                <p><strong>@lang('sCommerce::global.order_cost'):</strong> {{$item->cost}}</p>
                <p><strong>@lang('sCommerce::global.payment_name'):</strong>@if(!$payment) @lang('sCommerce::global.not_selected_or_unknown') @else {{$payment['title']}}@endif</p>
                <p>
                    <strong>@lang('sCommerce::global.payment_status'):</strong>
                    <select name="payment_status" @disabled(isset($repeatSourceId) || !\Seiger\sCommerce\Services\ManagerAccess::has('scommerce_payment_record')) @style(['display:inline-block', 'width:auto', 'margin-left:10px', 'padding:5px'])>
                        @foreach(sOrder::listPaymentStatuses() as $psId => $psName)
                            @if(\Seiger\sCommerce\Services\ManagerAccess::paymentStatus((int)$item->payment_status, (int)$psId))<option value="{{$psId}}" @if($psId == $item->payment_status) selected @endif>{{$psName}}</option>@endif
                        @endforeach
                    </select>
                </p>
                <div class="split my-3"></div>
            </div>
            <div class="col-md">
                <h3>@lang('sCommerce::global.shipping_information')</h3>
                <p><strong>@lang('sCommerce::global.delivery_name'):</strong>@if(!$delivery) @if(($item->delivery_info['required'] ?? true) === false) @lang('sCommerce::global.delivery_not_required') @else @lang('sCommerce::global.not_selected_or_unknown') @endif @else {{$delivery['title']}}@endif</p>
                @if($delivery)
                    <p><strong>@lang('sCommerce::global.shipping_cost'):</strong> {{sCommerce::convertPrice(floatval($item->delivery_info['cost'] ?? 0), $item->currency)}}</p>
                    @if(is_string($item->delivery_info['method'] ?? null) && isset($item->delivery_info[$item->delivery_info['method']]) && is_array($item->delivery_info[$item->delivery_info['method']]))
                        @foreach($item->delivery_info[$item->delivery_info['method']] as $key => $value)
                            @php
                                $translatedKey = __('sCommerce::global.' . $key);
                                $displayValue = is_array($value) ? (json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '')
                                    : (is_bool($value) ? ($value ? 'true' : 'false') : (is_scalar($value) ? (string)$value : ''));
                            @endphp
                            <p><strong>{{$translatedKey !== 'sCommerce::global.' . $key ? $translatedKey : $key}}:</strong> {{$displayValue}}</p>
                        @endforeach
                    @endif
                @endif
                <div class="split my-3"></div>
            </div>
        </div>
        @if($item->exists && !empty($shipmentPanel))
            @include('sCommerce::partials.orderShipments', ['panel' => $shipmentPanel])
        @endif
        @if($item->exists && (count($paymentPanel['rows'] ?? [])|| count($paymentPanel['operations'] ?? []) || count($paymentPanel['orderActions'] ?? []) || \Seiger\sCommerce\Payment\PaymentSchedule::of($item)))
            @include('sCommerce::partials.orderPayments', ['panel' => $paymentPanel ?? ['rows' => [], 'operations' => []]])
        @endif
        <div class="row">
            <div class="col-md-4">
                <h3 class="d-flex justify-content-between align-items-center">
                    <span>@lang('sCommerce::global.customer_information')</span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="open-edit-customer-modal" title="@lang('global.edit')">
                        <i class="fa fa-pencil"></i> <span>@lang('global.edit')</span>
                    </button>
                </h3>
                <p>
                    <strong>@lang('global.user_full_name'):</strong>
                    @if($userId > 0)
                        <a href="/manager/index.php?a=88&id={{$userId}}" target="_blank">
                            {{$userFullName ?: '—'}}
                        </a>
                    @else
                        {{$userFullName ?: '—'}}
                    @endif
                </p>
                <p><strong>@lang('global.user_phone'):</strong> {{$userInfo['phone'] ?? '—'}}</p>
                <p><strong>@lang('global.user_email'):</strong> {{$userInfo['email'] ?? '—'}}</p>
                @if(isset($userInfo['recipient_person']) || isset($userInfo['recipient_phone'])))
                    <p style="margin-bottom:0"><strong style="color:red;text-transform:uppercase">@lang('sCommerce::global.recipient')</strong></p>
                    <p>{{$userInfo['recipient_person'] ?? ''}}<br>{{$userInfo['recipient_phone'] ?? ''}}</p>
                @endif
                <div class="split my-3"></div>
            </div>
            <div class="col-md-8">
                <h3>@lang('sCommerce::global.comments_and_notes')</h3>
                <textarea name="note" class="form-control" rows="4" placeholder="@lang('sCommerce::global.add_comment')"></textarea>
                @foreach(array_reverse($item->manager_notes) as $note)
                    <p>
                        <strong>{{$note['timestamp'] ?? ''}}:</strong>
                        @if((int)$note['user_id'] > 0)
                            <a href="/manager/index.php?a=88&id={{(int)$note['user_id']}}" target="_blank">{{evo()->getUserInfo((int)$note['user_id'])['username']}}</a>
                        @else
                            @lang('sCommerce::global.system')
                        @endif
                    </p>
                    <p>{!!$note['comment']!!}</p>
                @endforeach
                <div class="split my-3"></div>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">@lang('sCommerce::global.products_in_order')</h3>
        <button type="button" class="btn btn-primary" id="open-add-product-modal" onclick="openAddProductModal(); return false;">
            <i class="fa fa-plus"></i> @lang('sCommerce::global.add_product')
        </button>
    </div>
    <table class="table table-condensed table-hover sectionTrans scom-table" id="order-products-table">
        <thead>
        <tr>
            <th>@lang('sCommerce::global.product_name')</th>
            @if (sCommerce::config('product.show_field_sku', 1))<th>@lang('sCommerce::global.sku')</th>@endif
            <th>@lang('sCommerce::global.price')</th>
            <th>@lang('sCommerce::global.quantity')</th>
            <th>@lang('sCommerce::global.sum')</th>
            <th style="width: 80px;">@lang('global.onlineusers_action')</th>
        </tr>
        </thead>
        <tbody>
        @foreach($item->products as $index => $product)
            @php
                $info = '';
                $lineRules = \Seiger\sCommerce\Services\MeasuredQuantity::fromLine(is_array($product) ? $product : []);
                $linePrice = $lineRules->isMeasured() ? sCommerce::convertPriceNumber($product['price'], $item->currency, $item->currency) : 0.0;
            @endphp
            @foreach($product as $optionKey => $p)
                @if($optionKey !== 'allocation' && is_array($p) && isset($p['title']))
                    @php
                        $info .= '<br><b>' . htmlentities($p['title']) . ':</b> ' . htmlentities($p['label'] ?? '');
                    @endphp
                @endif
            @endforeach
            <tr data-product-index="{{$index}}" style="height: 42px;">
                <td>
                    <img src="{{$product['coverSrc']}}" class="product-thumbnail">
                    <a @if(trim($product['link'])) href="{{$product['link']}}" @endif target="_blank"><b>{{$product['title']}}</b></a>
                    @if(trim($info)){!!$info!!}@endif
                    @if(is_string($product['part_label'] ?? null) && $product['part_label'] !== '')<div class="small" data-product-part>{{$product['part_label']}}</div>@endif
                    @if((float)($product['deposit_unit'] ?? 0) > 0)
                        <div class="small" data-product-deposit>
                            @lang('sCommerce::global.container_deposit'): {{(int)($product['deposit_quantity'] ?? 0)}} × {{sCommerce::convertPrice((float)$product['deposit_unit'], $item->currency)}} = {{sCommerce::convertPrice((float)($product['deposit_amount'] ?? 0), $item->currency)}}
                            · <label>@lang('sCommerce::global.container_exchange'): <input type="number" min="0" max="{{(int)($product['quantity'] ?? 0)}}" step="1" class="form-control d-inline-block product-exchange" value="{{(int)($product['exchange_quantity'] ?? 0)}}" style="width: 70px;"></label>
                            @if((int)($product['deposit_returned_quantity'] ?? 0) > 0) · @lang('sCommerce::global.container_returned'): {{(int)$product['deposit_returned_quantity']}}@endif
                        </div>
                    @endif
                </td>
                @if (sCommerce::config('product.show_field_sku', 1))<td>{{$product['sku']}}</td>@endif
                @if($lineRules->isMeasured())
                    {{-- Measured lines: entered in the price unit, stored in base units, labelled in the manager's language. --}}
                    <td>{{\Seiger\sCommerce\Services\MeasuredQuantity::unitPriceLabel(sCommerce::convertPrice($product['priceNumber'] ?? $product['priceAsFloat'] ?? $linePrice, $item->currency), $lineRules)}}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <input type="number" class="form-control product-amount" value="{{\Seiger\sCommerce\Services\MeasuredQuantity::toPriceUnits((int)$product['quantity'], $lineRules->unitFactor)}}"
                                   min="{{\Seiger\sCommerce\Services\MeasuredQuantity::toPriceUnits($lineRules->min, $lineRules->unitFactor)}}" step="{{\Seiger\sCommerce\Services\MeasuredQuantity::toPriceUnits($lineRules->step, $lineRules->unitFactor)}}"
                                   data-unit-factor="{{$lineRules->unitFactor}}" style="width: 110px;">
                            <small class="ms-1">{{\Seiger\sCommerce\Services\MeasuredQuantity::translate('unit_' . $lineRules->priceUnit)}}</small>
                        </div>
                        @if(isset($product['actual_quantity']))
                            <div class="small">@lang('sCommerce::global.actual_quantity'): <b>{{\Seiger\sCommerce\Services\MeasuredQuantity::label(\Seiger\sCommerce\Services\MeasuredQuantity::effective($product), $lineRules)}}</b></div>
                        @endif
                        @if(!empty($actualQuantityNonce) && is_string($product['line_key'] ?? null))
                            <div class="small mt-1 product-actual" data-line-key="{{$product['line_key']}}" data-nonce="{{$actualQuantityNonce}}" data-order="{{(int)$item->id}}"
                                 data-url="{!!sCommerce::moduleUrl()!!}&get=orderActualQuantitySave">
                                <label class="mb-0" data-tooltip="@lang('sCommerce::global.actual_quantity_help')">@lang('sCommerce::global.actual_quantity'):
                                    <input type="number" class="form-control d-inline-block product-actual-amount" style="width: 100px;" min="0"
                                           step="{{\Seiger\sCommerce\Services\MeasuredQuantity::toPriceUnits(1, $lineRules->unitFactor)}}"
                                           value="{{isset($product['actual_quantity']) ? \Seiger\sCommerce\Services\MeasuredQuantity::toPriceUnits((int)$product['actual_quantity'], $lineRules->unitFactor) : ''}}"></label>
                                <label class="mb-0 ms-1"><input type="checkbox" class="product-actual-over"> @lang('sCommerce::global.actual_quantity_over_tolerance')</label>
                                <button type="button" class="btn btn-sm btn-secondary product-actual-save">@lang('sCommerce::global.actual_quantity_save')</button>
                            </div>
                        @endif
                    </td>
                    <td class="product-sum">{{sCommerce::convertPrice(\Seiger\sCommerce\Services\MeasuredQuantity::lineSum($product, $linePrice), $item->currency)}}</td>
                @else
                <td>{{sCommerce::convertPrice($product['price'])}}</td>
                <td>
                    <input type="number" name="products[{{$index}}][quantity]" class="form-control product-quantity" value="{{$product['quantity']}}" min="1" style="width: 70px;">
                </td>
                <td class="product-sum">{{sCommerce::convertPrice($product['quantity'] * sCommerce::convertPriceNumber($product['price'], $item->currency, $item->currency), $item->currency)}}</td>
                @endif
                <td>
                    <button type="button" class="btn btn-sm btn-danger remove-product" data-product-index="{{$index}}" title="@lang('global.delete')">
                        <i class="fa fa-trash"></i>
                    </button>
                </td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
        <tr>
            <td colspan="3" class="text-end"><strong>@lang('sCommerce::global.total'):</strong></td>
            <td><strong id="order-total">{{sCommerce::convertPrice($item->cost, $item->currency)}}</strong></td>
            <td></td>
        </tr>
        @php
            $depositTotal = \Seiger\sCommerce\Services\ContainerDeposit::total(is_array($item->products) ? $item->products : []);
        @endphp
        @if($depositTotal > 0)
        <tr data-order-deposit>
            <td colspan="3" class="text-end">@lang('sCommerce::global.container_deposit_included'):</td>
            <td>{{sCommerce::convertPrice($depositTotal, $item->currency)}}</td>
            <td></td>
        </tr>
        @endif
        @php
            $retailExcise = array_sum(array_map(static fn ($line) => is_array($line) && is_numeric($line['retail_excise_amount'] ?? null) ? (float)$line['retail_excise_amount'] : 0.0, is_array($item->products) ? $item->products : []));
        @endphp
        @if($retailExcise > 0)
        <tr data-order-retail-excise>
            <td colspan="3" class="text-end">@lang('sCommerce::global.retail_excise_included'):</td>
            <td>{{sCommerce::convertPrice($retailExcise, $item->currency)}}</td>
            <td></td>
        </tr>
        @endif
        </tfoot>
    </table>
    <div class="split my-3"></div>

    <!-- Edit customer info modal (updates order->user_info only) -->
    <div id="editCustomerModalBackdrop" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1060; display: none;"></div>
    <div id="editCustomerModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1070; display: none; overflow: auto;">
        <div class="modal-dialog" style="position: relative; margin: 30px auto; max-width: 640px; width: 90%;">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">@lang('sCommerce::global.customer_information')</h5>
                    <button type="button" class="close close-customer-modal-btn" aria-label="Close" style="cursor: pointer; float: right; font-size: 28px; font-weight: bold; line-height: 1; color: #000; opacity: 0.5;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">@lang('sCommerce::global.first_name')</label>
                            <input type="text" class="form-control" name="user_info[first_name]" value="{{e($userInfo['first_name'] ?? '')}}" maxlength="255">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">@lang('sCommerce::global.middle_name')</label>
                            <input type="text" class="form-control" name="user_info[middle_name]" value="{{e($userInfo['middle_name'] ?? '')}}" maxlength="255">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">@lang('sCommerce::global.last_name')</label>
                            <input type="text" class="form-control" name="user_info[last_name]" value="{{e($userInfo['last_name'] ?? '')}}" maxlength="255">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">@lang('sCommerce::global.phone')</label>
                            <input type="text" class="form-control" name="user_info[phone]" value="{{e($userInfo['phone'] ?? '')}}" maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">@lang('sCommerce::global.email')</label>
                            <input type="email" class="form-control" name="user_info[email]" value="{{e($userInfo['email'] ?? '')}}" maxlength="255">
                        </div>
                    </div>
                    <small class="text-muted">@lang('sCommerce::global.this_action_affects_only_order')</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-customer-modal-btn">@lang('global.cancel')</button>
                    <button type="button" class="btn btn-success" id="save-customer-info-btn">
                        <i class="fa fa-floppy-o"></i> <span>@lang('global.save')</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal backdrop -->
<div id="addProductModalBackdrop" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1040; display: none;"></div>

<!-- Modal for adding products -->
<div id="addProductModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1050; display: none; overflow: auto;">
    <div class="modal-dialog modal-lg" style="position: relative; margin: 30px auto; max-width: 800px; width: 90%;">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProductModalLabel">@lang('sCommerce::global.add_product')</h5>
                <button type="button" class="close close-modal-btn" aria-label="Close" style="cursor: pointer; float: right; font-size: 28px; font-weight: bold; line-height: 1; color: #000; opacity: 0.5;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="product-search">@lang('sCommerce::global.search_among_products')</label>
                    <input type="text" class="form-control" id="product-search" placeholder="@lang('sCommerce::global.sku') / @lang('sCommerce::global.product_name')">
                    <div id="product-search-results" class="mt-3" style="max-height: 400px; overflow-y: auto;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary close-modal-btn">@lang('global.cancel')</button>
            </div>
        </div>
    </div>
</div>

<div class="order-history">
    <h3>@lang('sCommerce::global.history_changes')</h3>
    <table class="history-table">
        <thead>
        <tr>
            <th>@lang('global.mgrlog_time')</th>
            <th>@lang('sCommerce::global.status')</th>
            <th>@lang('global.mgrlog_user')</th>
        </tr>
        </thead>
        <tbody>
        @foreach(array_reverse($item->history) as $history)
            <tr>
                <td>{{$history['timestamp'] ?? ''}}</td>
                <td>
                    @php
                        $historyFallback = array_diff_key($history, array_flip([
                            'timestamp',
                            'user_id',
                            'status',
                            'payment_status',
                            'products_updated',
                            'user_info_updated',
                        ]));
                        $historyFallbackKey = array_key_first($historyFallback);
                        $historyFallbackValue = $historyFallbackKey !== null ? $historyFallback[$historyFallbackKey] : null;
                    @endphp
                    @switch(true)
                        @case(isset($history['status']))
                            @include('sCommerce::partials.orderStatus', ['status' => (int) $history['status']])
                            @break
                        @case(isset($history['payment_status']))
                            <span @class(['badge', 'bg-paid' => (int)$history['payment_status'] == sOrder::PAYMENT_STATUS_PAID, 'bg-pending' => (int)$history['payment_status'] != sOrder::PAYMENT_STATUS_PAID])>
                                {{sOrder::getPaymentStatusName((int)$history['payment_status'])}}
                            </span>
                            @break
                        @case(isset($history['products_updated']) && $history['products_updated'])
                            <span class="badge bg-info">
                                @lang('sCommerce::global.products_in_order') @lang('sCommerce::global.changed')
                            </span>
                            @break
                        @case(isset($history['user_info_updated']))
                            <span class="badge bg-info">
                                @lang('sCommerce::global.customer_information') @lang('sCommerce::global.changed')
                            </span>
                            @break
                        @case(($history['action'] ?? null) === 'bulk_soft_delete')
                            <span class="badge bg-secondary">
                                @lang('sCommerce::global.order_history_deleted')
                            </span>
                            @break
                        @case($historyFallbackKey !== null)
                            <span class="badge bg-secondary">
                                {{$historyFallbackKey}}: {{is_scalar($historyFallbackValue) || $historyFallbackValue === null ? (string)$historyFallbackValue : json_encode($historyFallbackValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)}}
                            </span>
                            @break
                    @endswitch
                </td>
                <td>
                    @if((int)$history['user_id'] > 0)
                        <a href="/manager/index.php?a=88&id={{(int)$history['user_id']}}" target="_blank">{{evo()->getUserInfo((int)$history['user_id'])['username']}}</a>
                    @else
                        @lang('sCommerce::global.system')
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<style>
    .history-table {width: 100%; border-collapse: collapse;}
    .history-table th, .history-table td {padding: 8px; border: 1px solid #ddd;}
</style>

@push('scripts.bot')
    <div id="actions">
        <div class="btn-group">
            <a id="Button5" class="btn btn-secondary" href="{!!sCommerce::moduleUrl()!!}&get=orders{{request()->has('page') ? '&page=' . request()->page : ''}}">
                <i class="fa fa-times-circle"></i><span>@lang('sCommerce::global.to_list_orders')</span>
            </a>
            @if(\Seiger\sCommerce\Services\ManagerAccess::allows('orderSave'))
            <a id="Button1" class="btn btn-success" href="javascript:void(0);" onclick="saveForm('#form');">
                <i class="fa fa-floppy-o"></i>
                <span>@lang('global.save')</span>
            </a>
            @endif
        </div>
    </div>
    <script>
        // Automatic contrast text color for domain buttons
        $(document).ready(function() {
            function hexToRgb(hex) {
                hex = hex.replace('#', '');
                if (hex.length === 3) {
                    hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
                }
                return {
                    r: parseInt(hex.substr(0, 2), 16),
                    g: parseInt(hex.substr(2, 2), 16),
                    b: parseInt(hex.substr(4, 2), 16)
                };
            }

            function getContrastTextColor(r, g, b) {
                const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
                return luminance > 0.5 ? '#000000' : '#ffffff';
            }

            function setButtonTextColor(btn) {
                // Try to get color from inline style first
                const style = btn.getAttribute('style') || '';
                const match = style.match(/background-color:\s*([^;]+)/);
                if (match) {
                    const colorStr = match[1].trim();
                    if (colorStr.startsWith('#')) {
                        const rgb = hexToRgb(colorStr);
                        btn.style.color = getContrastTextColor(rgb.r, rgb.g, rgb.b);
                        return;
                    }
                }

                // Fallback: try computed style
                const bgColor = window.getComputedStyle(btn).backgroundColor;
                const rgbMatch = bgColor.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/);
                if (rgbMatch) {
                    const r = parseInt(rgbMatch[1]);
                    const g = parseInt(rgbMatch[2]);
                    const b = parseInt(rgbMatch[3]);
                    btn.style.color = getContrastTextColor(r, g, b);
                }
            }

            $('.domain-badge').each(function() {
                setButtonTextColor(this);
            });

            // Open add product modal function
            window.openAddProductModal = function() {
                console.log('openAddProductModal called'); // Debug
                $('#addProductModalBackdrop').show();
                $('#addProductModal').show();
                $('body').css('overflow', 'hidden');
            };

            // Also bind jQuery event as backup
            $('#open-add-product-modal').on('click', function(e) {
                e.preventDefault();
                openAddProductModal();
            });

            // Close modal handlers
            $(document).on('click', '.close-modal-btn', function(e) {
                e.preventDefault();
                $('#addProductModalBackdrop').hide();
                $('#addProductModal').hide();
                $('body').css('overflow', '');
            });

            $(document).on('click', '#addProductModalBackdrop', function(e) {
                if (e.target === this) {
                    $('#addProductModalBackdrop').hide();
                    $('#addProductModal').hide();
                    $('body').css('overflow', '');
                }
            });

            // Customer info modal handlers
            function openEditCustomerModal() {
                $('#editCustomerModalBackdrop').show();
                $('#editCustomerModal').show();
                $('body').css('overflow', 'hidden');
            }

            function closeEditCustomerModal() {
                $('#editCustomerModalBackdrop').hide();
                $('#editCustomerModal').hide();
                $('body').css('overflow', '');
            }

            $('#open-edit-customer-modal').on('click', function(e) {
                e.preventDefault();
                openEditCustomerModal();
            });

            $(document).on('click', '.close-customer-modal-btn', function(e) {
                e.preventDefault();
                closeEditCustomerModal();
            });

            $(document).on('click', '#editCustomerModalBackdrop', function(e) {
                if (e.target === this) {
                    closeEditCustomerModal();
                }
            });

            $('#editCustomerModal').on('input', 'input', function() {
                documentDirty = true;
            });

            $('#save-customer-info-btn').on('click', function(e) {
                e.preventDefault();
                if (typeof saveForm === 'function') {
                    saveForm('#form');
                } else {
                    $('#form').trigger('submit');
                }
            });

            @include('sCommerce::scripts.measuredQuantity')

            // Order products management
            let orderProducts = JSON.parse($('#products-data').val() || '[]');
            const orderId = @js((int) $item->id);
            const orderCurrency = @js($item->currency);

            // Update products data in hidden field
            function updateProductsData() {
                $('#products-data').val(JSON.stringify(orderProducts));
                documentDirty = true;
            }

            // Update products before form submit - make it global
            window.updateProductsBeforeSubmit = function() {
                updateProductsData();
            };

            // Also bind to form submit event
            $('#form').on('submit', function() {
                updateProductsData();
            });
            @isset($repeatSourceId)
                @include('sCommerce::scripts.orderRepeat')
            @endisset

            // Update product sum in row
            function updateProductSum(index) {
                const product = orderProducts[index];
                if (!product) return;

                // Extract numeric value from price string (handles currency symbols)
                const priceStr = product.price.toString().replace(/[^\d.,]/g, '').replace(',', '.');
                const price = parseFloat(priceStr) || 0;
                const quantity = parseInt(product.quantity) || 1;
                const sum = product.measure ? sCommerceMeasured.lineSum(product) : price * quantity;

                // Format sum - simple format for now, can be improved with sCommerce.convertPrice if available
                const $row = $(`tr[data-product-index="${index}"]`);
                $row.find('.product-sum').text(sum.toFixed(2) + ' ' + orderCurrency);
            }

            // Recalculate order total
            function recalculateTotal() {
                let total = 0;
                orderProducts.forEach(function(product) {
                    if (product.measure) {
                        total += sCommerceMeasured.lineSum(product);
                        return;
                    }
                    // Extract numeric value from price string (handles currency symbols)
                    const priceStr = product.price.toString().replace(/[^\d.,]/g, '').replace(',', '.');
                    const price = parseFloat(priceStr) || 0;
                    const quantity = parseInt(product.quantity) || 0;
                    total += price * quantity;
                });
                // Format total using the same format as sCommerce::convertPrice
                $('#order-total').text(total.toFixed(2) + ' ' + orderCurrency);
            }

            // Handle quantity change
            $(document).on('change', '.product-quantity', function() {
                const $input = $(this);
                const $row = $input.closest('tr');
                const index = parseInt($row.data('product-index'));
                const newQuantity = parseInt($input.val()) || 1;

                if (newQuantity < 1) {
                    $input.val(1);
                    orderProducts[index].quantity = 1;
                } else {
                    orderProducts[index].quantity = newQuantity;
                }

                updateProductSum(index);
                updateProductsData();
                recalculateTotal();
            });

            // Measured lines: the amount in the price unit becomes base units; the server validates the step.
            $(document).on('change', '.product-amount', function() {
                const index = parseInt($(this).closest('tr').data('product-index'));
                const quantity = sCommerceMeasured.parseAmount(String($(this).val()).replace(',', '.'), parseInt($(this).data('unit-factor')) || 1);
                if (!quantity) {
                    $(this).val(sCommerceMeasured.toUnits(parseInt(orderProducts[index].quantity) || 0, parseInt($(this).data('unit-factor')) || 1));
                    return;
                }
                orderProducts[index].quantity = quantity;
                updateProductSum(index);
                updateProductsData();
                recalculateTotal();
            });

            // Actual quantity of a cut or weighed line, saved on its own and reloaded.
            $(document).on('click', '.product-actual-save', async function() {
                const box = this.closest('.product-actual');
                const body = new FormData();
                body.set('_token', document.querySelector('meta[name="csrf-token"]')?.content || $('#form [name="_token"]').val() || '');
                body.set('order', box.dataset.order);
                body.set('nonce', box.dataset.nonce);
                body.set('line_key', box.dataset.lineKey);
                body.set('amount', String(box.querySelector('.product-actual-amount').value).replace(',', '.'));
                body.set('over_tolerance', box.querySelector('.product-actual-over')?.checked ? '1' : '0');
                this.disabled = true;
                try {
                    const response = await fetch(box.dataset.url, {method: 'POST', body, headers: {'X-Requested-With': 'XMLHttpRequest'}});
                    const data = await response.json();
                    if (response.ok && data.success) {
                        alertify.success(data.message);
                        window.setTimeout(function () { window.location.reload(); }, 800);
                        return;
                    }
                    alertify.error(String(data.message || ''));
                } catch (error) {
                    alertify.error(@json(__('sCommerce::global.bulk_status_error')));
                }
                this.disabled = false;
            });

            // Empty containers exchanged on a deposit line; the server recalculates the deposit and total.
            $(document).on('change', '.product-exchange', function() {
                const index = parseInt($(this).closest('tr').data('product-index'));
                const quantity = parseInt(orderProducts[index].quantity) || 0;
                const exchange = Math.max(0, Math.min(parseInt($(this).val()) || 0, quantity));
                $(this).val(exchange);
                orderProducts[index].exchange_quantity = exchange;
                updateProductsData();
            });

            // Remove product from order
            $(document).on('click', '.remove-product', function() {
                const index = $(this).data('product-index');
                if (confirm('@lang("sCommerce::global.confirm_delete_product")')) {
                    orderProducts.splice(index, 1);
                    updateProductsData();
                    $(this).closest('tr').remove();
                    // Reindex rows
                    $('#order-products-table tbody tr').each(function(i) {
                        $(this).attr('data-product-index', i);
                        $(this).find('.remove-product').attr('data-product-index', i);
                    });
                    recalculateTotal();
                }
            });

            // Product search
            let searchTimeout;
            $('#product-search').on('input', function() {
                clearTimeout(searchTimeout);
                const query = $(this).val();
                if (query.length < 2) {
                    $('#product-search-results').html('');
                    return;
                }
                searchTimeout = setTimeout(function() {
                    $.ajax({
                        url: '{!!sCommerce::moduleUrl()!!}&get=orderSearchProducts',
                        method: 'GET',
                        data: { search: query, currency: orderCurrency },
                        success: function(response) {
                            if (response.success && response.products) {
                                let html = '<div class="list-group">';
                                response.products.forEach(function(product) {
                                    const rules = product.measure ? JSON.stringify({measure: product.measure, factor: product.factor, price_per: product.price_per, quantity_min: product.quantity_min}).replace(/'/g, '&#39;') : '';
                                    html += '<a href="#" class="list-group-item list-group-item-action add-product-item" data-product-id="' + product.id + '" data-product-title="' + (product.title || '').replace(/'/g, "&#39;") + '" data-product-price="' + (product.price || '') + '" data-product-price-number="' + (product.priceNumber || 0) + '" data-product-cover="' + (product.coverSrc || '') + '" data-product-link="' + (product.link || '#') + '"' + (rules ? " data-product-rules='" + rules + "'" : '') + '>';
                                    html += '<div class="d-flex align-items-center">';
                                    html += '<img src="' + product.coverSrc + '" style="width: 50px; height: 50px; object-fit: cover; margin-right: 10px;">';
                                    html += '<div><strong>' + product.title + '</strong><br><small>' + product.sku + ' - ' + product.price + '</small></div>';
                                    html += '</div></a>';
                                });
                                html += '</div>';
                                $('#product-search-results').html(html);
                            } else {
                                $('#product-search-results').html('<div class="alert alert-info">@lang("sCommerce::global.no_products_found")</div>');
                            }
                        }
                    });
                }, 300);
            });

            // Add product to order
            $(document).on('click', '.add-product-item', function(e) {
                e.preventDefault();
                const $item = $(this);
                const product = {
                    id: $item.data('product-id'),
                    title: $item.data('product-title'),
                    price: $item.data('product-price'),
                    priceNumber: $item.data('product-price-number') || parseFloat($item.data('product-price').toString().replace(/[^\d.,]/g, '').replace(',', '.')) || 0,
                    coverSrc: $item.data('product-cover'),
                    link: $item.data('product-link'),
                    quantity: 1,
                    sku: $item.find('small').text().split(' - ')[0]
                };
                const measured = $item.data('product-rules');
                if (measured && measured.measure) {
                    // The server fills the rule keys of new lines; the minimum is the starting quantity.
                    Object.assign(product, measured, {quantity: measured.quantity_min || 1});
                }
                orderProducts.push(product);
                updateProductsData();

                // Add row to table
                const index = orderProducts.length - 1;
                const unitFactor = product.measure ? Math.max(1, Math.round((product.factor || 1) / (product.price_per || 1))) : 1;
                const productSum = (product.measure ? sCommerceMeasured.lineSum(product) : parseFloat(product.priceNumber || 0) * product.quantity).toFixed(2) + ' ' + orderCurrency;
                const row = '<tr data-product-index="' + index + '" style="height: 42px;">' +
                    '<td><img src="' + product.coverSrc + '" class="product-thumbnail">' +
                    '<a href="' + product.link + '" target="_blank"><b>' + product.title + '</b></a></td>' +
                    '<td>' + product.price + '</td>' +
                    (product.measure
                        ? '<td><input type="number" class="form-control product-amount" value="' + sCommerceMeasured.toUnits(product.quantity, unitFactor) + '" data-unit-factor="' + unitFactor + '" style="width: 110px;"></td>'
                        : '<td><input type="number" name="products[' + index + '][quantity]" class="form-control product-quantity" value="' + product.quantity + '" min="1" style="width: 70px;"></td>') +
                    '<td class="product-sum">' + productSum + '</td>' +
                    '<td><button type="button" class="btn btn-sm btn-danger remove-product" data-product-index="' + index + '" title="@lang("global.delete")"><i class="fa fa-trash"></i></button></td>' +
                    '</tr>';
                $('#order-products-table tbody').append(row);
                updateProductSum(index);
                recalculateTotal();
                $('#product-search').val('');
                $('#product-search-results').html('');
            });
        });
    </script>
@endpush
