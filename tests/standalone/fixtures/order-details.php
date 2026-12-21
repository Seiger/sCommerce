<?php

use Illuminate\Http\Exceptions\HttpResponseException;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Services\OrderDetailsEditor;

if (PHP_SAPI !== 'cli') exit;

$loader->addMessages('uk', 'order', require $package . '/lang/uk/order.php', 'sCommerce');
$loader->addMessages('uk', 'global', ['edit' => 'Редагувати', 'cancel' => 'Скасувати', 'delete' => 'Видалити', 'save' => 'Зберегти']);
$app['translator']->setLoaded([]);
$app['translator']->setLocale('uk');
$order = (new sOrder())->forceFill([
    'id' => 2112, 'reference' => '2112', 'created_at' => '2025-05-20 14:32:18',
    'user_id' => 0, 'domain' => 'store', 'is_quick' => true, 'status' => sOrder::ORDER_STATUS_PROCESSING,
    'payment_status' => sOrder::PAYMENT_STATUS_PARTIALLY_PAID, 'currency' => 'UAH', 'cost' => 3350,
    'user_info' => ['first_name' => 'Тест', 'middle_name' => 'Тестович', 'last_name' => 'Тестовий', 'email' => 'test@example.test',
        'phone' => '+380000000000', 'recipient_person' => 'Тестер Тестер', 'recipient_phone' => '+380000000001'],
    'manager_info' => ['fields' => ['Поверх' => '7', 'Вантажний ліфт' => 'Так', 'Коментар до доставки' => 'Зателефонувати за 30 хв']],
    'delivery_info' => ['method' => 'nova_post', 'nova_post' => ['city' => 'Київ', 'warehouse' => '№134 (до 30 кг) вул. Січових Стрільців, 33'], 'cost' => 80, 'ttn' => '20000541724265'],
    'payment_info' => ['method' => 'invoice', 'payment_link' => 'https://example.test/pay'],
    'products' => [
        ['id' => 1, 'title' => 'Шланг поливальний PolyPro 1/2″ 20 м', 'link' => '/goods', 'priceNumber' => 780, 'sku' => 'PP-HOSE-1-2-20', 'quantity' => 2],
        ['id' => 2, 'title' => 'Конектор швидкознімний PolyPro 1/2″', 'priceNumber' => 160, 'sku' => 'PP-CONN-1-2', 'quantity' => 6],
    ],
    'totals' => ['discount_gross' => 250],
    'manager_notes' => [['user_id' => 42, 'timestamp' => '2025-05-20 14:35:01', 'comment' => 'Уточнено наявність товарів на складі.']],
    'comment' => 'Прошу відправити до 18.00.',
    'history' => [['status' => 1, 'timestamp' => '2025-05-20 14:32:18'], ['previous_status' => 1, 'status' => 2, 'user_id' => 42, 'timestamp' => '2025-05-20 14:35:02']],
]);
$order->exists = true;
$order->syncOriginal();
$render = static fn ($color = '#084479') => $view->file(__DIR__ . '/scommerce-new-order.blade.php', [
    'item' => $order, 'domains' => collect(['store' => (object)['domain' => 'domain3.pp.ua', 'site_color' => $color]]),
    'payment' => ['title' => 'Оплата на рахунок ФОП'], 'delivery' => ['title' => 'Нова Пошта'],
    'orderDeliveryLookups' => ['nova_post' => ['cities' => '/cities', 'warehouses' => '/warehouses']],
    'paymentPanel' => ['totals' => ['paid' => 2000, 'due' => 1350]], 'orderInventory' => [1 => 14, 2 => 8],
])->render();
$app->permissions = ['exec_module'];
$quick = clone $order;
$quick->forceFill(['id' => 3199, 'reference' => '3199', 'delivery_info' => [], 'payment_info' => [],
    'user_info' => ['first_name' => 'Test', 'email' => ''], 'payment_status' => sOrder::PAYMENT_STATUS_PENDING,
    'status' => sOrder::ORDER_STATUS_NEW, 'created_at' => '2026-10-19 22:54:27', 'comment' => null,
    'manager_notes' => [['comment' => 'Quick order created by user Test.', 'timestamp' => '2026-10-19 19:54:27', 'user_id' => 0]],
    'history' => [['status' => sOrder::ORDER_STATUS_NEW, 'timestamp' => '2026-10-19 19:54:27', 'user_id' => 0]],
    'manager_info' => [], 'totals' => [], 'cost' => 760, 'products' => [['id' => 1, 'title' => 'Test', 'quantity' => 2, 'priceNumber' => 380]]]);
