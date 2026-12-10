<?php namespace Seiger\sCommerce\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Seiger\sCommerce\Events\EventScope;
use Seiger\sCommerce\Interfaces\CancelablePaymentMethodInterface;
use Seiger\sCommerce\Interfaces\CapturablePaymentMethodInterface;
use Seiger\sCommerce\Interfaces\DelegatedPaymentOperationsInterface;
use Seiger\sCommerce\Interfaces\OfflineSettlementPaymentMethodInterface;
use Seiger\sCommerce\Interfaces\PaymentMethodInterface;
use Seiger\sCommerce\Interfaces\PaymentOperationLookupInterface;
use Seiger\sCommerce\Interfaces\PaymentRefundReservationInterface;
use Seiger\sCommerce\Interfaces\RefundablePaymentMethodInterface;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Models\sOrderPayment;
use Seiger\sCommerce\Models\sPaymentOperation;
use Seiger\sCommerce\Payment\LedgerEntry;
use Seiger\sCommerce\Payment\PaymentActionException;
use Seiger\sCommerce\Payment\PaymentFlow;
use Seiger\sCommerce\Payment\PaymentMethodResolver;
use Seiger\sCommerce\Payment\PaymentOperationRequest;
use Seiger\sCommerce\Payment\PaymentOperationResult;
use Seiger\sCommerce\Payment\PaymentSchedule;
use Seiger\sCommerce\Payment\PaymentSummary;
use Throwable;

/**
 * Runs manager payment operations (capture, refund, cancel) through the payment method, and
 * records money an offline method received or returned (`receive`, `return`).
 *
 * The operation is persisted in `s_payment_operations` and its amount reserved under the
 * order lock before the provider is called; no database lock is held during provider I/O.
 * A repeated form nonce returns the stored operation instead of calling the provider again.
 * Results are recorded only through {@see PaymentFlow}. An uncertain provider result stays
 * `unknown` until the method can look it up ({@see PaymentOperationLookupInterface}).
 *
 * @since 1.5.0
 */
final class OrderPaymentAction
{
    /** @var list<string> Actions on one ledger row. */
    public const ACTIONS = ['capture', 'refund', 'cancel'];

    /** @var list<string> Order-level actions of offline methods: record received or returned money. */
    public const OFFLINE_ACTIONS = ['receive', 'return'];

    /** Order-level action: return containers of the order and settle their deposit, see {@see ContainerDeposit}. */
    public const CONTAINER_ACTION = 'containers';

    /** Manager permission per action, in addition to `exec_module`. */
    public const PERMISSIONS = [
        'capture' => 'scommerce_payment_capture',
        'refund' => 'scommerce_payment_refund',
        'cancel' => 'scommerce_payment_cancel',
        'receive' => 'scommerce_payment_record',
        'return' => 'scommerce_payment_record',
        'containers' => 'scommerce_payment_record',
        'container_return' => 'scommerce_payment_record',
    ];

    /** Session key of issued form nonces. */
    public const NONCE_SESSION_KEY = 'scommerce_payment_nonces';

    /** Seconds after which an `in_flight` operation counts as interrupted. */
    public const IN_FLIGHT_TIMEOUT = 600;

    private const MAX_NONCES = 200;
    private const PAYMENT_KINDS = ['deposit', 'final', 'manual'];

    public function __construct(private readonly PaymentFlow $flow = new PaymentFlow())
    {
    }

    /**
     * Whether a payment method can run an action.
     *
     * @since 1.5.0
     */
    public static function supports(PaymentMethodInterface $method, string $action): bool
    {
        if (in_array($action, self::OFFLINE_ACTIONS, true)) {
            return $method instanceof OfflineSettlementPaymentMethodInterface;
        }
        if ($method instanceof DelegatedPaymentOperationsInterface) {
            return in_array($action, self::ACTIONS, true) && $method->supportsPaymentOperation($action);
        }

        return match ($action) {
            'capture' => $method instanceof CapturablePaymentMethodInterface,
            'refund' => $method instanceof RefundablePaymentMethodInterface,
            'cancel' => $method instanceof CancelablePaymentMethodInterface,
            default => false,
        };
    }

    /**
     * Whether a capture may take an amount below the authorized one.
     *
     * @since 1.5.0
     */
    public static function partialCapture(PaymentMethodInterface $method): bool
    {
        return $method instanceof DelegatedPaymentOperationsInterface
            || ($method instanceof CapturablePaymentMethodInterface && $method->supportsPartialCapture());
    }

