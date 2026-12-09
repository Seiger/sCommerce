<?php namespace Seiger\sCommerce\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Seiger\sCommerce\Services\ManagerAccess;
use Seiger\sCommerce\Services\ReviewWriteException;
use Seiger\sCommerce\Services\ReviewWriter;

/** Manager review adapter: authorization and body-only data before the transactional writer. @since 1.5.0 */
final class ReviewActionController
{
    /** Save an authorized manager review; return its ID without exposing model/system fields. @since 1.5.0 */
    public function save(Request $request): JsonResponse { return $this->run($request, 'reviewSave'); }

    /** Delete an authorized review without orphaning replies or partially changing votes. @since 1.5.0 */
    public function delete(Request $request): JsonResponse { return $this->run($request, 'reviewDelete'); }

    /** Preserve the common manager refusal contract and suppress internal persistence errors. @since 1.5.0 */
    private function run(Request $request, string $action): JsonResponse
    {
        if ($denied = ManagerAccess::check($request, $action)) { return $denied; }
        $raw = $request->input('i', 0);
        $id = is_int($raw) || is_string($raw) ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) : false;
        if ($id === false) { return $this->error(new ReviewWriteException('review_invalid', 422, 'i')); }
        try {
            $writer = new ReviewWriter();
            if ($action === 'reviewDelete') { $writer->delete($id); }
            else {
                $body = $request->isJson() ? $request->json()->all() : $request->request->all();
                $id = (int)$writer->save($id, $body)->id;
            }
            return new JsonResponse(['success' => true, 'review_id' => $id]);
        } catch (ReviewWriteException $error) { return $this->error($error); }
        catch (\Throwable $error) {
            Log::warning('Manager review write failed', ['review_id' => $id, 'exception' => get_class($error)]);
            return new JsonResponse(['success' => false, 'message' => __('sCommerce::global.review_save_error')], 500);
        }
    }

    /** Translate only known domain keys; submitted values and exception details stay private. @since 1.5.0 */
    private function error(ReviewWriteException $error): JsonResponse
    {
        $message = __('sCommerce::global.' . $error->messageKey);
        return new JsonResponse(['success' => false, 'message' => $message,
            'errors' => $error->field ? [$error->field => [$message]] : []], $error->status);
    }
}
