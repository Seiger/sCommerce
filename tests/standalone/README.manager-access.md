# Перевірка прав операцій manager

```sh
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-manager-access.php
node tests/standalone/scommerce-manager-access.mjs
SCOMMERCE_TEST_AUTOLOAD=/path/to/site/core/vendor/autoload.php php tests/standalone/scommerce-manager-routing.php
EVO_MANAGER_TAB_STATE=/path/to/site/manager/media/script/manager-tab-state.js node tests/standalone/scommerce-manager-access.mjs
```

Тест маршруту реєструє модуль через ядро Evo, виконує запити через Illuminate Router,
`VerifyCsrfToken`, `Manager` та, за наявності, `RoutingModuleAccess`. Сесію, дозволи
й журнал імітує тест. Перевірка з `EVO_MANAGER_TAB_STATE` виконує код відновлення
вкладок Evo для кореня сайту й підкаталогу та перевіряє історію переходів.

PHP-перевірка виконує справжній `module/sCommerceModule.php`, контролери,
конфігураційні writers і нову міграцію дозволів. Використовуються SQLite
`:memory:` та власний випадковий тимчасовий каталог. CMS, сайтова БД, зовнішні
слухачі й банківський transport не запускаються. Фабрика view в цій перевірці
інертна; справжнє Blade-відображення read-only ролі перевіряється окремо в
`scommerce-bulk-status.php`.

Матриця перевіряє окремі action permissions, відсутній `exec_module`, manager
ID/session, фізичний метод запиту, токени в body/header/JSON і query-only token.
Відхилені прямі dispatch не змінюють order/credentials/settings, файли, сесію,
події або лічильник тестового provider. Старий `orderSave` також перевіряється
на спробу змінити оплату разом із нотаткою та статусом: відхиляється весь запит.

Дозволені запити реально зберігають нотатку й статус замовлення, курси валют,
налаштування та реквізити тестового адаптера. GET списків оплат/доставок не
реєструє методів; явна POST-реєстрація працює повторно без дублів. Міграція
виконується й відкочується двічі; сторонні role grants зберігаються.

JavaScript-перевірка виконує справжній `submitManagerAction()` із Blade-файла
в ізольованому DOM: видалення/дублювання надсилають POST із body token,
зберігають action/ID і не передають токен у URL. Чужий origin відхиляється.

Ці перевірки не підтверджують live manager routing, CMS ModuleAccess,
інстальовані gallery policy overrides або production. CMS продовжує перевіряти
доступ до самого модуля; сторонні manager handlers мають авторизувати власні дії.