$quickView = $view->file(__DIR__ . '/scommerce-new-order.blade.php', [
    'item' => $quick, 'domains' => null, 'delivery' => false, 'payment' => false,
    'shipmentPanel' => ['rows' => collect(), 'nonce' => null],
])->render();
$check(str_contains($quickView, '#3199') && str_contains($quickView, '760.00 UAH') &&
    !str_contains($quickView, '<details') && !str_contains($quickView, '<dialog'), 'Read-only quick order needs no method, contact or empty shipment panel');
$check(str_contains($quickView, 'Замовлення створено') && str_contains($quickView, 'Швидке оформлення (1 клік)')
    && !str_contains($quickView, 'Quick order created by user') && substr_count($quickView, '19.10.2026 22:54') === 3,
    'Creation time is consistent across the summary, localized quick note and creation event');
$check($quick->history[0]['timestamp'] === '2026-10-19 19:54:27' && $quick->manager_notes[0]['comment'] === 'Quick order created by user Test.',
    'Rendering does not rewrite the original note or event');
$read = $render();
$original = clone $order;
$original->forceFill(['id' => 31, 'reference' => 'ORD_3166', 'is_quick' => false]);
$originalView = $view->file(__DIR__ . '/scommerce-new-order.blade.php', [
    'item' => $original, 'domains' => null, 'delivery' => false, 'payment' => false,
])->render();
$check(str_contains(html_entity_decode($originalView), 'Замовлення <a href="index.php?a=112&id=test&get=order&i=85">#3200</a>')
    && substr_count($originalView, 'Створено копію') === 1 && !str_contains($read, 'Створено копію'),
    'The original links to the saved copy by ID and shows the formatted number, even for an existing pair');
$check(preg_match('~20\.12\.2026 21:06:23</time>[^<]*<div>\s*<strong>Створено копію</strong>.*?Менеджер Іван</span>~s', $originalView)
    && !str_contains($originalView, '21.12.2026 15:10:00'), 'Use the creation event of the copy, not a later edit');
$copy = clone $order;
$copy->forceFill(['id' => 3200, 'reference' => '3200', 'is_quick' => false, 'status' => sOrder::ORDER_STATUS_NEW, 'history' => [
    ['status' => sOrder::ORDER_STATUS_NEW, 'repeated_from' => 31, 'timestamp' => '2026-12-20 21:06:23', 'user_id' => 42],
    ['status' => sOrder::ORDER_STATUS_PROCESSING, 'previous_status' => sOrder::ORDER_STATUS_NEW, 'timestamp' => '2026-12-20 21:07:00'],
    ['status' => sOrder::ORDER_STATUS_NEW, 'previous_status' => sOrder::ORDER_STATUS_PROCESSING, 'timestamp' => '2026-12-20 21:08:00'],
]]);
$renderCopy = static fn () => $view->file(__DIR__ . '/scommerce-new-order.blade.php', [
    'item' => $copy, 'domains' => null, 'delivery' => false, 'payment' => false,
])->render();
$copyView = $renderCopy();
$check(str_contains(strip_tags($copyView), 'Нове · Копія замовлення #3166') && substr_count($copyView, 'Копія замовлення') === 1,
    'Only the initial status of a copy shows the formatted source number');
$check(str_contains(html_entity_decode($copyView), 'Нове · Копія замовлення <a href="index.php?a=112&id=test&get=order&i=31">#3166</a>'),
    'Only the visible number links to the source order using its internal ID');