    /**
     * Ledger rows of an order with the actions the current manager may run on each, the
     * order-level offline actions and the order totals.
     *
     * Issues a form nonce per offered action. `capturable` is the suggested capture amount
     * (the authorization capped at the collectible balance); `partialCapture` whether it may be lowered.
     * `due` excludes closed orders and `receivable` also deducts payments in progress.
     * `containerLines` lists the lines whose container deposit can be returned (index => label).
     *
     * Each row resolves its own configured instance and partial-capture capability.
     * @return array{rows: list<array{payment: sOrderPayment, partialCapture: bool, parentProviderRef: ?string, refundable: ?string, capturable: ?string, actions: array<string, string>}>,
     *               operations: list<sPaymentOperation>, orderActions: array<string, string>, partialCapture: bool,
     *               totals: ?array{total: string, paid: string, refunded: string, due: string, receivable: string, overpaid: string, returnable: string, currency: string}}
     * @since 1.5.0
     */
    public function panel(sOrder $order): array
    {
        $empty = ['rows' => [], 'operations' => [], 'orderActions' => [], 'partialCapture' => false, 'totals' => null, 'containerLines' => []];
        if (!$order->exists || !$this->flow->ledgerAvailable()) {
            return $empty;
        }

        $payments = sOrderPayment::query()->where('order_id', $order->id)->orderBy('sequence')->orderBy('id')->get();
        $operations = $this->operations($order);
        $method = PaymentMethodResolver::forOrder($order);
        $summary = $this->flow->summary($order);
        $orderActions = [];
        foreach (self::OFFLINE_ACTIONS as $action) {
            if ($method && self::supports($method, $action) && self::permitted($action)
                && $this->offlineLimitMinor($action, $method, $summary, $payments) > 0) {
                $orderActions[$action] = self::issueNonce((int)$order->id, 0, $action);
            }
        }
        $containerLines = [];
        foreach (is_array($order->products) ? $order->products : [] as $index => $line) {
            if (is_array($line) && ($returnable = ContainerDeposit::returnable($line)) > 0) {
                $containerLines[$index] = trim((string)($line['title'] ?? '')) . ' (' . $returnable . ' × ' . number_format((float)$line['deposit_unit'], 2, '.', '') . ')';
            }
        }
        if ($containerLines !== [] && $payments->isNotEmpty() && self::permitted(self::CONTAINER_ACTION)) {
            $orderActions[self::CONTAINER_ACTION] = self::issueNonce((int)$order->id, 0, self::CONTAINER_ACTION);
        }
        $rows = [];
        foreach ($payments as $payment) {
            $rowMethod = PaymentMethodResolver::forPayment($payment);
            $actions = [];
            foreach (self::ACTIONS as $action) {
                if ($rowMethod && self::supports($rowMethod, $action) && self::permitted($action)
                    && $this->eligible($action, $order, $payment, $payments, $operations,
                        $action === 'capture' && !self::partialCapture($rowMethod) ? PaymentFlow::toMinor($payment->getAttributes()['amount'] ?? 0) : null)) {
                    $actions[$action] = self::issueNonce((int)$order->id, (int)$payment->id, $action);
                }
            }
            $rows[] = [
                'payment' => $payment,
                'partialCapture' => $rowMethod !== null && self::partialCapture($rowMethod),
                'parentProviderRef' => self::parentRef($payment),
                'refundable' => $payment->kind === 'refund' ? null : PaymentSummary::decimal($this->refundableMinor($payment, $payments, $operations)),
                'capturable' => isset($actions['capture'])
                    ? PaymentSummary::decimal(min(PaymentFlow::toMinor($payment->getAttributes()['amount'] ?? 0), $summary->collectibleMinor()))
                    : null,
                'actions' => $actions,
            ];
        }

        return [
            'rows' => $rows,
            'operations' => $operations->filter(static fn (sPaymentOperation $operation) => in_array($operation->state, sPaymentOperation::ACTIVE_STATES, true))->values()->all(),
            'orderActions' => $orderActions,
            'partialCapture' => $method !== null && self::partialCapture($method),
            'containerLines' => isset($orderActions[self::CONTAINER_ACTION]) ? $containerLines : [],
            'totals' => [
                'total' => PaymentSummary::decimal($summary->totalMinor),
                'paid' => PaymentSummary::decimal($summary->netMinor()),
                'refunded' => PaymentSummary::decimal($summary->refundedMinor),
                'due' => PaymentSummary::decimal($summary->collectibleMinor()),
                'receivable' => PaymentSummary::decimal($summary->receivableMinor()),
                'overpaid' => PaymentSummary::decimal($summary->overpaidMinor()),
                'returnable' => PaymentSummary::decimal($method ? $this->offlineLimitMinor('return', $method, $summary, $payments) : 0),
                'currency' => $summary->currency,
            ],
        ];
    }

    /**
     * Whether the current manager holds the permissions of an action.
     *
     * @since 1.5.0
     */
    public static function permitted(string $action): bool
    {
        return isset(self::PERMISSIONS[$action]) && evo()->hasPermission('exec_module') && evo()->hasPermission(self::PERMISSIONS[$action]);
    }

    /**
     * Issue a form nonce bound to one order, payment and action.
     *
     * @since 1.5.0
     */
    public static function issueNonce(int $orderId, int $paymentId, string $action): string
    {
        $nonce = bin2hex(random_bytes(16));
        $nonces = isset($_SESSION[self::NONCE_SESSION_KEY]) && is_array($_SESSION[self::NONCE_SESSION_KEY]) ? $_SESSION[self::NONCE_SESSION_KEY] : [];
        $nonces[$nonce] = "$action/$orderId/$paymentId";
        $_SESSION[self::NONCE_SESSION_KEY] = array_slice($nonces, -self::MAX_NONCES, null, true);

        return $nonce;
    }

    /**
     * Whether a nonce was issued in this session for the order, payment and action.
     *
     * Nonces stay valid after use, so a resubmitted form returns the original operation.
     *
     * @since 1.5.0
     */
    public static function nonceMatches(string $nonce, int $orderId, int $paymentId, string $action): bool
    {
        $bound = $_SESSION[self::NONCE_SESSION_KEY][$nonce] ?? null;

        return is_string($bound) && hash_equals($bound, "$action/$orderId/$paymentId");
    }

