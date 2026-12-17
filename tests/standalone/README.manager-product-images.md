# Manager product images

Run both base-URL cases on PHP 8.4, 8.5 and 8.6 with GD and the site's
installed dependencies. The test uses a temporary directory and needs no
CMS bootstrap or site database.

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php -d error_reporting=-1 tests/standalone/scommerce-manager-product-images.php root
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php -d error_reporting=-1 tests/standalone/scommerce-manager-product-images.php subdir
```

## Expected behavior by dependency set

The optional second argument selects a dependency check. With no argument,
the script detects the installed version and whether Spatie is available.
CI passes an explicit name so a missing dependency cannot turn a resize test
into a successful check of the original file.

| Argument | sGallery | spatie/image | Local PNG in list / dashboard | Remote PNG |
| --- | --- | --- | --- | --- |
| `native` | 1.9.0 or later in 1.x | absent | 240×120 / 128×112 | Browser loads the original URL |
| `originals` | 1.8.1 | absent | 320×240 original in both views | Browser loads the original URL |
| `spatie` | 1.8.1 | 3.x | 240×120 / 128×112 | Server generates both sizes |

The runtime workflow first tests the Evolution 3.6.x lock file. It then
selects sGallery 1.8.1 in the disposable core checkout and repeats both URL
cases before and after installing `spatie/image:^3`. GD builds the fixture
in every case. Enable EXIF as well when installing Spatie. To reproduce the
matrix, use the commands in `.github/workflows/runtime-regressions.yml`
in a disposable checkout because Composer updates its lock file.

With 1.8.1, sites that need resized images can enable GD and EXIF and run
`composer require "spatie/image:^3"` in the project's core directory.
Sites using 1.9.0 with GD can resize local PNGs without this package.

## Coverage

The suite renders both dashboard Blade branches and the products list img
fragment for the same real `sProduct`. It reads the dashboard cover fields
from the module mappings without running the manager's aggregate queries.
The gallery facade and builder use real files. A local stream fixture serves
synthetic HTTP(S) responses and counts downloads.

Cases include local PNG/SVG, empty and missing covers, remote PNG/SVG, uppercase
SVG extensions, query parameters and quotes in a remote URL. Assertions check
existing/decodable derivative files, actual dimensions, root/subdirectory URLs,
both dashboard branches and attribute escaping through a parsed img element.
Remote SVGs must remain their original HTTP(S) URL and must not be downloaded by
the PHP process. They stay external img resources, never inline SVG markup.

The original remote SVG regression was reproduced with sGallery **1.5.2**, commit
`46e9c4b450df14aff0d3fd7d7c5bf59d424e1473`, with spatie/image **3.9.6**. Its
builder normalizes absolute local cover URLs correctly. Its remote SVG path
skips conversion but prefixes `EVO_SITE_URL`, producing a broken URL in both
dashboard and list. `ManagerProductImage` preserves these remote SVG URLs.
Other files retain sGallery behavior. This reproduction does not establish that
every historical broken image had the same cause.

The minimum sGallery version, **1.5.0**, requires Spatie. A separate check
with Evolution 3.5.x and spatie/image 3.9.11 produced both thumbnail sizes.
On PHP 8.5 and 8.6, sGallery 1.5.0 calls deprecated `imagedestroy()` and
`finfo_close()`. A handler that turns deprecations into exceptions stops the
test. A diagnostic run with visible `E_ALL` warnings only confirms the output.
The earlier 1.5.2 setup also reported an Illuminate `mb_split()` deprecation
on PHP 8.6.

For a browser smoke check, the optional `SCOMMERCE_IMAGE_ARTIFACT_PATH` exports
synthetic HTML/assets. Set `SCOMMERCE_IMAGE_BASE_URL` to the disposable server's
base URL and `SCOMMERCE_IMAGE_REMOTE_URL` to its distinct fixture image URL.
For subdir mode, the exporter uses `/subdir/` for local assets and `/cdn/` for
remote SVG fixtures. Serve only that exported directory over loopback. Check
`document.images` for nonzero `naturalWidth`; do not load a real CMS/site.

This does not verify production deployment, real CDN authentication, CSP,
mixed-content restrictions, server permissions or other image drivers.
