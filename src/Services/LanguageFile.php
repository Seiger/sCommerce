<?php namespace Seiger\sCommerce\Services;

/**
 * Resolve local language files without treating a locale as a filesystem path.
 *
 * Callers supply a trusted directory and filename suffix. Only a single locale
 * identifier is accepted; canonical paths also keep symlinks inside that directory.
 * Missing or invalid locales fall back to English without including any file here.
 *
 * @since 1.5.0
 */
final class LanguageFile
{
    /**
     * Find an existing readable language file under a trusted directory.
     *
     * The suffix is package code, never request input. A null result means even
     * the bundled English fallback is absent; callers must handle that explicitly.
     *
     * @param string $directory Trusted root containing language files
     * @param mixed $locale Raw configuration or session value
     * @param string $suffix Fixed suffix after the locale identifier
     * @return string|null Canonical file path confined to the root
     * @since 1.5.0
     */
    public static function resolve(string $directory, mixed $locale, string $suffix = '/global.php'): ?string
    {
        $root = realpath($directory);
        if ($root === false || !is_dir($root)) {
            return null;
        }

        $locales = ['en'];
        if (is_string($locale) && strlen($locale) <= 64
            && preg_match('/\A[a-zA-Z][a-zA-Z0-9]*(?:[_-][a-zA-Z0-9]+)*\z/D', $locale) === 1) {
            array_unshift($locales, $locale);
        }

        $prefix = rtrim(str_replace('\\', '/', $root), '/') . '/';
        foreach (array_unique($locales) as $candidate) {
            $file = realpath($root . '/' . $candidate . $suffix);
            if ($file !== false && str_starts_with(str_replace('\\', '/', $file), $prefix)
                && is_file($file) && is_readable($file)) {
                return $file;
            }
        }

        return null;
    }
}
