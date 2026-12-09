<?php namespace Seiger\sCommerce\Delivery;

use Seiger\sCommerce\Delivery\BaseDeliveryMethod;
use Seiger\sCommerce\Models\sDeliveryMethod;
use Seiger\sCommerce\Rules\AddressText;

/**
 * Class CourierDelivery
 *
 * This class implements the "Courier" delivery method. It extends the `BaseDeliveryMethod` and provides
 * specific configurations and behavior for courier-based delivery, such as cost calculation based on city settings.
 * Address fields are optional for legacy checkouts; explicit alternate recipients require
 * their own contact data. Scheduling uses documented local ISO formats and legacy timestamps.
 *
 * @package Seiger\sCommerce\Delivery
 */
class CourierDelivery extends BaseDeliveryMethod
{
    /**
     * Get the unique name of the delivery method.
     *
     * The name is used as an identifier for this delivery method throughout the system.
     *
     * @return string The unique name of the delivery method.
     */
    public function getName(): string
    {
        return 'courier';
    }

    /**
     * Get the admin display title for the CourierDelivery method.
     *
     * Retrieves the localized title for the delivery method to be displayed in the admin panel.
     * If the title is not found or contains an invalid format, a default title is used.
     *
     * @return string The formatted title for admin display.
     */
    public function getType(): string
    {
        $title = __('sCommerce::global.courier');
        $title = str_contains($title, '::') ? 'Courier' : $title;
        return "<b>" . $title . "</b> (courier)";
    }

    /**
     * Get validation rules for the delivery method.
     *
     * Address components stay nullable and textual. House/apartment identifiers also
     * accept old JSON integers, with a character limit rather than a numeric maximum.
     * Explicit receiver=other requires first/last name and phone at final submission;
     * missing receiver remains compatible with old forms. Dates/times are local wall
     * values, validated strictly without timezone conversion or storage normalization.
     *
     * @return array An associative array of validation rules, where the key is the field name,
     *               and the value is the validation rule.
     */
    public function getValidationRules(): array
    {
        return [
            'delivery.courier.country' => 'nullable|string|max:255',
            'delivery.courier.state' => 'nullable|string|max:255',
            'delivery.courier.city' => 'nullable|string|max:255',
            'delivery.courier.street' => 'nullable|string|max:255',
            'delivery.courier.zip' => 'nullable|string|max:10',
            'delivery.courier.build' => ['nullable', new AddressText()],
            'delivery.courier.room' => ['nullable', new AddressText()],
            'delivery.courier.datetime' => 'nullable|date_format:Y-m-d\TH:i,Y-m-d H:i',
            'delivery.courier.date' => 'nullable|date_format:Y-m-d,Y-m-d H:i',
            'delivery.courier.time' => 'nullable|date_format:H:i,Y-m-d H:i',
            'delivery.courier.receiver' => 'nullable|string|in:self,other',
            'delivery.courier.first_name' => 'nullable|required_if:delivery.courier.receiver,other|string|max:255',
            'delivery.courier.middle_name' => 'nullable|string|max:255',
            'delivery.courier.last_name' => 'nullable|required_if:delivery.courier.receiver,other|string|max:255',
            'delivery.courier.phone' => 'nullable|required_if:delivery.courier.receiver,other|string|max:32',
        ];
    }

    /**
     * Calculate the cost of delivery based on the order data.
     *
     * Calculates the total cost by adding a base cost and an extra cost depending on the city.
     * Cities match case-insensitively in any script; canonical city precedes the
     * legacy recipient_city and profile address. An explicit empty/null city clears
     * that fallback, matching the widget. Cost is in {@see getCostCurrency()}.
     *
     * @param array $orderData The order data, including user and address information.
     * @return float The calculated delivery cost.
     */
    public function calculateCost(array $order): float
    {
        $baseCost = max(0.0, floatval($this->method->cost ?? 0));
        $distanceCost = 0.0;
        $address = $order['delivery']['courier'] ?? [];
        $address = is_array($address) ? $address : [];
        $city = array_key_exists('city', $address) ? $address['city']
            : (array_key_exists('recipient_city', $address) ? $address['recipient_city'] : ($order['user']['address']['city'] ?? ''));
        $key = static fn ($value): string => is_scalar($value) ? mb_strtolower(trim((string)$value)) : '';

        if ($key($city) !== '') {
            $citySettings = collect($this->getSettings()['cities'] ?? [])
                ->first(static fn ($row) => is_array($row) && $key($row['city'] ?? '') === $key($city));
            $distanceCost = max(0.0, floatval($citySettings['extra_cost'] ?? 0));
        }

        return $baseCost + $distanceCost;
    }

    /**
     * Define the fields configuration for the delivery method.
     *
     * Specifies the configurable fields for the "Courier" delivery method, such as informational messages
     * and city-specific settings.
     *
     * @return array Configuration of fields grouped by sections or tabs.
     */
    public function defineFields(): array
    {
        return [
            'message' => [
                'label' => __('sCommerce::global.message'),
                'fields' => [
                    'info' => [
                        'type' => 'textarea',
                        'label' => __('sCommerce::global.info_message'),
                        'name' => 'info',
                        'value' => $this->getSettings()['info'] ?? '',
                        'placeholder' => __('sCommerce::global.delivery_info_placeholder'),
                        'helptext' => __('sCommerce::global.delivery_info_helptext'),
                    ],
                ],
            ],
            'cities' => [
                'label' => __('sCommerce::global.cities'),
                'fields' => [
                    'cities' => [
                        'type' => 'dynamic',
                        'label' => '',
                        'button_label' => __('global.add'),
                        'values' => $this->getSettings()['cities'] ?? [],
                        'fields' => [
                            'city' => [
                                'type' => 'text',
                                'label' => __('sCommerce::global.city_name'),
                                'name' => 'cities[idx][city]',
                                'placeholder' => __('sCommerce::global.city_name'),
                            ],
                            'extra_cost' => [
                                'type' => 'number',
                                'label' => __('sCommerce::global.extra_cost'),
                                'helptext' => __('sCommerce::global.extra_cost_help'),
                                'name' => 'cities[idx][extra_cost]',
                                'placeholder' => 0,
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Prepare the settings data for storage.
     *
     * Validates and formats the settings data provided by the admin panel.
     * Converts the settings into a JSON-compatible format for database storage.
     *
     * @param array $data The input data to validate and prepare.
     * @return string A JSON string of the validated and prepared settings data.
     * @throws ValidationException If validation fails.
     */
    public function prepareSettings(array $data): string
    {
        $preparedData = [];
        $fieldNames =  $this->extractFieldNames($this->defineFields());

        foreach ($fieldNames as $fieldName) {
            $key = preg_split('/\]\[|\[|\]/', rtrim($fieldName, ']'))[0];
            if (isset($data[$key])) {
                $preparedData[$key] = $data[$key];
            }
        }

        if (isset($data['cities']) && is_array($data['cities'])) {
            $preparedData['cities'] = array_values($data['cities']);
        }

        return json_encode($preparedData, JSON_UNESCAPED_UNICODE);
    }
}
