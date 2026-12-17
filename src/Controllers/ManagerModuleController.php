<?php namespace Seiger\sCommerce\Controllers;

use EvolutionCMS\Facades\ManagerTheme;
use EvolutionCMS\Legacy\LogHandler;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Seiger\sCommerce\Services\ManagerAccess;
use Seiger\sCommerce\Services\ManagerUrl;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Dispatch the manager module inside Evo's mgr group, including the normal manager log. @since 1.5.0 */
final class ManagerModuleController
{
    /** Preserve the module lifecycle without passing a legacy action ID in the URL. @since 1.5.0 */
    public function __invoke(Request $request): HttpResponse
    {
        $modx = evo();
        $module = $modx->modulesFromFile[md5(ManagerUrl::MODULE)] ?? null;
        if (!is_array($module) || !$modx->hasPermission('access_permissions', 'mgr')
            || $request->has('a') || $request->getRealMethod() !== $request->method()) {
            return new Response('', 403);
        }
        if ($denied = ManagerAccess::check($request, $request->input('get', 'dashboard'))) {
            return $denied;
        }
        // Never propagate a query token to links, history or the manager log.
        if ($request->query->has('_token')) {
            return $request->isMethod('GET') ? ManagerUrl::redirect($request->getQueryString()) : new Response('', 403);
        }
        if ($request->has('page')) {
            $request->merge(['page' => max(1, $request->integer('page'))]);
        }

        ManagerTheme::saveAction(112);
        $modx->invokeEvent('OnManagerPageInit', ['action' => 112]);
        $_SESSION['itemname'] = $module['name'];
        ob_start();
        try {
            $result = require dirname(__DIR__, 2) . '/module/sCommerceModule.php';
            $response = $result instanceof HttpResponse ? $result : new Response(ob_get_contents());
            (new LogHandler())->initAndWriteLog('', '', '', 112);
            return $response;
        } catch (HttpResponseException $exception) {
            return $exception->getResponse();
        } finally {
            ob_end_clean();
            unset($_SESSION['itemname'], $_SESSION['itemaction']);
        }
    }
}
