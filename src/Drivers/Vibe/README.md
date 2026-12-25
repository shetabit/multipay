# Vibe credit payments

The `vibe` driver implements order creation, redirection and verification of
Vibe's Merchants API v1. It accepts credit payments in rial.

## Configuration

`config/payment.php` ships with plain defaults, so it can be loaded outside
Laravel. Supply the credentials from your application's own configuration:

```php
use Shetabit\Multipay\Constants\IranCurrency;

$config['drivers']['vibe'] = [
    'apiUrl' => 'https://credit.vibe.ir/merchants',
    'apiKey' => getenv('VIBE_API_KEY'),
    'callbackUrl' => 'https://merchant.example/payments/vibe/callback',
    'currency' => IranCurrency::RIAL,
];
```

`apiUrl` is an origin, optionally with a deployment prefix; the driver appends
`/api/v1/orders/` and `/api/v1/orders/verify`. It must not contain a query
string or a fragment. The API key goes in the `X-API-Key` header; set the
optional `apiKeyHeader` setting if the gateway expects a different header.
Keep the key out of version control. `currency` is the unit of your amounts,
rial or toman; the driver sends them to the gateway in rial.

## Purchase and redirect

The gateway takes the order id, the cart and the callback url. Give the order
id and the cart as invoice details, and the total of the cart as the amount:

```php
$invoice = (new Invoice)->amount(100000)->detail([
    'order_id' => 'merchant-order-123',
    'data' => [
        'goods_amount' => 100000,
        'tax' => 0,
        'items' => [
            [
                'id' => 'item-1',
                'name' => 'Sample item',
                'price' => 100000,
                'quantity' => 1,
                'discount' => 0,
            ],
        ],
    ],
]);

$payment = new Payment($config);
$payment->via('vibe')->purchase($invoice);

echo $payment->pay()->render();
```

`data` is required and must contain `goods_amount`, `tax` and a non-empty
`items` list. Each item needs `id`, `name`, `price`, `quantity` and `discount`;
`quantity` must be positive and the amounts must be non-negative integers.
`category` is optional. Amounts are in the configured `currency`. The amount of
the invoice has to equal `goods_amount + tax`, which the driver sends as
`cart_amount`; the purchase fails when they differ.

Optional invoice details are `cart_amount_installment`, `installments` and
`store_code`; the camel-case names `cartAmountInstallment` and `storeCode` are
accepted too. Leave an optional detail out rather than sending it empty.

The gateway's `payment_url` is stored on the invoice as `vibePaymentUrl`. Keep
that detail if you recreate the invoice before calling `pay()`. The transaction
id is the invoice UUID, not the order id.

## Verify

Vibe calls back with `result` and `ref_id`. Reconstruct the invoice with the
same order id and transaction id, then verify:

```php
$receipt = (new Payment($config))->via('vibe')
    ->transactionId($storedTransactionId)
    ->detail([
        'order_id' => $storedOrderId,
    ])
    ->verify();
```

`verify()` refuses a callback whose `result` is `NOK`, then asks the gateway to
verify the order. The reference sent to the gateway is the `ref_id` invoice
detail when present, otherwise the callback `ref_id`, otherwise the order id.
Only a successful gateway status counts as a payment, and the answer has to
carry the order id of the invoice. The payer can change the `ref_id` of the
callback, so an answer for another order, or without an `order_id`, is refused.
The receipt carries the `ref_id` of the answer as its reference id, or the order
id when the answer has none, and the gateway answer as its details.
