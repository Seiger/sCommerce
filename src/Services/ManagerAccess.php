<?php namespace Seiger\sCommerce\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Seiger\sCommerce\Models\sOrder;

/**
 * Authorize built-in manager actions before dispatch, queries, events or provider calls.
 * Module ACL remains the CMS entrypoint's responsibility; this policy adds action
 * permissions and body/header CSRF even when the installed core permits query tokens.
 * @since 1.5.0
 */
final class ManagerAccess
{
    public const ORDERS = 'scommerce_orders_edit';
    public const CATALOG = 'scommerce_catalog_edit';
    public const REVIEWS = 'scommerce_reviews_edit';
    public const PAYMENTS = 'scommerce_payments_manage';
    public const DELIVERIES = 'scommerce_deliveries_manage';
    public const CURRENCIES = 'scommerce_currencies_manage';

    /** Permission keys and neutral names used by the idempotent installation migration. */
    public const PERMISSIONS = [
        self::ORDERS => 'Edit commerce orders', self::CATALOG => 'Edit commerce catalog',
        self::REVIEWS => 'Moderate commerce reviews', self::PAYMENTS => 'Manage commerce payment settings',
        self::DELIVERIES => 'Manage commerce delivery settings', self::CURRENCIES => 'Manage commerce currency rates',
    ];

    /** Built-in dispatch names; external extensions must authorize their own actions. */
    public const ACTIONS = [
        'orderSearchCustomers' => self::ORDERS, 'orderSave' => self::ORDERS, 'ordersBulkStatus' => self::ORDERS,
        'orderRepeatSave' => self::ORDERS, 'orderShipmentSave' => self::ORDERS,
        'orderActualQuantitySave' => self::ORDERS, 'orderDelete' => 'settings',
        'productSave' => self::CATALOG, 'productDuplicate' => self::CATALOG,
        'productDelete' => self::CATALOG, 'sortproductssave' => self::CATALOG,
        'modificationsSave' => self::CATALOG, 'prodattributesSave' => self::CATALOG,
        'contentSave' => self::CATALOG, 'attributeSave' => self::CATALOG,
        'attributeDelete' => self::CATALOG, 'attrvaluesSave' => self::CATALOG,
        'reviewSave' => self::REVIEWS, 'reviewDelete' => self::REVIEWS,
        'paymentSave' => self::PAYMENTS, 'paymentCheck' => self::PAYMENTS,
        'paymentsDiscover' => self::PAYMENTS, 'deliverySave' => self::DELIVERIES,
        'deliveriesDiscover' => self::DELIVERIES, 'currenciesSave' => self::CURRENCIES,
        'settingsSave' => 'settings', 'containerReturnSave' => 'scommerce_payment_record',
        // These controllers further validate the requested sub-action and nonce.
        'ordersBulkMenu' => null, 'ordersBulkExport' => null, 'orderPaymentAction' => null,
    ];

    /** Protect credential/configuration views with the same permission as their writers. */
    private const VIEWS = [
        'payments' => self::PAYMENTS, 'payment' => self::PAYMENTS,
        'deliveries' => self::DELIVERIES, 'delivery' => self::DELIVERIES,
        'currencies' => self::CURRENCIES, 'settings' => 'settings', 'getCurrencyItem' => 'settings',
    ];

    /** Only built-in read handlers can run without a POST token. @since 1.5.0 */
    public static function isRead(string $action): bool
    {
        return isset(self::VIEWS[$action]) || in_array($action, [
            'dashboard', 'orders', 'order', 'orderSearchProducts', 'containers', 'integrations',
            'products', 'sortproducts', 'product', 'modifications',
            'prodattributes', 'content', 'attributes', 'attribute', 'attrvalues', 'reviews', 'review',
        ], true);
    }

