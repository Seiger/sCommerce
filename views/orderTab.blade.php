@php
    use Seiger\sCommerce\Models\sOrder;
    use Seiger\sCommerce\Services\ManagerAccess;
    use Seiger\sCommerce\Services\OrderDetails;
    use Seiger\sCommerce\Services\OrderShipments;

    $canEdit = ManagerAccess::allows('orderSave') && !$item->deleted_at;
    $existing = $item->exists && !isset($repeatSourceId);
    $canPay = $canEdit && $existing && ManagerAccess::has('scommerce_payment_record');
    $number = $existing ? '#' . ($item->order_number ?? $item->id) : '';
    $module = sCommerce::moduleUrl();
    $page = max(1, request()->integer('page', 1));
    $pageQuery = $page > 1 ? '&page=' . $page : '';
    $notes = $item->manager_notes ?? [];
    // The first quick-checkout note is a generated snapshot, not a separate manager action.
    $quickNote = $item->is_quick && str_starts_with((string)($notes[0]['comment'] ?? ''), 'Quick order created by user ');
    if ($quickNote) {
        $notes[0]['comment'] = __('sCommerce::order.quick_note');
        $notes[0]['timestamp'] = $item->created_at ?? $notes[0]['timestamp'] ?? null;
        $notes[0]['customer'] = true;
    }
    $userInfo = $item->user_info ?? [];
    $userInfo = is_array($userInfo) ? $userInfo : (json_decode((string)$userInfo, true) ?: []);
    $fullName = trim(html_entity_decode(implode(' ', array_filter([$userInfo['first_name'] ?? '', $userInfo['middle_name'] ?? '', $userInfo['last_name'] ?? ''])), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $phone = OrderDetails::phone((string)($userInfo['phone'] ?? ''));
    $hasRecipient = !empty($userInfo['recipient_person']) || !empty($userInfo['recipient_phone']);
    $domain = $domains[$item->domain] ?? null;
    $badge = $domain ? OrderDetails::domainBadge($domain->site_color ?? null) : null;
    $lines = array_values($item->products ?? []);
    $managerName = static function (int $id): string {
        static $names = [];
        return $names[$id] ??= $id ? (evo()->getUserInfo($id)['username'] ?? '#' . $id) : __('sCommerce::global.system');
    };
    $currency = (string)$item->currency;
    $currencyInfo = sCommerce::getCurrencyFormat($currency);
    $orderCurrencies = $canPay ? \Seiger\sCommerce\Services\OrderCurrency::forEditor($item, $paymentPanel['rows'] ?? []) : [];
    $money = static function ($amount, ?string $code = null) use ($currency, $currencyInfo) {
        $code ??= $currency;
        $format = $code === $currency ? $currencyInfo : sCommerce::getCurrencyFormat($code);
        return ($amount < 0 ? '−' : '') . sCommerce::convertPrice(abs((float)$amount), $code)
            . ($format['show'] && trim($format['symbol']) !== '' ? '' : ' ' . $code);
    };
    $shipping = OrderDetails::shipping($item->delivery_info ?? []);
    $tracking = OrderShipments::tracking($shipmentPanel['rows'] ?? []);
    $deliveryName = $delivery['title'] ?? $item->delivery_info['title'] ?? $item->delivery_info['name'] ?? ($shipping['method'] ?: (($item->delivery_info['required'] ?? true) === false ? __('sCommerce::global.delivery_not_required') : '—'));
    $paymentKey = (string)($item->payment_info['method'] ?? '');
    $paymentName = $payment['title'] ?? $item->payment_info['title'] ?? $item->payment_info['name'] ?? ($paymentKey ?: '—');
    $paymentTotals = $paymentPanel['totals'] ?? [];
    $paid = (float)($paymentTotals['paid'] ?? 0);
    $receipt = count($paymentPanel['rows'] ?? []) === 1 ? $paymentPanel['rows'][0]['payment'] : null;
    $paidAt = $receipt && $receipt->status === 'captured' && $paid > 0 ? $receipt->captured_at : null;
    $due = $item->allowsPaymentCollection() ? (float)($paymentTotals['due'] ?? max(0, $item->cost - $paid)) : 0;
    $closedStatuses = [sOrder::ORDER_STATUS_DELETED, sOrder::ORDER_STATUS_CANCELED, sOrder::ORDER_STATUS_RETURNED];
    $fields = (array)($item->manager_info['fields'] ?? []);
    $extra = array_merge((array)($item->marketing ?? []), \Illuminate\Support\Arr::dot((array)($item->meta ?? [])));
    $showSku = (bool)sCommerce::config('product.show_field_sku', 1);
    $showPaymentPanel = $existing && (count($paymentPanel['rows'] ?? []) || count($paymentPanel['operations'] ?? []) || \Seiger\sCommerce\Payment\PaymentSchedule::of($item));
    $showShipmentPanel = $existing && count($shipmentPanel['rows'] ?? []) > 0;
@endphp
@include('sCommerce::partials.order.styles')
<div class="scom-order" data-order-editor>
    <form id="form" name="form" method="post" action="{{$module}}&get={{isset($repeatSourceId) ? 'orderRepeatSave' : 'orderSave'}}">
        @csrf
        <input type="hidden" name="i" value="{{(int)$item->id}}">
        @if($existing)<input type="hidden" name="source_currency" value="{{$currency}}">@endif
        <input type="hidden" name="back" value="&get=order&i={{(int)$item->id}}{{$pageQuery}}">
        <input type="hidden" name="products_data" id="products-data" value="{{json_encode($lines, JSON_INVALID_UTF8_SUBSTITUTE)}}">
        <div data-confirmed hidden></div>
        @isset($repeatSourceId)
            <input type="hidden" name="repeat_from" value="{{$repeatSourceId}}">
            <input type="hidden" name="repeat_token" value="{{$repeatToken}}">
            <div class="alert alert-info">{{__('sCommerce::global.repeat_draft', ['number' => $repeatSourceId])}}</div>
            <p data-repeat-feedback role="status" hidden></p>
        @endisset
        <header class="sc-surface scom-order-head">
            <a class="so-btn so-square" aria-label="@lang('sCommerce::global.to_list_orders')" title="@lang('sCommerce::global.to_list_orders')" href="{{$module}}&get=orders{{$pageQuery}}">@svg('tabler-chevron-left')</a>
            <div class="so-title">
                <div class="so-inline" @if($badge)style="--domain-color:{{$badge['background']}};--domain-text:{{$badge['text']}}"@endif>
                    @if($domain)<i class="scom-orders-domain-dot so-mobile" role="img" aria-label="{{$domain->domain}}" title="{{$domain->domain}}"></i>@endif
                    <strong><span @class(['so-wide' => $existing])>@lang('sCommerce::order.order')</span> {{$number}}</strong>
                    @if($item->is_quick)<span class="so-tag" title="@lang('sCommerce::global.one_click')">@svg('tabler-bolt')<span class="so-wide">@lang('sCommerce::global.one_click')</span></span>@endif
                    @if($domain)<span class="so-tag so-domain so-wide">@svg('tabler-world'){{$domain->domain}}</span>@endif
                    @if($existing && $item->isTest())<span class="so-test" data-order-environment="test">@lang('sCommerce::global.test_badge')</span>@endif
                </div>
                <div class="so-heading-contact"><b data-name>{{$fullName ?: '—'}}</b> <span data-contact="phone">{{$phone}}</span></div>
            </div>
            @if($canEdit)
                @if($existing)
                    <button type="button" class="so-btn so-repeat" data-repeat-url="{{$module}}&amp;get=order&amp;i=0&amp;repeat_from={{$item->id}}"
                            data-repeat-number="{{$item->order_number ?? $item->id}}" aria-label="@lang('sCommerce::global.repeat_order')" title="@lang('sCommerce::global.repeat_order')">
                        @svg('tabler-rotate-clockwise')<span class="so-wide">@lang('sCommerce::order.repeat')</span>
                    </button>
                @endif
                <button type="submit" class="so-btn so-primary" id="Button1">@svg('tabler-check')@lang('global.save')</button>
            @endif
        </header>
        <div class="so-layout">
            @include('sCommerce::partials.order.cards')
        </div>
        @if($showPaymentPanel)
            <details class="sc-card so-operations">
                <summary>@svg('tabler-credit-card')@lang('sCommerce::global.payments') @if(count($paymentPanel['rows'] ?? []))({{count($paymentPanel['rows'])}})@endif</summary>
                @include('sCommerce::partials.orderPayments', ['panel' => $paymentPanel])
            </details>
        @endif
        @if($showShipmentPanel)
            <details class="sc-card so-operations">
                <summary>@svg('tabler-truck')@lang('sCommerce::global.shipments') ({{count($shipmentPanel['rows'] ?? [])}})</summary>
                @include('sCommerce::partials.orderShipments', ['panel' => $shipmentPanel])
            </details>
        @endif
        @include('sCommerce::partials.order.products')
        @include('sCommerce::partials.order.history')
        <div class="so-feedback" role="status" hidden></div>
    </form>
    @if($canEdit)
        @include('sCommerce::partials.order.dialogs')
    @endif
</div>
@push('scripts.bot')
@if($canEdit && $existing)
    @include('sCommerce::scripts.orderRepeatConfirm')
@endif
<script>
$(function () {
    const root = document.querySelector('[data-order-editor]');
    const form = root.querySelector('#form');
    const orderId = @js((int)$item->id);
    const moduleUrl = @js($module);
    const orderCurrency = @js($currency);
    const orderProducts = JSON.parse(form.querySelector('#products-data').value);
    const startingTotal = @js((float)$item->cost);
    const startingPaid = @js($paid);
    const shipping = @js($shipping);
    const orderCurrencies = @js($orderCurrencies);
    let displayCurrency = orderCurrency;
    const showSku = @js($showSku);
    @include('sCommerce::scripts.measuredQuantity')
    const lineSum = product => sCommerceMeasured.lineSum(product);
    const parseAmount = (amount, factor) => sCommerceMeasured.parseAmount(amount, factor);
    @include('sCommerce::scripts.orderDetails')
    @if($canEdit)
        @include('sCommerce::scripts.orderProducts')
        @include('sCommerce::scripts.orderDialogs')
        @include('sCommerce::scripts.orderActualQuantity')
        @isset($repeatSourceId)
            @include('sCommerce::scripts.orderRepeat')
        @endisset
    @endif
});
</script>
@endpush
