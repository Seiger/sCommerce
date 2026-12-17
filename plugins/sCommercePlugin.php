<?php
/**
 * Plugin for Seiger Commerce Management Module for Evolution CMS admin panel.
 */

use EvolutionCMS\Models\SiteTemplate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Facades\sFilter;

/**
 * Resolve storefront product aliases only when an HTTP request is available.
 *
 * Legacy Manager/API entrypoints can dispatch OnPageNotFound before binding
 * the request service. Their error handling must not enter storefront routing.
 */
Event::listen('evolution.OnPageNotFound', function() {
    if (
        (defined('IN_MANAGER_MODE') && IN_MANAGER_MODE)
        || (defined('EVO_API_MODE') && EVO_API_MODE)
        || !app()->bound('request')
    ) {
        return;
    }

    // An internal forward has already resolved this request.
    if (evo()->documentMethod === 'id') {
        return;
    }

    $aliasArr = request()->segments();
    if (($aliasArr[0] ?? null) === evo()->getConfig('lang', 'base')) {
        unset($aliasArr[0]);
    }
    $alias = implode('/', $aliasArr);
    $goTo = Arr::exists(sCommerce::documentListing(), $alias);
    if ($goTo) {
        evo()->setPlaceholder('product', (int)sCommerce::documentListing()[$alias]);
    } else {
        $pAlias = Arr::last($aliasArr);
        $product = sCommerce::getProductByAlias($pAlias ?? '');
        if ($product &&
            (
                trim($product->link, '/') == trim($alias, '/') ||
                trim($product->link, '/') == trim('/' . evo()->getConfig('lang', 'base') . '/' . $alias, '/')
            )
        ) {
            if ((int)($product->published ?? 0) === 1 || evo()->getLoginUserID('mgr')) {
                evo()->setPlaceholder('product', (int)$product?->id);
                $goTo = true;
            }
        } else {
            $doc = sFilter::validateFilters();
            if ($doc && ((bool)evo()->getDocument($doc) != false || evo()->getLoginUserID('mgr'))) {
                evo()->sendForward($doc);
                exit();
            };
        }
    }
    if ($goTo) {
        evo()->sendForward(evo()->getConfig('site_start', 1));
        exit();
    }
});

/**
 * Remember advertising tags (gclid, UTM) from the landing URL until checkout.
 *
 * CAPTCHA and other API entrypoints can emit this event without an HTTP request
 * binding. They must not resolve the request or initialize marketing services.
 */
Event::listen('evolution.OnWebPageInit', function() {
    if (!app()->bound('request')) {
        return;
    }

    sCommerce::captureMarketingTags(request()->query());
});

/**
 * Project product fields onto storefront documents while preserving error responses.
 *
 * A stale product placeholder must not replace an internally forwarded 404/401 page.
 */
Event::listen('evolution.OnBeforeLoadDocumentObject', function($params) {
    // Never replace an error response with the product that failed to render.
    if (evo()->documentMethod === 'id' && in_array((int)evo()->documentIdentifier, [
        (int)evo()->getConfig('error_page'), (int)evo()->getConfig('unauthorized_page'),
    ], true)) {
        return;
    }

    $requestId = (int)evo()->getPlaceholder('product');

    if ($requestId) {
        $product = sCommerce::getProduct($requestId, evo()->getConfig('lang', 'base'));
        $product->constructor = data_is_json($product->constructor, true);
        $product->tmplvars = data_is_json($product->tmplvars, true);

        if ($product->tmplvars && count($product->tmplvars)) {
            foreach ($product->tmplvars as $name => $value) {
                if (isset($params['documentObject'][$name]) && is_array($params['documentObject'][$name])) {
                    $params['documentObject'][$name][1] = $value;
                }
            }
        }

        $template = SiteTemplate::whereTemplatealias('s_commerce_product')->first();
        $product->type = 'product';
        $product->template = $template->id ?? 0;
        $product->hide_from_tree = false;
        $product->content_dispo = false;
        $product->deleted = 0;
        $product->cacheable = 1;

        if (sCommerce::config('product.views_on', 1) == 1) {
            if (!in_array($product->id, $_SESSION['s_commerce_product_views'] ?? [])) {
                $product->increment('views');
                $_SESSION['s_commerce_product_views'][] = $product->id;
            }
        }

        unset($product->tmplvars);
        $params['documentObject'] = Arr::dot($product->toArray());
        $params['documentObject']['product'] = $product;

        return $params['documentObject'];
    }
});