    /**
     * Run an action, or return the stored result of an earlier request with the same nonce.
     *
     * @param string $action `capture`, `refund` or `cancel`.
     * @param sOrder $order Order of the payment.
     * @param sOrderPayment $payment Ledger row to act on.
     * @param string $nonce Form nonce from {@see self::issueNonce()}.
     * @param float|null $amount Refund amount; capture amount (null captures the authorized amount); ignored for cancel.
     * @param string $reason Manager-entered reason.
     * @param int $actorId Manager user id.
     * @return array{state: string, message: string, operation: ?sPaymentOperation, payment: ?sOrderPayment}
     *               `state` is the operation state; `message` a safe provider message or empty.
     * @throws PaymentActionException When the action is refused before the provider call.
     * @since 1.5.0
     */
    public function run(string $action, sOrder $order, sOrderPayment $payment, string $nonce, ?float $amount, string $reason, int $actorId): array
    {
        if (!in_array($action, self::ACTIONS, true) || (int)$payment->order_id !== (int)$order->id || !$this->flow->ledgerAvailable()) {
            throw new PaymentActionException('payment_action_ineligible');
        }
        $key = "$action/{$order->id}/{$payment->id}/$nonce";
        $existing = sPaymentOperation::query()->where('operation_key', $key)->first();
        $method = $existing ? PaymentMethodResolver::forOperation($existing) : PaymentMethodResolver::forPayment($payment);
        if (!$method || !self::supports($method, $action)) {
            throw new PaymentActionException('payment_action_ineligible');
        }

        $amountMinor = match ($action) {
            'refund' => PaymentFlow::toMinor($amount ?? 0),
            'capture' => $amount === null ? null : PaymentFlow::toMinor($amount),
            default => null,
        };
        if ($amountMinor !== null && ($amountMinor <= 0 || !is_finite((float)$amount))) {
            throw new PaymentActionException('payment_action_ineligible');
        }
        $reason = mb_substr(trim($reason), 0, 255);
        $currency = strtoupper(trim((string)$order->currency));
        $hash = hash('sha256', json_encode([$action, (int)$order->id, (int)$payment->id, $amountMinor, $currency, $reason]));

        if ($method instanceof DelegatedPaymentOperationsInterface) {
            return $this->delegate($method, new PaymentOperationRequest($action, $order, $payment,
                $amountMinor === null ? null : $amountMinor / 100, $currency, $reason, $key, $actorId));
        }

        [$operation, $mode] = DB::transaction(fn () => $this->claim($method, $order, $payment, $key, $hash, $amountMinor, $currency, $reason, $actorId));
        if ($mode === 'done') {
            return $this->outcome($operation);
        }

        $request = $this->request($operation, $order);
        if ($mode === 'recover') {
            if (!$method instanceof PaymentOperationLookupInterface) {
                return $this->outcome($operation);
            }
            try {
                $result = $method->findPaymentOperation($request);
            } catch (Throwable $exception) {
                $this->log('sCommerce payment operation lookup failed', $operation, $exception);
                return $this->outcome($operation);
            }
            // A lookup may confirm an old fact after closure, but must not start a new capture.
            if ($result === null) {
                $captureAmount = PaymentFlow::toMinor($request->amount ?? $request->payment->getAttributes()['amount'] ?? 0);
                if ($request->action === 'capture' && $captureAmount > $this->flow->summary($order)->collectibleMinor()) {
                    return $this->outcome($operation);
                }
                $result = $this->call($method, $operation, $request);
            }
        } else {
            $result = $this->call($method, $operation, $request);
        }

        return $result === null ? $this->outcome($operation) : $this->apply($operation, $order, $result);
    }

    /**
     * Record money an offline method received (`receive`) or returned to the customer (`return`).
     *
     * The ledger reference derives from the form nonce, so a resubmitted form records once and
     * the same nonce with another amount is refused. A receipt is capped at the balance due; it
     * is a `deposit` while it fits the open deposit installment, otherwise `final`. A return is
     * capped at the money this method received and is recorded as a refund without a parent.
     *
     * @param string $action `receive` or `return`.
     * @param string $nonce Form nonce from {@see self::issueNonce()} with payment id 0.
     * @param string $note Manager note, e.g. a receipt number.
     * @return array{state: string, message: string, operation: null, payment: sOrderPayment}
     * @throws PaymentActionException When the amount or action is not allowed.
     * @since 1.5.0
     */
    public function recordOffline(string $action, sOrder $order, string $nonce, float $amount, string $note, int $actorId): array
    {
        $method = in_array($action, self::OFFLINE_ACTIONS, true) && $this->flow->ledgerAvailable() ? PaymentMethodResolver::forOrder($order) : null;
        $amountMinor = is_finite($amount) ? PaymentFlow::toMinor($amount) : 0;
        if (!$method || !self::supports($method, $action) || $amountMinor <= 0) {
            throw new PaymentActionException('payment_action_ineligible');
        }
        $provider = $method->getName();
        $reference = "$action/{$order->id}/" . substr(hash('sha256', $nonce), 0, 24);
        $note = mb_substr(trim($note), 0, 255);

        $payment = DB::transaction(function () use ($action, $order, $method, $amountMinor, $provider, $reference, $note): sOrderPayment {
            $this->lockOrder($order);
            $currentMethod = PaymentMethodResolver::forOrder($order);
            if (!$currentMethod || $currentMethod->getId() !== $method->getId() || $currentMethod->getIdentifier() !== $method->getIdentifier()) {
                throw new PaymentActionException('payment_action_ineligible');
            }
            $existing = $this->flow->findByProviderRef($provider, $reference);
            if ($existing) {
                if (PaymentFlow::toMinor($existing->getAttributes()['amount'] ?? 0) !== $amountMinor) {
                    throw new PaymentActionException('payment_action_conflict', 409);
                }
                return $existing;
            }

            $payments = sOrderPayment::query()->where('order_id', $order->id)->orderBy('sequence')->orderBy('id')->lockForUpdate()->get();
            $summary = $this->flow->summary($order);
            if ($amountMinor > $this->offlineLimitMinor($action, $method, $summary, $payments)) {
                throw new PaymentActionException('payment_action_ineligible');
            }
            $metadata = $note === '' ? [] : ['note' => $note];
            if ($action === 'return') {
                $entry = new LedgerEntry('refund', 'refunded', $amountMinor / 100, $summary->currency, $provider, $reference, null, $metadata, methodKey: $method->getIdentifier(), methodId: $method->getId());
            } else {
                $next = PaymentSchedule::nextPayment($order, $summary);
                $kind = $next && $next['kind'] === 'deposit' && $amountMinor <= $next['amountMinor'] ? 'deposit' : 'final';
                $entry = new LedgerEntry($kind, 'captured', $amountMinor / 100, $summary->currency, $provider, $reference, null, $metadata, methodKey: $method->getIdentifier(), methodId: $method->getId());
            }

            return $this->flow->record($order, $entry)->payment;
        });

        return ['state' => sPaymentOperation::STATE_SUCCEEDED, 'message' => '', 'operation' => null, 'payment' => $payment];
    }

