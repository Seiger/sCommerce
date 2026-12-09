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

### Приклад використання:

```php
// Отримання ID кореневої категорії
$catalogRoot = sCommerce::config('basic.catalog_root');

// Використання в контролері
class CategoryController extends BaseController
{
    public function render()
    {
        parent::render();
        
        $catalogRoot = sCommerce::config('basic.catalog_root');
        $this->data['catalogRoot'] = $catalogRoot;
        
        // Отримання всіх товарів каталогу
        $products = sCommerce::getCategoryProducts($catalogRoot);
    }
}
```

### Налаштування через адмін-панель:

1. Перейдіть до **Панель адміністратора -> Модулі -> Commerce -> Налаштування**
2. Знайдіть поле "Catalog root"
3. Введіть ID сторінки, яка буде кореневою категорією
4. Збережіть налаштування

### Важливі зауваження:

- Коренева категорія повинна існувати та бути активною
- Всі товари каталогу повинні бути пов'язані з цією категорією або її підкатегоріями
- Зміна кореневої категорії може вплинути на відображення товарів на сайті

## Інші налаштування

### Збереження через manager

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

### Базова конфігурація:

```php
// Отримання всіх базових налаштувань
$basicConfig = sCommerce::config('basic');

// Окремі налаштування
$catalogRoot = sCommerce::config('basic.catalog_root');
$friendlyUrlSuffix = sCommerce::config('basic.friendlyUrlSuffix');
```

### Приклад повної конфігурації:

```php
return [
    'basic' => [
        'catalog_root' => 10,           // ID кореневої категорії
        'friendlyUrlSuffix' => '.html', // Суфікс для дружніх URL
        // інші налаштування...
    ],
    // інші секції налаштувань...
];
```
