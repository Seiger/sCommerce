<?php namespace Seiger\sCommerce\Controllers;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Seiger\sCommerce\Events\EventScope;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Services\OrderStatusUpdater;
use Seiger\sCommerce\Services\ManagerAccess;

/** Manager-only POST endpoint with action permissions and CSRF before business effects. @since 1.3.8 */
final class OrderBulkStatusController
{
    public const MAX_ORDERS = 500;

    /**
     * Authorize this manager action before validation, queries or side effects.
     * The common policy requires physical POST, its role permission and body/header
     * CSRF; the endpoint retains its business validation, nonce and response contract.
     * @param Request $request Current manager request.
     * @since 1.3.8
     */
    public function handle(Request $request): JsonResponse
    {
        if ($denied = ManagerAccess::check($request, 'ordersBulkStatus')) { return $denied; }

        $managerId = (int) evo()->getLoginUserID('mgr');

        return EventScope::run('manager_bulk_status', $managerId, fn () => $this->process($request, $managerId));
    }

    /**
     * Validate the selection and update statuses inside the bulk-status event scope.
     *
     * @since 1.3.15
     */
    private function process(Request $request, int $managerId): JsonResponse
    {
        $ids = $request->input('ids');
        $status = $request->input('status');
        if (!is_array($ids) || !$ids || count($ids) > self::MAX_ORDERS) {
            return $this->invalid();
        }
        $integer = static fn ($value) => (is_int($value) || is_string($value))
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $ids = array_map($integer, $ids);
        $status = $integer($status);
        if (in_array(false, $ids, true) || count(array_unique($ids)) !== count($ids)
            || $status === false || !array_key_exists($status, sOrder::listOrderStatuses())) {
            return $this->invalid();
        }

        // Status 0 is deliberately excluded: deletion has its own soft-delete workflow.
        try {
            $changed = DB::transaction(static function () use ($ids, $status, $managerId): array {
                $orders = sOrder::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                if ($orders->count() !== count($ids)) {
                    throw new ModelNotFoundException();
                }
                $changed = [];
                $updater = new OrderStatusUpdater();
                foreach ($orders as $item) {
                    if ($updater->apply($item, $status, $managerId)) {
                        if (!$item->save()) {
                            throw new \RuntimeException('Order status save was canceled');
                        }
                        $changed[] = $item;
                    }
                }
                return $changed;
            });
        } catch (ModelNotFoundException) {
            return new JsonResponse(['message' => __('sCommerce::global.bulk_status_missing')], 409);
        } catch (\Throwable $exception) {
            Log::error('sCommerce bulk status update failed', ['manager_id' => $managerId, 'order_ids' => $ids, 'exception' => $exception]);
            return new JsonResponse(['message' => __('sCommerce::global.bulk_status_error')], 500);
        }

        // External listeners run only after every selected order has committed.
        $eventFailed = false;
        foreach ($changed as $item) {
            try {
                evo()->invokeEvent('sCommerceAfterOrderSave', compact('item'));
            } catch (\Throwable $exception) {
                $eventFailed = true;
                Log::error('sCommerce bulk status listener failed after commit', ['order_id' => $item->id, 'exception' => $exception]);
            }
        }
        $message = __('sCommerce::global.bulk_status_success', ['updated' => count($changed), 'unchanged' => count($ids) - count($changed)]);
        if ($eventFailed) {
            $message .= ' ' . __('sCommerce::global.bulk_status_event_warning');
        }
        return new JsonResponse(['success' => true, 'updated' => count($changed), 'unchanged' => count($ids) - count($changed), 'message' => $message]);
    }

    private function invalid(): JsonResponse
    {
        return new JsonResponse(['message' => __('sCommerce::global.bulk_status_invalid', ['limit' => self::MAX_ORDERS])], 422);
    }
}