$check(!str_contains($read, 'Копія замовлення') && !str_contains($quickView, 'Копія замовлення'),
    'Regular and quick orders do not acquire a copy label');
$copy->history = [['status' => sOrder::ORDER_STATUS_NEW, 'repeated_from' => 9999, 'user_id' => 42]];
$check(str_contains($renderCopy(), 'Нове · Копія замовлення #9999'),
    'A permanently removed source keeps its recorded ID as plain text');
$check(str_contains($read, 'scom-orders-status--processing') && !str_contains($read, 'role="listbox"'),
    'Read-only users see the current status badge without a picker');
$check(str_contains($read, '--domain-color:#084479;--domain-text:#fff') && str_contains($read, 'class="so-tag so-domain so-wide"')
    && str_contains($read, 'class="scom-orders-domain-dot so-mobile"'), 'The desktop badge and mobile dot share the site color');
$check(str_contains($render('#f8d52c'), '--domain-color:#f8d52c;--domain-text:#000'), 'Light domain backgrounds use dark text');
$check(str_contains($render('#036'), '--domain-color:#036;--domain-text:#fff'), 'Short hex colors retain contrast');
$check(str_contains($render('#fff;color:red'), '--domain-color:#60a5fa;--domain-text:#000'), 'Invalid site colors cannot inject extra styles');
$check(!str_contains($quickView, 'class="so-tag so-domain') && !str_contains($quickView, '--domain-color:'), 'Single-site orders have no domain badge');
$check(!str_contains($read, '.tab-row-container') && !str_contains($read, '.tab:only-child'),
    'The order stylesheet leaves the manager tab bar visible, including the single details tab');
$check(!str_contains($read, 'data-open="customer"') && !str_contains($read, 'id="Button1"') && !str_contains($read, 'class="so-link remove-product"'), 'Read-only page hides mutation controls');
$app->permissions[] = 'scommerce_orders_edit';
$check(!str_contains($render(), 'id="so-payment"'), 'Order editors without payment permission have no payment form');
$paymentEdit = ['method' => 'invoice', 'status' => '3', 'status_reason' => 'Manual review'];
try {
    OrderDetailsEditor::apply(clone $order, ['payment' => $paymentEdit], 42);
    $check(false, 'Payment permissions enforced');
} catch (HttpResponseException $e) {
    $check($e->getResponse()->getStatusCode() === 403, 'Payment override refused');
}
$app->permissions[] = 'scommerce_payment_record';
$quickEdit = $view->file(__DIR__ . '/scommerce-new-order.blade.php', [
    'item' => $quick, 'domains' => null, 'delivery' => false, 'payment' => false,
    'orderDeliveryMethods' => ['pickup' => 'Самовивіз'],
    'shipmentPanel' => ['rows' => collect(), 'nonce' => 'tracking-test'],
    'paymentPanel' => ['rows' => [], 'operations' => [], 'orderActions' => ['receive' => 'payment-test']],
])->render();
$check(substr_count($quickEdit, '<details class="so-operations so-inline-action">') === 2
    && substr_count($quickEdit, 'data-nonce="tracking-test"') === 1 && substr_count($quickEdit, 'data-nonce="payment-test"') === 1
    && !str_contains($quickEdit, '<details class="sc-card so-operations">'), 'Keep permitted actions in their cards instead of empty panels');
$html = $render();
$check(!str_contains($read, 'data-repeat-url') && str_contains($html, 'data-repeat-number="2112"')
    && str_contains($html, 'data-repeat-url="index.php?a=112&amp;id=test&amp;get=order&amp;i=0&amp;repeat_from=2112"')
    && str_contains($html, 'window.alertify.confirm('), 'Only editable orders offer the confirmation before opening a draft');
preg_match_all('/role="option" id="order-status-(\d+)"/', $html, $editorStatuses);
$check(count($editorStatuses[1]) === 13 && !in_array('0', $editorStatuses[1], true),
    'Editors without settings permission cannot select the deleted status');
