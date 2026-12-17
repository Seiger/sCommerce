---
id: settings
title: Налаштування
sidebar_position: 7
---

## Корінь каталогу

`sCommerce::config('basic.catalog_root')`

Цей параметр визначає ID сторінки, яка служить кореневою категорією для каталогу товарів sCommerce.

Значення читається з `basic.catalog_root` у файлі
`core/custom/config/seiger/settings/sCommerce.php`. Збереження налаштувань через
manager більше не записує застарілий ключ `scom_catalog_root` у `system_settings`.

### Вибір кореня каталогу

У **Commerce → Налаштування** вкажіть ID активної категорії в полі **Корінь каталогу** й збережіть. Прив’яжіть товари до цієї категорії або її підкатегорій. Зміна кореня може вплинути на те, які товари з’являються на сайті.

```php
$catalogRoot = sCommerce::config('basic.catalog_root');
$products = sCommerce::getCategoryProducts(24, $catalogRoot);
```

## Збереження через менеджер

`sCommerceController::updateFileConfigs()` і `updateCurrenciesConfigs()` зберігають
PHP-масиви у `core/custom/config/seiger/settings/sCommerce.php` та
`sCommerceCurrencies.php`. Допустимі вкладені масиви, рядки, boolean, цілі й
скінченні дробові числа та null. Об’єкти, ресурси й вкладеність понад 32 рівні
відхиляються. Власні ключі в підтриманих секціях залишаються даними; сторонні
секції request ігноруються. Запит без розпізнаних налаштувань не замінює файл.

Повний вміст спочатку записується в тимчасовий файл у каталозі налаштувань,
після чого файл перейменовується на цільовий. Помилка запису або заміни викликає
виняток і зберігає попередній файл. Користувач PHP повинен мати право створювати
й перейменовувати файли в цьому каталозі. У POSIX-файловій системі новий файл має
права `0640`; суворіші наявні права читання/запису зберігаються. Цільові symlink
не підтримуються.

### Читання налаштувань

```php
$basicConfig = sCommerce::config('basic');
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

### Приклад конфігурації

```php
return [
    'basic' => [
        'catalog_root' => 10,
        'friendlyUrlSuffix' => '.html',
    ],
];
```
