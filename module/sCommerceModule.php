<?php
/**
 * E-commerce management module sCommerce
 */

use EvolutionCMS\Facades\ManagerTheme;
use EvolutionCMS\Models\SiteContent;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Seiger\sCommerce\Controllers\sCommerceController;
use Seiger\sCommerce\Controllers\TabOrderController;
use Seiger\sCommerce\Controllers\TabProductController;
use Seiger\sCommerce\Events\EventScope;
use Seiger\sCommerce\Facades\sCheckout;
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Interfaces\DeliveryMethodInterface;
use Seiger\sCommerce\Interfaces\PaymentMethodInterface;
use Seiger\sCommerce\Models\sAttribute;
use Seiger\sCommerce\Models\sAttributeValue;
use Seiger\sCommerce\Models\sCategory;
use Seiger\sCommerce\Models\sDashboardMetric;
use Seiger\sCommerce\Models\sDeliveryMethod;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sPaymentMethod;
use Seiger\sCommerce\Models\sProduct;
use Seiger\sCommerce\Models\sProductTranslate;
use Seiger\sCommerce\Models\sReview;
use Seiger\sCommerce\Payment\PaymentFlow;
use Seiger\sCommerce\Payment\PaymentMethodDiagnostics;
use Seiger\sCommerce\Services\ManagerAccess;
use Seiger\sCommerce\Services\OrderDetails;
use Seiger\sCommerce\Services\ManagerUrl;
use Seiger\sCommerce\Services\MethodDiscovery;
use Seiger\sGallery\Facades\sGallery;
use Seiger\sGallery\Models\sGalleryField;
use Seiger\sGallery\Models\sGalleryModel;
use Seiger\sTask\Facades\sTask;
use Seiger\sTask\Models\sWorker;

if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE != 'true') die("No access");
$get = request()->input('get', 'dashboard');
if ($denied = ManagerAccess::check(request(), $get)) {
    throw new HttpResponseException($denied);
}
if (!file_exists(EVO_CORE_PATH . 'custom/config/seiger/settings/sCommerce.php')) {
    evo()->webAlertAndQuit(__('sCommerce::global.finish_configuring'), "index.php?a=2");
}

$sCommerceController = new sCommerceController();
Paginator::defaultView('sCommerce::partials.pagination');
$iUrl = (int)request()->input('i', 0) > 0 ? '&i=' . (int)request()->input('i', 0) : '';
$pUrl = (int)request()->input('page', 1) > 1 ? '&page=' . (int)request()->input('page', 1) : '';
$editor = [];
$tabs = [];

$extendManagerTabs = static function (array $tabs, array $context = []): array {
    $events = evo()->invokeEvent('sCommerceManagerTabsEvent', [
        'tabs' => $tabs,
        'context' => $context,
        'dataInput' => (new sCommerceController())->getData(),
    ]);

    if (!is_array($events)) {
        return $tabs;
    }

    foreach ($events as $event) {
        if (is_string($event)) {
            $event = ['tabs' => [$event]];
        }
        if (!is_array($event)) {
            continue;
        }

        $eventTabs = $event['tabs'] ?? $event['tab'] ?? [];
        $eventTabs = is_array($eventTabs) ? $eventTabs : [$eventTabs];
        $eventTabs = array_values(array_filter($eventTabs, static fn($tab) => is_string($tab) && trim($tab) !== ''));
        if (!$eventTabs) {
            continue;
        }

        $eventTabs = array_values(array_filter($eventTabs, static fn($tab) => !in_array($tab, $tabs, true)));
        if (!$eventTabs) {
            continue;
        }

        $insertBefore = $event['insertBefore'] ?? null;
        $insertAfter = $event['insertAfter'] ?? null;

        if (is_string($insertBefore) && ($index = array_search($insertBefore, $tabs, true)) !== false) {
            array_splice($tabs, $index, 0, $eventTabs);
            continue;
        }
        if (is_string($insertAfter) && ($index = array_search($insertAfter, $tabs, true)) !== false) {
            array_splice($tabs, $index + 1, 0, $eventTabs);
            continue;
        }

        $tabs = array_merge($tabs, $eventTabs);
    }

    return $tabs;
};

$tabs[] = 'dashboard';

if (sCommerce::config('basic.orders_on', 1) == 1) {
    $tabs[] = 'orders';
    if (sCommerce::config('product.container_deposit_on', 0) == 1 && Schema::hasTable('s_container_returns')) {
        $tabs[] = 'containers';
    }
}
$tabs = array_merge($tabs, ['products', 'attributes', 'reviews']);
if (sCommerce::config('basic.integrations_on', 1) == 1) {
    $tabs[] = 'integrations';
}
if (count(sCommerce::config('basic.available_currencies', [])) > 1 && trim(sCommerce::config('basic.main_currency', ''))) {
    $tabs[] = 'currencies';
}
if (sCommerce::config('basic.payments_on', 1) == 1) {
    $tabs[] = 'payments';
}
if (sCommerce::config('basic.deliveries_on', 1) == 1) {
    $tabs[] = 'deliveries';
}
if (evo()->hasPermission('settings')) {
    $tabs[] = 'settings';
}
// A write dispatch has no tab-render lifecycle: do not run UI extension events
// before an action's business validation has decided whether it can change data.
$tabs = array_values(array_filter(array_key_exists($get, ManagerAccess::ACTIONS)
    ? $tabs : $extendManagerTabs($tabs, ['area' => 'root', 'get' => $get]), ManagerAccess::allows(...)));

