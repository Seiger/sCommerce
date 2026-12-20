@php
    use Seiger\sCommerce\Models\sOrder;
    use Seiger\sCommerce\Services\ManagerAccess;
    use Seiger\sCommerce\Services\OrderDetails;
    $canChangeStatus = $canEdit && !isset($repeatSourceId) && ((int)$item->status !== sOrder::ORDER_STATUS_DELETED || ManagerAccess::has('settings'));
    if ($canChangeStatus) {
        $statusOptions = OrderDetails::statusOptions();
        if (!ManagerAccess::has('settings')) {
            unset($statusOptions[sOrder::ORDER_STATUS_DELETED]);
        }
    }
    $paymentLink = OrderDetails::url($item->payment_info['payment_link'] ?? $item->payment_info['payment_url'] ?? '');
@endphp
<div class="so-left">
    <div class="so-primary-cards">
        <section class="sc-card so-summary">
            <h3>@lang('sCommerce::order.info')</h3>
            <div class="so-row"><span>@svg('tabler-calendar')@lang('sCommerce::global.created')</span><time>{{OrderDetails::date($item->created_at)}}</time></div>
            <div class="so-row"><span>@svg('tabler-receipt-2')@lang('sCommerce::global.payment_order_total')</span><b class="so-amount" data-total>{{$money($item->cost)}}</b></div>
            <div class="so-row">
                <span>@svg('tabler-list')@lang('sCommerce::global.order_status')</span>
                <div class="so-status">
                    @if($canChangeStatus)
                        <select name="status" aria-label="@lang('sCommerce::global.order_status')">
                            @foreach($statusOptions as $id => $label)
                                <option value="{{$id}}" @selected((int)$item->status === (int)$id)>{{$label}}</option>
                            @endforeach
                        </select>
                        <button type="button" class="so-link so-status-trigger" role="combobox" aria-label="@lang('sCommerce::global.order_status')"
                                aria-expanded="false" aria-controls="order-status-list" hidden></button>
                        <div class="so-status-list" id="order-status-list" role="listbox" aria-label="@lang('sCommerce::global.order_status')" hidden>
                            @foreach($statusOptions as $id => $label)
                                <div role="option" id="order-status-{{$id}}" data-status="{{$id}}" aria-selected="{{(int)$item->status === (int)$id ? 'true' : 'false'}}">
                                    @include('sCommerce::partials.orderStatus', ['status' => $id, 'orderStatusLabel' => $label])
                                </div>
                            @endforeach
                        </div>
                    @else
                        @include('sCommerce::partials.orderStatus', ['status' => (int)$item->status])
                        <select name="status" disabled hidden aria-label="@lang('sCommerce::global.order_status')">
                            <option selected value="{{(int)$item->status}}">{{sOrder::getOrderStatusName((int)$item->status)}}</option>
                        </select>
                    @endif
                </div>
            </div>
        </section>
        <section class="sc-card so-customer">
            <div class="so-bar"><h3>@lang('sCommerce::global.customer_information')</h3>
                @if($canEdit)<button type="button" class="so-btn" data-open="customer">@svg('tabler-pencil')@lang('global.edit')</button>@endif
            </div>
            <div class="so-row"><span>@svg('tabler-user')@lang('sCommerce::order.fullname')</span>
                @if($item->user_id > 0)<a target="_blank" rel="noopener" href="/manager/index.php?a=88&id={{(int)$item->user_id}}" data-name>{{$fullName ?: '—'}}</a>
                @else<span data-name>{{$fullName ?: '—'}}</span>@endif
            </div>
            <div class="so-row"><span>@svg('tabler-phone')@lang('sCommerce::global.phone')</span><span data-contact="phone">{{$phone ?: '—'}}</span></div>
            <div class="so-row"><span>@svg('tabler-mail')@lang('sCommerce::global.email')</span><span data-contact="email">{{($userInfo['email'] ?? '') ?: '—'}}</span></div>
            <div data-recipient @if(!$hasRecipient) hidden @endif>
                <h4>@lang('sCommerce::order.recipient')</h4>
                <div class="so-row"><span>@svg('tabler-user')@lang('sCommerce::order.fullname')</span><span data-contact="recipient_person">{{$userInfo['recipient_person'] ?? '—'}}</span></div>
                <div class="so-row"><span>@svg('tabler-phone')@lang('sCommerce::global.phone')</span><span data-contact="recipient_phone">{{$userInfo['recipient_phone'] ?? '—'}}</span></div>
            </div>
        </section>
    </div>
    @if($extra || $fields || ($existing && $canEdit))
        <section class="sc-card so-extra">
            <div class="so-bar"><h3>@lang('sCommerce::order.fields')</h3>
                @if($canEdit && $existing)
                    <button type="button" class="so-btn" data-open="fields" aria-label="@lang('sCommerce::order.add_field')">
                        @svg('tabler-plus')<span class="so-wide">@lang('sCommerce::order.add_field')</span><span class="so-mobile">@lang('sCommerce::global.add')</span>
                    </button>
                @endif
            </div>
            @foreach($extra as $key => $value)
                @if(array_key_exists($key, $item->marketing ?? []))
                    <div class="so-row"><span>{{sCommerce::marketingFields()[$key] ?? $key}}</span><span>{{is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE)}}</span></div>
                @else
                    <div class="so-meta" data-order-meta><code>{{$key}}</code>: {{is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE)}}</div>
                @endif
            @endforeach
            <div data-fields>
                @foreach($fields as $key => $value)
                    <div class="so-row"><span>{{$key}}</span><span>{{$value}}</span></div>
                @endforeach
            </div>
        </section>
    @endif