    /**
     * Register an already completed external refund through the server-side PHP API only.
     *
     * No provider or delegated operation is invoked. The authenticated manager must hold
     * exec_module, payment_refund and payment_external_refund; its id is taken from CMS.
     * Supply a stable retry key, actual provider refund id and reason. The parent row owns
     * the provider namespace/currency, so a later webhook updates the same money fact.
     * The audit operation and ledger write are atomic under the order lock. No HTTP action
     * or manager button exposes this method; integrations must establish CMS authorization.
     *
     * @return array{state: string, message: string, operation: sPaymentOperation, payment: ?sOrderPayment}
     * @throws PaymentActionException For missing rights, invalid data, conflicts or an exceeded limit.
     * @since 1.5.0
     */
    public function recordExternalRefund(sOrder $order, sOrderPayment $payment, string $retryKey, float $amount, string $refundRef, string $reason): array
    {
        $actorId = (int)evo()->getLoginUserID('mgr');
        if (!$actorId || !self::permitted('refund') || !evo()->hasPermission('scommerce_payment_external_refund')) {
            throw new PaymentActionException('payment_action_forbidden', 403);
        }
        $reason = trim($reason); $refundRef = trim($refundRef);
        $minor = is_finite($amount) ? PaymentFlow::toMinor($amount) : 0;
        if (!$this->flow->ledgerAvailable() || $minor <= 0 || $amount > 9999999999.99 || abs($amount * 100 - $minor) > 0.0001
            || trim($retryKey) === '' || strlen($retryKey) > 191 || preg_match('/[\x00-\x1f\x7f]/', $retryKey)
            || $reason === '' || preg_match('//u', $reason) !== 1 || mb_strlen($reason) > 255
            || $refundRef === '' || strlen($refundRef) > 255 || preg_match('/[\x00-\x1f\x7f]/', $refundRef)) {
            throw new PaymentActionException('payment_action_ineligible');
        }
        $key = "external_refund/{$order->id}/{$payment->id}/" . hash('sha256', $retryKey);
        $hash = hash('sha256', json_encode([(int)$order->id, (int)$payment->id, $minor, $refundRef, $reason], JSON_THROW_ON_ERROR));
        return EventScope::run('external_refund_record', $actorId, fn () => DB::transaction(function () use ($order, $payment, $key, $hash, $minor, $refundRef, $reason, $actorId): array {
            $this->lockOrder($order);
            $operation = sPaymentOperation::query()->where('operation_key', $key)->lockForUpdate()->first();
            if ($operation) {
                if (!hash_equals((string)$operation->request_hash, $hash)) { throw new PaymentActionException('payment_action_conflict', 409); }
                return $this->outcome($operation);
            }
            $payments = sOrderPayment::query()->where('order_id', $order->id)->orderBy('id')->lockForUpdate()->get();
            $parent = $payments->firstWhere('id', $payment->id);
            if (!$parent || !in_array((string)$parent->kind, self::PAYMENT_KINDS, true) || trim((string)$parent->provider_ref) === ''
                || strtoupper((string)$parent->currency) !== strtoupper((string)$order->currency)) {
                throw new PaymentActionException('payment_action_ineligible');
            }
            $existing = $this->flow->findByProviderRef((string)$parent->provider, $refundRef);
            if ($existing && ((int)$existing->order_id !== (int)$order->id || $existing->kind !== 'refund'
                || self::parentRef($existing) !== (string)$parent->provider_ref || $existing->currency !== $parent->currency
                || PaymentFlow::toMinor($existing->getAttributes()['amount'] ?? 0) !== $minor)) {
                throw new PaymentActionException('payment_action_conflict', 409);
            }
            $confirmed = $existing && in_array($existing->status, ['refunded', 'partially_refunded'], true);
            $capPayments = $existing && $existing->status === 'pending' ? $payments->reject(static fn ($row) => $row->id === $existing->id) : $payments;
            $limit = $this->refundableMinor($parent, $capPayments, $this->operations($order, true));
            if (!$confirmed && $minor > $limit) { throw new PaymentActionException('payment_action_ineligible'); }
            $result = $this->flow->record($order, new LedgerEntry('refund', 'refunded', $minor / 100, (string)$parent->currency,
                (string)$parent->provider, $refundRef, (string)$parent->provider_ref, ['reason' => $reason, 'operation_key' => $key, 'external_refund' => true]));
            if ($result->payment->status !== 'refunded') { throw new PaymentActionException('payment_action_ineligible'); }
            $reference = PaymentMethodResolver::reference($parent) ?? [];
            $operation = new sPaymentOperation();
            $saved = $operation->forceFill(['operation_key' => $key, 'order_id' => $order->id, 'payment_id' => $parent->id,
                'action' => 'external_refund', 'amount' => PaymentSummary::decimal($minor), 'currency' => $parent->currency,
                'reason' => $reason, 'request_hash' => $hash, 'state' => sPaymentOperation::STATE_SUCCEEDED,
                'attempts' => 0, 'actor_id' => $actorId, 'context' => $reference + ['source' => 'external_refund_record'],
                'provider_ref' => $refundRef, 'ledger_payment_id' => $result->payment->id, 'result' => ['message' => '']])->saveOrFail();
            if (!$saved) { throw new \RuntimeException('External refund audit save was canceled.'); }
            return $this->outcome($operation);
        }));
    }

    /**
     * Resolve interrupted and pending operations: sync them from the ledger, or look them up
     * at the provider. Called by the payment reconciliation worker; never resends a request.
     *
     * @return int Number of operations that reached a final state.
     * @since 1.5.0
     */
    public function recover(int $limit = 100): int
    {
        if (!$this->flow->ledgerAvailable()) {
            return 0;
        }

        $resolved = 0;
        $operations = sPaymentOperation::query()->whereIn('action', self::ACTIONS)->whereIn('state', sPaymentOperation::ACTIVE_STATES)->orderBy('id')->limit($limit)->get();
        foreach ($operations as $operation) {
            try {
                if ($operation->state === sPaymentOperation::STATE_IN_FLIGHT && !$this->stale($operation)) {
                    continue;
                }
                if ($this->syncFromLedger($operation)) {
                    $resolved++;
                    continue;
                }
                $order = sOrder::withTrashed()->find($operation->order_id);
                $method = $order ? PaymentMethodResolver::forOperation($operation) : null;
                if (!$method instanceof PaymentOperationLookupInterface || $method instanceof DelegatedPaymentOperationsInterface) {
                    continue;
                }
                $result = $method->findPaymentOperation($this->request($operation, $order));
                if ($result !== null && in_array($this->apply($operation, $order, $result)['state'], [sPaymentOperation::STATE_SUCCEEDED, sPaymentOperation::STATE_FAILED], true)) {
                    $resolved++;
                }
            } catch (Throwable $exception) {
                $this->log('sCommerce payment operation recovery failed', $operation, $exception);
            }
        }

        return $resolved;
    }

