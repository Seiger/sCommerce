@php
    use Seiger\sCommerce\Models\sOrder;
    use Seiger\sCommerce\Services\ManagerAccess;
    use Seiger\sCommerce\Services\OrderDetails;

    $currencyUnit = trim($currencyInfo['symbol']) ?: $currency;
    $dialogs = ['customer' => __('sCommerce::order.edit_customer'), 'products' => __('sCommerce::global.add_product')];
    if ($existing) {
        $dialogs['delivery'] = __('sCommerce::order.edit_delivery');
        $dialogs['fields'] = __('sCommerce::order.fields');
    }
    if ($canPay) $dialogs['payment'] = __('sCommerce::order.edit_payment');
@endphp
@foreach($dialogs as $kind => $title)
    <dialog class="so-dialog" id="so-{{$kind}}" aria-labelledby="so-title-{{$kind}}">
        <form data-dialog="{{$kind}}" method="dialog">
            <div>
                <h2 id="so-title-{{$kind}}">{{$title}}</h2>
                <div class="so-muted">@lang('sCommerce::order.order') {{$number}}</div>
            </div>
            @if($kind === 'customer')
                <div class="so-hint"><strong>@lang('sCommerce::order.only_order')</strong>@lang('sCommerce::order.only_hint')</div>
                <div class="so-pair so-lookup">
                    <label class="so-full">@lang('sCommerce::order.fullname')
                        <span class="so-inline"><input class="so-input" name="fullname" value="{{$fullName}}" autocomplete="off" maxlength="255">
                        <button type="button" class="so-btn so-square" data-split aria-label="@lang('global.edit')" aria-expanded="false">@svg('tabler-pencil')</button></span>
                    </label>
                    <div class="so-full so-parts" hidden>
                        @foreach(['first_name','middle_name','last_name'] as $key)
                            <label>{{__('sCommerce::global.'.$key)}}<input class="so-input" name="{{$key}}" value="{{$userInfo[$key] ?? ''}}" maxlength="255"></label>
                        @endforeach
                    </div>
                    <label>@lang('sCommerce::global.phone')<input type="tel" class="so-input" name="phone" autocomplete="off" maxlength="50" value="{{$userInfo['phone'] ?? ''}}"></label>
                    <label>@lang('sCommerce::global.email')<input type="email" class="so-input" name="email" autocomplete="off" maxlength="255" value="{{$userInfo['email'] ?? ''}}"></label>
                    <div data-matches class="so-results" hidden></div>
                </div>
                <div class="so-muted">@lang('sCommerce::order.lookup')</div>
                <div class="so-separated">
                    <h3>@lang('sCommerce::order.recipient')</h3>
                    <label class="so-toggle"><input type="checkbox" name="different" @checked($hasRecipient)>@lang('sCommerce::order.different')</label>
                </div>
                <div class="so-pair" data-recipient-inputs @if(!$hasRecipient) hidden @endif>
                    <label>@lang('sCommerce::order.recipient_name')<input class="so-input" name="recipient_person" maxlength="255" value="{{$userInfo['recipient_person'] ?? ''}}"></label>
                    <label>@lang('sCommerce::order.recipient_phone')<input type="tel" class="so-input" name="recipient_phone" maxlength="50" value="{{$userInfo['recipient_phone'] ?? ''}}"></label>
                </div>
                <div class="so-hint so-warning" data-ttn-warning @if(!$shipping['tracking'] && !$tracking) hidden @endif>
                    <strong>@lang('sCommerce::order.ttn_exists')</strong>
                    <span data-ttn-numbers></span> @lang('sCommerce::order.ttn_hint')
                </div>
            @elseif($kind === 'delivery')
                <label class="so-choice">@lang('sCommerce::order.carrier')
                    <select name="method" class="so-input" required>
                        <option value="">—</option>
                        @foreach(($orderDeliveryMethods ?? []) + ($shipping['method'] ? [$shipping['method'] => $deliveryName] : []) as $key => $name)
                            <option value="{{$key}}" @selected($key === $shipping['method'])>{{$name}}</option>
                        @endforeach
                    </select>
                </label>
                @foreach(['city','warehouse'] as $place)
                    <label class="so-lookup">{{__($place === 'city' ? 'sCommerce::global.city' : 'sCommerce::order.point')}}
                        <input name="{{$place}}" class="so-input" autocomplete="off" maxlength="255" value="{{$shipping[$place]}}">
                        <input type="hidden" name="{{$place}}_ref" value="{{$shipping[$place.'_ref']}}">
                        <span class="so-results" data-places="{{$place}}" hidden></span>
                    </label>
                @endforeach
                <label class="so-choice">@lang('sCommerce::order.payer')
                    <select class="so-input" name="payer">
                        @foreach(['order','carrier','seller'] as $key)<option value="{{$key}}" @selected($shipping['payer'] === $key)>{{__('sCommerce::order.payer_'.$key)}}</option>@endforeach
                    </select>
                </label>
                <div class="so-pair">
                    <label><span>@lang('sCommerce::global.shipping_cost'), <span data-currency-unit>{{$currencyUnit}}</span></span><input type="number" name="cost" min="0" max="9999999999" step=".01" required class="so-input" value="{{number_format($shipping['cost'], 2, '.', '')}}"></label>
                    <label>@lang('sCommerce::order.ttn')<input name="tracking" maxlength="128" class="so-input" value="{{$shipping['tracking']}}"></label>
                </div>
                @foreach(['order','carrier','seller'] as $key)
                    <div class="so-hint" data-payer="{{$key}}" hidden>
                        <strong>{{__('sCommerce::order.charge_'.$key)}}</strong>
                        <span data-amount-template="{{__('sCommerce::order.hint_'.$key)}}"></span>
                    </div>
                @endforeach
            @elseif($kind === 'payment')
                <div class="so-pair">
                    <label class="so-choice">@lang('sCommerce::global.order_currency')
                        <select class="so-input" name="currency" required>
                            @foreach($orderCurrencies as $code => $option)
                                <option value="{{$code}}" @selected($code === $currency) @disabled($option['rate'] === null)>{{$option['label']}}@if($option['rate'] === null) — @lang('sCommerce::order.no_rate')@endif</option>
                            @endforeach
                        </select>
                    </label>
                    <label>@lang('sCommerce::order.balance')<output data-balance></output></label>
                </div>
                <div class="so-muted" data-exchange-rate hidden></div>
                <label class="so-choice">@lang('sCommerce::order.method')
                    <select class="so-input" name="method">
                        @if(!$paymentKey)<option value="">—</option>@endif
                        @foreach(($orderPaymentMethods ?? []) + ($paymentKey ? [$paymentKey => $paymentName] : []) as $key => $name)
                            <option value="{{$key}}" @selected($key === $paymentKey)>{{$name}}</option>
                        @endforeach
                    </select>
                </label>
                <label class="so-toggle so-separated"><input type="checkbox" name="adjust">@lang('sCommerce::order.adjust')</label>
                <div class="so-muted">@lang('sCommerce::global.payment_order_total') <span data-original></span> · @lang('sCommerce::global.payment_paid_total') <span data-paid>{{$money($paid)}}</span></div>
                <fieldset class="so-pair" data-adjustment disabled hidden>
                    <label><span>@lang('sCommerce::order.new_total'), <span data-currency-unit>{{$currencyUnit}}</span> *</span><input class="so-input" type="number" name="total" min="0" max="9999999999" step=".01" required></label>
                    <label>@lang('sCommerce::order.adjustment')<output data-difference></output></label>
                    <label class="so-full">@lang('sCommerce::order.amount_reason') *<input class="so-input" name="amount_reason" placeholder="{{__('sCommerce::order.amount_placeholder')}}" required maxlength="1000" pattern=".*\S.*"></label>
                </fieldset>
                <label class="so-toggle so-separated"><input type="checkbox" name="manual">@lang('sCommerce::order.manual')</label>
                <fieldset class="so-pair" data-manual disabled hidden>
                    <div class="so-full so-muted">@lang('sCommerce::order.current_status') · {{sOrder::getPaymentStatusName((int)$item->payment_status)}}</div>
                    <label class="so-full so-choice">@lang('sCommerce::order.new_status') *
                        <select class="so-input" name="status">
                            @foreach(sOrder::listPaymentStatuses() as $key => $label)
                                @if(ManagerAccess::paymentStatus((int)$item->payment_status, (int)$key))
                                    <option value="{{$key}}" data-tone="{{OrderDetails::paymentClass((int)$key)}}" @selected((int)$item->payment_status === (int)$key)>{{$label}}</option>
                                @endif
                            @endforeach
                        </select>
                    </label>
                    <label class="so-full">@lang('sCommerce::order.status_reason') *<input class="so-input" name="status_reason" placeholder="{{__('sCommerce::order.status_placeholder')}}" required maxlength="1000" pattern=".*\S.*"></label>
                    <div class="so-hint so-warning so-full">
                        <div data-conflict data-paid="{{sOrder::PAYMENT_STATUS_PAID}}" hidden>
                            <strong>@lang('sCommerce::order.check_payment')</strong>
                            <span data-amount-template="{{__('sCommerce::order.conflict')}}"></span>
                        </div>
                        @lang('sCommerce::order.no_receipt')
                    </div>
                </fieldset>
            @elseif($kind === 'fields')
                <div data-field-list></div>
                <template data-field-template>
                    <div class="so-field">
                        <input class="so-input" data-key placeholder="@lang('sCommerce::order.key')" aria-label="@lang('sCommerce::order.key')" maxlength="100" required pattern=".*\S.*">
                        <input class="so-input" data-value placeholder="@lang('sCommerce::order.value')" aria-label="@lang('sCommerce::order.value')" maxlength="1000">
                        <button type="button" class="so-link" data-remove-field aria-label="@lang('global.delete')">@svg('tabler-trash')</button>
                    </div>
                </template>
                <button type="button" class="so-btn" data-add-field>@svg('tabler-plus')@lang('sCommerce::order.add_field')</button>
            @else
                <label>@lang('sCommerce::global.search_among_products')<input class="so-input" name="search" maxlength="160" autocomplete="off" placeholder="@lang('sCommerce::global.sku') / @lang('sCommerce::global.product_name')"></label>
                <div class="so-results" data-products-found></div>
            @endif
            <footer>
                @if($kind !== 'products')
                    <div class="so-muted">
                        @if($kind === 'payment') @lang('sCommerce::order.reason_hint') @endif
                        @lang('sCommerce::order.apply_hint')
                    </div>
                @endif
                <div class="so-inline">
                    <button type="button" class="so-btn" data-cancel>@lang('global.cancel')</button>
                    @if($kind !== 'products')<button type="submit" class="so-btn so-primary">@lang('sCommerce::order.apply')</button>@endif
                </div>
            </footer>
        </form>
    </dialog>
@endforeach
