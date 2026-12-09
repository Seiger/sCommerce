# Перевірка повторної оплати

`scommerce-pay-order.php` запускає справжні `sCheckout::payOrder()`, моделі,
PaymentFlow, package router і CSRF middleware. Потрібні PHP 8.4, PDO SQLite,
mbstring та Composer-залежності актуального Evolution/sCommerce.
CMS і site DB не завантажуються; БД — SQLite `:memory:`. Спосіб оплати записує
отримані дані в пам’ять, зовнішніх банківських запитів немає.

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-pay-order.php
```

Матриця охоплює ledger/legacy, власника/чужу сесію/гостя, відсутній або
неправильний ключ, числовий primary ID, неоднозначний identifier, configured
instances і суперечливі method selectors. Шлюз отримує збережені фінансові,
клієнтські й контекстні поля; довільні поля запиту не передаються.

Оплачені, повернені, спірні й авторизовані операції не запускають новий повний
платіж. Перевіряються точний залишок із ledger, застаріла payment projection,
невідомий legacy partial amount, відсутність mutation/history/events на відмовах
та нормалізація `true`/`false` способів оплати.

Наскрізні route checks використовують правильний і неправильний session CSRF
token, URL з `.html`, URL без method, JSON та HTML-відповіді. HTTP `404`/`409`/`503`
не замінюються загальним `422`; відмова не залишає попереднє платіжне посилання
в `payOrderResponse` та не повертає внутрішні reconciliation metadata.

Контекст і schedules додатково перевіряються в `scommerce-checkout-context.php`
та `scommerce-payment-schedule.php`; повна CSRF-матриця — у
`scommerce-storefront-csrf.php`. Справжні bank/SDK fixtures та одночасне створення
Portmone перевіряються окремо в `sCommercePro/tests`.

Web middleware у цьому тесті синтетичний; перевірка не підтверджує конфігурацію
сесій конкретного сайту, production endpoints або фактичну банківську доставку.