/**
 * Event handler for 'OnWebPagePrerender'.
 *
 * - Skips manager area
 * - Skips non-HTML outputs and empty buffers
 * - Injects meta fragment before the last </head>
 *
 * @return void
 */
Event::listen('evolution.OnWebPagePrerender', function() {
    // Front-end only
    if (!evo()->isFrontend()) {
        return;
    }

    // Current output snapshot
    $out = evo()->documentOutput ?? '';
    if ($out === '' || stripos($out, '<head') === false || stripos($out, '</head>') === false) {
        return;
    }

    // Cheap JSON guard
    $trim = ltrim($out);
    if (($trim !== '' && ($trim[0] === '{' || $trim[0] === '['))
        && stripos($trim, '<!doctype') === false
        && stripos($trim, '<html') === false) {
        return;
    }

    // Avoid double injection if somehow called twice
    if (strpos($out, '<script>window.sCommerce') !== false) {
        return;
    }

    // Build once per request
    static $built = false, $headHtml = '';
    if (!$built) {
        $jsCode = "window.sCommerce={onAddedToCart:null,onRemovedFromCart:null,onUpdatedCart:null,onFastOrder:null,setCallback:function(event,callback){this[`on" . '${event}' . "`]=callback},trigger:function(event,data){const callback=this[`on" . '${event}' . "`];if(typeof callback==='function'){try{callback(data)}catch(error){console.error(`sCommerce.on" . '${event}' . " error:`,error)}}}};function setSCommerceCallback(event,callback){if(window.sCommerce&&window.sCommerce.setCallback){window.sCommerce.setCallback(event,callback)}}";
        $headHtml = "<script>{$jsCode}</script>";
        $built = true;
    }
    if ($headHtml === '') {
        return;
    }

    // Inject before the last </head>
    $pos = strripos($out, '</head>');
    if ($pos !== false) {
        evo()->documentOutput = substr($out, 0, $pos) . $headHtml . substr($out, $pos);
    }
});

// Evo restores legacy action tabs with a query token. Routed sCommerce GETs do not need it.
Event::listen('evolution.OnManagerTopPrerender', static function () {
    return evo()->hasPermission('exec_module', 'mgr') ? view('sCommerce::scripts.managerTabs')->render() : '';
});

/**
 * Add Menu item for managers who may run modules
 */
Event::listen('evolution.OnManagerMenuPrerender', function($params) {
    if (sCommerce::config('basic.in_main_menu', 0) == 1 && evo()->hasPermission('exec_module', 'mgr')) {
        $menu['scommerce'] = [
            'scommerce',
            'main',
            __('sCommerce::global.icon') . __('sCommerce::global.title'),
            sCommerce::moduleUrl(),
            __('sCommerce::global.title'),
            "",
            "",
            sCommerce::config('basic.in_new_tab', 0) == 1 ? "_blank" : "main",
            0,
            sCommerce::config('basic.main_menu_order', 11),
        ];

        return serialize(array_merge($params['menu'], $menu));
    }
});

/**
 * Add icon to tree
 */
Event::listen('evolution.OnManagerNodePrerender', function($params) {
    if (sCommerce::config('basic.catalog_root', 0) > 1) {
        switch ($params['ph']['id']) {
            case sCommerce::config('basic.catalog_root') :
                $params['ph']['icon'] = __('sCommerce::global.icon', ['w' => '16px']);
                $params['ph']['icon_folder_open'] = __('sCommerce::global.icon', ['w' => '16px']);
                $params['ph']['icon_folder_close'] = __('sCommerce::global.icon', ['w' => '16px']);
                break;
        }

        return serialize($params['ph']);
    }
});