switch ($get) {
    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */
    default:
        $sCommerceExternalHandlerHandled = false;
        if (is_array($handlers = evo()->invokeEvent('sCommerceManagerAddTabEvent'))) {
            foreach ($handlers as $handler) {
                if (trim($handler['handler']) && is_file($handler['handler'])) {
                    $handlerResponse = include_once $handler['handler'];
                    // Older add-ons emit a Location header instead of returning a response.
                    $prefix = 'Location: ' . sCommerce::moduleUrl();
                    foreach (headers_list() as $header) {
                        if (str_starts_with($header, $prefix)) {
                            header_remove('Location');
                            return ManagerUrl::redirect(substr($header, strlen($prefix)));
                        }
                    }
                    if ($handlerResponse instanceof \Symfony\Component\HttpFoundation\Response) {
                        return $handlerResponse;
                    }
                    if ($sCommerceExternalHandlerHandled === true) {
                        break;
                    }
                }
            }
        }
        if ($sCommerceExternalHandlerHandled === true) {
            break;
        }
    case "dashboard":
        $ordersAvailable = (int) sCommerce::config('basic.orders_on', 1) === 1;
        $data['ordersAvailable'] = $ordersAvailable;

        if (!$ordersAvailable) {
            $totalProducts = sProduct::count();
            $publishedProducts = sProduct::where('published', 1)->count();
            $unpublishedProducts = $totalProducts - $publishedProducts;
            $totalViews = (int) sProduct::sum('views');

            $topProductsData = sProduct::query()
                ->orderByDesc('views')
                ->orderByDesc('id')
                ->limit(7)
                ->get()
                ->map(static fn (sProduct $product): array => [
                    'id' => (int) $product->id,
                    'title' => (string) ($product->pagetitle ?? ''),
                    'cover' => (string) $product->cover_src,
                    'views' => (int) ($product->views ?? 0),
                    'sku' => trim((string) ($product->sku ?? '')),
                    'price' => (string) $product->price,
                ])
                ->all();

            $totalReviews = sReview::count();
            $newReviews = sReview::whereDate('created_at', today())->count();
            $averageRating = round((float) (sReview::avg('rating') ?? 0), 1);
            $recentReviews = sReview::query()
                ->with('toProduct')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();

            $dashboardPeriod = (int) request()->input('dashboard_period', 30);
            if (!in_array($dashboardPeriod, [7, 30, 90, 365], true)) {
                $dashboardPeriod = 30;
            }

            $viewsChartData = Schema::hasTable('s_commerce_dashboard')
                ? sDashboardMetric::viewsChartData($dashboardPeriod, $totalViews)
                : [];
            $viewsHistoryAvailable = count($viewsChartData) > 0;

            if (!$viewsHistoryAvailable) {
                // Preserve the cumulative snapshot until the daily worker has
                // collected enough data to produce a real time series.
                $viewsChartData = [[
                    'date' => now()->format('Y-m-d'),
                    'label' => now()->format('d.m'),
                    'views' => $totalViews,
                ]];
            }

            $data['totalProducts'] = $totalProducts;
            $data['publishedProducts'] = $publishedProducts;
            $data['unpublishedProducts'] = $unpublishedProducts;
            $data['totalViews'] = $totalViews;
            $data['topProducts'] = $topProductsData;
            $data['totalReviews'] = $totalReviews;
            $data['newReviews'] = $newReviews;
            $data['averageRating'] = $averageRating;
            $data['recentReviews'] = $recentReviews;
            $data['dashboardPeriod'] = $dashboardPeriod;
            $data['viewsChartData'] = $viewsChartData;
            $data['viewsHistoryAvailable'] = $viewsHistoryAvailable;

            $_SESSION['itemaction'] = 'Viewing Dashboard';
            $_SESSION['itemname'] = __('sCommerce::global.title');
            break;
        }

        $unprocessedes = [
            sOrder::ORDER_STATUS_NEW,
            sOrder::ORDER_STATUS_FAILED,
        ];
        $workings = [
            sOrder::ORDER_STATUS_PROCESSING,
            sOrder::ORDER_STATUS_CONFIRMED,
            sOrder::ORDER_STATUS_PACKING,
            sOrder::ORDER_STATUS_READY_FOR_SHIPMENT,
            sOrder::ORDER_STATUS_ON_HOLD,
            sOrder::ORDER_STATUS_RETURN_REQUESTED,
        ];
        $completeds = [
            sOrder::ORDER_STATUS_SHIPPED,
            sOrder::ORDER_STATUS_DELIVERED,
            sOrder::ORDER_STATUS_COMPLETED,
        ];
        $canceleds = [
            sOrder::ORDER_STATUS_CANCELED,
            sOrder::ORDER_STATUS_RETURNED,
            sOrder::ORDER_STATUS_RETURN_REQUESTED,
            sOrder::ORDER_STATUS_DELETED,
        ];

        // Test checkouts never count as sales.
        // Orders statistics
        $totalOrders = sOrder::live()->count();
        $newOrders = sOrder::live()->whereIn('status', $unprocessedes)->count();
        $workingOrders = sOrder::live()->whereIn('status', $workings)->count();
        $completedOrders = sOrder::live()->whereIn('status', $completeds)->count();
        $canceledOrders = sOrder::live()->whereIn('status', $canceleds)->count();

        // Today's statistics
        $todayOrders = sOrder::live()->whereDate('created_at', today())->count();
        $todayRevenue = sOrder::live()->whereDate('created_at', today())
            ->where('payment_status', sOrder::PAYMENT_STATUS_PAID)
            ->sum('cost');

        // This month statistics
        $monthOrders = sOrder::live()->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
        $monthRevenue = sOrder::live()->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('payment_status', sOrder::PAYMENT_STATUS_PAID)
            ->sum('cost');

        // Total revenue (paid orders)
        $totalRevenue = sOrder::live()->where('payment_status', sOrder::PAYMENT_STATUS_PAID)->sum('cost');

        // Products statistics
        $totalProducts = sProduct::count();
        $publishedProducts = sProduct::where('published', 1)->count();
        $unpublishedProducts = $totalProducts - $publishedProducts;

        // Payment statistics
        $paidOrders = sOrder::live()->where('payment_status', sOrder::PAYMENT_STATUS_PAID)->count();
        $pendingOrders = sOrder::live()->whereIn('payment_status', [
            sOrder::PAYMENT_STATUS_PENDING,
            sOrder::PAYMENT_STATUS_AWAITING_CONFIRMATION,
            sOrder::PAYMENT_STATUS_AUTHORIZED,
            sOrder::PAYMENT_STATUS_PENDING_VERIFICATION,
        ])->count();

        // Sales chart data
        $dashboardPeriod = (int) request()->input('dashboard_period', 30);
        if (!in_array($dashboardPeriod, [7, 30, 90, 365], true)) {
            $dashboardPeriod = 30;
        }
        $periodStart = now()->copy()->startOfDay()->subDays($dashboardPeriod - 1);
        $previousPeriodStart = $periodStart->copy()->subDays($dashboardPeriod);
        $previousPeriodEnd = $periodStart->copy()->subSecond();
        $salesByDate = sOrder::live()->selectRaw(
            'DATE(created_at) as date, SUM(CASE WHEN payment_status = ? THEN cost ELSE 0 END) as revenue, COUNT(*) as orders',
            [sOrder::PAYMENT_STATUS_PAID]
        )
            ->whereBetween('created_at', [$periodStart, now()])
            ->groupBy('date')
            ->get()
            ->keyBy('date');
        $salesChartData = [];
        for ($i = $dashboardPeriod - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $day = $salesByDate->get($date->format('Y-m-d'));
            $salesChartData[] = [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('d.m'),
                'revenue' => (float) ($day->revenue ?? 0),
                'orders' => (int) ($day->orders ?? 0),
            ];
        }
        $previousPeriodOrders = sOrder::live()->whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])->count();
        $previousPeriodRevenue = sOrder::live()->whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])
            ->where('payment_status', sOrder::PAYMENT_STATUS_PAID)
            ->sum('cost');
        $periodPaidOrders = sOrder::live()->whereBetween('created_at', [$periodStart, now()])
            ->where('payment_status', sOrder::PAYMENT_STATUS_PAID)
            ->count();
        $previousPeriodPaidOrders = sOrder::live()->whereBetween('created_at', [$previousPeriodStart, $previousPeriodEnd])
            ->where('payment_status', sOrder::PAYMENT_STATUS_PAID)
            ->count();

        // Recent orders
        $recentOrders = sOrder::live()->orderBy('created_at', 'desc')->limit(9)->get();

        // Top products
        $topProductsData = [];
        try {
            $allOrders = sOrder::live()->select('products')->get();
            $productStats = [];
            foreach ($allOrders as $order) {
                if (is_array($order->products)) {
                    foreach ($order->products as $product) {
                        if (isset($product['id'])) {
                            $productId = (int) $product['id'];
                            // A measured line (2530 mm of cable) is one unit sold.
                            $measured = isset($product['measure']);
                            $quantity = $measured ? 1 : max(1, (int) ($product['quantity'] ?? 1));
                            $price = isset($product['priceNumber']) && is_numeric($product['priceNumber'])
                                ? (float) $product['priceNumber']
                                : sCommerce::convertPriceNumber($product['price'] ?? 0, $order->currency, $order->currency);

                            $productStats[$productId] = $productStats[$productId] ?? ['orders' => 0, 'revenue' => 0.0];
                            $productStats[$productId]['orders'] += $quantity;
                            $productStats[$productId]['revenue'] += $measured ? \Seiger\sCommerce\Services\MeasuredQuantity::lineSum($product, $price) : $price * $quantity;
                        }
                    }
                }
            }
            uasort($productStats, static fn(array $left, array $right) => $right['orders'] <=> $left['orders']);
            $topProductIds = array_slice(array_keys($productStats), 0, 7);

            if (count($topProductIds) > 0) {
                $topProducts = sProduct::whereIn('id', $topProductIds)->get()->keyBy('id');
                foreach ($topProductIds as $productId) {
                    if (isset($topProducts[$productId])) {
                        $product = $topProducts[$productId];
                        $topProductsData[] = [
                            'id' => $product->id,
                            'title' => $product->pagetitle ?? 'N/A',
                            'cover' => $product->cover_src,
                            'views' => (int) ($product->views ?? 0),
                            'sku' => trim((string) $product->sku),
                            'count' => $productStats[$productId]['orders'] ?? 0,
                            'revenue' => $productStats[$productId]['revenue'] ?? 0,
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            // If error occurs, just skip top products
            $topProductsData = [];
        }

        $data['totalOrders'] = $totalOrders;
        $data['newOrders'] = $newOrders;
        $data['workingOrders'] = $workingOrders;
        $data['completedOrders'] = $completedOrders;
        $data['todayOrders'] = $todayOrders;
        $data['todayRevenue'] = $todayRevenue;
        $data['monthOrders'] = $monthOrders;
        $data['monthRevenue'] = $monthRevenue;
        $data['totalRevenue'] = $totalRevenue;
        $data['totalProducts'] = $totalProducts;
        $data['publishedProducts'] = $publishedProducts;
        $data['unpublishedProducts'] = $unpublishedProducts;
        $data['paidOrders'] = $paidOrders;
        $data['pendingOrders'] = $pendingOrders;
        $data['salesChartData'] = $salesChartData;
        $data['dashboardPeriod'] = $dashboardPeriod;
        $data['previousPeriodOrders'] = $previousPeriodOrders;
        $data['previousPeriodRevenue'] = $previousPeriodRevenue;
        $data['periodPaidOrders'] = $periodPaidOrders;
        $data['previousPeriodPaidOrders'] = $previousPeriodPaidOrders;
        $data['recentOrders'] = $recentOrders;
        $data['topProducts'] = $topProductsData ?? [];
        $data['unprocessedes'] = $unprocessedes;
        $data['workings'] = $workings;
        $data['completeds'] = $completeds;
        $data['canceleds'] = $canceleds;

        $domains = null;
        if (evo()->getConfig('check_sMultisite', false)) {
            $domains = \Seiger\sMultisite\Models\sMultisite::all()->keyBy('key');
        }
        $data['domains'] = $domains;

        $_SESSION['itemaction'] = 'Viewing Dashboard';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;

    /*
    |--------------------------------------------------------------------------
    | Orders
    |--------------------------------------------------------------------------
    */
    case "orders":
        $perpage = Cookie::get('scom_orders_page_items', 50);
        $dbStatuses = array_flip(sOrder::select('status')->distinct()->pluck('status')->toArray());
        $dbPaymentStatuses = array_flip(sOrder::select('payment_status')->distinct()->pluck('payment_status')->toArray());
        $parseFilterValues = static function ($value): array {
            $values = is_array($value) ? $value : explode(',', (string)$value);
            return array_values(array_unique(array_filter(array_map(static fn($item) => trim((string)$item), $values), static fn($item) => $item !== '')));
        };
        $selectedStatuses = array_values(array_filter(array_map('intval', $parseFilterValues(request()->input('status', []))), static fn($value) => isset($dbStatuses[$value])));
        $selectedPaymentStatuses = array_values(array_filter(array_map('intval', $parseFilterValues(request()->input('payment_status', []))), static fn($value) => isset($dbPaymentStatuses[$value])));
        $paymentFilter = request()->input('payment_method', []);
        // Array values are opaque checkout keys. Keep commas/whitespace inside an
        // identifier; legacy scalar URLs still use the comma-separated parser.
        $selectedPaymentMethods = is_array($paymentFilter)
            ? array_values(array_unique(array_filter($paymentFilter, static fn ($key) => is_string($key) && $key !== '')))
            : $parseFilterValues(is_string($paymentFilter) || is_int($paymentFilter) ? $paymentFilter : '');
        $selectedDeliveryMethods = $parseFilterValues(request()->input('delivery_method', []));
        $selectedDomains = $parseFilterValues(request()->input('domain', []));
        $validDate = static function (string $value): string {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            return $date && $date->format('Y-m-d') === $value ? $value : '';
        };
        $dateFrom = $validDate(trim((string)request()->input('date_from', '')));
        $dateTo = $validDate(trim((string)request()->input('date_to', '')));
        // Test checkouts are listed only in their explicit view.
        $environment = request()->input('environment') === 'test' ? 'test' : 'live';
        $order = request()->input('order', 'id');
        $order = in_array($order, ['id', 'client', 'created_at', 'cost', 'status', 'payment_status'], true) ? $order : 'id';
        $direc = request()->input('direc', 'desc') === 'asc' ? 'asc' : 'desc';

        $domains = null;
        if (evo()->getConfig('check_sMultisite', false)) {
            $domains = \Seiger\sMultisite\Models\sMultisite::all()->keyBy('key');
            $selectedDomains = array_values(array_intersect($selectedDomains, $domains->keys()->all()));
        } else {
            $selectedDomains = [];
        }

        $query = sOrder::query()->{$environment}()->select('*');
        if ($selectedDomains) {$query->whereIn('domain', $selectedDomains);}
        if ($selectedStatuses) {$query->whereIn('status', $selectedStatuses);}
        if ($selectedPaymentStatuses) {$query->whereIn('payment_status', $selectedPaymentStatuses);}
        if ($selectedPaymentMethods) {$query->whereIn('payment_info->method', $selectedPaymentMethods);}
        if ($selectedDeliveryMethods) {$query->whereIn(DB::raw("JSON_UNQUOTE(JSON_EXTRACT(delivery_info, '$.method'))"), $selectedDeliveryMethods);}
        if ($dateFrom !== '') {$query->whereDate('created_at', '>=', $dateFrom);}
        if ($dateTo !== '') {$query->whereDate('created_at', '<=', $dateTo);}
        if (request()->filled('search')) {$query->search();}
        if ($order === 'client') {
            $query->orderByRaw("CONCAT_WS(' ', JSON_UNQUOTE(JSON_EXTRACT(user_info, '$.first_name')), JSON_UNQUOTE(JSON_EXTRACT(user_info, '$.middle_name')), JSON_UNQUOTE(JSON_EXTRACT(user_info, '$.last_name'))) {$direc}");
        } else {
            $query->orderBy($order, $direc);
        }

        $unprocessedes = [
            sOrder::ORDER_STATUS_NEW,
            sOrder::ORDER_STATUS_FAILED,
        ];
        $workings = [
            sOrder::ORDER_STATUS_PROCESSING,
            sOrder::ORDER_STATUS_CONFIRMED,
            sOrder::ORDER_STATUS_PACKING,
            sOrder::ORDER_STATUS_READY_FOR_SHIPMENT,
            sOrder::ORDER_STATUS_ON_HOLD,
            sOrder::ORDER_STATUS_RETURN_REQUESTED,
        ];
        $completeds = [
            sOrder::ORDER_STATUS_SHIPPED,
            sOrder::ORDER_STATUS_DELIVERED,
            sOrder::ORDER_STATUS_COMPLETED,
        ];
        $canceleds = [
            sOrder::ORDER_STATUS_CANCELED,
            sOrder::ORDER_STATUS_RETURNED,
            sOrder::ORDER_STATUS_RETURN_REQUESTED,
            sOrder::ORDER_STATUS_DELETED,
        ];

        $data['items'] = $query->paginate($perpage)->withQueryString();
        $data['unprocessedes'] = $unprocessedes;
        $data['workings'] = $workings;
        $data['completeds'] = $completeds;
        $data['canceleds'] = $canceleds;
        $data['selectedStatuses'] = $selectedStatuses;
        $data['statuses'] = array_intersect_key(sOrder::listOrderStatuses(), $dbStatuses);
        $data['selectedPaymentStatuses'] = $selectedPaymentStatuses;
        $data['selectedPaymentMethods'] = $selectedPaymentMethods;
        $data['selectedDeliveryMethods'] = $selectedDeliveryMethods;
        $data['selectedDomains'] = $selectedDomains;
        $data['paymentStatuses'] = array_intersect_key(sOrder::listPaymentStatuses(), $dbPaymentStatuses);
        try {
            $data['paymentMethods'] = collect(sCheckout::getPayments())->keyBy('key');
        } catch (\Throwable) {
            $data['paymentMethods'] = collect();
        }
        try {
            $data['deliveryMethods'] = collect(sCheckout::getDeliveries(false))->keyBy('name');
        } catch (\Throwable) {
            $data['deliveryMethods'] = collect();
        }
        $data['total'] = sOrder::{$environment}()->count();
        $data['unprocessed'] = sOrder::{$environment}()->whereIn('status', $unprocessedes)->count();
        $data['working'] = sOrder::{$environment}()->whereIn('status', $workings)->count();
        $data['completed'] = sOrder::{$environment}()->whereIn('status', $completeds)->count();
        $data['canceled'] = sOrder::{$environment}()->whereIn('status', $canceleds)->count();
        $data['environment'] = $environment;
        $data['testOrders'] = $environment === 'test' ? $data['total'] : sOrder::test()->count();
        $data['domains'] = $domains;
        $_SESSION['itemaction'] = 'Viewing a list of orders';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "order":
        if ((request()->integer('i') < 1 || request()->has('repeat_from')) && !ManagerAccess::allows('orderSave')) {
            throw new HttpResponseException(new \Illuminate\Http\JsonResponse(['success' => false], 403));
        }
        $tabs = ['order'];
        $iUrl = trim($iUrl) ?: '&i=0';
        $requestId = (int)request()->input('i', 0);
        if ($requestId === 0) {
            // Opening the form must not persist an order or reserve a reference.
            $item = (new sOrder())->forceFill([
                'status' => sOrder::ORDER_STATUS_NEW,
                'payment_status' => sOrder::PAYMENT_STATUS_PENDING,
                'currency' => sCommerce::config('basic.main_currency', 'USD'),
                'cost' => 0,
                'user_id' => 0,
                'user_info' => [],
                'delivery_info' => [],
                'payment_info' => [],
                'products' => [],
                'manager_info' => [],
                'manager_notes' => [],
                'history' => [],
                'domain' => trim((string)evo()->getConfig('site_key', 'default')),
                'is_quick' => false,
                'do_not_call' => false,
            ]);
        } else {
            $item = sOrder::withTrashed()->findOrFail($requestId);
        }

        if ($requestId === 0 && request()->has('repeat_from')) {
            if (!request()->isMethod('GET') || empty($_SESSION['mgrValidated']) || !evo()->hasPermission('exec_module')) {
                throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException();
            }
            $repeatInput = request()->input('repeat_from');
            $repeatId = (is_string($repeatInput) || is_int($repeatInput))
                ? filter_var($repeatInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
            if (!$repeatId) {
                throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException();
            }
            $sourceOrder = sOrder::query()->findOrFail($repeatId);
            $item = (new \Seiger\sCommerce\Services\OrderRepeater())->draft($sourceOrder);
            $data['repeatSourceId'] = (int) $sourceOrder->id;
            $data['repeatToken'] = bin2hex(random_bytes(32));
        }

        $domains = null;
        if (evo()->getConfig('check_sMultisite', false)) {
            $domains = \Seiger\sMultisite\Models\sMultisite::all()->keyBy('key');
        }

        $unprocessedes = [
            sOrder::ORDER_STATUS_NEW,
            sOrder::ORDER_STATUS_FAILED,
        ];
        $workings = [
            sOrder::ORDER_STATUS_PROCESSING,
            sOrder::ORDER_STATUS_CONFIRMED,
            sOrder::ORDER_STATUS_PACKING,
            sOrder::ORDER_STATUS_READY_FOR_SHIPMENT,
            sOrder::ORDER_STATUS_ON_HOLD,
            sOrder::ORDER_STATUS_RETURN_REQUESTED,
        ];
        $completeds = [
            sOrder::ORDER_STATUS_SHIPPED,
            sOrder::ORDER_STATUS_DELIVERED,
            sOrder::ORDER_STATUS_COMPLETED,
        ];
        $canceleds = [
            sOrder::ORDER_STATUS_CANCELED,
            sOrder::ORDER_STATUS_RETURNED,
            sOrder::ORDER_STATUS_RETURN_REQUESTED,
            sOrder::ORDER_STATUS_DELETED,
        ];

        $data['item'] = $item;
        $data['unprocessedes'] = $unprocessedes;
        $data['workings'] = $workings;
        $data['completeds'] = $completeds;
        $data['canceleds'] = $canceleds;
        $paymentMethod = false;
        $paymentMethodName = '';
        if ($item && isset($item->payment_info['method'])) {
            $paymentMethodName = trim((string)$item->payment_info['method']);
        }
        if ($paymentMethodName !== '') {
            try {
                $paymentMethod = sCheckout::getPayment($paymentMethodName);
            } catch (\Throwable $e) {
                Log::warning("sCommerce order view: payment method '{$paymentMethodName}' is unavailable", [
                    'order_id' => $item->id ?? null,
                    'error' => $e->getMessage(),
                ]);
                $paymentMethod = false;
            }
        }
        $data['payment'] = $paymentMethod;
        // Display the saved delivery without validating the storefront cart or requesting a fresh carrier quote.
        $canEditOrder = $item->exists && !$item->deleted_at && ManagerAccess::allows('orderSave');
        $deliveryKey = $item->delivery_info['method'] ?? '';
        $deliveryKey = is_string($deliveryKey) ? trim($deliveryKey) : '';
        $deliveryTitles = ($canEditOrder || $deliveryKey !== '') ? OrderDetails::methods(false) : [];
        $data['delivery'] = isset($deliveryTitles[$deliveryKey])
            ? ['name' => $deliveryKey, 'title' => $deliveryTitles[$deliveryKey]]
            : false;
        $data['orderDeliveryMethods'] = $canEditOrder ? $deliveryTitles : [];
        $data['orderPaymentMethods'] = [];
        if ($canEditOrder) {
            foreach (['cities', 'warehouses'] as $lookup) {
                $route = 'nova-post.' . $lookup;
                if (\Illuminate\Support\Facades\Route::has($route)) {
                    $data['orderDeliveryLookups']['nova_post'][$lookup] = route($route, [], false);
                }
            }
            if (ManagerAccess::has('scommerce_payment_record')) {
                $data['orderPaymentMethods'] = OrderDetails::methods(true);
            }
        }
        $productIds = array_filter(array_column($item->products ?? [], 'id'));
        $data['orderInventory'] = $productIds ? sProduct::whereIn('id', $productIds)->pluck('inventory', 'id')->all() : [];

        $data['domains'] = $domains;
        $data['paymentPanel'] = ['rows' => [], 'operations' => [], 'orderActions' => [], 'partialCapture' => false, 'totals' => null];
        if ($item->exists && !isset($data['repeatSourceId'])) {
            try {
                $data['paymentPanel'] = (new \Seiger\sCommerce\Services\OrderPaymentAction())->panel($item);
            } catch (\Throwable $e) {
                Log::warning('sCommerce order view: payment ledger is unavailable', ['order_id' => $item->id, 'error' => $e->getMessage()]);
            }
        }
        $data['shipmentPanel'] = null;
        if ($item->exists && !isset($data['repeatSourceId']) && \Seiger\sCommerce\Services\OrderShipments::available()) {
            $data['shipmentPanel'] = [
                'rows' => $item->shipments()->get(),
                'nonce' => ManagerAccess::allows('orderShipmentSave')
                    ? \Seiger\sCommerce\Services\OrderPaymentAction::issueNonce((int)$item->id, 0, \Seiger\sCommerce\Controllers\OrderShipmentController::NONCE_ACTION) : null,
            ];
        }
        $data['actualQuantityNonce'] = null;
        if ($item->exists && !isset($data['repeatSourceId']) && ManagerAccess::allows('orderActualQuantitySave')
            && collect(is_array($item->products) ? $item->products : [])->contains(static fn ($line) => is_array($line) && isset($line['measure']))) {
            $data['actualQuantityNonce'] = \Seiger\sCommerce\Services\OrderPaymentAction::issueNonce((int)$item->id, 0, \Seiger\sCommerce\Controllers\OrderActualQuantityController::NONCE_ACTION);
        }
        $_SESSION['itemaction'] = $item->exists ? 'Editing a Order of #' . $item->id : 'Creating an Order';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "ordersBulkMenu":
        $response = (new \Seiger\sCommerce\Controllers\OrderBulkMenuController())->handle(request());
        if ($response->getStatusCode() === 200 && request()->input('action') !== 'print') {
            session()->flash('success', $response->getData(true)['message']);
        }
        return $response;
    case "ordersBulkExport":
        return (new \Seiger\sCommerce\Controllers\OrderBulkExportController())->handle(request());
    case "ordersBulkStatus":
        $response = (new \Seiger\sCommerce\Controllers\OrderBulkStatusController())->handle(request());
        if ($response->getStatusCode() === 200) {
            session()->flash('success', $response->getData(true)['message']);
        }
        return $response;
    case "orderPaymentAction":
        return (new \Seiger\sCommerce\Controllers\OrderPaymentActionController())->handle(request());
    case "orderShipmentSave":
        return (new \Seiger\sCommerce\Controllers\OrderShipmentController())->handle(request());
    case "orderActualQuantitySave":
        return (new \Seiger\sCommerce\Controllers\OrderActualQuantityController())->handle(request());
    case "orderRepeatSave":
        return (new \Seiger\sCommerce\Controllers\OrderRepeatController())->handle(request());
    case "orderSave":
        $requestId = request()->integer('i');
        $item = sOrder::find($requestId);
        $paymentNotice = null;
        $quantityNotice = null;

        if ($item) {
            // Refuse the whole request before notes, stock, ledger or status events.
            if (request()->has('source_currency') && request()->input('source_currency') !== (string)$item->currency) {
                throw new HttpResponseException(new \Illuminate\Http\JsonResponse(['success' => false, 'message' => __('sCommerce::order.currency_changed')], 409));
            }
            $orderStatus = request()->input('status', $item->status);
            if ((!is_int($orderStatus) && !is_string($orderStatus))
                || filter_var($orderStatus, FILTER_VALIDATE_INT) === false
                || !array_key_exists((int)$orderStatus, sOrder::listOrderStatuses())) {
                throw new HttpResponseException(new \Illuminate\Http\JsonResponse(['success' => false], 422));
            }
            if ((int)$orderStatus !== (int)$item->status
                && ((int)$orderStatus === sOrder::ORDER_STATUS_DELETED || (int)$item->status === sOrder::ORDER_STATUS_DELETED)
                && !ManagerAccess::has('settings')) {
                throw new HttpResponseException(new \Illuminate\Http\JsonResponse(['success' => false, 'message' => __('sCommerce::global.payment_action_forbidden')], 403));
            }
            $details = request()->input('details', []);
            if (!is_array($details) || ($details && request()->has('payment_status'))) {
                throw new HttpResponseException(new \Illuminate\Http\JsonResponse(['success' => false], 422));
            }
            $paymentStatus = request()->input('payment_status', $item->payment_status);
            if ((!is_int($paymentStatus) && !is_string($paymentStatus))
                || filter_var($paymentStatus, FILTER_VALIDATE_INT) === false
                || !array_key_exists((int)$paymentStatus, sOrder::listPaymentStatuses())) {
                throw new HttpResponseException(new \Illuminate\Http\JsonResponse(['success' => false], 422));
            }
            if (!ManagerAccess::paymentStatus((int)$item->payment_status, (int)$paymentStatus)) {
                throw new HttpResponseException(new \Illuminate\Http\JsonResponse(['success' => false, 'message' => __('sCommerce::global.payment_action_forbidden')], 403));
            }
            $scope = EventScope::begin('manager', (int)evo()->getLoginUserID('mgr'));
            $history = $item->history;
            if (!is_array($history)) {
                $history = [];
            }

            $payment_status = request()->integer('payment_status', $item->payment_status);
            if ($payment_status != $item->payment_status) {
                if ((new PaymentFlow())->ledgerAvailable()) {
                    try {
                        $history[] = (new PaymentFlow())->applyManagerOverride($item, $payment_status, (int) evo()->getLoginUserID('mgr'));
                    } catch (\InvalidArgumentException $e) {
                        // "Partially paid" needs an amount: recorded in the Payments panel instead.
                        $paymentNotice = 'partial_use_record';
                    }
                } else {
                    $item->payment_status = $payment_status;
                    $history[] = [
                        'payment_status' => $payment_status,
                        'timestamp' => now()->toDateTimeString(),
                        'user_id' => (int) evo()->getLoginUserID('mgr'),
                    ];
                }
            }

            $status = request()->integer('status', $item->status);
            $item->history = $history;
            (new \Seiger\sCommerce\Services\OrderStatusUpdater())->apply($item, $status, (int)evo()->getLoginUserID('mgr'));
            $history = $item->history;

            if (request()->string('note')->isNotEmpty()) {
                $manager_notes = $item->manager_notes;
                if (!is_array($manager_notes)) {
                    $manager_notes = [];
                }
                $manager_notes[] = [
                    'comment' => request()->string('note')->value(),
                    'markdown' => request()->boolean('note_markdown'),
                    'timestamp' => now()->toDateTimeString(),
                    'user_id' => (int)evo()->getLoginUserID('mgr'),
                ];
                $item->manager_notes = $manager_notes;
            }

            // Update order customer info (does not update user in DB)
            $userInfoInput = request()->input('user_info', null);
            if (is_array($userInfoInput)) {
                $allowedKeys = ['first_name', 'middle_name', 'last_name', 'email', 'phone', 'recipient_person', 'recipient_phone'];
                $userInfo = $item->user_info;
                if (!is_array($userInfo)) {
                    $userInfo = [];
                }

                $changed = [];
                foreach ($allowedKeys as $key) {
                    if (!array_key_exists($key, $userInfoInput)) {
                        continue;
                    }

                    $newValue = trim((string)($userInfoInput[$key] ?? ''));
                    if ($key === 'email') {
                        $newValue = function_exists('mb_strtolower') ? mb_strtolower($newValue) : strtolower($newValue);
                    }

                    $oldValue = (string)($userInfo[$key] ?? '');
                    if ($oldValue !== $newValue) {
                        $userInfo[$key] = $newValue;
                        $changed[] = $key;
                    }
                }

                if (!empty($changed)) {
                    $item->user_info = $userInfo;
                    $history[] = [
                        'user_info_updated' => $changed,
                        'timestamp' => now()->toDateTimeString(),
                        'user_id' => (int)evo()->getLoginUserID('mgr'),
                    ];
                }
            }

            // Update products if provided; identity, measured rules and the cost are recalculated on the server.
            $productsChanged = false;
            if (request()->has('products_data')) {
                $productsDataJson = request()->string('products_data')->value();
                $productsData = json_decode($productsDataJson, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($productsData)) {
                    try {
                        $productsChanged = (new \Seiger\sCommerce\Services\OrderLineEditor())->apply($item, $productsData);
                    } catch (\Seiger\sCommerce\Services\MeasuredQuantityException $e) {
                        $quantityNotice = [$e->messageKey, (string)(array_values($e->replace)[0] ?? '')];
                    }

                    if ($productsChanged) {
                        $history[] = [
                            'products_updated' => true,
                            'timestamp' => now()->toDateTimeString(),
                            'user_id' => (int)evo()->getLoginUserID('mgr'),
                        ];
                    }
                }
            }

            $item->history = $history;
            if ($details) {
                try {
                    \Seiger\sCommerce\Services\OrderDetailsEditor::apply($item, $details, (int)evo()->getLoginUserID('mgr'));
                } catch (\Throwable $exception) {
                    $scope->end();
                    throw $exception;
                }
            }
            $saved = true;
            try {
                // Locally committed stock follows changed, added and removed lines.
                \Illuminate\Support\Facades\DB::transaction(function () use ($item, $productsChanged): void {
                    // Do not mix prices from an older manager tab with a newly converted order.
                    if (request()->has('source_currency') || $item->isDirty('currency')) {
                        $stored = sOrder::whereKey($item->id)->lockForUpdate()->value('currency');
                        if ($stored === null || $stored !== $item->getOriginal('currency')) {
                            throw new HttpResponseException(new \Illuminate\Http\JsonResponse(['success' => false, 'message' => __('sCommerce::order.currency_changed')], 409));
                        }
                    }
                    $item->update();
                    if ($productsChanged) {
                        (new \Seiger\sCommerce\Services\StockCommitter())->adjust($item);
                    }
                });
            } catch (\Seiger\sCommerce\Services\StockShortageException) {
                $saved = false;
                $quantityNotice = ['order_stock_shortage', ''];
            } catch (\Throwable $exception) {
                $scope->end();
                throw $exception;
            }

            $_SESSION['itemaction'] = 'Saving a Order of #' . $item->id;
            $_SESSION['itemname'] = __('sCommerce::global.title');
            $scope->end();
            if ($saved) {
                evo()->invokeEvent('sCommerceAfterOrderSave', compact('item'));
            }
        }

        $back = str_replace('&i=0', '&i=' . ($item->id ?? 0), (request()->back ?? '&get=orders'));
        if ($paymentNotice !== null) {
            // Flash data does not survive the EVO session proxy sync, so the notice travels in the URL.
            $back .= '&payment_notice=' . $paymentNotice;
        }
        if ($quantityNotice !== null) {
            $back .= '&quantity_notice=' . urlencode($quantityNotice[0]) . '&notice_arg=' . urlencode(mb_substr($quantityNotice[1], 0, 40));
        }
        return ManagerUrl::redirect($back);
    case "orderDelete":
        $requestId = request()->integer('i');
        $result = EventScope::run('manager', (int)evo()->getLoginUserID('mgr'), fn () => (new TabOrderController)->delete($requestId));

        if ($result['success']) {
            session()->flash('success', $result['message']);
        } else {
            session()->flash('error', $result['message']);
        }

        $back = request()->back ?? '&get=orders';
        return ManagerUrl::redirect($back);
    case "orderSearchCustomers":
        $query = trim(request()->string('search')->value());
        $matches = [];
        if (mb_strlen($query) >= 3 && mb_strlen($query) <= 100 && !strpbrk($query, '%_')) {
            $matches = \EvolutionCMS\Models\UserAttribute::query()
                ->whereIn('internalKey', sOrder::query()->select('user_id')->where('user_id', '>', 0))
                ->where(function ($builder) use ($query) {
                    foreach (['fullname', 'phone', 'mobilephone', 'email'] as $field) {
                        $builder->orWhere($field, 'like', '%' . $query . '%');
                    }
                })->limit(8)->get(['internalKey', 'fullname', 'phone', 'mobilephone', 'email'])
                ->map(static fn ($row) => ['id' => $row->internalKey, 'name' => $row->fullname,
                    'phone' => $row->phone ?: $row->mobilephone, 'email' => $row->email])->values();
        }
        return new \Illuminate\Http\JsonResponse(['matches' => $matches], 200, ['Cache-Control' => 'private, no-store']);
    case "orderSearchProducts":
        $search = request()->string('search')->value();
        $products = [];

        if (strlen($search) >= 2) {
            $locale = evo()->getLocale();
            $productQuery = \Seiger\sCommerce\Models\sProduct::lang($locale)
                ->where(function($q) use ($search) {
                    $q->where('s_products.sku', 'like', '%' . $search . '%')
                        ->orWhere('spt.pagetitle', 'like', '%' . $search . '%')
                        ->orWhere('spt.longtitle', 'like', '%' . $search . '%');
                })
                ->active()
                ->limit(20)
                ->get();

            $orderCurrency = request()->string('currency', sCommerce::currentCurrency())->value();

            foreach ($productQuery as $product) {
                $productData = sCommerce::getProduct($product->id, $locale);
                $priceNumber = sCommerce::resolveProductPricing(($productData->id ?? 0) ? $productData : $product, $orderCurrency)['priceAsFloat'];
                $priceFormatted = sCommerce::convertPrice($priceNumber, $orderCurrency);
                $products[] = array_merge([
                    'id' => $product->id,
                    'title' => $productData->pagetitle ?? $product->pagetitle ?? '',
                    'sku' => $product->sku ?? '',
                    'price' => $priceFormatted,
                    'priceNumber' => $priceNumber, // Store numeric price for calculations
                    'inventory' => $product->inventory,
                    'coverSrc' => $productData->coverSrc ?? '/assets/images/noimage.png',
                    'link' => $productData->link ?? '#',
                ], app(\Seiger\sCommerce\Services\OrderLineIdentity::class)->snapshot(($productData->id ?? 0) ? $productData : $product));
            }
        }

        return new \Illuminate\Http\JsonResponse(['success' => true, 'products' => $products]);
    /*
    |--------------------------------------------------------------------------
    | Container returns
    |--------------------------------------------------------------------------
    */
    case "containers":
        $data['returns'] = Schema::hasTable('s_container_returns')
            ? \Seiger\sCommerce\Models\sContainerReturn::query()->latest('id')->limit(100)->get() : collect();
        $data['depositProducts'] = Schema::hasColumn('s_products', 'deposit')
            ? sProduct::lang(evo()->getLocale())->where('s_products.deposit', '>', 0)->orderBy('s_products.sku')->limit(500)->get() : collect();
        $data['containerNonce'] = \Seiger\sCommerce\Services\OrderPaymentAction::permitted(\Seiger\sCommerce\Controllers\ContainerReturnController::NONCE_ACTION)
            ? \Seiger\sCommerce\Services\OrderPaymentAction::issueNonce(0, 0, \Seiger\sCommerce\Controllers\ContainerReturnController::NONCE_ACTION) : null;
        $_SESSION['itemaction'] = 'Viewing container returns';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "containerReturnSave":
        $result = (new \Seiger\sCommerce\Controllers\ContainerReturnController())->save(request());
        // Flash data does not survive the EVO session proxy sync, so the notice travels in the URL.
        return ManagerUrl::redirect('&get=containers&container_notice=' . rawurlencode($result['success'] ? 'ok' : $result['message']));
    /*
    |--------------------------------------------------------------------------
    | Products
    |--------------------------------------------------------------------------
    */
    case "products":
        $perpage = Cookie::get('scom_per_page', 50);
        $cat = request()->input('cat', 0);
        $allCats = DB::table('s_product_category')->groupBy('category')->get()->pluck('category')->toArray();
        if (!evo()->getConfig('check_sMultisite', false)) {
            $allCats = array_merge([sCommerce::config('basic.catalog_root', evo()->getConfig('site_start', 1))], $allCats);
        }
        $cat = in_array($cat, $allCats) ? $cat : 0;

        if ($cat > 0) {
            $order = request()->input('order', 'position');
            $direc = request()->input('direc', 'asc');
        } else {
            $order = request()->input('order', 'id');
            $direc = request()->input('direc', 'desc');
        }

        $productsAttributeAliases = [];
        $productsAttributes = collect();
        $productsAttributeFilters = [];
        $productsAttributeFilterOptions = collect();
        if (evo()->getConfig('scom_pro', false)) {
            $productsAttributeAliases = array_values(array_filter(array_map('trim', sCommerce::config('products.attributes', []))));
            $productsAttributeFiltersInput = request()->input('attribute_filters', []);
            $productsAttributeFiltersInput = is_array($productsAttributeFiltersInput) ? $productsAttributeFiltersInput : [];

            if (count($productsAttributeAliases)) {
                $productsAttributes = sAttribute::with('values')
                    ->whereIn('alias', $productsAttributeAliases)
                    ->get()
                    ->keyBy('alias');

                foreach ($productsAttributeAliases as $alias) {
                    $attribute = $productsAttributes->get($alias);
                    $valueId = (int)($productsAttributeFiltersInput[$alias] ?? 0);
                    if ($attribute && $valueId > 0) {
                        $productsAttributeFilters[$alias] = $valueId;
                    }
                }

                $productsAttributeFilterOptions = $productsAttributes
                    ->mapWithKeys(fn($attribute, $alias) => [$alias => $attribute->values]);
            }
        }

        $query = sProduct::lang($sCommerceController->langDefault())
            ->search()
            ->extractConstructor()
            ->addSelect(['position' =>
                DB::table('s_product_category')
                    ->select('position')
                    ->where('s_product_category.category', $cat)
                    ->orWhere('s_product_category.scope', 'primary')
                    ->whereColumn('s_product_category.product', 's_products.id')
                    ->limit(1)
            ]);

        if ($cat > 0) {
            $query->whereHas('categories', function ($q) use ($cat) {
                $q->where('category', $cat);
            });
        }

        foreach ($productsAttributeFilters as $alias => $valueId) {
            $attribute = $productsAttributes->get($alias);
            if ($attribute) {
                $query->whereExists(function ($q) use ($attribute, $valueId) {
                    $q->select(DB::raw(1))
                        ->from('s_product_attribute_values')
                        ->whereColumn('s_product_attribute_values.product', 's_products.id')
                        ->where('s_product_attribute_values.attribute', $attribute->id)
                        ->where('s_product_attribute_values.valueid', $valueId);
                });
            }
        }

        switch ($order) {
            case "category":
                $query->addSelect(
                    DB::Raw(
                        '(select `' . DB::getTablePrefix() . 'site_content`.`pagetitle` 
                        from `' . DB::getTablePrefix() . 'site_content` 
                        where `' . DB::getTablePrefix() . 'site_content`.`id` = (
                            select `' . DB::getTablePrefix() . 's_product_category`.`category` 
                            from `' . DB::getTablePrefix() . 's_product_category`
                            where `' . DB::getTablePrefix() . 's_product_category`.`product` = `' . DB::getTablePrefix() . 's_products`.`id`
                            limit 1)
                        ) as cat'
                    )
                );
                $query->orderBy('cat', $direc);
                break;
            case str_starts_with($order, 'a.'):
                $order = ltrim($order, 'a.');
                $hasLang = Schema::hasColumn('s_attribute_values', ManagerTheme::getLang());
                $query->addSelect(['sort' =>
                    DB::table('s_attribute_values')
                        ->select(DB::raw(
                            $hasLang
                                ? "CASE WHEN " . ManagerTheme::getLang() . " IS NOT NULL AND " . ManagerTheme::getLang() . " != '' THEN " . ManagerTheme::getLang() . " ELSE base END as value"
                                : "base as value"
                        ))
                        ->where('s_attribute_values.avid', function ($q) use ($order) {
                            $q->select('valueid')
                                ->from('s_product_attribute_values')
                                ->where('s_product_attribute_values.attribute', function ($q) use ($order) {
                                    $q->select('id')
                                        ->from('s_attributes')
                                        ->where('s_attributes.alias', $order);
                                })
                                ->whereColumn('s_product_attribute_values.product', 's_products.id')
                                ->limit(1);
                        })
                        ->union(DB::table('s_product_attribute_values')
                            ->select('value')
                            ->where('s_product_attribute_values.attribute', function ($q) use ($order) {
                                $q->select('id')
                                    ->from('s_attributes')
                                    ->where('s_attributes.alias', $order);
                            })
                            ->whereColumn('s_product_attribute_values.product', 's_products.id')
                            ->limit(1)
                        )
                        ->limit(1)
                ]);
                $query->orderBy('sort', $direc);
                break;
            default:
                $query->orderBy($order, $direc);
                break;
        }

        $items = $query->paginate($perpage);
        $resources = Cache::rememberForever(
            'sCommerceProductsResourcesManager',
            fn () => SiteContent::query()
                ->select('id', 'pagetitle')
                ->whereIn('id', $allCats)
                ->orderBy('pagetitle')
                ->pluck('pagetitle', 'id')
                ->all()
        );

        $domains = null;
        if (evo()->getConfig('check_sMultisite', false)) {
            $domains = \Seiger\sMultisite\Models\sMultisite::all();
        }

        $listCategories = Cache::rememberForever(
            'sCommerceListCategoriesManager',
            function () use ($domains, $resources, $sCommerceController) {
                if ($domains && count($domains)) {
                    $out = [];
                    foreach ($domains as $domain) {
                        $root = sCommerce::config('basic.catalog_root' . $domain->key, $domain->site_start);
                        $res = $sCommerceController->listCategories($root);
                        foreach ($res as $key => $value) {
                            if (isset($resources[$key])) {
                                $out[$domain->key][$key] = $value;
                            }
                        }
                    }
                    return $out;
                }

                $root = sCommerce::config('basic.catalog_root', evo()->getConfig('site_start', 1));
                return $sCommerceController->listCategories($root);
            }
        );

        $data['items'] = $items;
        $data['total'] = sProduct::count();
        $data['active'] = sProduct::wherePublished(1)->count();
        $data['disactive'] = $data['total'] - $data['active'];
        $data['domains'] = $domains;
        $data['resources'] = $resources;
        $data['listCategories'] = $listCategories;
        $data['cat'] = $cat;
        $data['productsAttributes'] = $productsAttributes;
        $data['productsAttributeFilters'] = $productsAttributeFilters;
        $data['productsAttributeFilterOptions'] = $productsAttributeFilterOptions;
        $_SESSION['itemaction'] = 'Viewing a list of products';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "sortproducts":
        $tabs = ['sortproducts'];
        $cat = request()->input('cat', 0);
        $catName = sCategory::find($cat)->pagetitle ?? __('sCommerce::global.title');
        $query = sProduct::lang($sCommerceController->langDefault());

        if (count(sCommerce::config('products.additional_fields', []))) {
            foreach (sCommerce::config('products.additional_fields', []) as $field) {
                $query->addSelect(
                    DB::Raw(
                        '(select `' . DB::getTablePrefix() . 's_product_translates`.`constructor` ->> "$.'.$field.'"
                        from `' . DB::getTablePrefix() . 's_product_translates` 
                        where `' . DB::getTablePrefix() . 's_product_translates`.`product` = `' . DB::getTablePrefix() . 's_products`.`id`
                        and `' . DB::getTablePrefix() . 's_product_translates`.`lang` = "base"
                        ) as ' . $field
                    )
                );
            }
        }

        $query->addSelect(['position' =>
            DB::table('s_product_category')
                ->select('position')
                ->where('s_product_category.category', $cat)
                ->whereColumn('s_product_category.product', 's_products.id')
        ])->whereHas('categories', function ($q) use ($cat) {$q->where('category', $cat);})
            ->orderBy('position');

        $data['cat'] = $cat;
        $data['catName'] = $catName;
        $data['items'] = $query->get();
        $_SESSION['itemaction'] = 'Sorting a list of products by Category ' . $catName;
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "sortproductssave":
        $cat = request()->input('cat', 0);
        $catName = sCategory::find($cat)->pagetitle ?? __('sCommerce::global.title');
        $products = request()->get('products', []);

        foreach ($products as $position => $product) {
            DB::table('s_product_category')
                ->where('category', $cat)
                ->where('product', $product)
                ->update(['position' => $position]);
        }

        $_SESSION['itemaction'] = 'Save Sorting products in Category ' . $catName;
        $_SESSION['itemname'] = __('sCommerce::global.title');
        $back = '&get=products&cat='.$cat;
        return ManagerUrl::redirect($back);
    /*
    |--------------------------------------------------------------------------
    | Product
    |--------------------------------------------------------------------------
    */
    case "product":
        $tabs = ['product'];
        $iUrl = trim($iUrl) ?: '&i=0';
        $requestId = (int)request()->input('i', 0);
        $product = sCommerce::getProduct($requestId);

        if ($product && (int)$product?->mode > 0) {
            if (in_array($product->mode, [
                sProduct::MODE_GROUP,
            ])) {
                $tabs[] = 'modifications';
            }
        }

        $categoryParentsIds = [0];
        if ($product->categories) {
            foreach ($product->categories as $category) {
                $categoryParentsIds = array_merge($categoryParentsIds, $sCommerceController->categoryParentsIds($category->id));
            }
        }

        $attributes = sAttribute::whereHas('categories', function ($q) use ($categoryParentsIds) {
            $q->whereIn('category', $categoryParentsIds);
        })->get();
        if ($attributes->count()) {
            $tabs[] = 'prodattributes';
        }

        $data['categories'] = $product->categories->pluck('id')->toArray();
        $data['item'] = $product;

        $tabs = $extendManagerTabs($tabs, ['area' => 'product', 'get' => $get, 'productId' => $requestId, 'product' => $product]);
        $tabs[] = 'content';

        if ($requestId > 0) {
            $_SESSION['itemaction'] = 'Editing Product';
            $_SESSION['itemname'] = $product->title;
        } else {
            $_SESSION['itemaction'] = 'Creating a Product';
            $_SESSION['itemname'] = __('sCommerce::global.title');
        }
        break;
    case "productForView":
        $requestId = (int)request()->input('i', 0);
        $view = request()->input('view');
        $parameters = json_decode(request()->string('parameters', ''), true) ?: [];
        $data['success'] = 0;

        if ($requestId && $view) {
            $product = sCommerce::getProduct($requestId);
            if ($product) {
                $data['success'] = 1;
                $data['view'] = $sCommerceController->view($view, ['item' => $product, 'parameters' => $parameters])->render();
            }
        }

        return new \Illuminate\Http\JsonResponse($data);
    case "productSave":
        $filters = ['constructor'];
        $all = request()->all();
        $requestId = (int)request()->input('i', 0);
        $alias = request()->input('alias', 'new-product');
        $product = sCommerce::getProduct($requestId);
        $prodCats = $product->categories->mapWithKeys(function ($value) {return [$value->id => $value->pivot->position];})->all();

        // Get categories with primary scope before saving
        $catsBefore = $product->categories()
            ->wherePivot('scope', 'LIKE', 'primary%')
            ->pluck('s_product_category.category')
            ->toArray();

        $votes = data_is_json($product->votes ?? '', true);
        $cover = sGallery::first('product', $requestId);

        if (empty($alias) || str_starts_with($alias, 'new-product')) {
            $translate = sProductTranslate::whereProduct($requestId)
                ->whereIn('lang', ['en', $sCommerceController->langDefault()])
                ->orderByRaw("CASE lang WHEN 'en' THEN 0 WHEN ? THEN 1 ELSE 2 END", [$sCommerceController->langDefault()])
                ->first();
            if ($translate) {
                $alias = trim($translate->pagetitle) ?: 'new-product';
            } else {
                $alias = 'new-product';
            }
        }

        if (!$votes) {
            $votes = [];
            $votes['total'] = 0;
            $votes['1'] = 0;
            $votes['2'] = 0;
            $votes['3'] = 0;
            $votes['4'] = 0;
            $votes['5'] = 0;
        }

        $summ = 0;
        foreach ($votes as $key => $value) {
            if ((int)$key > 0) {
                $summ += (int)$key * (int)$value;
            }
        }
        $rating = (int)$votes['total'] > 0 ? round($summ / ($votes['total'] ?? 1), 1) : 0;

        $product->published = (int)request()->input('published', 0);
        $product->availability = (int)request()->input('availability', 0);
        $product->sku = request()->input('sku', '');
        $product->alias = $sCommerceController->validateAlias($alias, (int)$product->id);
        $product->rating = $rating;
        if (sCommerce::config('product.inventory_on', 0) == 2) {
            $product->inventory = (int)request()->input('inventory', 0);
        }
        $product->price_regular = $sCommerceController->validatePrice(request()->input('price_regular', 0));
        $product->price_special = $sCommerceController->validatePrice(request()->input('price_special', 0));
        $product->price_opt_regular = $sCommerceController->validatePrice(request()->input('price_opt_regular', 0));
        $product->price_opt_special = $sCommerceController->validatePrice(request()->input('price_opt_special', 0));
        if (sCommerce::config('product.container_deposit_on', 0) == 1 && Schema::hasColumn('s_products', 'deposit')) {
            $product->deposit = $sCommerceController->validatePrice(request()->input('deposit', 0));
        }
        $product->currency = request()->input('currency', sCommerce::config('basic.main_currency', 'USD'));
        // Only existing positive legacy fields are submitted by the product form.
        foreach (sProduct::PHYSICAL_ATTRIBUTES as $field) {
            if ((float) ($product->getAttributes()[$field] ?? 0) > 0 && request()->has($field)) {
                $product->setPhysicalValue($field, request()->input($field));
                $product->setAttribute($field, 0);
            }
        }
        $product->cover = str_replace(EVO_SITE_URL, '', $cover->src ?? '/assets/images/noimage.png');
        $product->relevants = json_encode(request()->input('relevants', []), JSON_UNESCAPED_UNICODE);
        $product->similar = json_encode(request()->input('similar', []), JSON_UNESCAPED_UNICODE);
        $product->tmplvars = json_encode(request()->input('tmplvars', []), JSON_UNESCAPED_UNICODE);
        $product->votes = json_encode($votes, JSON_UNESCAPED_UNICODE);
        $product->mode = request()->integer('mode');
        // Measured settings are validated together; on refusal the rest of the product is still saved.
        // Forms without the "Sold by" block leave them unchanged.
        $quantityNotice = null;
        if (request()->has('measure') && Schema::hasColumn('s_products', 'measure')) {
            try {
                foreach (\Seiger\sCommerce\Services\MeasuredQuantity::productSettings(request()->only(\Seiger\sCommerce\Services\MeasuredQuantity::PRODUCT_COLUMNS), $product) as $column => $value) {
                    $product->{$column} = $value;
                }
            } catch (\Seiger\sCommerce\Services\MeasuredQuantityException $e) {
                $quantityNotice = $e->messageKey;
            }
        }
        $product->stockSource = 'manager';
        EventScope::run('manager', (int)evo()->getLoginUserID('mgr'), fn () => $product->save());

        $inputCats = (array)request()->input('categories', []);
        $categories = [];
        foreach ($inputCats as $cat) {
            $categories[$cat] = ['position' => ($prodCats[$cat] ?? 0)];
        }
        if (evo()->getConfig('check_sMultisite', false)) {
            foreach(Seiger\sMultisite\Models\sMultisite::all() as $domain) {
                $parent = (int)request()->input('parent_' . $domain->key, 0);
                if ($parent > 0) {
                    $categories[$parent] = ['scope' => 'primary_' . $domain->key, 'position' => ($prodCats[$parent] ?? 0)];
                }
            }
        } else {
            $parent = (int)request()->input('parent', sCommerce::config('basic.catalog_root', evo()->getConfig('site_start', 1)));
            $categories[$parent] = ['scope' => 'primary', 'position' => ($prodCats[$parent] ?? 0)];
        }
        $product->categories()->sync([]);
        $product->categories()->sync($categories);

        if (!$product->texts->count()) {
            $product->texts()->create(['lang' => $sCommerceController->langDefault()]);
        }

        $constructorInput = [];
        foreach ($filters as $filter) {
            foreach ($all as $key => $value) {
                if (str_starts_with($key, $filter . '__')) {
                    $key = str_replace($filter . '__', '', $key);
                    $constructorInput[$key] = $value;
                }
            }
        }

        $text = null;
        foreach ($product->texts as $text) {
            $constructor = data_is_json($text->constructor, true);
            if (is_array($constructor)) {
                $constructor = array_merge($constructor, $constructorInput);
            } else {
                $constructor = $constructorInput;
            }
            $text->constructor = json_encode($constructor);
            $text->update();
        }

        // Get categories with primary scope after saving
        $catsAfter = $product->categories()
            ->wherePivot('scope', 'LIKE', 'primary%')
            ->pluck('s_product_category.category')
            ->toArray();

        // Check if primary categories were changed
        $primaryCategoriesChanged = count(array_diff($catsBefore, $catsAfter)) > 0 || count(array_diff($catsAfter, $catsBefore)) > 0;

        if (isset($product->getChanges()['alias']) || $primaryCategoriesChanged) {
            // Primary categories or alias changed - trigger cache rebuild
            sTask::create('sProductsListingCache', 'make');
        }

        $_SESSION['itemaction'] = 'Saving Product';
        $_SESSION['itemname'] = $product->title;
        $back = str_replace('&i=0', '&i=' . $product->id, (request()->back ?? '&get=product'));
        if ($quantityNotice !== null) {
            $back .= '&quantity_notice=' . urlencode($quantityNotice);
        }
        evo()->invokeEvent('sCommerceAfterProductSave', compact('product', 'text'));
        return ManagerUrl::redirect($back);
    case "productDuplicate":
        $requestId = (int)request()->input('i', 0);
        $product = sCommerce::getProduct($requestId);

        if ($requestId > 0 && $product && isset($product->id) && (int)$product->id > 0) {
            // Consume legacy measurements before copying the normal attribute rows.
            $product->save();
            // Product
            $newProduct = sCommerce::getProduct(0);
            $newProduct->published = 0;
            $newProduct->availability = $product->availability;
            $newProduct->sku = $product->sku;
            $newProduct->alias = $sCommerceController->validateAlias($product->alias . '-duplicate', 0);
            $newProduct->rating = $product->rating;
            $newProduct->inventory = $product->inventory;
            $newProduct->price_regular = $product->price_regular;
            $newProduct->price_special = $product->price_special;
            $newProduct->price_opt_regular = $product->price_opt_regular;
            $newProduct->price_opt_special = $product->price_opt_special;
            $newProduct->currency = $product->currency;
            $newProduct->cover = $product->cover;
            $newProduct->relevants = $product->relevants;
            $newProduct->similar = $product->similar;
            $newProduct->tmplvars = $product->tmplvars;
            $newProduct->votes = $product->votes;
            $newProduct->mode = $product->mode;
            $newProduct->additional = $product->additional;
            $newProduct->representation = $product->representation;
            $newProduct->save();

            // Categories
            $categories = $product->categories()->withPivot('scope')->get();
            foreach ($categories as $category) {
                $newProduct->categories()->attach($category->id, ['scope' => $category->pivot->scope]);
            }

            // Attribures
            if ($product->attrValues->count()) {
                foreach ($product->attrValues as $attrValue) {
                    $newProduct->attrValues()->attach($attrValue->id, ['valueid' => $attrValue->pivot->valueid, 'value' => $attrValue->pivot->value]);
                }
            }

            // Texts
            foreach ($product->texts as $text) {
                $array = $text->toArray();
                unset($array['tid'], $array['product']);
                $array['pagetitle'] = $array['pagetitle'] . ' - Duplicate';
                $newText = $newProduct->texts()->create([
                    'lang' => $array['lang'],
                ]);
                $newProduct->texts()->whereKey($newText->tid)->update($array);
            }

            // Images
            $galleryDirectory = EVO_BASE_PATH . 'assets/sgallery/product/' . $product->id;
            if (is_dir($galleryDirectory)) {
                $sCommerceController->copyDirRecursive(
                    $galleryDirectory,
                    EVO_BASE_PATH . 'assets/sgallery/product/' . $newProduct->id,
                );

                $galleries = sGallery::collections()->documentId($product->id)->itemType('product')->get();
                if ($galleries->count()) {
                    foreach ($galleries as $gallery) {
                        if ($gallery) {
                            $gArr = $gallery->toArray();
                            $thisFile = sGalleryModel::whereParent($newProduct->id)
                                ->whereBlock($gArr['block'])
                                ->whereItemType($gArr['type'])
                                ->whereFile($gArr['file'])
                                ->firstOrCreate();
                            $thisFile->parent = $newProduct->id;
                            $thisFile->block = $gArr['block'];
                            $thisFile->position = $gArr['position'];
                            $thisFile->file = $gArr['file'];
                            $thisFile->type = $gArr['type'];
                            $thisFile->item_type = $gArr['item_type'];
                            $thisFile->update();

                            $fields = sGalleryField::where('key', $gallery->id)->get();
                            foreach ($fields as $field) {
                                $fArr = $field->toArray();
                                $fTranslate = new sGalleryField();
                                $fTranslate->key = $thisFile->id;
                                $fTranslate->lang = $fArr['lang'];
                                $fTranslate->alt = $fArr['alt'];
                                $fTranslate->title = $fArr['title'];
                                $fTranslate->description = $fArr['description'];
                                $fTranslate->link_text = $fArr['link_text'];
                                $fTranslate->link = $fArr['link'];
                                $fTranslate->save();
                            }
                        }
                    }
                }
            }
        }

        $_SESSION['itemaction'] = 'Duplicate Product';
        $_SESSION['itemname'] = $product->title;
        $back = '&get=product&i=' . $newProduct->id;
        evo()->invokeEvent('sCommerceAfterProductDuplicate', ['oldProduct' => $product, 'newProduct' => sCommerce::getProduct($newProduct->id)]);
        return ManagerUrl::redirect($back);
    case "productDelete":
        $product = sCommerce::getProduct((int)request()->input('i', 0));

        if ($product && isset($product->id) && (int)$product->id > 0) {
            $_SESSION['itemaction'] = 'Deleting Product';
            $_SESSION['itemname'] = $product->title;

            $galleryDirectory = EVO_BASE_PATH . 'assets/sgallery/product/' . $product->id;
            if (file_exists($galleryDirectory)) {
                $sCommerceController->removeDirRecursive(EVO_BASE_PATH . 'assets/sgallery/product/' . $product->id);
                $galleries = sGallery::collections()->documentId($product->id)->itemType('product')->get();
                if ($galleries->count()) {
                    foreach ($galleries as $gallery) {
                        if ($gallery) {
                            sGalleryField::where('key', $gallery->id)->delete();
                            $gallery->delete();
                        }
                    }
                }
            }

            $product->categories()->sync([]);
            $product->texts()->delete();
            $product->delete();
        }

        sTask::create('sProductsListingCache', 'make');
        $back = trim((string)request()->input('back', '&get=products'));
        if (str_starts_with($back, 'get=')) {
            $back = '&' . $back;
        }
        if (!str_starts_with($back, '&get=products')) {
            $back = '&get=products';
        }
        return ManagerUrl::redirect($back);
    case "modifications":
        $tabs = ['product', 'modifications'];
        $iUrl = trim($iUrl) ?: '&i=0';
        $requestId = request()->integer('i');
        $product = sCommerce::getProduct($requestId);

        $categoryParentsIds = [0];
        if ($product->categories) {
            foreach ($product->categories as $category) {
                $categoryParentsIds = array_merge($categoryParentsIds, $sCommerceController->categoryParentsIds($category->id));
            }
        }

        $listAttributes = sAttribute::lang($sCommerceController->langDefault())
            ->whereHas('categories', function ($q) use ($categoryParentsIds) {
                $q->whereIn('category', $categoryParentsIds);
            })
            ->whereIn('type', [sAttribute::TYPE_ATTR_SELECT, sAttribute::TYPE_ATTR_COLOR])
            ->orderBy('position')
            ->get();

        if ($listAttributes->count()) {
            $tabs[] = 'prodattributes';
            $attrValues = [];

            foreach ($product->attrValues as $value) {
                if ($value->type == sAttribute::TYPE_ATTR_MULTISELECT) {
                    $attrValues[$value->id][] = $value;
                } else {
                    $attrValues[$value->id] = $value;
                }
            }

            $listAttributes->mapWithKeys(function ($attribute) use ($attrValues) {
                if (isset($attrValues[$attribute->id])) {
                    if (is_array($attrValues[$attribute->id])) {
                        $value = [];
                        foreach ($attrValues[$attribute->id] as $attrValue) {
                            if ($attrValue->type == sAttribute::TYPE_ATTR_MULTISELECT) {
                                $value[] = intval($attrValue->pivot->valueid);
                            }
                        }
                        $attribute->value = $value;
                    } else {
                        $attribute->value = $attrValues[$attribute->id]->pivot->value ?? '';
                    }
                } else {
                    $attribute->value = '';
                }
                return $attribute;
            });
        }

        //
        $modificationsQuery = DB::table('s_product_modifications')->select('mods', 'parameters')->where('product', $product->id)->first();
        $modificationsIds = [$product->id];
        if ($modificationsQuery) {
            $modificationsIds = json_decode($modificationsQuery->mods ?? '', true) ?: [];
            $parameters = json_decode($modificationsQuery->parameters ?? '', true) ?: [];
            if (is_array($modificationsIds) && count($modificationsIds)) {
                $modificationsIds = array_flip($modificationsIds);
                unset($modificationsIds[$product->id]);
                $modificationsIds = array_flip($modificationsIds);
                if (count($modificationsIds)) {
                    $modifications = sCommerce::getProducts($modificationsIds);
                }
            }
        }

        //

        $search = Str::of($product->title)
            ->replaceMatches('/[^\p{L}\p{N}\@\.!#$%&\'*+-\/=?^_`{|}~]/iu', ' ') // allowed symbol in email
            ->replaceMatches('/(\s){2,}/', '$1') // removing extra spaces
            ->trim()->explode(' ')
            ->filter(fn($word) => mb_strlen($word) > 2);

        $select = collect([]);
        $search->map(fn($word) => $select->push("(CASE WHEN " . sProduct::getGrammar()->wrap('pagetitle') . " LIKE '%{$word}%' THEN 1 ELSE 0 END)"));

        $productIds = sProduct::whereIn('mode', [sProduct::MODE_GROUP])->whereNotIn('product', array_merge($modificationsIds, [$product->id]))
            ->addSelect('product', DB::Raw('(' . $select->implode(' + ') . ') as points'))
            ->orderByDesc('points')
            ->get()->pluck('product')->toArray();
        $products = sCommerce::getProducts($productIds)?->items();
        //

        $tabs = $extendManagerTabs($tabs, ['area' => 'product', 'get' => $get, 'productId' => $requestId, 'product' => $product]);
        $tabs[] = 'content';
        $data['product'] = $product;
        $data['listAttributes'] = $listAttributes;
        $data['products'] = $products;
        $data['modifications'] = $modifications ?? collect([]);
        $data['parameters'] = $parameters ?? [];

        if ($requestId > 0) {
            $_SESSION['itemaction'] = 'Editing Product';
            $_SESSION['itemname'] = $product->title;
        } else {
            $_SESSION['itemaction'] = 'Creating a Product';
            $_SESSION['itemname'] = __('sCommerce::global.title');
        }
        break;
    case "modificationsSave":
        $requestId = request()->integer('i');
        $product = sCommerce::getProduct($requestId);

        if ($product) {
            if ($product->mode == sProduct::MODE_GROUP) {
                $modificationsQuery = DB::table('s_product_modifications')->select('mods')->where('product', $product->id)->first();
                if ($modificationsQuery) {
                    $modificationsIds = json_decode($modificationsQuery->mods ?? '', true) ?: [0];
                    if (is_array($modificationsIds) && count($modificationsIds)) {
                        DB::table('s_product_modifications')->whereIn('product', $modificationsIds)->delete();
                    }
                }

                $modifications = request()->input('modifications', []);
                $parameters = request()->input('parameters', []);

                if (is_array($modifications) && count($modifications)) {
                    foreach ($modifications as $modification) {
                        DB::table('s_product_modifications')->insert([
                            'product' => $modification,
                            'mode' => sProduct::MODE_GROUP,
                            'mods' => json_encode($modifications, JSON_UNESCAPED_UNICODE),
                            'parameters' => json_encode($parameters, JSON_UNESCAPED_UNICODE),
                        ]);
                    }
                }
            }
        }

        $_SESSION['itemaction'] = 'Saving a Product modifications';
        $_SESSION['itemname'] = $product->title ?? 'No title';
        $back = str_replace('&i=0', '&i=' . ($product->id ?? 0), (request()->back ?? '&get=modifications'));
        return ManagerUrl::redirect($back);
    case "prodattributes":
        $tabs = ['product'];
        $iUrl = trim($iUrl) ?: '&i=0';
        $requestId = (int)request()->input('i', 0);
        $product = sCommerce::getProduct($requestId);

        if ($product && (int)$product?->mode > 0) {
            if (in_array($product->mode, [
                sProduct::MODE_GROUP,
            ])) {
                $tabs[] = 'modifications';
            }
        }

        $tabs[] = 'prodattributes';
        $tabs = $extendManagerTabs($tabs, ['area' => 'product', 'get' => $get, 'productId' => $requestId, 'product' => $product]);
        $tabs[] = 'content';

        $categoryParentsIds = [0];
        if ($product->categories) {
            foreach ($product->categories as $category) {
                $categoryParentsIds = array_merge($categoryParentsIds, $sCommerceController->categoryParentsIds($category->id));
            }
        }

        $attributes = sAttribute::lang($sCommerceController->langDefault())->whereHas('categories', function ($q) use ($categoryParentsIds) {
            $q->whereIn('category', $categoryParentsIds);
        })->orderBy('position')->get();

        $attrValues = [];
        foreach ($product->attrValues as $value) {
            if ($value->type == sAttribute::TYPE_ATTR_MULTISELECT) {
                $attrValues[$value->id][] = $value;
            } else {
                $attrValues[$value->id] = $value;
            }
        }

        $attributes->mapWithKeys(function ($attribute) use ($attrValues) {
            if (isset($attrValues[$attribute->id])) {
                if (is_array($attrValues[$attribute->id])) {
                    $value = [];
                    foreach ($attrValues[$attribute->id] as $attrValue) {
                        if ($attrValue->type == sAttribute::TYPE_ATTR_MULTISELECT) {
                            $value[] = intval($attrValue->pivot->valueid);
                        }
                    }
                    $attribute->value = $value;
                } else {
                    $attribute->value = $attrValues[$attribute->id]->pivot->value ?? '';
                }
            } else {
                $attribute->value = '';
            }
            return $attribute;
        });

        $data['product'] = $product;
        $data['attributes'] = $attributes;
        $_SESSION['itemaction'] = 'Editing a Product attributes';
        $_SESSION['itemname'] = $product->title;
        break;
    case "prodattributesSave":
        $filters = ['attribute'];
        $all = request()->all();
        $requestId = request()->integer('i');
        $product = sCommerce::getProduct($requestId);

        if ($product) {
            DB::transaction(function () use ($product, $all, $filters, $sCommerceController) {
                // Validate physical values before replacing any existing attribute rows.
                foreach (sAttribute::whereIn('alias', sProduct::PHYSICAL_ATTRIBUTES)->get() as $physical) {
                    $key = 'attribute__' . $physical->id;
                    if ((int) $physical->type === sAttribute::TYPE_ATTR_NUMBER && array_key_exists($key, $all)) {
                        $all[$key] = sProduct::normalizePhysicalValue($all[$key]);
                    }
                }
                $product->attrValues()->detach();

                $categoryParentsIds = [0];
                if ($product->categories) {
                    foreach ($product->categories as $category) {
                        $categoryParentsIds = array_merge($categoryParentsIds, $sCommerceController->categoryParentsIds($category->id));
                    }
                }

                $attributes = sAttribute::lang($sCommerceController->langDefault())->whereHas('categories', function ($q) use ($categoryParentsIds) {
                    $q->whereIn('category', $categoryParentsIds);
                })->get();

                foreach ($filters as $filter) {
                    foreach ($all as $key => $value) {
                        if (str_starts_with($key, $filter . '__')) {
                            $key = str_replace($filter . '__', '', $key);
                            $attribute = $attributes->where('id', $key)->first();
                            if ($attribute) {
                                switch ($attribute->type) {
                                    case sAttribute::TYPE_ATTR_NUMBER : // 0
                                        if (trim($value) !== '' || in_array($attribute->alias, sProduct::PHYSICAL_ATTRIBUTES, true)) {
                                            $value = in_array($attribute->alias, sProduct::PHYSICAL_ATTRIBUTES, true)
                                                ? sProduct::normalizePhysicalValue($value)
                                                : $sCommerceController->validateNumber($value);
                                            $product->attrValues()->attach($key, ['valueid' => 0, 'value' => $value]);
                                        }
                                        break;
                                    case sAttribute::TYPE_ATTR_CHECKBOX : // 1
                                    case sAttribute::TYPE_ATTR_PRICE_RANGE : // 16
                                        if (trim($value)) {
                                            $value = intval($value);
                                            $product->attrValues()->attach($key, ['valueid' => 0, 'value' => $value]);
                                        }
                                        break;
                                    case sAttribute::TYPE_ATTR_SELECT : // 3
                                    case sAttribute::TYPE_ATTR_COLOR : // 8
                                        if (trim($value)) {
                                            $valueId = intval($value);
                                            $product->attrValues()->attach($key, ['valueid' => $valueId, 'value' => $value]);
                                        }
                                        break;
                                    case sAttribute::TYPE_ATTR_MULTISELECT : // 4
                                        if (is_array($value) && count($value)) {
                                            foreach ($value as $k => $v) {
                                                if (trim($v)) {
                                                    $vId = intval($v);
                                                    $product->attrValues()->attach($key, ['valueid' => $vId, 'value' => $v]);
                                                }
                                            }
                                        }
                                        break;
                                    case sAttribute::TYPE_ATTR_TEXT : // 5
                                        if (is_array($value) && count($value)) {
                                            $vals = [];
                                            foreach ($value as $k => $v) {
                                                if (trim($v)) {
                                                    $vals[$k] = trim($v);
                                                }
                                            }
                                        } elseif (is_string($value) && trim($value)) {
                                            $vals['base'] = trim($value);
                                        }

                                        if (isset($vals) && count($vals)) {
                                            $product->attrValues()->attach($key, ['valueid' => 0, 'value' => json_encode($vals, JSON_UNESCAPED_UNICODE)]);
                                        }
                                        break;
                                    case sAttribute::TYPE_ATTR_CUSTOM : // 15
                                        if (is_array($value) && count($value)) {
                                            $product->attrValues()->attach($key, ['valueid' => 0, 'value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
                                        } elseif (is_string($value) && trim($value)) {
                                            $product->attrValues()->attach($attribute->id, ['valueid' => 0, 'value' => trim($value)]);
                                        }
                                        break;
                                }
                            }
                        }
                    }
                }
                $product->unsetRelation('attrValues');
                $product->save();
            });
        }

        $_SESSION['itemaction'] = 'Saving a Product attributes';
        $_SESSION['itemname'] = $product->title ?? 'No title';
        $back = str_replace('&i=0', '&i=' . ($product->id ?? 0), (request()->back ?? '&get=prodattributes'));
        return ManagerUrl::redirect($back);
    case "content":
        $requestId = (int)request()->input('i', 0);
        $requestLang = request()->input('lang', 'base');
        $iUrl = trim($iUrl) ?: '&i=0';
        $result = (new TabProductController())->content($requestId, $requestLang);

        $tabs = $result['tabs'] ?? [];
        $tabs = $extendManagerTabs($tabs, ['area' => 'product', 'get' => $get, 'productId' => $requestId]);
        $editor = $result['editor'] ?? [];
        $data = $result['data'] ?? [];
        break;
    case "contentSave":
        $requestId = (int)request()->input('i', 0);
        $requestLang = request()->input('lang');
        $contentField = '';
        $renders = [];
        $fields = glob(EVO_BASE_PATH . 'assets/modules/scommerce/builder/*/config.php');
        View::getFinder()->setPaths([EVO_BASE_PATH . 'assets/modules/scommerce/builder']);

        if (count($fields)) {
            foreach ($fields as $field) {
                $render = str_replace('config.php', 'render.blade.php', $field);
                if (is_file($render)) {
                    $render = basename(dirname($render));
                    $field = require $field;
                    $id = $field['id'];
                    $renders[$id] = $render;
                }
            }
        }

        $contentBuilder = request()->input('builder', '');
        if (is_array($contentBuilder) && count($contentBuilder)) {
            foreach ($contentBuilder as $position => $item) {
                $id = array_key_first($item);
                if (isset($renders[$id])) {
                    $value = $item[$id];
                    $contentField .= view($renders[$id] . '.render', compact(['id', 'value']))->render();
                }
            }
        }
        $contentField = str_replace([chr(9), chr(10), chr(13), '  '], '', $contentField);

        $product = sCommerce::getProduct($requestId);
        $content = sProductTranslate::whereProduct($requestId)->whereLang($requestLang)->firstOrNew();
        $content->pagetitle = request()->input('pagetitle', '');
        $content->longtitle = request()->input('longtitle', '');
        $content->introtext = request()->input('introtext', '');
        $content->content = $contentField;
        $content->builder = json_encode(array_values(request()->input('builder', [])), JSON_UNESCAPED_UNICODE);
        $content->constructor = json_encode(request()->input('constructor', []), JSON_UNESCAPED_UNICODE);
        if (($content->product ?? 0) == 0) {
            if (!$product->id) {
                $product->alias = $sCommerceController->validateAlias(trim($content->pagetitle) ?: 'new-product', $requestId);
                $product->save();
                sTask::create('sProductsListingCache', 'make');
            }
            $content->product = $product->id;
        }
        if (!$content->tid) {
            $content->lang = $requestLang;
        }
        $content->save();

        $_SESSION['itemaction'] = 'Saving a Product content' . ($requestLang != 'base' ? $requestLang : '');
        $_SESSION['itemname'] = $product->title;
        $back = str_replace('&i=0', '&i=' . $content->product, (request()->back ?? '&get=product'));
        evo()->invokeEvent('sCommerceAfterProductContentSave', compact('product', 'content'));
        return ManagerUrl::redirect($back);
    /*
    |--------------------------------------------------------------------------
    | Attributes
    |--------------------------------------------------------------------------
    */
    case "attributes":
        $perpage = Cookie::get('scom_attributes_page_items', 50);
        $order = request()->input('order', 'position');
        $direc = request()->input('direc', 'asc');
        $query = sAttribute::lang($sCommerceController->langDefault())->search();

        switch ($order) {
            case "category":
                $query->addSelect(
                    '*',
                    DB::Raw(
                        '(select `' . DB::getTablePrefix() . 'site_content`.`pagetitle`
                        from `' . DB::getTablePrefix() . 'site_content`
                        where `' . DB::getTablePrefix() . 'site_content`.`id` = (
                            select `' . DB::getTablePrefix() . 's_attribute_category`.`category`
                            from `' . DB::getTablePrefix() . 's_attribute_category`
                            where `' . DB::getTablePrefix() . 's_attribute_category`.`attribute` = `' . DB::getTablePrefix() . 's_attributes`.`id`
                            limit 1)
                        ) as cat'
                    )
                );
                $query->orderBy('cat', $direc);
                break;
            default :
                $query->orderBy($order, $direc);
                break;
        }

        $data['items'] = $query->paginate($perpage);
        $_SESSION['itemaction'] = 'Viewing a list of attributes';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "attribute":
        $iUrl = trim($iUrl) ?: '&i=0';
        $requestId = (int)request()->input('i', 0);
        $attribute = sCommerce::getAttribute($requestId);

        $tabs = ['attribute'];
        if (in_array($attribute->type, [
            sAttribute::TYPE_ATTR_SELECT,
            sAttribute::TYPE_ATTR_MULTISELECT,
            sAttribute::TYPE_ATTR_COLOR,
        ])) {
            $tabs[] = 'attrvalues';
        }

        $data['item'] = $attribute;
        $data['categories'] = $attribute->categories->pluck('id')->toArray();
        $data['texts'] = $attribute->texts->mapWithKeys(function ($item) {
            return [$item->lang => $item];
        })->all();

        if ($requestId > 0) {
            $_SESSION['itemaction'] = 'Editing Attribute';
            $_SESSION['itemname'] = $data['texts'][$sCommerceController->langDefault()]?->pagetitle;
        } else {
            $_SESSION['itemaction'] = 'Creating a Attribute';
            $_SESSION['itemname'] = __('sCommerce::global.title');
        }
        break;
    case "attrvalues":
        $iUrl = trim($iUrl) ?: '&i=0';
        $requestId = (int)request()->input('i', 0);
        $attribute = sCommerce::getAttribute($requestId);

        $tabs = ['attribute'];
        if (in_array($attribute->type, [
            sAttribute::TYPE_ATTR_SELECT,
            sAttribute::TYPE_ATTR_MULTISELECT,
            sAttribute::TYPE_ATTR_COLOR,
        ])) {
            $tabs[] = 'attrvalues';
        }

        $data['item'] = $attribute;
        $data['values'] = $attribute->values;

        $_SESSION['itemaction'] = 'Viewing a list of attribute values';
        $_SESSION['itemname'] = $attribute->texts()->whereLang($sCommerceController->langDefault())->first()?->pagetitle ?? '';
        break;
    case "attributeSave":
        $requestId = (int)request()->input('i', 0);
        $alias = request()->input('alias', 'new-attribute');
        $attribute = sCommerce::getAttribute($requestId);

        if (empty($alias) || str_starts_with($alias, 'new-attribute')) {
            if (request()->has('texts.en') && trim(request()->string('texts.en.pagetitle')->value())) {
                $alias = trim(request()->string('texts.en.pagetitle')->value()) ?: 'new-attribute';
            } elseif (request()->has('texts.'.$sCommerceController->langDefault()) && trim(request()->string('texts.'.$sCommerceController->langDefault().'.pagetitle')->value())) {
                $alias = trim(request()->string('texts.'.$sCommerceController->langDefault().'.pagetitle')->value()) ?: 'new-attribute';
            } else {
                $alias = 'new-attribute';
            }
        }

        $attribute->published = (int)request()->input('published', 0);
        $attribute->asfilter = (int)request()->input('asfilter', 0);
        $attribute->position = (int)request()->input('position', 0);
        $attribute->type = (int)request()->input('type', 0);
        $attribute->alias = $sCommerceController->validateAlias($alias, (int)$attribute->id, 'attribute');
        $attribute->helptext = request()->string('helptext')->trim()->value();
        $attribute->save();

        $attribute->categories()->sync((array)request()->input('categories', []));

        if (request()->has('texts') && is_array(request()->input('texts', [])) && count(request()->input('texts', []))) {
            foreach (request()->input('texts', []) as $lang => $texts) {
                if (is_array($texts) && count($texts)) {
                    $text = $attribute->texts()->whereLang($lang)->first();
                    if (!$text) {
                        $attribute->texts()->create(['lang' => $lang]);
                        $text = $attribute->texts()->whereLang($lang)->first();
                    }

                    foreach ($texts as $field => $value) {
                        $text->{$field} = $value;
                    }

                    $text->update();
                }
            }
        }

        $_SESSION['itemaction'] = 'Saving a Attribute';
        $_SESSION['itemname'] = $attribute->texts()->whereLang($sCommerceController->langDefault())->first()?->pagetitle ?? '';
        $back = str_replace('&i=0', '&i=' . $attribute->id, (request()->back ?? '&get=attribute'));
        return ManagerUrl::redirect($back);
    case "attributeDelete":
        $attribute = sCommerce::getAttribute((int)request()->input('i', 0));
        $_SESSION['itemaction'] = 'Deleting Attribute';
        $_SESSION['itemname'] = $attribute->texts()->whereLang($sCommerceController->langDefault())->first()?->pagetitle ?? '';

        if ($attribute) {
            $attribute->categories()->sync([]);
            $attribute->texts()->delete();
            $attribute->values()->delete();
            $attribute->delete();
        }

        $back = '&get=attributes';
        return ManagerUrl::redirect($back);
    case "attrvaluesSave":
        $attribute = sCommerce::getAttribute((int)request()->input('i', 0));
        $requestValues = request()->input('values', []);
        $currentValues = $attribute->values->mapWithKeys(function ($item) {return [$item->alias => $item];})->all();
        $values = [];

        if ($attribute) {
            $langs = $sCommerceController->langList();
            $columns = sAttributeValue::describe()->forget(['created_at', 'updated_at']);
            if ($langs != ['base']) {
                foreach ($langs as $lang) {
                    if (!$columns->has($lang)) {
                        Schema::table(sAttributeValue::query()->from, function (Blueprint $table) use ($lang) {
                            $table->tinyText($lang)->after('base')->default('')->comment(strtoupper($lang) . 'translate for Title');
                        });
                    }
                }
            }

            if (count($requestValues)) {
                $keys = array_keys($requestValues);
                if (count($keys)) {
                    foreach ($requestValues['avid'] as $idx => $avid) {
                        $array = [];
                        foreach ($keys as $key) {
                            $array[$key] = $requestValues[$key][$idx];
                        }
                        if (trim($array['alias'])) {
                            $array['alias'] = $sCommerceController->validateAliasValues($array['alias'], (int)$array['avid'], (int)$attribute->id);
                        } elseif (isset($array['en'])) {
                            $array['alias'] = $sCommerceController->validateAliasValues($array['en'], (int)$array['avid'], (int)$attribute->id);
                        } else {
                            $array['alias'] = $sCommerceController->validateAliasValues($array[$sCommerceController->langDefault()], (int)$array['avid'], (int)$attribute->id);
                        }
                        $array['position'] = $idx;
                        if ($sCommerceController->langDefault() != 'base') {
                            $array['base'] = $array[$sCommerceController->langDefault()];
                        }
                        $values[$array['alias']] = $array;
                    }
                }

                $willDelete = array_diff_key($currentValues, $values);
                if (count($willDelete)) {
                    foreach ($willDelete as $item) {
                        $item->delete();
                    }
                }

                $willCreate = array_diff_key($values, $currentValues);
                if (count($willCreate)) {
                    foreach ($willCreate as $item) {
                        $attribute->values()->create(['alias' => $item['alias']]);
                    }
                }

                $willUpdate = $attribute->values()->get();
                foreach ($willUpdate as $item) {
                    if (isset($values[$item->alias]) && is_array($values[$item->alias])) {
                        foreach ($values[$item->alias] as $key => $value) {
                            if ($key != 'avid' && $columns->has($key)) {
                                $item->{$key} = $value; // @TODO add validation here with $columns
                            }
                        }
                        $item->update();
                    }
                }
            }
        }

        $_SESSION['itemaction'] = 'Saving Attribute values';
        $_SESSION['itemname'] = $attribute->texts()->whereLang($sCommerceController->langDefault())->first()?->pagetitle ?? '';
        $back = str_replace('&i=0', '&i=' . $attribute->id, (request()->back ?? '&get=attrvalues'));
        return ManagerUrl::redirect($back);
    /*
    |--------------------------------------------------------------------------
    | Reviews
    |--------------------------------------------------------------------------
    */
    case "reviews":
        $perpage = Cookie::get('scom_reviews_page_items', 50);
        $order = request()->input('order', 'id');
        $direc = request()->input('direc', 'desc');
        $query = sReview::query()->search();

        switch ($order) {
            case "category":
                $query->addSelect(
                    '*',
                    DB::Raw(
                        '(select `' . DB::getTablePrefix() . 'site_content`.`pagetitle` 
                        from `' . DB::getTablePrefix() . 'site_content` 
                        where `' . DB::getTablePrefix() . 'site_content`.`id` = (
                            select `' . DB::getTablePrefix() . 's_product_category`.`category` 
                            from `' . DB::getTablePrefix() . 's_product_category`
                            where `' . DB::getTablePrefix() . 's_product_category`.`product` = `' . DB::getTablePrefix() . 's_products`.`id`
                            limit 1)
                        ) as cat'
                    )
                );
                $query->orderBy('cat', $direc);
                break;
            default :
                $query->orderBy($order, $direc);
                break;
        }

        $data['items'] = $query->paginate($perpage);
        $data['total'] = sReview::count();
        $data['active'] = sReview::wherePublished(1)->count();
        $data['disactive'] = $data['total'] - $data['active'];
        $_SESSION['itemaction'] = 'Viewing a list of reviews';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "review":
        $tabs = ['review'];
        $iUrl = trim($iUrl) ?: '&i=0';
        $requestId = (int)request()->input('i', 0);
        $review = sReview::find($requestId);
        $data['item'] = $review;

        if ($requestId > 0) {
            $_SESSION['itemaction'] = 'Editing Review';
            $_SESSION['itemname'] = $review->name . (($review->toProduct ?? false) ? ' for ' . $review->toProduct->title : '');
        } else {
            $_SESSION['itemaction'] = 'Creating a Review';
            $_SESSION['itemname'] = __('sCommerce::global.title');
        }
        break;
    case "reviewSave":
        $result = (new \Seiger\sCommerce\Controllers\ReviewActionController())->save(request());
        if ($result->getStatusCode() >= 400) { throw new HttpResponseException($result); }
        $reviewId = $result->getData(true)['review_id'];
        $_SESSION['itemaction'] = 'Saving Review';
        $_SESSION['itemname'] = sReview::find($reviewId)?->name ?? '';
        $back = str_replace('&i=0', '&i=' . $reviewId, (request()->back ?? '&get=review'));
        return ManagerUrl::redirect($back);
    case "reviewDelete":
        $result = (new \Seiger\sCommerce\Controllers\ReviewActionController())->delete(request());
        if ($result->getStatusCode() >= 400) { throw new HttpResponseException($result); }
        $_SESSION['itemaction'] = 'Deleting Review';
        $_SESSION['itemname'] = __('sCommerce::global.reviews');
        $back = request()->back ?? '&get=reviews';
        return ManagerUrl::redirect($back);
    /*
    |--------------------------------------------------------------------------
    | Integrations
    |--------------------------------------------------------------------------
    */
    case "integrations":
        $perpage = Cookie::get('scom_per_page', 50);

        $query = sWorker::query()->visible()->byScope('sCommerce');
        if (!evo()->hasPermission('stask')) {
            $query->active();
        }
        $query->ordered();

        $data['items'] = $query->paginate($perpage);

        $_SESSION['itemaction'] = 'Viewing a list of integrations';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    /*
    |--------------------------------------------------------------------------
    | Currencies
    |--------------------------------------------------------------------------
    */
    case "currencies":
        $_SESSION['itemaction'] = 'Editing Currencies';
        break;
    case "currenciesSave":
        $sCommerceController->updateCurrenciesConfigs();
        evo()->clearCache('full');

        $_SESSION['itemaction'] = 'Saving Currencies';
        session()->flash('success', __('sCommerce::global.settings_save_success'));
        $back = request()->back ?? '&get=currencies';
        return ManagerUrl::redirect($back);
    /*
    |--------------------------------------------------------------------------
    | Deliveries
    |--------------------------------------------------------------------------
    */
    case "deliveriesDiscover":
        $newMethods = [];
        $allMethods = sDeliveryMethod::all()->pluck('class')->toArray();

        $classMap = require base_path('vendor/composer/autoload_classmap.php');
        $exdMaps = require base_path('vendor/seiger/scommerce/config/excluded_namespaces.php');

        foreach ((new MethodDiscovery())->candidates($classMap, DeliveryMethodInterface::class, $exdMaps) as $className) {
            try {
                if (class_exists($className)) {
                    $reflection = new ReflectionClass($className);

                    if ($reflection->implementsInterface(DeliveryMethodInterface::class) && !$reflection->isAbstract()) {
                        $newMethods[] = $className;
                    }
                }
            } catch (Throwable $e) {
                continue;
            }
        }

        $needMethods = array_diff($newMethods, $allMethods);

        if (!empty($needMethods)) {
            foreach ($needMethods as $methodClass) {
                try {
                    $instance = new $methodClass();
                    $name = $instance->getName();
                    $title = ['base' => $instance->getTitle()];
                    $description = ['base' => ''];

                    sDeliveryMethod::create([
                        'name' => $name,
                        'class' => $methodClass,
                        'active' => false,
                        'position' => sDeliveryMethod::max('position') + 1,
                        'title' => json_encode($title, JSON_UNESCAPED_UNICODE),
                        'description' => json_encode($description, JSON_UNESCAPED_UNICODE),
                    ]);
                } catch (Throwable $e) {
                    Log::channel('scommerce')->error("Failed to register delivery method: {$methodClass}", ['error' => $e->getMessage()]);
                }
            }
        }

        return ManagerUrl::redirect('&get=deliveries');
    case "deliveries":
        $perpage = Cookie::get('scom_deliveries_page_items', 50);
        $order = request()->input('order', 'position');
        $direc = request()->input('direc', 'asc');

        $query = sDeliveryMethod::query()->orderBy($order, $direc);
        $items = $query->paginate($perpage);

        $items->getCollection()->transform(function ($method) use ($sCommerceController) {
            $className = $method->class;
            try {
                if (is_string($className) && $className !== '' && class_exists($className)) {
                    $instance = new $className();
                    $method->type = ucfirst(str_replace('_', ' ', $method->name));
                    $method->title = '';
                    $method->description = '';
                    if (method_exists($instance, 'getType')) {
                        $method->type = $instance->getType();
                    }
                    if (method_exists($instance, 'getTitle')) {
                        $method->title = $instance->getTitle($sCommerceController->langDefault());
                    }
                    if (method_exists($instance, 'getDescription')) {
                        $method->description = $instance->getDescription($sCommerceController->langDefault());
                    }
                    return $method;
                }
            } catch (Throwable) {
                // Optional provider dependencies must not hide the other deliveries.
            }
        });

        $data['items'] = $items;
        $data['order'] = $order;

        $_SESSION['itemaction'] = 'Viewing a list of deliveries';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "delivery":
        $tabs = ['delivery'];
        $requestId = request()->integer('i');
        $item = sDeliveryMethod::find($requestId);

        if ($requestId > 0 && $item) {
            $className = $item->class;
            if (class_exists($className)) {
                $instance = new $className();
                $item->instance = $instance;
                $item->type = ucfirst(str_replace('_', ' ', $item->name));
                if (method_exists($instance, 'getType')) {
                    $item->type = $instance->getType();
                }
            }

            $data['item'] = $item;

            $_SESSION['itemaction'] = 'Editing Delivery';
            $_SESSION['itemname'] = $item->title;
        } else {
            return ManagerUrl::redirect(request()->back ?? '&get=deliveries');
        }
        break;
    case "deliverySave":
        $requestId = request()->integer('i');
        $item = sDeliveryMethod::find($requestId);

        if ($requestId > 0 && $item) {
            $className = $item->class;
            if (class_exists($className)) {
                $instance = new $className();
                $admintitle = ucfirst(str_replace('_', ' ', $item->name));
                if (method_exists($instance, 'getAdminTitle')) {
                    $admintitle = $instance->getAdminTitle();
                }

                $item->active = request()->boolean('active');
                $item->position = request()->integer('position');
                $item->currency = request()->input('currency', sCommerce::config('basic.main_currency', 'USD'));
                $item->cost = request()->float('cost');
                $item->title = json_encode(request()->input('title', []), JSON_UNESCAPED_UNICODE);
                $item->description = json_encode(request()->input('description', []), JSON_UNESCAPED_UNICODE);
                $item->settings = $instance->prepareSettings(request()->all());
                $item->update();
            }
        }

        $_SESSION['itemaction'] = 'Saving Delivery';
        $_SESSION['itemname'] = $admintitle ?? '';
        $back = str_replace('&i=0', '&i=' . $item->id, (request()->back ?? '&get=deliveries'));
        return ManagerUrl::redirect($back);
    /*
    |--------------------------------------------------------------------------
    | Payments
    |--------------------------------------------------------------------------
    */
    case "paymentsDiscover":
        $newMethods = [];
        $allMethods = sPaymentMethod::all()->pluck('class')->toArray();

        $classMap = require base_path('vendor/composer/autoload_classmap.php');
        $exdMaps = require base_path('vendor/seiger/scommerce/config/excluded_namespaces.php');

        foreach ((new MethodDiscovery())->candidates($classMap, PaymentMethodInterface::class, $exdMaps) as $className) {
            try {
                if (class_exists($className)) {
                    $reflection = new ReflectionClass($className);

                    if ($reflection->implementsInterface(PaymentMethodInterface::class) && !$reflection->isAbstract()) {
                        $newMethods[] = $className;
                    }
                }
            } catch (Throwable $e) {
                PaymentMethodDiagnostics::report('discovery', $className, $e);
                continue;
            }
        }

        $needMethods = array_diff($newMethods, $allMethods);

        if (!empty($needMethods)) {
            foreach ($needMethods as $methodClass) {
                try {
                    $instance = new $methodClass();
                    $name = $instance->getName();
                    $title = ['base' => ucfirst(str_replace('_', ' ', $instance->getName()))];
                    $description = ['base' => ''];

                    sPaymentMethod::create([
                        'name' => $name,
                        'class' => $methodClass,
                        'identifier' => '',
                        'active' => false,
                        'position' => sPaymentMethod::max('position') + 1,
                        'title' => json_encode($title, JSON_UNESCAPED_UNICODE),
                        'description' => json_encode($description, JSON_UNESCAPED_UNICODE),
                    ]);
                } catch (Throwable $e) {
                    PaymentMethodDiagnostics::report('registration', $methodClass, $e);
                }
            }
        }

        return ManagerUrl::redirect('&get=payments');
    case "payments":
        $perpage = Cookie::get('scom_payments_page_items', 50);
        $order = request()->input('order', 'position');
        $direc = request()->input('direc', 'asc');

        $query = sPaymentMethod::query()->orderBy($order, $direc);
        $items = $query->paginate($perpage);

        $items->getCollection()->transform(function ($method) use ($sCommerceController) {
            $className = $method->class;
            try {
                if (is_string($className) && $className !== '' && class_exists($className)) {
                    $instance = new $className($method->identifier);
                    $method->type = $instance->getType();
                    $method->title = $instance->getTitle($sCommerceController->langDefault());
                    $method->description = $instance->getDescription($sCommerceController->langDefault());
                    return $method;
                }
            } catch (Throwable $e) {
                PaymentMethodDiagnostics::report('listing', $className, $e);
            }
        });

        $data['items'] = $items;
        $data['order'] = $order;

        $_SESSION['itemaction'] = 'Viewing a list of payments';
        $_SESSION['itemname'] = __('sCommerce::global.title');
        break;
    case "payment":
        $tabs = ['payment'];
        $requestId = request()->integer('i');
        $item = sPaymentMethod::find($requestId);

        if ($requestId > 0 && $item) {
            $className = $item->class;
            if (class_exists($className)) {
                $item->instance = new $className($item->identifier);
                $item->type = ucfirst(str_replace('_', ' ', $item->name));
                if (method_exists($item->instance, 'getType')) {
                    $item->type = $item->instance->getType();
                }
            }

            $data['item'] = $item;

            $_SESSION['itemaction'] = 'Editing Payment';
            $_SESSION['itemname'] = $item->type;
        } else {
            return ManagerUrl::redirect(request()->back ?? '&get=payments');
        }
        break;
    case "paymentSave":
        $requestId = request()->integer('i');
        $item = sPaymentMethod::find($requestId);

        if ($requestId > 0 && $item) {
            $className = $item->class;
            if (class_exists($className)) {
                $instance = new $className();
                $admintitle = ucfirst(str_replace('_', ' ', $item->name));
                if (method_exists($instance, 'getAdminTitle')) {
                    $admintitle = $instance->getAdminTitle();
                }

                $item->active = request()->boolean('active');
                $item->position = request()->integer('position');
                $item->title = json_encode(request()->input('title', []), JSON_UNESCAPED_UNICODE);
                $item->description = json_encode(request()->input('description', []), JSON_UNESCAPED_UNICODE);
                $item->{sPaymentMethod::CREDENTIALS} = $instance->prepareCredentials(request()->all());
                $item->settings = $instance->prepareSettings(request()->all());
                $item->mode = request()->string('mode', '')->trim();
                $item->update();
            }
        }

        $_SESSION['itemaction'] = 'Saving Payment';
        $_SESSION['itemname'] = $admintitle ?? '';
        $back = str_replace('&i=0', '&i=' . $item->id, (request()->back ?? '&get=payments'));
        return ManagerUrl::redirect($back);
    case "paymentCheck":
        $requestId = request()->integer('i');
        $item = sPaymentMethod::find($requestId);

        $response = ['success' => false, 'message' => 'Payment not found'];
        if ($requestId > 0 && $item) {
            $className = $item->class;
            if (class_exists($className)) {
                try {
                    $instance = new $className($item->identifier);
                    if (method_exists($instance, 'checkConnection')) {
                        $response = (array)$instance->checkConnection($item);
                    } else {
                        $response = ['success' => false, 'message' => 'checkConnection() is not implemented'];
                    }
                } catch (Throwable $e) {
                    $response = ['success' => false, 'message' => $e->getMessage()];
                }
            } else {
                $response = ['success' => false, 'message' => 'Class not found'];
            }
        }

        return new \Illuminate\Http\JsonResponse($response, 200, [], JSON_UNESCAPED_UNICODE);
    /*
    |--------------------------------------------------------------------------
    | Settings
    |--------------------------------------------------------------------------
    */
    case "getCurrencyItem":
        $data['success'] = 0;
        $item = request()->string('item')->trim()->value();
        if ($item) {
            $currency = sCommerce::getCurrencies([$item]);
            if ($currency) {
                $data['success'] = 1;
                $data['view'] = $sCommerceController->view('partials.settingsCurrencyItem', $currency->first())->render();
            }
        }
        return new \Illuminate\Http\JsonResponse($data);
    case "settings":
        if (!evo()->hasPermission('settings')) {
            $back = request()->back ?? '&get=orders';
            return ManagerUrl::redirect($back);
        }

        $views = [];
        foreach (File::allFiles(View::getFinder()->getPaths()) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());
            if (str_starts_with($path, 'notifications/email/')
                && str_ends_with($path, '.blade.php') && !str_ends_with($path, 'layout.blade.php')) {
                $views[] = $path;
            }
        }

        $data['emailNotifications'] = $views;
        $data['mainProductConstructors'] = [];
        $_SESSION['itemaction'] = 'Editing Settings';
        break;
    case "settingsSave":
        if (!evo()->hasPermission('settings')) {
            throw new HttpResponseException(response('', 403));
        }

        $sCommerceController->updateFileConfigs();
        evo()->invokeEvent('sCommerceManagerSettingsSaveEvent', [
            'request' => request()->all(),
        ]);
        evo()->clearCache('full');

        $_SESSION['itemaction'] = 'Saving Settings';
        session()->flash('success', __('sCommerce::global.settings_save_success'));
        $back = request()->back ?? '&get=settings';
        if (($settingsErrors = $sCommerceController->settingsErrors()) !== []) {
            $back .= '&quantity_notice=' . urlencode($settingsErrors[0]);
        }
        return ManagerUrl::redirect($back);
}

$data['sCommerceController'] = $sCommerceController;
$data['editor'] = count($editor) ? $sCommerceController->textEditor(implode(',', $editor)) : '';
$data['tabs'] = $tabs;
$data['get'] = $get;
$data['iUrl'] = $iUrl;
$data['pUrl'] = $pUrl;
$data['moduleUrl'] = sCommerce::moduleUrl();

echo $sCommerceController->view('index', $data);
