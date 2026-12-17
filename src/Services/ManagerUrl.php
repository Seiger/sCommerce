<?php namespace Seiger\sCommerce\Services;

use Seiger\sCommerce\Facades\sCommerce;
use Symfony\Component\HttpFoundation\RedirectResponse;

/** Build manager links independently of the current request and its credentials. @since 1.5.0 */
final class ManagerUrl
{
    public const MODULE = 'sCommerce';

    /** Match Core::registerRoutingModule and retain the module ID used by manager tabs. @since 1.5.0 */
    public static function base(bool $absolute = false): string
    {
        $root = $absolute ? EVO_MANAGER_URL : parse_url(EVO_MANAGER_URL, PHP_URL_PATH);
        $id = md5(self::MODULE);
        return rtrim($root, '/') . '/modules/' . $id . '?id=' . $id;
    }

    /** Rebuild a local tab query, including one nested product-list return target. @since 1.5.0 */
    public static function query(mixed $back, bool $nested = false): string
    {
        if (!is_string($back)) { return ''; }
        parse_str(ltrim($back, '?&'), $params);
        unset($params['_token'], $params['_method'], $params['a'], $params['id']);
        if (isset($params['back'])) {
            $target = $nested ? '' : self::query($params['back'], true);
            unset($params['back']);
            if ($target !== '') { $params['back'] = $target; }
        }
        return $params ? '&' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '';
    }

    /** A redirect must not replay a POST-only action or extension via GET. @since 1.5.0 */
    public static function redirect(mixed $back): RedirectResponse
    {
        $query = self::query($back);
        parse_str(ltrim($query, '&'), $params);
        $action = $params['get'] ?? 'dashboard';
        if (!is_string($action) || !ManagerAccess::isRead($action)) {
            $query = '';
        }
        return new RedirectResponse(sCommerce::moduleUrl() . $query, 303);
    }
}
