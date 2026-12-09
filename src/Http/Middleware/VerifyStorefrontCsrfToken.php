<?php namespace Seiger\sCommerce\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protect storefront session mutations independently of the manager-only core guard.
 *
 * Runs after the web session middleware. Payment provider callbacks must remain
 * outside this middleware and authenticate events through their payment method.
 *
 * @since 1.5.0
 */
final class VerifyStorefrontCsrfToken
{
    /**
     * Refuse a request before its handler unless its token matches the Evo session.
     *
     * Accepts a form/JSON body `_token` or an X-CSRF-TOKEN header, never a query
     * parameter or cookie. An explicitly supplied body token takes precedence.
     * Missing, empty and non-string tokens fail without generating a new token or
     * changing the session. The rule applies equally to guests and logged-in users.
     *
     * @param Request $request The session-backed storefront request.
     * @param Closure $next The protected route handler.
     * @return Response The handler response, or a JSON 403 with no handler execution.
     * @since 1.5.0
     */
    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->isJson() ? $request->json()->all() : $request->request->all();
        $token = array_key_exists('_token', $input) ? $input['_token'] : $request->header('X-CSRF-TOKEN');
        $sessionToken = $_SESSION['_token'] ?? null;

        if (!is_string($sessionToken) || $sessionToken === ''
            || !is_string($token) || $token === '' || !hash_equals($sessionToken, $token)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'CSRF token mismatch. Reload the page and retry.',
                'error_code' => 'csrf_token_mismatch',
            ], 403, ['Cache-Control' => 'no-store']);
        }

        return $next($request);
    }
}
