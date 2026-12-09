{{--
    Courier Delivery Widget

    This widget renders the checkout form fields for courier delivery.

    To customize, copy to: views/delivery/courier.blade.php

    Available variables:
    - $delivery : Delivery method info (name, title, description)
    - $checkout : Checkout data (user, cart, etc.)
    - $settings : Delivery settings from admin (cities, info, etc.)
--}}

@php
    $courier = $checkout['delivery'][$delivery['name']] ?? [];
    $courier = is_array($courier) ? $courier : [];
    $profileAddress = $checkout['user']['address'] ?? [];
    $profileAddress = is_array($profileAddress) ? $profileAddress : [];
    $legacyFields = ['state' => 'recipient_region', 'city' => 'recipient_city', 'street' => 'recipient_street',
        'build' => 'recipient_build', 'room' => 'recipient_room', 'zip' => 'recipient_zip'];
    /** Restore explicit empty/null values as well; malformed legacy containers render empty. @since 1.5.0 */
    $addressValue = static function (string $field) use ($courier, $profileAddress, $legacyFields): string {
        $legacy = $legacyFields[$field] ?? null;
        $value = array_key_exists($field, $courier) ? $courier[$field]
            : ($legacy !== null && array_key_exists($legacy, $courier) ? $courier[$legacy] : ($profileAddress[$field] ?? ''));
        return is_scalar($value) ? (string)$value : '';
    };
    $receiver = in_array($courier['receiver'] ?? null, ['self', 'other'], true) ? $courier['receiver'] : 'self';
@endphp

@foreach(['country' => 'delivery_country', 'state' => 'delivery_state', 'zip' => 'delivery_postal_code'] as $field => $label)
    <label class="fluid-placeholder __mb-1">
        <input type="text" name="delivery[{{$delivery['name']}}][{{$field}}]" value="{{$addressValue($field)}}"
               maxlength="{{$field === 'zip' ? 10 : 255}}" placeholder=" "
               autocomplete="shipping {{$field === 'country' ? 'country-name' : ($field === 'state' ? 'address-level1' : 'postal-code')}}" />
        <span>{{__('sCommerce::global.' . $label)}}</span>
    </label>
@endforeach

<label class="fluid-placeholder __mb-1">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][city]"
        value="{{$addressValue('city')}}"
        maxlength="255"
        autocomplete="shipping address-level2"
        placeholder=" "
        required
    />
    <span>{{__('sCommerce::global.city')}}</span>
</label>

@if(!empty($settings['cities']))
    <ul class="list-quick __mb-1">
        @foreach($settings['cities'] as $city)
            <li><span class="__more">{{$city['city']}}</span></li>
        @endforeach
    </ul>
@endif

<label class="fluid-placeholder __mb-1">
    <input
        type="text"
        name="delivery[{{$delivery['name']}}][street]"
        value="{{$addressValue('street')}}"
        maxlength="255"
        autocomplete="shipping street-address"
        placeholder=" "
        required
    />
    <span>{{__('sCommerce::global.street')}}</span>
</label>

<div class="ch-x2 __mb-1">
    <label class="fluid-placeholder">
        <input
            type="text"
            name="delivery[{{$delivery['name']}}][build]"
            value="{{$addressValue('build')}}"
            maxlength="32"
            placeholder=" "
        />
        <span>{{__('sCommerce::global.building')}}</span>
    </label>

    <label class="fluid-placeholder">
        <input
            type="text"
            name="delivery[{{$delivery['name']}}][room]"
            value="{{$addressValue('room')}}"
            maxlength="32"
            placeholder=" "
        />
        <span>{{__('sCommerce::global.apartment')}}</span>
    </label>
</div>

<div class="receiver __mb-2" x-data="{ otherReceiver: '{{$receiver}}' }">
    <label>
        <input
            type="radio"
            name="delivery[{{$delivery['name']}}][receiver]"
            value="self"
            x-model="otherReceiver"
            @if($receiver === 'self') checked @endif
        >
        {{__('sCommerce::global.i_am_receiver')}}
    </label>

    <div class="__mb-s1">
        <input
            type="radio"
            name="delivery[{{$delivery['name']}}][receiver]"
            id="receiver-other-{{$delivery['name']}}"
            value="other"
            x-model="otherReceiver"
            @if($receiver === 'other') checked @endif
        >
        <label for="receiver-other-{{$delivery['name']}}">
            {{__('sCommerce::global.other_receiver')}}
        </label>

        <div class="receiver-other" x-show="otherReceiver === 'other'" x-transition>
            <label class="fluid-placeholder">
                <input
                    type="text"
                    name="delivery[{{$delivery['name']}}][first_name]"
                    value="{{$addressValue('first_name')}}"
                    maxlength="255"
                    placeholder=" "
                    :required="otherReceiver === 'other'"
                />
                <span>{{__('sCommerce::global.first_name')}}</span>
            </label>

            <label class="fluid-placeholder">
                <input
                    type="text"
                    name="delivery[{{$delivery['name']}}][last_name]"
                    value="{{$addressValue('last_name')}}"
                    maxlength="255"
                    placeholder=" "
                    :required="otherReceiver === 'other'"
                />
                <span>{{__('sCommerce::global.last_name')}}</span>
            </label>

            <label class="fluid-placeholder">
                <input
                    type="tel"
                    name="delivery[{{$delivery['name']}}][phone]"
                    value="{{$addressValue('phone')}}"
                    maxlength="32"
                    placeholder=" "
                    data-mask
                    :required="otherReceiver === 'other'"
                />
                <span>{{__('sCommerce::global.phone')}}</span>
            </label>
        </div>
    </div>
</div>

