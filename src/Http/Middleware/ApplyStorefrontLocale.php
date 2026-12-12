<?php namespace Seiger\sCommerce\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Run storefront actions in the language of the page that sent them.
 *
 * sLang takes the locale from the first URL segment while the CMS loads its settings.
 * The `/scommerce/*` routes have no language prefix, so without this middleware the cart,
 * checkout and wishlist always run in the default language: orders store the default
 * `lang` and product titles are taken in it. Without an active sLang this does nothing.
 *
 * @since 1.5.0
 */
final class ApplyStorefrontLocale
{
    /** Optional request header with the page locale; it takes precedence over the Referer. */
    public const HEADER = 'X-sCommerce-Locale';

    /**
     * Apply the requested front-end locale before the storefront handler.
     *
     * @param Request $request The storefront request.
     * @param Closure $next The route handler.
     * @return Response The handler response.
     * @since 1.5.0
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = self::requestedLocale($request);
        if ($locale !== null && ($locale !== (string)evo()->getLocale() || $locale !== (string)evo()->getConfig('lang', ''))) {
            self::apply($locale);
        }

        return $next($request);
    }

    /**
     * The front-end language of the sending page, validated against sLang's front languages.
     *
     * The X-sCommerce-Locale header is used first. Otherwise the language prefix of a
     * same-host Referer is used. Unknown values are ignored, so the request keeps the
     * locale sLang already set (the default language for these routes).
     *
     * @param Request $request The storefront request.
     * @return string|null Front-end locale, or null when none is requested or sLang is inactive.
     * @since 1.5.0
     */
    public static function requestedLocale(Request $request): ?string
    {
        $sLang = self::sLang();
        if ($sLang === null) {
            return null;
        }
        $front = array_values(array_filter(array_map('trim', (array)$sLang->langFront()), 'strlen'));

        $header = trim((string)$request->headers->get(self::HEADER, ''));
        if ($header !== '' && in_array($header, $front, true)) {
            return $header;
        }

        $referer = parse_url((string)$request->headers->get('referer', ''));
        if (!is_array($referer) || strcasecmp((string)($referer['host'] ?? ''), $request->getHost()) !== 0) {
            return null;
        }
        $path = '/' . ltrim((string)($referer['path'] ?? ''), '/');
        $base = '/' . trim(defined('EVO_BASE_URL') ? (string)EVO_BASE_URL : '/', '/');
        if ($base !== '/' && str_starts_with($path . '/', $base . '/')) {
            $path = substr($path, strlen($base));
        }
        $segment = rawurldecode(explode('/', ltrim($path, '/'), 2)[0]);
        if ($segment === '') {
            return null;
        }
        $locale = method_exists($sLang, 'localeFromSegment') ? $sLang->localeFromSegment($segment) : $segment;

        return is_string($locale) && in_array($locale, $front, true) ? $locale : null;
    }

    /**
     * Switch the request to a front-end locale the way sLang does for prefixed pages.
     *
     * @param string $locale A locale returned by requestedLocale().
     * @return void
     * @since 1.5.0
     */
    private static function apply(string $locale): void
    {
        evo()->setLocale($locale);
        evo()->setConfig('lang', $locale);

        // Generated links (cart payloads) must carry the language prefix of this locale.
        $sLang = self::sLang();
        if ($sLang !== null && method_exists($sLang, 'localizeGeneratedUrl') && defined('EVO_BASE_URL')) {
            evo()->setConfig('base_url', $sLang->localizeGeneratedUrl((string)EVO_BASE_URL, $locale));
        }
    }

    /** The sLang service when sLang is installed and enabled. */
    private static function sLang(): ?object
    {
        if (!evo()->getConfig('check_sLang', false) || !app()->bound('sLang')) {
            return null;
        }
        $sLang = app('sLang');

        return is_object($sLang) && method_exists($sLang, 'langFront') ? $sLang : null;
    }
}
