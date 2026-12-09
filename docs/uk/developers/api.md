---
id: api
title: API інтеграція
sidebar_position: 7
---

## Пакет sCommerce API

sCommerce більше не реєструє `sApi` route providers самостійно. Endpoints для обміну категоріями, товарами, замовленнями, оплатами, статусами та курсами валют надає окремий пакет `seiger/scommerce-api`.

Якщо проєкту потрібна API-інтеграція, встановіть `seiger/sapi` та `seiger/scommerce-api`. Пакет `scommerce-api` володіє metadata `extra.sapi.route_providers`, тому може надавати `/api/v1/*` endpoints без конфлікту з пакетом вітрини.

## Запити сесії вітрини

POST-запити до `scommerce/add-to-cart`, `remove-from-cart`, `set-order-data`,
`process-order`, `pay-order/{method?}`, `quick-order`, `wishlist`, `vat-display`
і `container-exchange` потребують поточного CSRF-токена сесії Evo. Вимога діє для
гостей і авторизованих покупців, із суфіксами дружніх URL та без них. Це маршрути
вітрини, прив’язані до сесії; окремі інтеграційні `/api/v1/*` мають власну авторизацію.

Передавайте `csrf_token()` у тілі форми/JSON як `_token` або в заголовку
`X-CSRF-TOKEN` разом із cookie сесії. Явно переданий токен у тілі має пріоритет
над заголовком. Токен у query string, cookie лише з токеном і `X-Requested-With`
не дозволяють виконати операцію. Неправильний або відсутній токен повертає JSON
з HTTP `403`, `success: false` та `error_code: csrf_token_mismatch` до запуску
обробника. Після зміни токена перезавантажте сторінку; не повторюйте відхилену
операцію автоматично.

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">
<form method="post" action="{{ route('sCommerce.processOrder') }}">
    @csrf
    <button type="submit">Оформити замовлення</button>
</form>
```

```javascript
fetch('/scommerce/set-order-data', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({email: 'customer@example.com'})
});
```

Скрипти кошика пакета й `callApi()` надсилають токен із meta або використовують
токен, згенерований під час рендерингу їхнього Blade-шаблону. HTML і скрипти з
токеном мають формуватися для поточної сесії; виключіть ці фрагменти зі спільного
кешу сторінок/CDN. Власні форми й скрипти оформлення також мають передавати токен.
Маршрути провайдерів `payment-callback/*` не використовують це браузерне middleware;
автентичність callback перевіряє платіжний метод.

## Завантаження CSV

CSV-імпорт потребує sTask 2.4 або новішого. Нові CSV завантажуються в `storage/uploads`.
`storage/stask/uploads` позначений deprecated для завантажень, але залишається
дозволеним джерелом для явно зареєстрованих старих файлів. Інші worker-и переходять окремо.

Відповідь завантаження містить `upload_id`; передавайте його дії `import` worker-а.
ID належить авторизованому менеджеру, worker-у й одній створеній задачі. Шлях або
опція `filename` не дозволяють імпорт. Запуск і завантаження потребують manager-сесії
та права `stask`. Старі незареєстровані файли потрібно завантажити повторно або
зареєструвати довіреним серверним кодом через `TaskUploadStorage::register()`.

```php
$task = $worker->createTask('import', ['upload_id' => $uploadResponse['upload_id']]);
```

Запис про завантаження дійсний сім днів. Джерело має бути звичайним CSV-файлом
до 100 MB у межах одного з двох дозволених каталогів; symlink і підмінений вміст
відхиляються. Worker читає перевірений відкритий потік. Оновлюйте sTask і sCommerce разом.

## Проєктні overrides

Проєктні endpoints і надалі можна реєструвати через `core/custom/composer.json` у секції `extra.sapi.route_providers`. sApi discovery надає custom descriptors пріоритет над vendor descriptors для того самого ключа `{version}/{endpoint}`.
