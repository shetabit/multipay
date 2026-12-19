# Nano (XNO) payments

The `nano` driver takes payments in XNO, the currency of the Nano network. The payer sends the exact amount
straight to your account; the driver verifies the payment by reading the send block from a Nano node you choose.
There is no gateway account, no API key, and the driver never needs a private key or a seed: it only reads the
public ledger.

The driver is off until `payTo` is set.

## Configuration

```php
$config['drivers']['nano'] = [
    'nodeUrl' => 'https://your-node.example/rpc',  // the RPC URL of a node you trust
    'payTo' => 'nano_1...',                           // your account; its checksum is checked
    'claimsFile' => '/var/lib/app/nano-claims.log',   // writable, kept across deployments
    'claimStore' => null,                             // or a store all your servers share, see below
    'maxAge' => 86400,                                // seconds a send block stays acceptable
    'confirmationTries' => 3,                         // reads of a send block that is not confirmed yet
    'confirmationDelay' => 1,                         // seconds between two of those reads
    'timeout' => 10,                                  // seconds a read of the node may take
    'connectTimeout' => 3,                            // seconds the connection to the node may take
    'paymentPageUrl' => 'https://merchant.example/pay/nano',
    'callbackUrl' => 'https://merchant.example/payments/nano/callback',
];
```

The amount of the invoice is in XNO. It is turned into raw, the integer unit of the protocol
(1 XNO = 10^30 raw), with string arithmetic only. Pass the amount as a string (`'0.05'`) when it has more than 8
decimals.

## How a payment is bound to its invoice