$app->permissions[] = 'settings';
$withSettings = $render();
array_pop($app->permissions);
preg_match_all('/role="option" id="order-status-(\d+)"[^>]*>\s*<span class="scom-orders-status scom-orders-status--([a-z-]+)">([^<]+)<\/span>/u',
    $withSettings, $badges);
$check($badges[1] === ['1', '2', '3', '4', '5', '6', '7', '8', '10', '11', '12', '13', '9', '0'],
    'Status options follow the normal workflow, then exceptions');
$check($badges[2] === ['new', 'processing', 'confirmed', 'packing', 'ready', 'shipped', 'delivered', 'completed',
    'on-hold', 'return-requested', 'returned', 'failed', 'canceled', 'deleted'], 'All options use the shared order badge palette');
$check($badges[3][8] === 'На утриманні' && $badges[3][10] === 'Повернуто', 'Ukrainian labels match the approved statuses');
$check(preg_match_all('/data-status="\d+" aria-selected="true"/', $withSettings) === 1 && str_contains($withSettings, 'data-status="2" aria-selected="true"'),
    'Only the current order status is selected');
$check(str_contains($html, 'id="so-payment"') && str_contains($html, 'id="so-delivery"'), 'Both editor dialogs rendered');
$check(substr_count($quickEdit, '<summary class="so-btn"') === 2 && str_contains($quickEdit, 'aria-label="Додати відстеження"'),
    'Payment and shipment disclosures have accessible names');
$check(str_contains($html, 'data-ttn-numbers') && str_contains($html, 'data-copy="20000541724265"'),
    'The recipient warning can show the actual tracking number');
$check(str_contains($html, 'Валюта замовлення') && str_contains($html, 'placeholder="Поясніть ручну зміну статусу"')
    && str_contains($html, 'placeholder="Поясніть зміну загальної суми"'), 'Order currency and separate explanations for manual changes');
preg_match('/<select[^>]*name="currency"[^>]*>(.*?)<\/select>/s', $html, $options);
$check(substr_count($options[1], '<option ') === 3 && preg_match('/value="UAH"\s+selected/', $options[1])
    && preg_match('/value="USD"\s*>/', $options[1]) && preg_match('/value="EUR"\s+disabled/', $options[1]),
    'Select the stored currency and disable missing pairs even on a partially paid order');
$app['sCommerce']->currencies = ['USD'];
$check(array_keys(\Seiger\sCommerce\Services\OrderCurrency::options('UAH')) === ['USD', 'UAH'], 'An old order keeps its unavailable currency');
$app['sCommerce']->currencies = [];
$check(array_keys(\Seiger\sCommerce\Services\OrderCurrency::options('UAH')) === ['UAH'], 'An empty configuration never opens the global directory');
$app['sCommerce']->currencies = ['UAH', 'USD', 'EUR'];
$changeCurrency = ['source_currency' => 'UAH', 'currency' => 'USD', 'rate' => '0.025'];
$receipt = (new \Seiger\sCommerce\Models\sOrderPayment())->forceFill([
    'currency' => 'UAH', 'amount' => '2000.00', 'kind' => 'deposit', 'status' => 'captured',
]);
$preview = \Seiger\sCommerce\Services\OrderCurrency::forEditor($order, [['payment' => $receipt]]);
$check((float)$preview['USD']['paid'] === 50.0 && $order->currency === 'UAH' && $receipt->currency === 'UAH',
    'Balance preview converts original receipts without modifying either model');
