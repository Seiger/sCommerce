<?php

// Pure integer-money checks: no CMS, Composer, database or provider dependencies.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__, 2) . '/src/Payment/PaymentSummary.php';

use Seiger\sCommerce\Payment\PaymentSummary;

$checks = 0;
foreach ([
    // total, captured, refunded, authorized, pending, arithmetic, collectible, receivable, overpaid
    [10000, 0, 0, 0, 0, 10000, 10000, 10000, 0],
    [10000, 10000, 10000, 0, 0, 10000, 10000, 10000, 0],
    [10000, 10000, 3000, 0, 0, 3000, 3000, 3000, 0],
    [10000, 2000, 0, 3000, 1000, 8000, 8000, 4000, 0],
    [10000, 2000, 0, 9000, 1000, 8000, 8000, 0, 0],
    [10000, 12000, 0, 0, 0, 0, 0, 0, 2000],
    [10000, 12000, 3000, 0, 0, 1000, 1000, 1000, 0],
    [0, 0, 0, 0, 0, 0, 0, 0, 0],
] as $case) {
    [$total, $captured, $refunded, $authorized, $pending, $outstanding, $collectible, $receivable, $overpaid] = $case;
    foreach ([true, false] as $allowed) {
        $summary = new PaymentSummary('EUR', $total, $captured, $refunded, $authorized, false, 0,
            pendingMinor: $pending, collectionAllowed: $allowed);
        foreach ([
            [$summary->outstandingMinor(), $outstanding],
            [$summary->collectibleMinor(), $allowed ? $collectible : 0],
            [$summary->receivableMinor(), $allowed ? $receivable : 0],
            [$summary->overpaidMinor(), $overpaid],
            [$summary->netMinor(), max(0, $captured - $refunded)],
            [$summary->allocatedMinor(), $captured + $authorized + $pending],
        ] as [$actual, $expected]) {
            if ($actual !== $expected) { throw new RuntimeException('Incorrect collection summary: ' . json_encode([$case, $allowed, $actual, $expected])); }
            $checks++;
        }
    }
}
echo "$checks payment collection summary checks passed\n";