A Nano send carries no memo. So that one block can only ever pay the invoice it was made for, the payer sets the
send block's *representative* to an account derived from the invoice, as option C of the
[xno-binding v1 standard](https://github.com/dhyabi2/xno-call-binding/blob/1721a113d6e9/docs/BINDING-STANDARD.md#option-c---order-commitment-in-the-representative-field)
defines it:

```
representative = nano account of SHA-256("xno-binding/v1/rep|" + orderId + "|" + payTo + "|" + amountRaw)
```

`purchase()` works this out and keeps the terms of the send in the details of the invoice: `nanoPayTo`,
`nanoAmountRaw` (the amount in raw) and `nanoRepresentative`.

```php
$invoice = new Invoice()->amount('0.05')->detail('orderId', 'order-0001');

$payment->via('nano')->purchase($invoice, function ($driver, $transactionId) {
    // Store $transactionId (the order id) with the order.
    // A client that pays without the payment page needs the terms of the send:
    $representative = $driver->getInvoice()->getDetail('nanoRepresentative');
});
```

`pay()` sends the payer to `paymentPageUrl` with `account`, `amount` (raw), `representative`, `order` and
`callback`, for your page to show.

## How the payer sets the representative

Every Nano block carries the representative of its account, and a block may change it while it sends
([block format](https://docs.nano.org/integration-guides/the-basics/#block-format)). Wallets such as Nault and
Natrium build a send with the representative the account already has, though
([Nault](https://github.com/Nault/Nault/blob/7a6c13639808/src/app/services/nano-block.service.ts#L205),
[Natrium](https://github.com/appditto/natrium_wallet_flutter/blob/c2c2cde0f0d1/lib/network/account_service.dart#L486)).
So with such a wallet, the payer:

1. changes the representative of the paying account to `representative`: in Nault on the Representatives page, in
   Natrium under Settings > Change Representative > Manual Entry, where it can be pasted or scanned from a QR code;
2. sends exactly `amount` raw to `account`, a send that now carries that representative;
3. changes the representative back to the one they had before.

Your page can offer steps 1 and 2 as links and QR codes of the
[Nano URI standard](https://docs.nano.org/integration-guides/the-basics/#uri-and-qr-code-standards):
`nanorep:<representative>` and `nano:<account>?amount=<amount>`. Nault opens a `nanorep:` link on its
Representatives page, with the representative filled in
([source](https://github.com/Nault/Nault/blob/7a6c13639808/src/app/services/deeplink.service.ts#L51)).

A payer who builds blocks themselves needs a single block: with the node's
[`block_create`](https://docs.nano.org/commands/rpc-protocol/#block_create), a state block with `representative`,
`destination` set to `account` and a `balance` that is `amount` lower than before is a send that carries the
representative.

Ask your page to remind the payer of step 3, and to note their current representative before step 1. Until a later
block of the payer sets another one, their whole balance stays delegated to `representative`. Nobody holds the key of
that account, so this weight never votes and no longer helps to secure the network; the funds themselves are not
affected ([representatives](https://docs.nano.org/integration-guides/the-basics/#representatives)). The send block
keeps its representative, so the payer can switch back right after the send.

## Verifying

The callback names the send block with a `hash` parameter:

```php
$receipt = $payment->via('nano')->amount('0.05')->transactionId($orderId)->verify();
```

The block counts as the payment when it is a confirmed send of exactly the amount in raw, to `payTo`, carrying the
representative of this invoice, seen by the node within `maxAge` seconds. The accepted block is then claimed for
the invoice before the receipt is returned. A claimed block is refused for another invoice, and a second
verification of the same payment throws `PreviouslyVerifiedException`, also after a restart. The hash can also come
from the `nanoBlockHash` detail of the invoice, when you verify a stored payment later.

A callback that comes right after the send can find the block not confirmed yet. `verify()` then reads it again, up
to `confirmationTries` times, `confirmationDelay` seconds apart. When the network has still not confirmed it,
`verify()` throws `TimeoutException`: the payment can still succeed, so do not mark the order as failed, verify it
again later. `TimeoutException` extends `InvalidPaymentException`, so catch it first.

A send of less or more than the amount is refused, not kept as a partial or full payment: the coins are already in
the `payTo` account, so a refund of such a send is the merchant's to make by hand. The node request does not follow
redirects; point `nodeUrl` at the node itself.

A read of the node gives up after `timeout` seconds, or after `connectTimeout` seconds when the node does not take the
connection, and `verify()` throws `InvalidPaymentException` as for a node that can not be reached. With
`confirmationTries` reads, a verification can take that many times `timeout`, plus the delays between them.

## Where the claims are kept

A confirmed send stays valid forever and its hash is public, so the claims have to outlive the process. By default
they are appended to `claimsFile`, under a lock. That protects a single server only: with more than one server, each
has a file of its own, and each of them would accept the same block once. Give the driver a store that all your
servers share instead, a table or Redis for example: an object that implements
`Shetabit\Multipay\Drivers\Nano\ClaimStore`, or the name of such a class, which the driver creates without arguments.

```php
use Shetabit\Multipay\Drivers\Nano\ClaimStore;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;

// nano_claims: block_hash CHAR(64) PRIMARY KEY, order_id VARCHAR(191) NOT NULL UNIQUE
class NanoClaims implements ClaimStore
{
    public function __construct(private PDO $pdo)
    {
    }

    public function claim(string $blockHash, string $orderId): bool
    {
        try {
            $this->pdo->prepare('INSERT INTO nano_claims (block_hash, order_id) VALUES (?, ?)')
                ->execute([$blockHash, $orderId]);

            return true;
        } catch (PDOException $exception) {
            if (!str_starts_with((string) $exception->getCode(), '23')) { // not a duplicate key
                throw $exception;
            }
        }

        $paid = $this->pdo->prepare('SELECT order_id FROM nano_claims WHERE block_hash = ?');
        $paid->execute([$blockHash]);

        if ($paid->fetchColumn() === $orderId) {
            return false; // the block already paid this invoice
        }

        throw new InvalidPaymentException('This Nano block or this invoice was already used for another payment.');
    }
}

$receipt = $payment->via('nano')->config('claimStore', new NanoClaims($pdo))
    ->amount('0.05')->transactionId($orderId)->verify();
```

`claim()` returns `true` when it records the block now, and `false` when the block already paid this invoice, which
`verify()` reports with `PreviouslyVerifiedException`. It throws `InvalidPaymentException` when the block paid
another invoice or another block paid this one. It must check and record in one atomic step, as the two unique keys
of the table above do, so two callbacks at the same time can not both claim a block.
