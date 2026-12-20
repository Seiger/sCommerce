@php
    use Seiger\sCommerce\Models\sOrder;
    use Seiger\sCommerce\Services\OrderDetails;
    $events = $item->history ?? [];
    // An adjustment keeps the currency it had when the manager made it.
    $eventCurrency = $currency;
    foreach (array_reverse($events, true) as $index => $event) {
        if (($event['detail'] ?? '') === 'currency') {
            $eventCurrency = $event['from'];
        } elseif (($event['detail'] ?? '') === 'adjustment') {
            $events[$index]['currency'] = $eventCurrency;
        }
    }
    // Later returns to NEW keep their own time and never inherit the source order.
    if ((int)($events[0]['status'] ?? -1) === sOrder::ORDER_STATUS_NEW && !isset($events[0]['previous_status'])) {
        $sourceId = (int)($events[0]['repeated_from'] ?? 0);
        if ($sourceId > 0) {
            $events[0]['repeat_source'] = OrderDetails::repeatSource($sourceId);
        } elseif (empty($events[0]['user_id']) && $item->created_at) {
            $events[0]['is_creation_event'] = true;
        }
    }
    if ($existing) {
        $events = array_merge($events, OrderDetails::copyEvents((int)$item->id));
    }
    foreach ($notes as $note) {
        if (empty($note['customer']) && (!empty($note['user_id']) || !empty($note['markdown']))) {
            $events[] = ['note' => strip_tags((string)($note['comment'] ?? '')), 'timestamp' => $note['timestamp'] ?? '', 'user_id' => $note['user_id'] ?? 0];
        }
    }
    $events = collect(array_reverse($events))->sortByDesc('timestamp');
@endphp
<section class="sc-card so-history">
    <h3>@lang('sCommerce::global.history_changes')</h3>
    @forelse($events as $history)
        @php
            $detail = $history['detail'] ?? '';
            $manager = (int)($history['user_id'] ?? 0);
            $description = $history['reason'] ?? '';
            $related = $history['repeat_copy'] ?? $history['repeat_source'] ?? null;
            if (isset($history['repeat_copy'])) {
                $title = __('sCommerce::order.copy_created');
                $description = __('sCommerce::order.order');
            } elseif (!empty($history['is_creation_event'])) {
                $title = __('sCommerce::order.created');
                $description = $item->is_quick ? __('sCommerce::order.quick_type') : sOrder::getOrderStatusName(sOrder::ORDER_STATUS_NEW);
                $history['timestamp'] = $item->created_at;
            } elseif (isset($history['note'])) {
                $title = __('sCommerce::order.note_added');
                $description = $history['note'];
            } elseif (isset($history['status'])) {
                $title = isset($history['previous_status']) ? __('sCommerce::order.status_changed') : __('sCommerce::global.order_status');
                $description = (isset($history['previous_status']) ? sOrder::getOrderStatusName((int)$history['previous_status']).' → ' : '').sOrder::getOrderStatusName((int)$history['status']);
                if (isset($history['repeat_source'])) {
                    $description .= ' · '.__('sCommerce::order.copy_of');
                }
            } elseif (isset($history['payment_status'])) {
                $title = __('sCommerce::global.payment_status');
                $description = sOrder::getPaymentStatusName((int)$history['payment_status']);
            } elseif (in_array($detail, ['delivery','fields','method','payment_status','adjustment','currency'], true)) {
                $title = match ($detail) {
                    'currency' => __('sCommerce::global.order_currency'),
                    'delivery' => __('sCommerce::global.delivery'),
                    'payment_status' => __('sCommerce::global.payment_status'),
                    default => __('sCommerce::order.'.$detail),
                };
                $display = static fn ($v) => match ($detail) {
                    'payment_status' => sOrder::getPaymentStatusName((int)$v),
                    'adjustment' => $money($v, $history['currency']),
                    default => is_array($v) ? implode(' · ', array_filter(array_map('strval', $v))) : $v,
                };
                $description = trim($display($history['from']).' → '.$display($history['to']).' '.$description);
            } elseif (isset($history['products_updated']) || isset($history['user_info_updated'])) {
                $title = __(isset($history['products_updated']) ? 'sCommerce::global.products_in_order' : 'sCommerce::global.customer_information').' · '.__('sCommerce::global.changed');
            } elseif (($history['action'] ?? '') === 'bulk_soft_delete') {
                $title = __('sCommerce::global.order_history_deleted');
            } else {
                $rest = array_diff_key($history, array_flip(['timestamp','user_id']));
                $key = array_key_first($rest);
                $title = $key ? $key.': '.(is_scalar($rest[$key]) ? $rest[$key] : json_encode($rest[$key], JSON_UNESCAPED_UNICODE)) : '—';
            }
        @endphp
        <article class="so-event">
            <time>{{OrderDetails::date($history['timestamp'] ?? null, true)}}</time>
            <div>
                <strong>{{$title}}</strong>
                @if($related)
                    <div class="so-message">{{$description}} @if($related['id'])<a href="{{$module}}&get=order&i={{$related['id']}}">#{{$related['number']}}</a>@else#{{$related['number']}}@endif</div>
                @elseif($description !== '')
                    <div class="so-message">{{$description}}</div>
                @endif
            </div>
            <span>{{$managerName($manager)}}</span>
        </article>
    @empty
        <span class="so-muted">@lang('sCommerce::global.no_data_found')</span>
    @endforelse
</section>
