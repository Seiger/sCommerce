# Manager product images

Run both base-URL cases on PHP 8.4, 8.5 and 8.6 with GD and the consumer's
installed dependencies. No CMS bootstrap or site database is used.

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php -d error_reporting=-1 tests/standalone/scommerce-manager-product-images.php root
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php -d error_reporting=-1 tests/standalone/scommerce-manager-product-images.php subdir
```

The suite renders both actual dashboard Blade branches and the actual products
list img fragment for the same real `sProduct`. It reads the dashboard cover
fields from the module mappings; it does not execute the full manager module or
its aggregate queries. The gallery facade and builder are real, including GD
conversion, default fit/dimensions, format selection and temporary cache files.
All HTTP(S) downloads are replaced with synthetic fixture bytes; no external
image host is contacted.

Cases include local PNG/SVG, empty and missing covers, remote PNG/SVG, uppercase
SVG extensions, query parameters and quotes in a remote URL. Assertions check
existing/decodable derivative files, actual dimensions, root/subdirectory URLs,
both dashboard branches and attribute escaping through a parsed img element.
Remote SVGs must remain their original HTTP(S) URL and must not be downloaded by
the PHP process. They stay external img resources, never inline SVG markup.

The verified dependency set was sGallery **1.5.2**, commit
`46e9c4b450df14aff0d3fd7d7c5bf59d424e1473`, with spatie/image **3.9.6**. Its
builder normalizes absolute local cover URLs correctly. Its remote SVG path
skips conversion but prefixes `EVO_SITE_URL`, producing a broken URL in both
dashboard and list. `ManagerProductImage` preserves these remote SVG URLs;
other files retain sGallery behavior. This reproduction does not establish that
every historical broken image had the same cause.

Run strict checks with a prepend handler that throws on every reported PHP
warning/deprecation, and run a separate visible E_ALL diagnostic pass if a vendor
deprecation stops the strict run. Do not call such a diagnostic pass strict
compatibility. With the dependency set above, PHP 8.5 reports deprecated
`imagedestroy()`/`finfo_close()` in sGallery; PHP 8.6 additionally reports
`mb_split()` in Illuminate. Neither dependency is patched by this change.

For a browser smoke check, the optional `SCOMMERCE_IMAGE_ARTIFACT_PATH` exports
synthetic HTML/assets. Set `SCOMMERCE_IMAGE_BASE_URL` to the disposable server's
base URL and `SCOMMERCE_IMAGE_REMOTE_URL` to its distinct fixture image URL.
For subdir mode, the exporter uses `/subdir/` for local assets and `/cdn/` for
remote SVG fixtures. Serve only that exported directory over loopback. Check
`document.images` for nonzero `naturalWidth`; do not load a real CMS/site.

This does not verify production deployment, real CDN authentication, CSP,
mixed-content restrictions, server permissions or alternative gallery versions
and drivers. No migration or dependency update is required.
