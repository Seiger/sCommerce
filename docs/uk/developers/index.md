---
id: developers
title: Посібник розробника
sidebar_position: 4
---

# Розробнику

Для каталогу використовуйте `sCommerce`, для кошика — `sCart`, для оформлення — `sCheckout`. Метод `getProduct` приймає числовий ID. У `getProducts` передавайте ID або запит замість масиву фільтрів. Тексти товару доступні через `texts()`, прив’язки категорій через `categories()`, значення атрибутів через `attrValues`, опубліковані відгуки через `activeReviews`. Аксесор `category` повертає ID.

```php
use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Facades\sCart;

$products = sCommerce::getCategoryProducts(24, $categoryId, evo()->getLocale());
$product = sCommerce::getProduct(123, evo()->getLocale());
if ($product->id) {
    $title = $product->pagetitle;
    $price = $product->priceTo('UAH');
}
$miniCart = sCart::getMiniCart();
```

## Frontend

Пакет обробляє `data-sc-buy`, `data-sc-remove`, `data-sc-fast-buy` та `data-sc-quantity`. Розмістіть поле кількості поруч із кнопкою купівлі, щоб скрипт знайшов його. Реєструйте обробники після завантаження скриптів пакета. Підтримка старого механізму `CustomEvent` застаріла.

```html
<div>
  <input type="number" value="1" min="1">
  <button type="button" data-sc-buy="123">Buy</button>
</div>
```

```javascript
sCommerce.onAddedToCart = (data) => console.log(data);
sCommerce.onRemovedFromCart = (data) => console.log(data);
sCommerce.onUpdatedCart = (data) => console.log(data);
sCommerce.onFastOrder = (data) => console.log(data);
sCommerce.onWishlist = (data) => console.log(data);
```

## Посібники

- [Процес розробки](./workflow.md)
- [API каталогу](./integration.md)
- [API / sApi](./api.md)
- [Події](./events.md)
- [Курси валют](./currencies.md)
- [Оплата](./payments/index.md)
- [Доставка](./delivery-widgets.md)
- [CSV-імпорт та експорт](../admin/import-export.md)

sApi та окремий пакет sCommerce API описані в посібнику інтеграції API. Авторизацію й профіль клієнта, зовнішні платіжні шлюзи та провайдерів доставки додає проєкт або інтеграційні пакети.