    /**
     * Find or create the operation under the order lock; decide whether to call the provider.
     *
     * @return array{0: sPaymentOperation, 1: 'call'|'recover'|'done'}
     */
    private function claim(PaymentMethodInterface $method, sOrder $order, sOrderPayment $payment, string $key, string $hash, ?int $amountMinor, string $currency, string $reason, int $actorId): array
    {
        $this->lockOrder($order);
        /** @var sPaymentOperation|null $operation */
        $operation = sPaymentOperation::query()->where('operation_key', $key)->lockForUpdate()->first();
        if ($operation) {
            if (!hash_equals((string)$operation->request_hash, $hash)) {
                throw new PaymentActionException('payment_action_conflict', 409);
            }
            if ($operation->state === sPaymentOperation::STATE_IN_FLIGHT && !$this->stale($operation)) {
                throw new PaymentActionException('payment_action_in_progress', 409);
            }
            if (in_array($operation->state, [sPaymentOperation::STATE_IN_FLIGHT, sPaymentOperation::STATE_UNKNOWN], true)) {
                $operation->state = sPaymentOperation::STATE_UNKNOWN;
                $operation->save();
                return [$operation, 'recover'];
            }
            return [$operation, 'done'];
        }

        $payments = sOrderPayment::query()->where('order_id', $order->id)->orderBy('sequence')->orderBy('id')->lockForUpdate()->get();
        $operations = $this->operations($order, true);
        $current = $payments->firstWhere('id', $payment->id);
        $currentMethod = $current ? PaymentMethodResolver::forPayment($current) : null;
        if (!$currentMethod || $currentMethod->getId() !== $method->getId() || $currentMethod->getIdentifier() !== $method->getIdentifier()) {
            throw new PaymentActionException('payment_action_ineligible');
        }
        $eligibilityAmount = $this->actionOf($key) === 'capture' && $amountMinor === null && $current
            ? PaymentFlow::toMinor($current->getAttributes()['amount'] ?? 0) : $amountMinor;
        if (!$current || !$this->eligible($this->actionOf($key), $order, $current, $payments, $operations, $eligibilityAmount)) {
            throw new PaymentActionException('payment_action_ineligible');
        }
        $action = $this->actionOf($key);
        if ($action === 'refund' && $method instanceof RefundablePaymentMethodInterface && !$method->supportsPartialRefund()
            && $amountMinor !== $this->refundableMinor($current, $payments, $operations)) {
            throw new PaymentActionException('payment_action_ineligible');
        }
        if ($action === 'capture' && $amountMinor !== null && !self::partialCapture($method)
            && $amountMinor !== PaymentFlow::toMinor($current->getAttributes()['amount'] ?? 0)) {
            throw new PaymentActionException('payment_action_ineligible');
        }

        $this->bindMethod($order, $current, $method);

        $scope = EventScope::current();
        $operation = new sPaymentOperation();
        $saved = $operation->forceFill([
            'operation_key' => $key,
            'order_id' => $order->id,
            'payment_id' => $current->id,
            'action' => $action,
            'amount' => $amountMinor === null ? null : PaymentSummary::decimal($amountMinor),
            'currency' => $currency,
            'reason' => $reason === '' ? null : $reason,
            'request_hash' => $hash,
            'state' => sPaymentOperation::STATE_IN_FLIGHT,
            'attempts' => 1,
            'actor_id' => $actorId,
            'context' => array_filter([
                'method_key' => $method->getIdentifier(),
                'method_id' => $method->getId(),
                'source' => $scope['source'],
                'correlation_id' => $scope['correlationId'],
                'causation_id' => $scope['causationId'],
                'integration_actor' => $scope['integrationActor'],
            ], static fn ($value) => $value !== null),
        ])->save();

        if (!$saved) { throw new \RuntimeException('Payment operation reservation save was canceled.'); }

        return [$operation, 'call'];
    }

    /**
     * Call the provider outside any transaction. A thrown error leaves the result unknown.
     */
    private function call(PaymentMethodInterface $method, sPaymentOperation $operation, PaymentOperationRequest $request): ?PaymentOperationResult
    {
        if ($operation->state === sPaymentOperation::STATE_UNKNOWN) {
            $operation->attempts = (int)$operation->attempts + 1;
            $operation->save();
        }

        try {
            return match ($request->action) {
                'capture' => $method->capture($request->order, $request->payment, $request->amount, $request->idempotencyKey),
                'refund' => $method->refund($request->order, $request->payment, (float)$request->amount, $request->reason, $request->idempotencyKey),
                'cancel' => $method->cancel($request->order, $request->payment, $request->reason, $request->idempotencyKey),
            };
        } catch (Throwable $exception) {
            $this->markUnknown($operation, $exception);
            return null;
        }
    }

    /**
     * Record a provider result in the ledger and the operation, under the order lock.
     *
     * @return array{state: string, message: string, operation: ?sPaymentOperation, payment: ?sOrderPayment}
     */
    private function apply(sPaymentOperation $operation, sOrder $order, PaymentOperationResult $result): array
    {
        try {
            $causation = substr((string)$operation->operation_key, 0, EventScope::MAX_ID_LENGTH);
            EventScope::run(EventScope::current()['source'], (int)$operation->actor_id, function () use ($operation, $order, $result): void {
                DB::transaction(function () use ($operation, $order, $result): void {
                    $this->lockOrder($order);
                    $operation->refresh();
                    if (in_array($operation->state, [sPaymentOperation::STATE_SUCCEEDED, sPaymentOperation::STATE_FAILED], true)) {
                        return;
                    }
                    if (!in_array($result->outcome, [PaymentOperationResult::SUCCEEDED, PaymentOperationResult::PENDING, PaymentOperationResult::FAILED], true)) {
                        throw new \UnexpectedValueException("Unknown payment operation outcome '{$result->outcome}'.");
                    }

                    $ledger = $this->record($operation, $order, $result);
                    $reference = trim((string)$result->providerRef);
                    $operation->forceFill([
                        'state' => $result->outcome,
                        'provider_ref' => $reference !== '' ? $reference : $operation->provider_ref,
                        'ledger_payment_id' => $ledger?->id ?? $operation->ledger_payment_id,
                        'result' => ['outcome' => $result->outcome, 'message' => $result->message, 'metadata' => $result->metadata],
                        'error' => null,
                    ])->save();
                });
            }, null, $causation);
        } catch (Throwable $exception) {
            // The provider may have moved money: never call it again blindly.
            $this->markUnknown($operation, $exception);
        }

        return $this->outcome($operation->refresh());
    }

