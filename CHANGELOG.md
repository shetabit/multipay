# Changelog

All Notable changes to `multipay` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](http://keepachangelog.com/) principles.

## Unreleased

### Added
- A test suite of 514 tests covering the payment manager, the invoice, the receipt, the redirection form, the event
  emitter, the request helper, the abstract driver, the driver configuration and **every driver of the package**.
  The drivers are tested without touching the network: their HTTP calls are answered from a queue of prepared
  responses, and the requests they send are checked along the way.
- A stub HTTP server (`tests/Support/StubServer.php`) for the drivers whose HTTP client can not be replaced from the
  outside: those that build it inside the method that uses it and those that use cURL.
- GitHub Actions workflows running the test suite (PHP 8.4 and 8.5, lowest and highest dependencies), the coding style
  check, the static analysis and the code coverage on every pull request and on every push to `master`. The coverage
  has to stay above 75%.
- A `Dockerfile` (with pcov, for coverage) and a `Makefile` to run the test suite and every check inside a container.
- A `phpcs.xml.dist` ruleset, so that ``$ composer check-style`` fails on coding style errors.
- The `analyse`, `rector`, `test-coverage` and `ci` composer scripts.
- The Daracard and the Digify driver are registered in the driver map of `config/payment.php`, and Digify received the
  configuration section it never had. Both were unreachable before.
- Optional driver features. A driver offers what its gateway can do beyond purchase, pay and verify by implementing
  small contracts: `Inquirable`, `EligibilityCheckable`, `Settleable`, `Cancelable`, `Refundable` and `Updatable`.
  `Payment` runs each feature with a method of the same name (`inquiry()`, `checkEligibility()`, `settle()`,
  `cancel()`, `refund()` and `update()`), and throws
  `FeatureNotSupportedException` for the features the driver does not support. Each feature is a case of the new
  `Shetabit\Multipay\Constants\Feature` enum.
- `Payment::supports(Feature $feature)` and `Payment::features()`, which tell the features of the driver without
  creating it, so without sending a request to the gateway.
- `Refundable::supportsPartialRefunds()` and `Payment::supportsPartialRefunds()`, which tell whether the driver can
  refund a part of a payment. The method is static, so the payment answers from the class of the driver, without
  creating it. Only Digipay can; the other drivers only give the whole amount back.
- The `Inquiry` and `Eligibility` results, and the `PaymentStatus` enum: the state of a payment, the same for every
  driver.
- `Invoice::referenceId()`, `Invoice::getReferenceId()` and `Payment::referenceId()`: the reference id the gateway gave
  the payment when it was verified, which the features need. `Payment::verify()` keeps the reference id of the
  receipt on the invoice. Another transaction id forgets the reference id, so a feature never acts on the reference id
  of another payment.
- `Driver::requireReferenceId()` and `Driver::requireWholeRefund()` for the features of custom drivers.
  `requireReferenceId()` takes the class of the exception it throws, `InvalidPaymentException` by default.
- `InvalidRefundException`, which extends `InvalidPaymentException`: every failure of `refund()` throws it, so a
  failed refund can be caught on its own.
- `Driver::numericUuid()`: the uuid of the invoice as a number, for the gateways that only take numbers as order ids.
- **Nano:** a driver for payments in XNO, the currency of the Nano network. The payer sends the exact amount straight
  to your account, and `verify()` reads the send block from a Nano node you choose, with no API key, private key or
  seed. A read of the node gives up after `timeout` seconds (10 by default), and its connection after
  `connectTimeout` seconds (3). See `src/Drivers/Nano/README.md`.
- **Vibe:** a driver for Vibe's credit payment gateway. Configuration uses plain defaults, so the shipped config can
  be loaded outside Laravel; credentials belong in the application's own configuration. See `src/Drivers/Vibe/README.md`.
- **Zarinpal:** `inquiry()` asks the gateway for the state of a payment, and `refund()` reverses a successful one, in
  every mode. New settings: `apiInquiryUrl`, `apiReverseUrl`, `sandboxApiInquiryUrl` and
  `sandboxApiReverseUrl`.
- **TorobPay:** `checkEligibility()`, `settle()` and `update()`, as v1.3.31 of the gateway's documentation describes
  them. The purchase and `update()` send the documented keys of the `optionalField` detail (`discountAmount`,
  `externalSourceAmount`, `address`, `postalCode`, `customer_full_name`, `city`, `province` and
  `registration_phone_number`), with the two amounts in rial.
- A test that keeps the public methods of every driver to the driver contract and the feature contracts it implements.
- The readme is available in Turkish, Arabic and Hindi, and the Persian and Chinese readme files cover the whole
  English one again.
- `Shetabit\Multipay\Request` holds the request the gateway sent the payer back with. `Payment::request()` and
  `Driver::request()` give it to the drivers, which read it with `getRequest()`. `Request::fromPsr()` takes a PSR-7
  request, like the one a RoadRunner worker receives, and `Request::fromGlobals()` reads the super globals, which a
  driver falls back to when it was given no request. The readme tells how to use the package in a long-running
  process (RoadRunner, Swoole, FrankenPHP in worker mode, Laravel Octane).
- A test that fails when a class of the package keeps static state, or when its code reads the super globals outside
  `Request::fromGlobals()` or changes the state of the whole process, like `set_time_limit()` does.

### Changed
- **Breaking:** PHP 8.4 is now the minimum required version (was PHP 8.0).
- **Breaking:** two pairs of features of 3.8.0 did the same thing under two names, so each pair became one feature.
  `Feature::DELIVER` (`Deliverable`, `deliver()`) is now `Feature::SETTLE` (`Settleable`, `settle()`): Digipay's
  delivery settles its payment the way SnappPay and TorobPay settle theirs. `Feature::REVERSE` (`Reversible`,
  `reverse()`) is now `Feature::REFUND` (`Refundable`, `refund()`): `refund()` without an amount gives the whole
  payment back. Asanpardakht, SnappPay, TorobPay and Zarinpal can only give the whole amount back, so their `refund()`
  throws an `InvalidRefundException` for any other amount before it sends a request. Digipay's `refund()` reverses the
  purchase when no amount is given, and sends a refund request otherwise: a refund request of the whole payment needs
  its amount now.
- The package was modernized for PHP 8.4. Every parameter, return value and property of `src/` declares a type now
  (365 parameters, 466 return values and 103 properties, none left untyped), promoted constructor properties and
  `readonly` are used where a value never changes, methods that only ever throw are typed `never`,
  `new Foo()->bar()` replaces `(new Foo())->bar()` and `array_find()` replaces a hand written search loop.
  Nullable types are spelled `T|null` instead of `?T`, so that they read like every other union in the package, and
  class names are imported with `use` instead of being written out in full inside the code.
- **Breaking:** `PaymentStatus::REVERSED` of 3.8.0 is merged into `PaymentStatus::REFUNDED`, as `Feature::REVERSE` is
  into `Feature::REFUND`: an inquiry reports `REFUNDED` whenever the money of the payment, or a part of it, went back
  to the payer, before its settlement or after it. Bajet, SnappPay and Zarinpal report their reversed payments as
  `REFUNDED` now.
- **Breaking:** the package keeps no state between two payments, so that a long-running process can handle many
  requests with it. The event listeners belong to the payment they are added to: `addPurchaseListener()`,
  `addPayListener()`, `addVerifyListener()` and their `remove...()` methods are no longer static, and return the
  payment. They were shared by every payment of the process, so a listener added while one request was handled was
  called for the payments of every later one.
- **Breaking:** the view and the renderer of the redirection form belong to the payment and to the form too:
  `Payment::setRedirectionFormViewPath()`, `getRedirectionFormViewPath()` and `setRedirectionFormViewRenderer()`, and
  `RedirectionForm::setViewPath()`, `getViewPath()` and `setViewRenderer()` are no longer static, and the setters
  return their object. `pay()` gives the form the view and the renderer of its payment; a driver with a view of its
  own, like Local, keeps it.
- **Breaking:** `Request` holds the data of one request: `input()`, `post()` and `get()` are no longer static, and
  `postData()` gives the whole body. A driver reads its request with `$this->getRequest()`.
  `DriverInterface` declares `request(Request $request): static`, which `Driver` implements: a driver of your own with
  a method named `request()` or `getRequest()` has to rename it, as Pasargad's `request()` became `sendRequest()`.
- **Breaking:** `Zarinpal::$strategies` is the `Zarinpal::STRATEGIES` constant. A subclass offers another mode by
  overriding it.
- **Breaking:** `DriverInterface::purchase()` and `Driver::purchase()` declare `string|int|null`, and
  `DriverInterface::amount()` / `detail()` declare `static`. A custom driver has to declare compatible types, and the
  driver example of the readme files shows them.
- **Breaking:** `Shetabit\Multipay\Abstracts\Driver` now declares `protected Invoice $invoice` and
  `protected object $settings` with types. A custom driver must **remove** its own `protected $invoice;` and
  `protected $settings;` declarations, otherwise PHP refuses to load it ("Type of ...::$invoice must be
  Shetabit\Multipay\Invoice"). The bundled drivers no longer redeclare them either.
- **Breaking:** `Shetabit\Multipay\Contracts\DriverInterface` declares `getInvoice(): Invoice`, which the payment
  manager and the payment events have always relied on. Drivers that extend the abstract `Driver` already have it.
- **Breaking:** `Shetabit\Multipay\Contracts\ReceiptInterface::getDetail()` now declares `string $name` and a `mixed`
  return type.
- **Breaking:** `Payment::validateInvoice()` and its calls were removed: with a typed `Invoice` property, an invoice
  always exists, so `InvoiceNotFoundException` could no longer be thrown from there. The exception class stays.
- The static analysis was raised from PHPStan level 1 to level 5, and passes without a baseline.
- `rector.php` no longer crashes: `strictBooleans` was removed from Rector 2's `withPreparedSets()`. Adding
  `declare(strict_types=1)` and rewriting `!empty($string)` are skipped on purpose, see the comments in the config.
- **Breaking:** the dependencies were narrowed down to their latest major versions: `nesbot/carbon: ^3.13`,
  `chillerlan/php-cache: ^5.1` and `ramsey/uuid: ^4.9`.
- `guzzlehttp/guzzle` is required as `^7.8.2|^8.0`. Guzzle 8 alone would make the package uninstallable next to
  `laravel/framework`, which requires `^7.8.2`, and with it `shetabit/payment`. The package only uses `Client`,
  `RequestOptions` and `GuzzleException`, which behave the same in both majors, and the test suite runs against both.
- The development dependencies were updated: PHPUnit 13, PHP_CodeSniffer 4, PHPStan 2.2 and Rector 2.6.
- `phpunit.xml` was migrated to the current PHPUnit schema and made strict about risky tests, warnings, notices and
  deprecations.
- **Breaking:** the gateway specific public methods of the drivers became optional features, so that an application
  can switch to another driver:
  - SnappPay: `eligible()` is `checkEligibility()`, `status()` is `inquiry()` and `revert()` is `refund()`.
    `settle()`, `refund()`, `cancel()` and `update()` return a receipt.
  - TorobPay: `revert(string $paymentToken)` is `refund()`, `status(string $paymentToken)` is `inquiry()` and
    `cancel(string $paymentToken)` is `cancel()`. They read the payment token from the transaction id of the invoice,
    return a receipt or an `Inquiry`, and throw `InvalidPaymentException` instead of returning `false` or `'UNKNOWN'`.
    The `Inquiry` maps the statuses of the documentation: `PENDING` to `PaymentStatus::PENDING`, `VERIFY` to
    `VERIFIED`, `SETTLE` to `SETTLED` and `REVERT` to `FAILED`, because TorobPay reports a failed, a reverted and a
    canceled order alike. Any other status is `UNKNOWN`.
  - Digipay: `refundTransaction()` is `refund(int|float|null $amount = null)`. `refund()` and `settle()`
    read the tracking code from the reference id of the invoice instead of the `trackingCode` and `saleTrackingCode`
    details, and return a receipt.
  - Asanpardakht: `refund()` and `cancel()` read the `payGateTranID` from the reference id of the invoice, and
    return a receipt.
  - Bajet: `inquiry()` returns an `Inquiry`, with the answer of the gateway in its details.
  - Xendit: `fetchInvoice()` is `inquiry()`.

  The features throw `InvalidPaymentException` when the gateway refuses them or can not be reached, also where they
  threw `PurchaseFailedException` before. `refund()` throws `InvalidRefundException`, which extends it.
- **Bajet:** the mobile number is optional when an order is created.
- **Bajet:** every operation authenticates on its own and keeps no token in the driver, so a driver shared by an event
  loop holds no state between requests. A `401` gets a new token and the request is sent once more; a `403` is not
  retried.
- **Bajet:** requests wait up to 80 seconds for the gateway instead of 30. An answer counts as successful with any `2xx`
  status and `success: true`, unless its body has a `status` of 400 or more; before, it needed a `200` and a `status` of
  `200`.
- **Breaking:** the helper methods that were public by accident are `protected` or `private`: `token()`,
  `verifyTransaction()`, `settlement()`, `transactionResult()`, `cardHash()` and `getTime()` of Asanpardakht,
  `getPaymentUrl()`, `setPaymentUrl()` and `ApiCall()` (now `apiCall()`) of Azki, `token()` and `verifyTransaction()`
  of Daracard and Etebarino, `getToken()` of Fanavacard, `getRefundConfig()` of Digipay, and `createReceipt()` of
  IranDargah, Parspal, Paypal, Shepa, Toman and the Zarinpal strategies. Extend the driver to reach one of them.
- **Breaking:** the drivers no longer change the uuid of the invoice. Asanpardakht, Daracard, Etebarino,
  Fanavacard and Refah replaced it with its crc32 hash, and SnappPay with a random token, so `getUuid()` returned
  something else after the purchase than the uuid you gave. The gateways that only take numbers as order ids
  (asanpardakht, behpardakht, etebarino, fanavacard, gooyapay, nextpay, parsian, pasargad, pna, refah, sadad,
  snapppay and yekpay) get `numericUuid()` now: a uuid that is a whole number of at most 18 digits as it is, and any
  other uuid as a 15 digit number derived from its SHA-256 hash. Etebarino's verification turns its `uuid` detail
  into the same number, so give it the uuid of the invoice. Pasargad's invoice number no longer ends with a random
  number.
- **Breaking:** every driver fails a purchase with `PurchaseFailedException` and a verification with
  `InvalidPaymentException`, so the documented handlers catch them. The verification threw `PurchaseFailedException`
  in Asanpardakht, Azki, Daracard, Etebarino, Jibit, Paypal, SEP (for example a payment the payer canceled) and
  SnappPay. The purchase threw `InvalidPaymentException` in Toman, Rayanpay and Pasargad, whose `pay()` sends the
  purchase request. Where the gateway gives an error code, these exceptions carry it as their code.
- **Breaking:** `PreviouslyVerifiedException` and `TimeoutException`, which only `verify()` throws, extend
  `InvalidPaymentException`. They extended `Exception` and `PurchaseFailedException`. Catch them before
  `InvalidPaymentException` to tell them apart.
- **Breaking:** SnappPay, Digipay and TorobPay log in to their gateway on the first request that needs the token, no
  longer while they are being constructed. A failed login threw `PurchaseFailedException` in every stage, and an
  unreachable gateway a raw Guzzle exception; it throws the exception of the stage now. Their protected `oauth()` and
  `getJwtToken()` take the class of that exception.

### Removed
- **Breaking:** `Request::overwrite()`, which replaced how every payment of the process read its request. Give
  each payment its request with `Payment::request()` instead.
- **Breaking:** `Driver::requireTransactionId()` of 3.8.0. Each driver checks the transaction id of the invoice where it
  uses it, and throws the exception of that operation when the id is missing.
- **Breaking:** the `Payment::$callbackUrl` property, which nothing ever wrote to. The `callbackUrl()` method keeps the
  url in the settings of the driver, so the "use custom callbackUrl if exists" branch it fed in
  `getFreshDriverInstance()` could never run and went with it.
- The Travis CI configuration (`.travis.yml`), replaced by GitHub Actions.
- The StyleCI configuration (`.styleci.yml`), replaced by the PHP_CodeSniffer workflow.
- The unused and broken `Shetabit\Multipay\Tests\Traits\DriverCommon` test trait.
- The StyleCI, Scrutinizer and Code Climate badges from the readme files, replaced by the workflow badges and a code
  coverage badge.

### Fixed
- **Rayanpay:** the RefId of the bank went from `purchase()` to `pay()` through `$_SESSION`, which a long-running
  process shares between requests, so a payer could be sent to the bank with the RefId of another payment. It stays on
  the driver now. `verify()` read the callback from `$_POST`, and reads the request of the payment now. **Breaking:**
  call `pay()` on the payment that made the purchase.
- **Atipay:** `verify()` read the callback from `$_POST`, which `Request::overwrite()` never reached. Its requests to
  the gateway called `set_time_limit(30)`, which put a limit of 30 seconds on the rest of a long-running process;
  cURL times them out after 30 seconds already.
- **Behpardakht:** the driver did not verify the TLS certificate of the gateway when the request it handled came over
  HTTP/2, which it read from `$_SERVER`. It always verifies the certificate now.
- **Local:** `pay()` set the view of every later redirection form of the process to the one of the local gateway.
- `RedirectionForm::render()` closes its output buffer when the view throws. A long-running process kept the buffer
  open, with the output of its later requests in it.
- `Payment::via()` with another driver drops the driver of the previous selection: a `verify()` after `purchase()` and
  `via()` on the same payment ran on the driver of the purchase. Selecting the same driver again keeps it, with the
  payment it works on.
- **Poolam:** a failed purchase threw the bare status of the gateway as its message. It carries the `errorDescription`
  of the gateway now, with the status as its code.
- Order ids of the gateways that only take numbers no longer collide: the 32 bits of crc32 gave two invoices
  the same order id after a few ten thousand payments, and the gateway refused the second purchase.
- **Asanpardakht:** `reverse()` sent the uuid of the invoice as the `payGateTranId`, and `cancel()` only worked right
  after `verify()` on the same driver object. Both send the reference id of the payment now, which `verify()` keeps on
  the invoice.
- **TorobPay:** the payment token of the status request is encoded into the query string.
- **TorobPay:** the requests follow v1.3.31 of the gateway's documentation, except the login, which sends the form of
  TorobPay's WooCommerce plugin: urlencoded, with the `scope` `online-merchant`, instead of a multipart form without
  one. The documentation shows JSON. The cart goes out with the documented keys `taxAmount`, `shippingAmount`,
  `isTaxIncluded` and `isShipmentIncluded`, only when they are given, and its items with `commissionType`. The old
  keys of the details are still read: `tax_amount`, `shipping_amount`, `is_tax_included` and `is_shipment_included`,
  and `title`, `quantity`, `price` and `comission_type` of the items.
- **TorobPay:** **Breaking:** `totalAmount`, `taxAmount`, `shippingAmount` and the `amount` of the cart items go out
  in rial, like the amount of the invoice. They went out unconverted, so for a toman shop they are 10 times bigger
  now. If you passed them in rial to work around it, pass them in the currency of the invoice.
- **TorobPay:** a failed request carries the message of the gateway, from the `error` envelope of the documentation
  or the `errorData` envelope the gateway answers with; the purchase looked for a `result.message`. The purchase and
  the verification throw `PurchaseFailedException` and `InvalidPaymentException` when the gateway can not be
  reached, instead of an exception of Guzzle, and a login answer without an access token no longer ends in a
  `TypeError`.
- **TorobPay:** `verify()` fails without asking the gateway when the callback reports a `state` other than `OK`. It
  no longer sends the `transactionId` of the callback as the payment token when the invoice has no transaction id:
  that is the id the shop gave the purchase (the uuid of the invoice), which the gateway does not take.
- **Xendit:** a failed request for the invoice throws `InvalidPaymentException`; the exception of Guzzle escaped before.
- **Xendit:** `verify()` refused an invoice that Xendit had settled already, with "Invoice not paid. Status: SETTLED".
  An invoice is `PAID` until its money reaches the balance of the merchant and `SETTLED` after: both verify now.
- **Digipay:** `getRefundConfig()` read the HTTP response as an array, and always failed.
- **Digipay:** `reverse()`, `refund()`, `deliver()` and `getRefundConfig()` fail when the `result.status` of the
  answer is not 0, which is how Digipay refuses a request. They read a `result.code` that Digipay does not send, so a
  refusal that came with HTTP 200 passed for a success.
- **Digipay:** the verification follows the current API of Digipay: it sends the tracking code and the providerId of
  the purchase in a JSON body to `/digipay/api/purchases/verify`, instead of the tracking code in the url. The
  providerId is the `providerId` detail of the invoice, or the one of the callback. An answer whose `result.status` is
  not 0, such as 9011 when Digipay does not know the result of the verification, throws `InvalidPaymentException`
  instead of returning a receipt.
- **Digipay:** `verify()` refuses a payment of another amount than the invoice, in rial, as Digipay asks. A callback
  with another `amount` is refused before the verification request, so the payment stays unverified and Digipay
  reverses it after 3 minutes. An answer of the verification with another or no `amount` is refused as well, although
  Digipay verified that payment, which then has to be refunded. Give the invoice its amount for the verification.
- **Digipay:** the `providerId` detail sets the providerId of the purchase, and the uuid of the invoice stays the
  default. `reverse()` sends the detail before the transaction id, which is the ticket of the purchase and not its
  providerId. A purchase without the mobile number of the payer, which Digipay requires, throws
  `PurchaseFailedException` before anything is sent.
- **Digipay:** the purchase and the verification throw `PurchaseFailedException` and `InvalidPaymentException` when
  the gateway can not be reached; the exception of Guzzle escaped before.
- **Digipay:** `deliver()` sends the `deliveryDate` in epoch milliseconds, as Digipay takes it, instead of the
  `Y-m-d` date of the detail. The detail takes a `DateTimeInterface` as well; a `Y-m-d` date takes the time of the
  request.
- **SEP:** terminals on SEP's neo-pg gateway get their payment page in the `X-IPG-Url` header of the token response,
  and expect the token there. The driver now sends the payer to that page, and keeps using `apiPaymentUrl` when the
  header is missing, so existing configurations keep working. The messages of the verification result codes `2`,
  `5`, `-104`, `-105` and `-106` and of the token error code `21` now follow SEP's documentation (v3.6).
- **Saman:** the verification compared the token of the purchase with the `ResNum` that the gateway sends back to the
  callback, so with the transaction id that `purchase()` returned, it verified the payment, asked the gateway to reverse
  it and failed. `purchase()` returns the `ResNum` it sends, the uuid of the invoice, as the transaction id now, and
  keeps the token in the `token` detail of the invoice for `pay()`. A callback with another `ResNum` is refused before
  the gateway is asked, and the gateway is no longer asked to reverse the payment it names. **Breaking:** a `pay()` in
  a later request needs the token as `detail('token', $token)` instead of `transactionId($token)`, and an application
  that looks the payment up by the token on the callback gets the `ResNum` from `purchase()` now, which the callback
  sends back as `ResNum`.
- **Saman:** a payment of another amount than the invoice is reversed with `reverseTransaction1`, which takes the
  password and the amount. The driver called `ReverseTransaction`, which reached `reverseTransaction`: that one takes a
  username and a password, so the password went as the username and the amount as the password.
- **Asanpardakht:** the verification looks the transaction up with the local invoice id that the gateway sends back to
  the callback as `invoice`, instead of the RefID returned by the purchase, which the gateway refused with
  "400 bad request". A callback whose transaction has another RefID than the payment is refused.
- **Fanavacard:** a callback whose `transactionAmount` is missing or differs from the amount of the invoice throws
  `InvalidPaymentException` instead of returning a receipt without asking the gateway.
- **Fanavacard:** the reverse request sends `Token` and `RefNum` beside `WSContext`, as the verification request does,
  instead of nesting them under a numeric key the gateway does not read.
- **Irankish:** the verification checks the answer of the gateway and throws `InvalidPaymentException` unless it
  confirms the payment, instead of trusting the response code of the callback alone.
- **Zibal:** verification HTTP errors and unsuccessful gateway results throw `InvalidPaymentException` instead of
  `PurchaseFailedException`, so the documented verification error handler catches them.
- SnappPay payment pages without a query string no longer trigger a PHP deprecation when building the redirect form.
- Zarinpal purchase failures consistently throw `PurchaseFailedException` in normal and sandbox modes, preserving
  available gateway error codes and handling empty, non-JSON or missing-status responses without PHP warnings.
- `Payment::resetCallbackUrl()` puts the callbackUrl of the configuration back, the way its name and its docblock
  always promised. It used to set the callbackUrl to `null` instead, which left the driver without one, so the only way
  back to the configured callbackUrl was to select the driver again with `via()`. A driver that has no callbackUrl in
  the configuration no longer receives the key at all after a reset, exactly like before it was overwritten.
- `chillerlan/php-settings-container` below 3.2 is declared as a conflict: 3.1.x declares implicitly nullable
  parameters, which PHP 8.4 deprecated, and it was what the lowest supported dependencies resolved to (3.2.0 fixed it
  upstream). Composer now refuses to install those versions. Any deprecation - ours or a dependency's - fails the build.
- **cURL drivers:** `curl_close()` is deprecated as of PHP 8.5 and was removed from Atipay, Bitpay, Irankish, Jibit,
  Rayanpay and Sepehr, where it had no effect anyway.
- **Bitpay:** a non numeric response body was passed as the exception code of `PurchaseFailedException`, which throws a
  `TypeError` instead of the intended exception.
- **Rayanpay:** the purchase read an attribute off the gateway's HTML without checking that the element is there.
- **Irankish:** `json_decode()` received the `JSON_OBJECT_AS_ARRAY` flag as its `$associative` argument, and
  `str_pad()` received the amount as a number.
- **Zibal:** the messages of failed purchases and verifications had a fallback that could never be reached.
- **Azki, SnappPay:** dropped two checks that could never be true (a response's status code and an invoice's amount are
  never `null`).
- **Jibit, Parspal:** the cache directory of the driver (`tokenStoragePath` / `cachePath`) was ignored, because the
  option was still passed under its name of `chillerlan/php-cache` v4. Access tokens and payment links were written
  relative to the current working directory instead - inside the document root of the application in a typical setup.
  The directory is now created if it does not exist yet.
- **Jibit:** the purchase sent the `mobile` detail only as the `userIdentifier`. It sends it as `payerMobileNumber`
  too now, which the bank fills in on its payment page and Jibit refuses when it is invalid. The `payerMobileNumber`,
  `checkPayerMobileNumber`, `payerCardNumber`, `payerCardNumbers`, `payerNationalCode`, `wage` (in the currency of
  the invoice), `userIdentifier`, `description`, `additionalData` and `switching` details of the invoice go to Jibit
  as well, see the readme; without a `description` detail, the description of the configuration does.
  `JibitClient::paymentRequest()` takes the fields that have no parameter of their own in its new last parameter,
  `$payload`. The message of a failed purchase puts each error code of the gateway on a line of its own.
- **Jibit:** the `payerCard` detail of the receipt is the masked number of the card that paid
  (`pspMaskedCardNumber`), out of the purchase the order lookup lists. It was always empty, because the driver read
  the lookup's list of purchases as one purchase, and its `payerCardNumber` is the card a purchase is forced to.
- **Payping:** the purchase never found the payment code of the gateway, because the driver lower cased the whole
  response body - keys included - before reading `paymentCode` out of it. The response is now read case insensitively,
  and a purchase without a payment code fails instead of returning no transaction id.
- **Payping:** a refused purchase throws `PurchaseFailedException` with the messages (`metaData.errors`) or the
  `detail` of the gateway, and its error code (`metaData.code`) or else the HTTP status, as a refused verification
  does. It ended in a `TypeError` before, as it took the last value of the answer, `metaData`, for the message. A
  gateway that can not be reached throws `PurchaseFailedException` instead of the exception of Guzzle.
- **Payping:** the verification follows the v3 api of the gateway. It reads the `paymentRefId` out of the `data` that
  the gateway posts to the callback, and falls back to the `refid` of older callbacks. It sends the `paymentCode` (the
  transaction id of the invoice, which it requires now) and the amount in Toman along with it, so the reference id of
  another payment can no longer verify the invoice. A failed verification carries the messages and the error code
  (`metaData.code`) of the gateway instead of ending in a `TypeError`, and a gateway that can not be reached throws
  `InvalidPaymentException` instead of the exception of Guzzle.
- **Payping:** a payment that the gateway verified before (`409` with the code `110`) throws
  `PreviouslyVerifiedException`. It extends `InvalidPaymentException`, so catch it before `InvalidPaymentException`
  to tell a repeated callback apart from a failed payment.
- **Payping:** a verification that the gateway is still processing (`202` or `502`) throws `TimeoutException`, which
  extends `InvalidPaymentException`. Payping asks to call the verification again then, and not to start a new
  payment.
- **Sepordeh:** the verification passed `http_errors` inside the `headers` option, which Guzzle 8 rejects outright.
- **Xendit:** the driver declared its own `getInvoice()`, which overrode `Driver::getInvoice()` - the method the
  payment manager and the payment events use to read the invoice of a driver. Reading the invoice of the driver called
  the gateway and returned an array instead of the invoice. **Breaking:** the method that fetches an invoice from the
  gateway is now called `fetchInvoice()`.
- **Pasargad:** the exception messages of a failed payment and of a failed verification read an undefined variable, so
  the message of the gateway was always replaced by the generic one.
- **Pasargad:** the verification refuses a callback whose `invoiceId` is not the invoice number of the purchase, the
  transaction id of the invoice, before it asks the gateway. It looked up and confirmed whatever invoice the callback
  named and only compared its amount, so the callback of another invoice of the same amount passed for this one. Give
  the invoice its transaction id for the verification.
- **Etebarino:** a purchase without `items` in the invoice details triggered a PHP warning.
- **Daracard, Digify:** both drivers used Laravel helpers (`now()`, `request()`, the `Http` facade) that are no
  dependencies of this package, so they could not work outside of Laravel. Digify additionally declared a `Digikala`
  class in a namespace that did not match its file, which made it impossible to autoload.
- **IranDargah, Parspal:** the sandbox purchase url of the shipped configuration started with a space, which made the
  sandbox mode fail with an invalid url.
- **Local:** the card number of the receipt was only read from the `cartNo` detail, `cardNo` is now accepted as well.
- A coding style error in the Digify driver, and a redundant loop in `Driver::detail()`.

## Date - 2019-01-09

### Fixed
- Nothing

### Added
- Nothing

### Deprecated
- Nothing

### Fixed
- Nothing

### Removed
- Nothing

### Security
- Nothing
