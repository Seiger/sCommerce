# Delivery Widgets

Each delivery method can use its own Blade template to display the fields it needs at checkout.

## Overview

Since version 1.x, sCommerce has supported custom Blade widgets for the following tasks.

- Customize checkout forms for each delivery method
- Create project-specific delivery implementations
- Integrate third-party delivery service widgets (Nova Poshta, UPS, etc.)
- Maintain consistent styling across delivery methods

## Template Resolution

sCommerce checks the following directories in order.

1. **Project templates** (highest priority)
   ```
   views/delivery/{delivery-name}.blade.php
   ```

2. **sCommercePro templates**
   ```
   core/custom/packages/seiger/views/sCommercePro/Delivery/{delivery-name}.blade.php
   ```

3. **Default sCommerce templates** (lowest priority)
   ```
   core/vendor/seiger/scommerce/views/delivery/{delivery-name}.blade.php
   ```

To override a delivery template, copy it to the project’s template directory.

## Available Variables

All delivery widget templates receive the following variables:

### `$delivery`
Array containing delivery method information:
- `$delivery['name']` - Unique delivery identifier (e.g., `courier`, `pickup`)
- `$delivery['title']` - Localized delivery method title
- `$delivery['description']` - Localized delivery method description

### `$checkout`
Array with current checkout data:
- `$checkout['user']` - User information
- `$checkout['user']['address']` - Address data (city, street, building, room, etc.)
- `$checkout['cart']` - Shopping cart data
- Other checkout-related information

### `$settings`
This array contains the delivery settings from the manager.
- Custom settings vary by delivery method
- Example for courier: `$settings['cities']`, `$settings['info']`
- Example for pickup: `$settings['locations']`

## Create a custom delivery widget

### Step 1: Create Delivery Class

Create a new delivery method class that extends `BaseDeliveryMethod`:

```php
<?php namespace App\Delivery;

use Seiger\sCommerce\Delivery\BaseDeliveryMethod;

class CustomDelivery extends BaseDeliveryMethod
{
    public function getName(): string
    {
        return 'custom';
    }

    public function getType(): string
    {
        return "<b>Custom Delivery</b> (custom)";
    }

    public function getValidationRules(): array
    {
        return [
            'delivery.custom.address' => 'required|string|max:255',
            'delivery.custom.phone' => 'required|string',
        ];
    }

    public function calculateCost(array $order): float
    {
        return 50.00; // Fixed cost or custom calculation
    }

    public function defineFields(): array
    {
        return [
            // Admin panel settings fields
        ];
    }

    public function prepareSettings(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
```

### Step 2: Create Widget Template

Create a Blade template for your delivery widget:

**File:** `views/delivery/custom.blade.php`

```blade
{{--
    Custom Delivery Widget

    Available variables: $delivery, $checkout, $settings
--}}

<label class="form-label">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][address]"
        value="{{old('delivery.'.$delivery['name'].'.address', '')}}"
        placeholder="Enter delivery address"
        required
    />
    <span>Delivery Address</span>
</label>

<label class="form-label">
    <input
        type="tel"
        name="delivery[{{$delivery['name']}}][phone]"
        placeholder="Phone number"
        required
    />
    <span>Contact Phone</span>
</label>
```

### Step 3: Register Delivery Method

sCommerce registers the delivery method automatically when you add it to the database with the correct class name.

## Examples

### Courier Delivery

Default template location: `core/vendor/seiger/scommerce/views/delivery/courier.blade.php`

Features:
- City field with quick selection
- Street, building, apartment fields
- Choice of recipient (the customer or someone else)

To customize, copy to: `views/delivery/courier.blade.php`

### Pickup Delivery

Default template location: `core/vendor/seiger/scommerce/views/delivery/pickup.blade.php`

Features:
- Radio buttons for pickup location selection
- Displays all configured pickup addresses

To customize, copy to: `views/delivery/pickup.blade.php`

### Nova Poshta Integration Example

Example location: `core/custom/packages/seiger/views/sCommercePro/Delivery/nova_post.blade.php`

Features:
- City autocomplete via Nova Poshta API
- Pickup branch selection based on the city
- Recipient information fields
- JavaScript integration example

## Field Naming Convention

Use this pattern for input names.

```html
name="delivery[{{$delivery['name']}}][field_name]"
```

This structure lets sCommerce perform the following tasks.

- Validate the submitted values.
- Store the data in the order.
- Support multiple delivery methods.

## Using Widgets in Checkout

Render the widget in your checkout view.

```blade
@foreach($deliveries as $delivery)
    <div data-delivery="{{$delivery['name']}}">

        {{-- Info message from settings --}}
        @if(isset($delivery['info']) && trim($delivery['info']))
            <div class="message-info">
                {!! nl2br(e($delivery['info'])) !!}
            </div>
        @endif

        {{-- Delivery widget --}}
        {!! $delivery['widget'] !!}

    </div>
@endforeach
```

`$delivery['widget']` already contains the HTML rendered by the delivery template.

## Advanced Usage

### Adding JavaScript

Use the `@push('scripts')` directive to include the widget’s JavaScript.

```blade
<div id="delivery-{{$delivery['name']}}">
    {{-- Your form fields --}}
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Your JavaScript code
    console.log('Delivery widget initialized');
});
</script>
@endpush
```

### Conditional Fields with Alpine.js

```blade
<div x-data="{ showAdvanced: false }">
    <label>
        <input type="checkbox" x-model="showAdvanced">
        Show advanced options
    </label>

    <div x-show="showAdvanced" x-transition>
        {{-- Additional fields --}}
    </div>
</div>
```

### API Integration

For third-party delivery services:

```blade
<div id="delivery-api-widget-{{$delivery['name']}}"></div>

@push('scripts')
<script src="https://api.delivery-service.com/widget.js"></script>
<script>
DeliveryServiceWidget.init({
    container: '#delivery-api-widget-{{$delivery['name']}}',
    apiKey: '{{$settings['api_key'] ?? ''}}',
    onSelect: function(data) {
        // Handle delivery selection
    }
});
</script>
@endpush
```

## Best Practices

1. **Always validate input** - Define validation rules in `getValidationRules()`
2. **Use translation keys** - Make widgets multilingual with `__('key')`
3. **Preserve user input** — Use `old()` to restore submitted values.
4. **Handle errors gracefully** - Check keys in `$settings` before using them
5. **Keep widgets focused** — Use one widget per delivery method.
6. **Document your code** - Add comments explaining complex logic
7. **Test across browsers** - Ensure compatibility with target browsers

## Troubleshooting

### Widget not displaying

1. Check that the template exists in one of the search paths.
2. Verify that the delivery class implements `DeliveryMethodInterface`.
3. Check `storage/logs/scommerce.log` for rendering errors.

### Validation errors

1. Ensure field names match validation rules
2. Check `getValidationRules()` method in delivery class
3. Verify all required fields are present in the widget

### Styling issues

1. Check if your project's CSS classes match the widget's HTML
2. Consider creating a custom template in `views/delivery/`
3. Use browser developer tools to inspect applied styles

## Migration from Hardcoded Forms

If your delivery form is embedded in `checkout.blade.php`, migrate it as follows.

1. Create widget template: `views/delivery/{name}.blade.php`
2. Copy form HTML from checkout to the widget template
3. Replace hardcoded values with template variables
4. Update input names to use `delivery[{{$delivery['name']}}][field]` format
5. Test the entire checkout process.
6. Remove the original form from checkout.blade.php.

## See Also

- [Payment Methods](payments/methods.md)
- [Events](events.md)
- [Settings](settings.md)