    /**
     * Write the ledger effect of a provider result.
     */
    private function record(sPaymentOperation $operation, sOrder $order, PaymentOperationResult $result): ?sOrderPayment
    {
        /** @var sOrderPayment $payment */
        $payment = sOrderPayment::query()->whereKey($operation->payment_id)->firstOrFail();
        $reference = trim((string)$result->providerRef);
        $metadata = array_filter(['operation_key' => $operation->operation_key, 'reason' => $operation->reason], static fn ($value) => $value !== null)
            + $result->metadata;
        $paymentRef = (string)$payment->provider_ref;

        if ($operation->action === 'refund') {
            if ($result->outcome === PaymentOperationResult::FAILED || ($result->outcome === PaymentOperationResult::PENDING && $reference === '')) {
                return null;
            }
            if ($reference === '') {
                throw new \UnexpectedValueException('A succeeded refund must return the provider refund reference.');
            }
            $status = $result->outcome === PaymentOperationResult::SUCCEEDED ? 'refunded' : 'pending';

            return $this->flow->record($order, new LedgerEntry('refund', $status, PaymentFlow::toMinor($operation->getAttributes()['amount']) / 100,
                (string)$operation->currency, (string)$payment->provider, $reference, $paymentRef, $metadata,
                methodKey: $operation->context['method_key'] ?? null, methodId: $operation->context['method_id'] ?? null))->payment;
        }

        if ($result->outcome !== PaymentOperationResult::SUCCEEDED) {
            return null;
        }
        if ($operation->action === 'capture') {
            // A partial capture lowers the row amount to the captured one.
            $capturedMinor = PaymentFlow::toMinor($operation->getAttributes()['amount'] ?? $payment->getAttributes()['amount']);
            return $this->flow->record($order, new LedgerEntry((string)$payment->kind, 'captured', $capturedMinor / 100,
                (string)$payment->currency, (string)$payment->provider, $paymentRef, null, $metadata + ($reference !== '' ? ['capture_ref' => $reference] : []),
                methodKey: $operation->context['method_key'] ?? null, methodId: $operation->context['method_id'] ?? null))->payment;
        }

        return $this->flow->recordCanceled($order, (string)$payment->provider, $paymentRef, $metadata)->payment;
    }

    /**
     * Hand the request to a method with its own operation store.
     * Capture still checks the current order state and collectible amount locally;
     * the delegated method retains responsibility for its operation idempotency.
     *
     * @return array{state: string, message: string, operation: ?sPaymentOperation, payment: ?sOrderPayment}
     */
    private function delegate(DelegatedPaymentOperationsInterface $method, PaymentOperationRequest $request): array
    {
        if ($request->action === 'refund') {
            $replay = DB::transaction(function () use ($request, $method): ?array {
                $this->lockOrder($request->order);
                $payments = sOrderPayment::query()->where('order_id', $request->order->id)->lockForUpdate()->get();
                $current = $payments->firstWhere('id', $request->payment->id);
                $currentMethod = $current ? PaymentMethodResolver::forPayment($current) : null;
                if (!$current || !$currentMethod || $currentMethod->getId() !== $method->getId() || $currentMethod->getIdentifier() !== $method->getIdentifier()) {
                    throw new PaymentActionException('payment_action_ineligible');
                }
                $known = $payments->first(static function ($row) use ($request, $current): bool {
                    $metadata = PaymentFlow::normalizeMetadata($row->getAttributes()['metadata'] ?? null);
                    return $row->kind === 'refund' && $row->provider === $current->provider && self::parentRef($row) === (string)$current->provider_ref
                        && ($metadata['operation_key'] ?? null) === $request->idempotencyKey;
                });
                $amount = PaymentFlow::toMinor($request->amount ?? 0);
                if ($known) {
                    $metadata = PaymentFlow::normalizeMetadata($known->getAttributes()['metadata'] ?? null);
                    if (PaymentFlow::toMinor($known->getAttributes()['amount'] ?? 0) !== $amount || ($metadata['reason'] ?? '') !== $request->reason) {
                        throw new PaymentActionException('payment_action_conflict', 409);
                    }
                    if (in_array($known->status, ['refunded', 'partially_refunded'], true)) {
                        return ['state' => sPaymentOperation::STATE_SUCCEEDED, 'message' => '', 'operation' => null, 'payment' => $known];
                    }
                }
                $capPayments = $known && $known->status === 'pending' ? $payments->reject(static fn ($row) => $row->id === $known->id) : $payments;
                if ($amount <= 0 || $amount > $this->refundableMinor($current, $capPayments, $this->operations($request->order, true), $request->idempotencyKey)) {
                    throw new PaymentActionException('payment_action_ineligible');
                }
                $this->bindMethod($request->order, $current, $method);
                $request->payment->setRawAttributes($current->getAttributes(), true);
                return null;
            });
            if ($replay !== null) { return $replay; }
        }
        if ($request->action === 'capture') {
            DB::transaction(function () use ($request, $method): void {
                $this->lockOrder($request->order);
                $payments = sOrderPayment::query()->where('order_id', $request->order->id)->lockForUpdate()->get();
                $current = $payments->firstWhere('id', $request->payment->id);
                $currentMethod = $current ? PaymentMethodResolver::forPayment($current) : null;
                $amount = PaymentFlow::toMinor($request->amount ?? $current?->getAttributes()['amount'] ?? 0);
                if (!$current || !$currentMethod || $currentMethod->getId() !== $method->getId() || $currentMethod->getIdentifier() !== $method->getIdentifier()
                    || $amount <= 0 || !$this->eligible('capture', $request->order, $current, $payments,
                    $this->operations($request->order, true), $amount)) {
                    throw new PaymentActionException('payment_action_ineligible');
                }
                $this->bindMethod($request->order, $current, $method);
                $request->payment->setRawAttributes($current->getAttributes(), true);
            });
        }
        $payment = $request->payment;
        if (!in_array((string)$payment->kind, self::PAYMENT_KINDS, true) || trim((string)$payment->provider_ref) === ''
            || strtoupper((string)$payment->currency) !== $request->currency) {
            throw new PaymentActionException('payment_action_ineligible');
        }

        try {
            $result = $method->runPaymentOperation($request);
        } catch (Throwable $exception) {
            Log::channel('scommerce')->error('sCommerce delegated payment operation failed', [
                'operation_key' => $request->idempotencyKey,
                'error' => $exception->getMessage(),
            ]);
            return ['state' => sPaymentOperation::STATE_UNKNOWN, 'message' => '', 'operation' => null, 'payment' => null];
        }
        $state = in_array($result->outcome, [PaymentOperationResult::SUCCEEDED, PaymentOperationResult::PENDING, PaymentOperationResult::FAILED], true)
            ? $result->outcome : sPaymentOperation::STATE_UNKNOWN;

        return ['state' => $state, 'message' => $result->message, 'operation' => null, 'payment' => null];
    }

