# Bajet credit payments (JETPAY)

The `bajet` driver implements authentication, order creation, redirection, final
verification and inquiry of Bajet's JETPAY merchant API. It does not implement
refund or reversal endpoints, which are absent from v1.3.2 of that API.

A step-by-step guide in Persian is available in [README-FA.md](README-FA.md).

## Configuration

Configure `drivers.bajet` with credentials issued for your terminal:

```php
use Shetabit\Multipay\Constants\IranCurrency;

$config['drivers']['bajet'] = [
    'apiUrl' => 'https://jetpay.mybajet.ir',
    'username' => getenv('BAJET_USERNAME'),
    'password' => getenv('BAJET_PASSWORD'),
    'terminalId' => getenv('BAJET_TERMINAL_ID'),
    'callbackUrl' => 'https://merchant.example/payments/bajet/callback',
    'currency' => IranCurrency::TOMAN,
    'apiCurrency' => IranCurrency::RIAL,
];
```

`currency` is the unit used by your invoice. `apiCurrency` defaults to rial, so a
100,000-toman invoice sends an API amount of 1,000,000. The supplied PDF does not
name the unit; this default is inferred from Bajet's public credit checkout,
which displays the order's `amount` directly with a rial label, and its transaction
details, which label `amount`, `creditAmount`, and `cashAmount` as rial.
The public checkout bundle inspected on 2026-09-15 is available
[on Bajet's website](https://jetpay.mybajet.ir/fa/chunk-NR57NXVQ.js).
Override `apiCurrency` if your provider contract specifies another unit.
Both settings accept `IranCurrency` values or `R`/`T` strings. Amounts must be positive whole units;
conversions that would truncate fractions or overflow are rejected.

Use the hostname with normal TLS validation. The API URL is an origin, optionally
with a deployment prefix; the driver appends `/api/v1/jetpay/{operation}`.
Credentials and terminal settings belong in private application configuration.

## Purchase and redirect

```php
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Payment;

$invoice = (new Invoice)->amount(1000)->detail([
    'orderId' => 'merchant-order-123',
    'mobile' => '09120000000',
]);

$payment = new Payment($config);
$payment->via('bajet')->purchase($invoice, function ($driver, $referenceId) {
    // Persist $referenceId, the invoice amount and currency, and
    // $driver->getInvoice()->getDetails() against your local payment attempt.
});

echo $payment->pay()->render();
```

`orderId` is a string; when omitted, the driver uses the invoice UUID. Optional
details are `mobile`, `nationalId` and `basketItems`, a list of items containing a
string `brand`, numeric `productType`, and positive integer `count`. Obtain the
product type values applicable to your merchant from Bajet. Leave an optional
detail out rather than sending it empty.

The API returns the transaction reference and a complete `referUrl`. The driver
stores the latter as the invoice detail `bajetReferUrl`; preserve this detail if
you recreate the invoice before calling `pay()`. Do not build a payment URL from
the reference alone. GET form inputs preserve the URL's query parameters.

## Verify

Look up your own stored payment attempt in the callback handler. Use its amount,
reference, order ID and original terminal configuration:

```php
$receipt = (new Payment($config))->via('bajet')
    ->amount($storedAmount)
    ->transactionId($storedReferenceId)
    ->detail('orderId', $storedOrderId)
    ->verify();
```

The callback's `id`, `orderId`, and `status` are untrusted hints; the driver never
uses them as proof of payment or as a substitute for the stored reference.
It sends one `verify` request with the stored reference, without an inquiry
first, and accepts the answer only when:

- its `referenceId` is the stored reference, and its `orderId` is the `orderId`
  detail of the invoice when the invoice has one;
- its `status`, or its `finalStatus` when there is no `status`, is `success`,
  `successful` or `completed`, in any case. `VERIFIED` raises
  `PreviouslyVerifiedException`; a missing, empty or other status raises
  `InvalidPaymentException`, whatever the amounts say;
- it carries at least one of `amount`, `creditAmount` and `cashAmount`. The
  `amount` must equal the invoice amount in API units, and so must
  `creditAmount + cashAmount` when either of them is there (a missing one counts
  as zero).

The receipt contains the `orderId`, `status`, `finalStatus`, `amount`,
`creditAmount` and `cashAmount` of the answer that are present, and `apiCurrency`.

**Call final verification within 15 minutes.** Bajet automatically reverses a
payment that is not verified within the documented window. Fulfil the local
order only once, using your application's transaction/locking and duplicate
callback handling. An already-verified response requires reconciliation with
your local payment record; it is not a new successful payment event.

## Inquiry and failures

```php
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Payment;

$inquiry = (new Payment($config))->via('bajet')
    ->transactionId($storedReferenceId)
    ->detail('orderId', $storedOrderId)
    ->inquiry();

if ($inquiry->getStatus() === PaymentStatus::PAID) {
    // Paid, but not verified yet.
}

$finalStatus = $inquiry->getDetail('finalStatus'); // The answer of Bajet, as it is.
```

The status of the inquiry maps the `finalStatus` of Bajet: `INIT` and `PEND` to
`PENDING`, `SUCCESS` to `PAID`, `VERIFIED` to `SETTLED`, `REVERSE` to
`REVERSED`, `REFUND` to `REFUNDED`, `FAILED` to `FAILED`, and anything else to
`UNKNOWN`.

Inquiry reads status and does not settle a payment. After an ambiguous timeout,
reconcile using the stored reference before retrying. The driver does not
automatically retry order creation or settlement after a timeout or a network
error. If order creation timed out before a reference was received, consult the
provider using your local order ID.

Authentication is lazy: every operation logs in first and uses its token for
that operation only. No token is kept on the driver, cached across merchants or
persisted to disk. When the gateway answers `401`, the driver logs in again and
sends the same request once more; a `403` is not sent again. HTTP redirects are
disabled, TLS verification stays on, and requests have 10-second connection and
80-second total timeouts. To check the credentials of a terminal on their own,
extend the driver and call its protected `checkAuthentication()`: it logs in
without creating an order, and throws `PurchaseFailedException` when the login
fails.

Purchase failures raise `PurchaseFailedException`; verification/inquiry failures
raise `InvalidPaymentException`. Documented numeric gateway error codes are
preserved where provided. Messages omit raw server errors, credentials, and
request/response bodies.

## Tests

Run `vendor/bin/phpunit tests/Drivers/BajetTest.php` and `composer ci`.
All Bajet tests use queued HTTP responses and synthetic merchant data. A passing
unit suite does not establish live merchant connectivity or validate the
contract's amount unit; perform merchant acceptance testing before enabling it.