foreach ([['currency' => 'GBP'], ['currency' => 'EUR'], ['currency' => []], ['rate' => 1], ['source_currency' => 'EUR']] as $invalid) {
    try {
        OrderDetailsEditor::apply(clone $order, ['payment' => $invalid + $changeCurrency], 42);
        $check(false, 'Invalid currency request');
    } catch (HttpResponseException $e) {
        $check(in_array($e->getResponse()->getStatusCode(), [409, 422], true), 'Reject unavailable codes, missing rates and stale previews');
    }
}
$converted = clone $order;
$converted->payment_info = ['method' => 'invoice', 'payment_link' => 'https://example.test/old', 'schedule' => [
    ['kind' => 'deposit', 'amount' => 2000], ['kind' => 'final', 'amount' => 1350],
]];
$converted->totals = ['discount_gross' => 250, 'shipping_tax_rate' => 20, 'grand_total' => 3350];
OrderDetailsEditor::apply($converted, ['payment' => $changeCurrency], 42);
$check($converted->currency === 'USD' && (float)$converted->cost === 83.75 && (float)$converted->delivery_info['cost'] === 2.0
    && $converted->totals['discount_gross'] === 6.25 && $converted->totals['shipping_tax_rate'] === 20, 'Convert order totals and delivery, preserve tax rates');
$check($converted->products[0]['priceNumber'] === 19.5 && $converted->products[0]['sum'] === '39.00 USD'
    && $converted->products[0]['quantity'] === 2, 'Reprice product lines without changing quantities');
$check(!isset($converted->payment_info['payment_link']) && $converted->payment_info['schedule'][1]['amount'] === 33.75
    && $converted->payment_info['method'] === 'invoice', 'Update schedule, invalidate old link and keep the payment method');
$split = clone $order;
$split->payment_info = ['schedule' => [['kind' => 'deposit', 'amount' => 2000.20], ['kind' => 'final', 'amount' => 1349.80]]];
OrderDetailsEditor::apply($split, ['payment' => $changeCurrency], 42);
$check(array_column($split->payment_info['schedule'], 'amount') === [50.01, 33.74], 'Round installments to the same total as the order');
$large = clone $converted;
$large->cost = 500000;
$app['config']->set('seiger.settings.sCommerceCurrencies.USD_UAH', 40);
try {
    OrderDetailsEditor::apply($large, ['payment' => ['source_currency' => 'USD', 'currency' => 'UAH', 'rate' => 40]], 42);
    $check(false, 'Oversized converted order');
} catch (HttpResponseException $e) {
    $check($e->getResponse()->getStatusCode() === 422 && $large->currency === 'USD', 'Reject totals that would overflow the order column');
}
$check($converted->history[2]['detail'] === 'currency' && $converted->history[2]['user_id'] === 42
    && $converted->manager_info['fields'] === $order->manager_info['fields'], 'Record the manager and preserve custom fields');
$preview = \Seiger\sCommerce\Services\OrderCurrency::forEditor($converted, [['payment' => $receipt]]);
$check((float)$preview['EUR']['paid'] === 46.0, 'Repeated conversions preview the original receipt at the chained rate');
OrderDetailsEditor::apply($converted, ['payment' => ['source_currency' => 'USD', 'currency' => 'EUR', 'rate' => '0.92',
    'total' => '80.00', 'amount_reason' => 'New agreement']], 42);
$check((float)$converted->cost === 80.0 && abs($converted->manager_info['payment_exchange']['rates']['UAH'] - 0.023) < 1e-10,
    'The override uses target currency and earlier receipt rates carry forward');
$check(str_contains($html, 'data-label="Знижка"><span>0 UAH</span>') && str_contains($html, 'data-shipping-total>80.00 UAH'),
    'Compact zero discount formatting is limited to the product rows');
foreach (['uk', 'en', 'de', 'fr', 'pl', 'ru'] as $language) {
    $labels = require $package . '/lang/' . $language . '/order.php';
    foreach (['hint_order', 'hint_carrier', 'hint_seller', 'conflict'] as $key) {
        $check(str_contains($labels[$key], ':amount'), "$language $key includes the formatted amount");
    }
    $check(str_contains($labels['matches'], ':count'), "$language customer lookup has a result count");
}
$check(str_contains($html, '−250.00 UAH'), 'The discount retains its negative sign');
$check(str_contains($html, '1,350.00 UAH') && str_contains($html, '3,350.00 UAH'), 'Balance and order total are distinct');
foreach (['amount_reason', 'status_reason'] as $reason) {
    try {
        OrderDetailsEditor::apply(clone $order, ['payment' => array_replace($paymentEdit, ['total' => '3200', 'amount_reason' => 'Correction'], [$reason => '  '])], 42);
        $check(false, 'A separate reason is mandatory');
    } catch (HttpResponseException $e) {
        $check($e->getResponse()->getStatusCode() === 422, 'Whitespace-only explanation rejected');
    }
}
$edited = clone $order;
OrderDetailsEditor::apply($edited, ['payment' => $paymentEdit + ['total' => '3200.00', 'amount_reason' => 'Correction'],
    'fields' => [['name' => 'Floor', 'value' => '5']]], 42);