    /**
     * Whether an action is allowed on a ledger row given the other rows and operations of the order.
     * Capture cannot collect against a closed order or exceed the current net balance;
     * cancel and refund remain available after fulfillment closes.
     *
     * @param Collection<int, sOrderPayment> $payments
     * @param Collection<int, sPaymentOperation> $operations
     */
    private function eligible(string $action, sOrder $order, sOrderPayment $payment, Collection $payments, Collection $operations, ?int $amountMinor = null): bool
    {
        if ((int)$payment->order_id !== (int)$order->id || !in_array((string)$payment->kind, self::PAYMENT_KINDS, true)
            || trim((string)$payment->provider_ref) === '' || strtoupper((string)$payment->currency) !== strtoupper(trim((string)$order->currency))) {
            return false;
        }
        $busy = $operations->contains(static fn (sPaymentOperation $operation) => (int)$operation->payment_id === (int)$payment->id
            && $operation->action !== 'refund' && in_array($operation->state, sPaymentOperation::ACTIVE_STATES, true));

        return match ($action) {
            'capture' => !$busy && $payment->status === 'authorized'
                && ($limit = min(PaymentFlow::toMinor($payment->getAttributes()['amount'] ?? 0), $this->flow->summary($order)->collectibleMinor())) > 0
                && ($amountMinor === null || $amountMinor <= $limit),
            'cancel' => !$busy && in_array($payment->status, ['pending', 'authorized'], true),
            'refund' => in_array($payment->status, ['captured', 'partially_refunded'], true)
                && ($refundable = $this->refundableMinor($payment, $payments, $operations)) > 0
                && ($amountMinor === null || $amountMinor <= $refundable),
            default => false,
        };
    }

    /**
     * Parent remaining funds capped at the net order balance, less pending/local/delegated reservations.
     * Delegated stores must report unledgered reservations; unavailable reports fail closed.
     *
     * @param Collection<int, sOrderPayment> $payments
     * @param Collection<int, sPaymentOperation> $operations
     */
    private function refundableMinor(sOrderPayment $payment, Collection $payments, Collection $operations, ?string $exceptKey = null): int
    {
        if (!in_array($payment->status, ['captured', 'partially_refunded'], true)) {
            return 0;
        }
        $available = PaymentFlow::toMinor($payment->getAttributes()['amount'] ?? 0);
        if ($payment->status === 'partially_refunded') {
            $metadata = PaymentFlow::normalizeMetadata($payment->getAttributes()['metadata'] ?? null);
            $returned = $metadata[PaymentFlow::CONTEXT_KEY]['refunded_amount'] ?? $metadata['refunded_amount'] ?? null;
            if (!is_numeric($returned)) {
                return 0;
            }
            $available -= PaymentFlow::toMinor((string)$returned);
        }

        foreach ($payments as $row) {
            if ($row->kind === 'refund' && $row->provider === $payment->provider && self::parentRef($row) === $payment->provider_ref
                && in_array($row->status, ['pending', 'refunded', 'partially_refunded'], true)) {
                $available -= PaymentFlow::toMinor($row->getAttributes()['amount'] ?? 0);
            }
        }
        foreach ($operations as $operation) {
            // Operations with a ledger row are already counted above.
            if ($operation->action === 'refund' && (int)$operation->payment_id === (int)$payment->id && $operation->ledger_payment_id === null
                && in_array($operation->state, sPaymentOperation::ACTIVE_STATES, true)) {
                $available -= PaymentFlow::toMinor($operation->getAttributes()['amount'] ?? 0);
            }
        }

        $order = sOrder::withTrashed()->find($payment->order_id);
        if (!$order) { return 0; }
        $summary = $this->flow->summary($order);
        $reserved = 0;
        foreach ($payments as $row) {
            if ($row->kind === 'refund' && $row->status === 'pending' && strtoupper((string)$row->currency) === $summary->currency) {
                $reserved += PaymentFlow::toMinor($row->getAttributes()['amount'] ?? 0);
            }
        }
        foreach ($operations as $operation) {
            if ($operation->action === 'refund' && $operation->ledger_payment_id === null && in_array($operation->state, sPaymentOperation::ACTIVE_STATES, true)) {
                $reserved += PaymentFlow::toMinor($operation->getAttributes()['amount'] ?? 0);
            }
        }
        foreach ($payments as $row) {
            if (!in_array($row->kind, self::PAYMENT_KINDS, true) || !in_array($row->status, ['captured', 'partially_refunded'], true)) { continue; }
            $method = PaymentMethodResolver::forPayment($row);
            if (!$method instanceof DelegatedPaymentOperationsInterface) { continue; }
            if (!$method instanceof PaymentRefundReservationInterface) { return 0; }
            try { $pending = $method->reservedRefundMinor($row, $exceptKey); }
            catch (Throwable) { return 0; }
            if ($pending < 0) { return 0; }
            $reserved += $pending;
            if ($row->id === $payment->id) { $available -= $pending; }
        }
        return max(0, min($available, $summary->netMinor() - $reserved));
    }

