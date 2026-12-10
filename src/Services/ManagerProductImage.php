<?php namespace Seiger\sCommerce\Services;

use Seiger\sGallery\Facades\sGallery;

/**
 * Render product thumbnails consistently in manager lists and dashboard cards.
 *
 * Keeps remote SVG URLs intact because sGallery 1.5.2 skips their conversion
 * but prefixes the site URL when returning them. Raster images retain the
 * installed gallery's resizing, format selection, cache and placeholder behavior.
 *
 * @since 1.5.0
 */
final class ManagerProductImage
{
    /**
     * Resolve an image URL for an escaped manager img attribute.
     *
     * HTTP(S) SVGs are loaded by the browser without server-side conversion.
     * Local images, missing covers and remote rasters use sGallery normally;
     * omitted dimensions follow its configured thumbnail defaults.
     *
     * @param string|null $cover Stored cover path or the product's resolved cover URL.
     * @param int|null $width Requested thumbnail width in pixels.
     * @param int|null $height Requested thumbnail height in pixels.
     * @return string Image URL, including sGallery's fallback for missing files.
     *
     * @since 1.5.0
     */
    public static function url(?string $cover, ?int $width = null, ?int $height = null): string
    {
        $cover = trim($cover ?? '');
        $path = parse_url($cover, PHP_URL_PATH);
        if (sGallery::hasLink($cover) && is_string($path)
            && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg') {
            return $cover;
        }

        return (string) sGallery::file($cover)->fit(
            sGallery::defaultFit(),
            $width ?? sGallery::defaultWidth(),
            $height ?? sGallery::defaultHeight(),
        );
    }
}
