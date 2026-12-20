<?php namespace Seiger\sCommerce\Services;

use Seiger\sCommerce\Facades\sCommerce;
use Seiger\sCommerce\Models\sOrder;
use Seiger\sCommerce\Payment\PaymentFlow;

/** Manager currency changes use the same directed rates as sCommerce::convertPriceNumber(). */
final class OrderCurrency
{
    /** Include the stored currency even when the shop has since stopped offering it. */
    public static function options(string $from): array
    {
        $codes = (array)sCommerce::config('basic.available_currencies', []);
        $options = [];
        foreach (array_unique([...$codes, $from]) as $code) {
            if ($code !== $from && (!is_string($code) || !preg_match('/^[A-Z]{3}$/D', $code))) {
                continue;
            }
            $format = sCommerce::getCurrencyFormat($code);
            $unit = trim($format['symbol']) ?: $code;
            // A missing pair must never silently turn into a 1:1 exchange.
            $rate = $code === $from ? 1 : config('seiger.settings.sCommerceCurrencies.' . $from . '_' . $code);
            $options[$code] = [
                'label' => $unit === $code ? $code : $code . ' (' . $unit . ')',
                'format' => $format,
                'rate' => is_numeric($rate) && is_finite((float)$rate) && (float)$rate > 0 ? (float)$rate : null,
            ];
        }
        return $options;
    }

    /** Revalue original receipts, especially if the manager switches back to a previous currency. */
    public static function forEditor(sOrder $order, array $rows): array
    {
        $options = self::options((string)$order->currency);
        if (!$rows || count($options) < 2) {
            return $options;
        }
        $payments = array_column($rows, 'payment');
        $flow = new PaymentFlow();
        foreach ($options as $code => $option) {
            if ($code !== $order->currency && $option['rate'] !== null) {
                $preview = clone $order;
                self::setCurrency($preview, $code, $option['rate']);
                $options[$code]['paid'] = $flow->summarize($preview, $payments)->netMinor() / 100;
            }
        }
        return $options;
    }

    /** Prices and quantities come from the source order. Never update payment ledger rows. */
    public static function convert(sOrder $order, string $to, float $rate): void
    {
        $from = (string)$order->currency;
        $lines = $order->products ?? [];
        foreach ($lines as $index => $line) {
            $price = $line['priceNumber'] ?? $line['priceAsFloat'] ?? $line['price'] ?? 0;
            if (!is_numeric($price)) {
                $price = sCommerce::convertPriceNumber($price, $from, $from);
            }
            // Measured products use five decimal places before the line total is rounded.
            $line['priceNumber'] = round((float)$price * $rate, 5);
            $line['price'] = sCommerce::convertPrice($line['priceNumber'], $to);
            if (isset($line['priceAsFloat'])) {
                $line['priceAsFloat'] = $line['priceNumber'];
            }
            foreach (['unit_price_net', 'unit_price_gross', 'deposit_unit', 'oldPriceAsFloat'] as $key) {
                if (isset($line[$key])) {
                    $line[$key] = round($line[$key] * $rate, 5);
                }
            }
            if (isset($line['oldPriceAsFloat'])) {
                $line['oldPrice'] = $line['oldPriceAsFloat'] > 0 ? sCommerce::convertPrice($line['oldPriceAsFloat'], $to) : '';
            }
            foreach (['discount_amount', 'tax_amount', 'retail_excise_amount'] as $key) {
                if (isset($line[$key])) {
                    $line[$key] = round($line[$key] * $rate, 2);
                }
            }
            if (isset($line['measure'])) {
                $line['unit_price_label'] = MeasuredQuantity::unitPriceLabel($line['price'], MeasuredQuantity::fromLine($line), $order->lang ?: null);
            }
            if (isset($line['currency'])) {
                $line['currency'] = $to;
            }
            $lines[$index] = OrderLineEditor::refreshSum($line, $to);
        }
        $order->products = ContainerDeposit::applyToLines($lines);
        $order->cost = round((float)$order->cost * $rate, 2);
        $delivery = $order->delivery_info ?? [];
        if (isset($delivery['cost'])) {
            $delivery['cost'] = round($delivery['cost'] * $rate, 2);
            $delivery['currency'] = $to;
            $order->delivery_info = $delivery;
        }
        $totals = $order->totals ?? [];
        foreach (['subtotal_net', 'subtotal_gross', 'shipping_net', 'shipping_gross', 'discount_gross',
            'tax_total', 'grand_total', 'retail_excise_total'] as $key) {
            if (isset($totals[$key])) {
                $totals[$key] = round($totals[$key] * $rate, 2);
            }
        }
        if ($totals) {
            $order->totals = $totals;
        }
        $payment = $order->payment_info ?? [];
        // An existing provider link is for the previous amount and currency.
        unset($payment['payment_link'], $payment['payment_url']);
        // Round cumulative installments so that their sum matches the converted schedule.
        $scheduled = $converted = 0;
        foreach ($payment['schedule'] ?? [] as $index => $part) {
            $scheduled += PaymentFlow::toMinor((string)$part['amount']);
            $next = (int)round($scheduled * $rate);
            $payment['schedule'][$index]['amount'] = ($next - $converted) / 100;
            $converted = $next;
        }
        $order->payment_info = $payment;

        self::setCurrency($order, $to, $rate);
    }

    /** Keep historical receipts valued at the agreed rate even after the shop changes its rates. */
    private static function setCurrency(sOrder $order, string $to, float $rate): void
    {
        $from = (string)$order->currency;
        $manager = $order->manager_info ?? [];
        $rates = self::paymentRates($order);
        unset($rates[$to]);
        foreach ($rates as $code => $previous) {
            $rates[$code] = $previous * $rate;
        }
        $rates[$from] = $rate;
        $manager['payment_exchange'] = ['currency' => $to, 'rates' => $rates];
        $order->manager_info = $manager;
        $order->currency = $to;
    }

    public static function paymentRates(sOrder $order): array
    {
        $exchange = $order->manager_info['payment_exchange'] ?? [];
        if (($exchange['currency'] ?? null) !== $order->currency || !is_array($exchange['rates'] ?? null)) {
            return [];
        }
        return array_filter($exchange['rates'], static fn ($rate) => is_numeric($rate) && is_finite((float)$rate) && $rate > 0);
    }
}