    /**
     * Largest amount an offline action may record, in minor units: for a receipt the collectible
     * balance less payments in progress; for a return what this method received less what it returned,
     * capped at the net money received for the order.
     *
     * @param Collection<int, sOrderPayment> $payments
     */
    private function offlineLimitMinor(string $action, PaymentMethodInterface $method, PaymentSummary $summary, Collection $payments): int
    {
        if ($action === 'receive') {
            return $summary->receivableMinor();
        }

        $currency = $summary->currency;
        $available = 0;
        foreach ($payments as $row) {
            $rowMethod = PaymentMethodResolver::forPayment($row);
            if (!$rowMethod || $rowMethod->getId() !== $method->getId() || $rowMethod->getIdentifier() !== $method->getIdentifier()
                || strtoupper((string)$row->currency) !== $currency) {
                continue;
            }
            $amount = PaymentFlow::toMinor($row->getAttributes()['amount'] ?? 0);
            if (in_array((string)$row->kind, self::PAYMENT_KINDS, true) && in_array((string)$row->status, ['captured', 'disputed'], true)) {
                // Legacy rows marked refunded as a whole are not counted as returnable.
                $available += $amount;
            } elseif ($row->kind === 'refund' && in_array((string)$row->status, ['pending', 'refunded', 'partially_refunded'], true)) {
                $available -= $amount;
            }
        }

        return max(0, min($available, $summary->netMinor()));
    }

    /**
     * Mark a pending operation final once its ledger row is final.
     */
    private function syncFromLedger(sPaymentOperation $operation): bool
    {
        // A refund owns its ledger row; capture and cancel change the original payment row.
        $rowId = $operation->action === 'refund' ? $operation->ledger_payment_id : $operation->payment_id;
        if ($rowId === null) {
            return false;
        }
        $status = (string)sOrderPayment::query()->whereKey($rowId)->value('status');
        $succeeded = match ($operation->action) {
            'refund' => ['refunded', 'partially_refunded'],
            'capture' => ['captured', 'disputed', 'refunded', 'partially_refunded'],
            default => ['canceled'],
        };
        $state = match (true) {
            in_array($status, $succeeded, true) => sPaymentOperation::STATE_SUCCEEDED,
            in_array($status, ['failed', 'rejected', 'expired', 'canceled'], true) => sPaymentOperation::STATE_FAILED,
            default => null,
        };
        if ($state === null) {
            return false;
        }
        $operation->state = $state;
        $operation->save();

        return true;
    }

    /**
     * @return Collection<int, sPaymentOperation>
     */
    private function operations(sOrder $order, bool $lock = false): Collection
    {
        $query = sPaymentOperation::query()->where('order_id', $order->id)->orderBy('id');

        return ($lock ? $query->lockForUpdate() : $query)->get();
    }

    private function request(sPaymentOperation $operation, sOrder $order): PaymentOperationRequest
    {
        $amount = $operation->getAttributes()['amount'] ?? null;

        return new PaymentOperationRequest(
            (string)$operation->action,
            $order,
            sOrderPayment::query()->whereKey($operation->payment_id)->firstOrFail(),
            $amount === null ? null : PaymentFlow::toMinor($amount) / 100,
            (string)$operation->currency,
            (string)($operation->reason ?? ''),
            (string)$operation->operation_key,
            (int)$operation->actor_id
        );
    }

    /**
     * @return array{state: string, message: string, operation: ?sPaymentOperation, payment: ?sOrderPayment}
     */
    private function outcome(sPaymentOperation $operation): array
    {
        $ledgerId = $operation->ledger_payment_id ?? ($operation->action === 'refund' ? null : $operation->payment_id);

        return [
            'state' => (string)$operation->state,
            'message' => (string)($operation->result['message'] ?? ''),
            'operation' => $operation,
            'payment' => $ledgerId ? sOrderPayment::query()->find($ledgerId) : null,
        ];
    }

    private function markUnknown(sPaymentOperation $operation, Throwable $exception): void
    {
        $this->log('sCommerce payment operation result is unknown', $operation, $exception);
        sPaymentOperation::query()->whereKey($operation->id)
            ->whereNotIn('state', [sPaymentOperation::STATE_SUCCEEDED, sPaymentOperation::STATE_FAILED])
            ->update(['state' => sPaymentOperation::STATE_UNKNOWN, 'error' => mb_substr($exception->getMessage(), 0, 1000), 'updated_at' => now()]);
        $operation->refresh();
    }

    private function stale(sPaymentOperation $operation): bool
    {
        return $operation->updated_at === null || $operation->updated_at->lt(now()->subSeconds(self::IN_FLIGHT_TIMEOUT));
    }

    /**
     * Reload the current order under its row lock before checking collection eligibility.
     *
     * Replaces a caller's stale status, cost and deletion state so a previously issued
     * form cannot charge an order that was closed before this transaction acquired the lock.
     *
     * @since 1.5.0
     */
    private function lockOrder(sOrder $order): void
    {
        $locked = sOrder::withTrashed()->whereKey($order->id)->lockForUpdate()->first();
        if (!$locked) {
            throw new PaymentActionException('payment_action_ineligible');
        }
        $order->setRawAttributes($locked->getAttributes(), true);
    }

    /**
     * Freeze an unambiguous legacy instance before the first provider operation.
     *
     * Called only after locked eligibility checks. Re-records the same money identity/status
     * with a verified key/id; PaymentFlow adds protected metadata without a new movement.
     *
     * @since 1.5.0
     */
    private function bindMethod(sOrder $order, sOrderPayment $payment, PaymentMethodInterface $method): void
    {
        if (PaymentMethodResolver::reference($payment) !== null) { return; }
        $result = $this->flow->record($order, new LedgerEntry((string)$payment->kind, (string)$payment->status,
            PaymentFlow::toMinor($payment->getAttributes()['amount'] ?? 0) / 100, (string)$payment->currency,
            (string)$payment->provider, (string)$payment->provider_ref, methodKey: $method->getIdentifier(), methodId: $method->getId()));
        $payment->setRawAttributes($result->payment->getAttributes(), true);
    }

    private function actionOf(string $key): string
    {
        return strstr($key, '/', true) ?: '';
    }

    private static function parentRef(sOrderPayment $payment): ?string
    {
        $parent = PaymentFlow::normalizeMetadata($payment->getAttributes()['metadata'] ?? null)[PaymentFlow::CONTEXT_KEY]['parent_provider_ref'] ?? null;

        return is_string($parent) && $parent !== '' ? $parent : null;
    }

    private function log(string $message, sPaymentOperation $operation, Throwable $exception): void
    {
        try {
            Log::channel('scommerce')->error($message, [
                'operation_key' => $operation->operation_key,
                'error' => $exception->getMessage(),
            ]);
        } catch (Throwable) {
            // Logging must not hide the operation state.
        }
    }
}