    /**
     * Check a manager permission explicitly in mgr context, without granting admin bypasses.
     * Missing migrations/assignments fail closed; the CMS owns effective role permissions.
     * @since 1.5.0
     */
    public static function has(?string $permission = null): bool
    {
        return !empty($_SESSION['mgrValidated']) && (int)evo()->getLoginUserID('mgr') > 0
            && evo()->hasPermission('exec_module', 'mgr')
            && ($permission === null || evo()->hasPermission($permission, 'mgr'));
    }

    /** Return whether an action/view is available; this never replaces request validation. @since 1.5.0 */
    public static function allows(string $action): bool
    {
        return self::has(self::ACTIONS[$action] ?? self::VIEWS[$action] ?? null);
    }

    /**
     * Validate the physical POST, effective manager permission and body/header CSRF.
     * Query tokens do not authorize writes. A malformed or wrong body token never
     * falls back to a valid header. No order/config/session state is changed here.
     * @return JsonResponse|null Refusal to return/throw before dispatch, or admission.
     * @since 1.5.0
     */
    public static function check(Request $request, mixed $action): ?JsonResponse
    {
        if (!is_string($action) || $action === '') { return self::deny('bulk_status_forbidden', 403); }
        $post = !self::isRead($action);
        if ($post && ($request->getRealMethod() !== 'POST' || !$request->isMethod('POST'))) {
            return self::deny('bulk_status_post_only', 405, ['Allow' => 'POST']);
        }
        if (!self::allows($action)) { return self::deny('payment_action_forbidden', 403); }
        if ($action === 'ordersBulkMenu') {
            $permission = match ($request->input('action')) {
                'paid' => 'scommerce_payment_record', 'delete' => 'settings', default => null,
            };
            if (!self::has($permission)) { return self::deny('payment_action_forbidden', 403); }
        }
        if ($post || $request->getRealMethod() === 'POST') {
            $body = $request->isJson() ? $request->json()->all() : $request->request->all();
            $token = array_key_exists('_token', $body) ? $body['_token'] : $request->header('X-CSRF-TOKEN');
            $saved = $_SESSION['_token'] ?? null;
            if (!is_string($token) || !is_string($saved) || $saved === '' || !hash_equals($saved, $token)) {
                return self::deny('bulk_status_session_expired', 403);
            }
        }
        return null;
    }

    /**
     * Manual status overrides require record permission plus powers for affected states.
     * Checking both sides prevents a low-privilege transition from erasing refund or
     * authorization evidence. Financial services still validate the requested state.
     * @since 1.5.0
     */
    public static function paymentStatus(int $from, int $to): bool
    {
        if ($from === $to) { return true; }
        if (!self::has('scommerce_payment_record')) { return false; }
        $refund = [sOrder::PAYMENT_STATUS_REFUND_REQUESTED, sOrder::PAYMENT_STATUS_REFUNDED,
            sOrder::PAYMENT_STATUS_PARTIALLY_REFUNDED, sOrder::PAYMENT_STATUS_DISPUTED];
        if ((in_array($from, $refund, true) || in_array($to, $refund, true)) && !self::has('scommerce_payment_refund')) { return false; }
        if (($from === sOrder::PAYMENT_STATUS_AUTHORIZED || $to === sOrder::PAYMENT_STATUS_AUTHORIZED)
            && !self::has('scommerce_payment_capture')) { return false; }
        if (in_array($to, [sOrder::PAYMENT_STATUS_PENDING, sOrder::PAYMENT_STATUS_FAILED,
            sOrder::PAYMENT_STATUS_CANCELED, sOrder::PAYMENT_STATUS_REJECTED, sOrder::PAYMENT_STATUS_EXPIRED], true)
            && !self::has('scommerce_payment_cancel')) { return false; }
        return true;
    }

    /** Build a translated refusal without logging request data or touching session state. @since 1.5.0 */
    private static function deny(string $key, int $status, array $headers = []): JsonResponse
    {
        return new JsonResponse(['success' => false, 'message' => __('sCommerce::global.' . $key)], $status, $headers);
    }
}