$check((float)$edited->cost === 3200.0 && $edited->manualPaymentStatus && count($edited->history) === 5, 'Adjustments and reasons go into the audit history without a payment');
$check($edited->manager_info['fields'] === ['Floor' => '5'], 'Order-only custom fields updated');
$app->instance(\Seiger\sCommerce\Checkout\sCheckout::class, new class {
    public function methodTitles(bool $payment): array {
        return $payment ? ['invoice' => 'Invoice'] : ['nova_post' => 'Нова Пошта'];
    }
});
$deliveryEdit = ['method' => 'nova_post', 'city' => 'Київ', 'warehouse' => '№1', 'tracking' => '1123', 'cost' => '100.00'];
foreach (['carrier' => 3270, 'seller' => 3270, 'order' => 3370] as $payer => $expected) {
    $changed = clone $order;
    OrderDetailsEditor::apply($changed, ['delivery' => $deliveryEdit + ['payer' => $payer]], 42);
    $check((float)$changed->cost === (float)$expected && $changed->delivery_info['ttn'] === '1123', 'Delivery payer and tracking: ' . $payer);
    OrderDetailsEditor::apply($changed, ['delivery' => $deliveryEdit + ['payer' => $payer]], 42);
    $check((float)$changed->cost === (float)$expected && count($changed->history) === 3, 'Applying the same delivery twice does not duplicate its charge or history');
}
foreach ([['payer' => 'other'], ['method' => 'invalid'], ['cost' => '-1']] as $invalid) {
    try {
        OrderDetailsEditor::apply(clone $order, ['delivery' => $invalid + $deliveryEdit + ['payer' => 'order']], 42);
        $check(false, 'Invalid delivery input must not be applied');
    } catch (HttpResponseException $e) {
        $check($e->getResponse()->getStatusCode() === 422, 'Invalid delivery refused');
    }
}
// Release regressions: DECIMAL(12,5) bounds and optional totals after manager edits.
foreach (['10000000', '10000000.00', '9999999999.99'] as $amount) {
    foreach (['payment', 'delivery'] as $section) {
        $changed = clone $order;
        $before = $changed->getAttributes();
        $changes = $section === 'payment'
            ? ['payment' => ['total' => $amount, 'amount_reason' => 'Boundary test']]
            : ['delivery' => array_replace($deliveryEdit, ['cost' => $amount, 'payer' => 'order'])];
        try {
            OrderDetailsEditor::apply($changed, $changes, 42);
            $check(false, 'Reject amounts beyond the order column');
        } catch (HttpResponseException $e) {
            $check($e->getResponse()->getStatusCode() === 422, 'Overflow amount is a validation error: ' . $section);
            $check($changed->getAttributes() === $before, 'Rejected amount does not mutate the order: ' . $section);
        }
    }
}
foreach (['0.00', '9999999.99'] as $amount) {
    $changed = clone $order;
    OrderDetailsEditor::apply($changed, ['payment' => ['total' => $amount, 'amount_reason' => 'Boundary test']], 42);
    $check((float)$changed->cost === (float)$amount, 'Accept valid order amount boundary');
}
$changed = clone $order;
$changed->cost = 9999999.99;
$before = $changed->getAttributes();
try {
    OrderDetailsEditor::apply($changed, ['delivery' => $deliveryEdit + ['payer' => 'order']], 42);
    $check(false, 'Reject overflow of the computed total even if delivery itself is valid');
} catch (HttpResponseException $e) {
    $check($e->getResponse()->getStatusCode() === 422 && $changed->getAttributes() === $before,
        'Computed delivery overflow is rejected before mutating delivery or totals');
}
foreach (['order' => 150.0, 'carrier' => 80.0, 'seller' => 80.0] as $payer => $expected) {
    $changed = clone $order;
    $changed->cost = 100;
    $changed->delivery_info = ['method' => 'nova_post', 'payer' => 'order', 'cost' => 20];
    $changed->totals = ['subtotal_net' => 64, 'subtotal_gross' => 80, 'shipping_net' => 16,
        'shipping_gross' => 20, 'shipping_tax_rate' => 25, 'tax_total' => 20,
        'grand_total' => 100, 'prices_include_tax' => true];
    $deliveryChange = ['delivery' => array_replace($deliveryEdit, ['cost' => '70', 'payer' => $payer])];
    OrderDetailsEditor::apply($changed, $deliveryChange, 42);
    $check((float)$changed->cost === $expected && (float)$changed->totals['grand_total'] === $expected,
        'Delivery edits synchronize grand total for ' . $payer);
    $check((float)$changed->totals['shipping_gross'] === ($payer === 'order' ? 70.0 : 0.0),
        'Only delivery charged through the order enters totals for ' . $payer);
    $check(array_intersect_key($changed->totals, array_flip(['shipping_net', 'shipping_tax_rate', 'tax_total'])) === []
        && $changed->totals['subtotal_net'] === 64 && $changed->totals['subtotal_gross'] === 80,
        'Discard stale shipping taxes while preserving unchanged product subtotals');
    $snapshot = $changed->totals;
    OrderDetailsEditor::apply($changed, $deliveryChange, 42);
    $check($changed->totals === $snapshot && (float)$changed->cost === $expected,
        'Repeated delivery edit is idempotent for cost and totals');
}
$changed = clone $order;
$changed->totals = ['shipping_net' => 64, 'shipping_gross' => 80, 'shipping_tax_rate' => 25,
    'tax_total' => 16, 'grand_total' => 3350];