</div>
<div class="so-right">
    <div class="so-financial-cards">
        <section class="sc-card so-payment">
            <div class="so-bar"><h3>@lang('sCommerce::order.payment')</h3>
                @if($canPay)<button type="button" class="so-btn" data-open="payment">@svg('tabler-pencil')@lang('global.edit')</button>@endif
            </div>
            <div class="so-row"><span>@svg('tabler-coins')@lang('sCommerce::global.order_currency')</span><span data-order-currency>{{$currency}}@if(trim($currencyInfo['symbol']) && trim($currencyInfo['symbol']) !== $currency) ({{trim($currencyInfo['symbol'])}})@endif</span></div>
            <div class="so-row"><span>@svg('tabler-receipt-2')@lang('sCommerce::order.due')</span><span data-due>{{$money($due)}}</span></div>
            <div class="so-row"><span>@svg('tabler-file-invoice')@lang('sCommerce::order.method')</span><span data-method>{{$paymentName}}</span></div>
            <div class="so-row">
                <span>@svg('tabler-clock')@lang('sCommerce::global.payment_status')</span>
                <button type="button" class="so-link scom-orders-payment scom-orders-payment--{{OrderDetails::paymentClass((int)$item->payment_status)}}" data-open="payment" data-payment-status name="payment_status" @disabled(!$canPay)>
                    <span>{{sOrder::getPaymentStatusName($item->payment_status)}}</span>@if($canPay)@svg('tabler-chevron-down')@endif
                </button>
            </div>
            @if($paid > 0 || ($paymentLink && $due > 0))
                <div class="so-separated">
                    @if($paid > 0)
                        <div class="so-row so-receipt">
                            <span>@svg('tabler-cash-banknote-plus')@if($paidAt)<time class="so-muted">{{OrderDetails::date($paidAt)}}</time>@endif
                                <span>@lang('sCommerce::global.payment_paid_total')</span>
                            </span>
                            <span class="so-paid">+<span data-paid>{{$money($paid)}}</span></span>
                        </div>
                    @endif
                    @if($paymentLink && $due > 0 && $item->allowsPaymentCollection())
                        <div class="so-row" data-link-row><a href="{{$paymentLink}}" target="_blank" rel="noopener noreferrer">@svg('tabler-cash-banknote')@lang('sCommerce::order.pay_link')</a>
                            <span class="so-inline"><span data-due>{{$money($due)}}</span><button class="so-link" type="button" data-copy="{{$paymentLink}}" aria-label="@lang('sCommerce::order.copy')">@svg('tabler-copy')</button></span>
                        </div>
                    @endif
                </div>
            @endif
            @if($existing && !$showPaymentPanel && !empty($paymentPanel['orderActions']))
                <details class="so-operations so-inline-action">
                    <summary class="so-btn" title="@lang('sCommerce::global.payment_record')" aria-label="@lang('sCommerce::global.payment_record')">@svg('tabler-cash-banknote-plus')</summary>
                    @include('sCommerce::partials.orderPayments', ['panel' => $paymentPanel])
                </details>
            @endif
        </section>
        <section class="sc-card so-delivery">
            <div class="so-bar"><h3>@lang('sCommerce::global.shipping_information')</h3>
                @if($canEdit && $existing && (!empty($orderDeliveryMethods) || $shipping['method']))<button type="button" class="so-btn" data-open="delivery">@svg('tabler-pencil')@lang('global.edit')</button>@endif
            </div>
            <div class="so-row"><span>@svg('tabler-truck-delivery')@lang('sCommerce::order.carrier')</span><span data-ship="method">{{$deliveryName}}</span></div>
            <div class="so-row"><span>@svg('tabler-map-pin')@lang('sCommerce::global.city')</span><span data-ship="city">{{$shipping['city'] ?: '—'}}</span></div>
            <div class="so-row"><span>@svg('tabler-package')@lang('sCommerce::order.point')</span><span data-ship="warehouse">{{$shipping['warehouse'] ?: '—'}}</span></div>
            <div class="so-row"><span>@svg('tabler-receipt-2')@lang('sCommerce::global.shipping_cost')</span><span data-ship="cost">{{$money($shipping['cost'])}}</span></div>
            <div class="so-row" data-tracking-row @if(!$shipping['tracking'] && $tracking) hidden @endif>
                <span>@svg('tabler-barcode')@lang('sCommerce::order.ttn')</span>
                <span class="so-inline"><span data-ship="tracking">{{$shipping['tracking'] ?: '—'}}</span>
                    <button class="so-link" type="button" data-copy="{{$shipping['tracking']}}" aria-label="@lang('sCommerce::order.copy')" @if(!$shipping['tracking']) hidden @endif>@svg('tabler-copy')</button>
                </span>
            </div>
            @foreach($tracking as $track)
                @if($track['number'] && $track['number'] !== $shipping['tracking'])
                    <div class="so-row"><span>@svg('tabler-barcode')@lang('sCommerce::order.ttn')</span>
                        <span class="so-inline">{{$track['number']}}<button type="button" class="so-link" data-copy="{{$track['number']}}" aria-label="@lang('sCommerce::order.copy')">@svg('tabler-copy')</button></span>
                    </div>
                @endif
            @endforeach
            @foreach((array)($item->delivery_info[$shipping['method']] ?? []) as $key => $value)
                @if(!in_array($key, ['warehouse','department','street','city','address','city_ref','warehouse_ref','tracking_number','trackingNumber','ttn','waybill','declaration','name','title'], true) && $value !== '')
                    <div class="so-row"><span>{{__('sCommerce::global.'.$key) === 'sCommerce::global.'.$key ? $key : __('sCommerce::global.'.$key)}}</span><span>{{is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE)}}</span></div>
                @endif
            @endforeach
            @if($existing && !$showShipmentPanel && !empty($shipmentPanel['nonce']))
                <details class="so-operations so-inline-action">
                    <summary class="so-btn" title="@lang('sCommerce::global.add_tracking')" aria-label="@lang('sCommerce::global.add_tracking')">@svg('tabler-map-pin-plus')</summary>
                    @include('sCommerce::partials.orderShipments', ['panel' => $shipmentPanel])
                </details>
            @endif
        </section>
    </div>
    @include('sCommerce::partials.order.comments')
</div>