OrderDetailsEditor::apply($changed, ['delivery' => array_replace($deliveryEdit, ['cost' => '80', 'payer' => 'order'])], 42);
$check($changed->totals['shipping_net'] === 64 && $changed->totals['tax_total'] === 16,
    'Tracking-only edit preserves the unchanged tax basis');
foreach ([null, []] as $totals) {
    $changed = clone $order;
    $changed->totals = $totals;
    OrderDetailsEditor::apply($changed, ['delivery' => $deliveryEdit + ['payer' => 'order'],
        'payment' => ['total' => '100', 'amount_reason' => 'Agreement']], 42);
    $check($changed->totals === $totals, 'Edits do not create optional totals for orders without a breakdown');
}
$changed = clone $order;
$changed->totals = ['subtotal_gross' => 3270, 'shipping_gross' => 80, 'discount_gross' => 0,
    'tax_total' => 100, 'grand_total' => 3350];
OrderDetailsEditor::apply($changed, ['payment' => ['total' => '3200', 'amount_reason' => 'Agreement']], 42);
$check($changed->totals === ['grand_total' => 3200], 'Manual agreement discards unallocated tax and discount breakdown');
$changed = clone $order;
$changed->totals = ['subtotal_gross' => 3270, 'shipping_gross' => 80, 'tax_total' => 100, 'grand_total' => 3350];
$before = $changed->totals;
OrderDetailsEditor::apply($changed, ['payment' => ['total' => '3350', 'amount_reason' => 'Unchanged']], 42);
$check($changed->totals === $before, 'Unchanged manual total preserves the tax snapshot');

if (getenv('SCOMMERCE_ORDER_HTML')) echo getenv('SCOMMERCE_ORDER_HTML') === 'quick' ? $quickEdit : $html;
