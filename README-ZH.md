<p align="center"><img src="resources/images/payment.png?raw=true"></p>

<a name="php-payment-gateway"></a>
# PHP 支付网关

[![Software License][ico-license]](LICENSE.md)
[![Latest Version on Packagist][ico-version]][link-packagist]
[![Total Downloads on Packagist][ico-download]][link-packagist]
[![Tests][ico-tests]][link-tests]
[![Code Style][ico-code-style]][link-code-style]
[![Static Analysis][ico-static-analysis]][link-static-analysis]
[![Code Coverage][ico-coverage]][link-coverage]

这是一个用于对接支付网关的 PHP 扩展包，支持 `PHP 8.4+`。

如果你喜欢这个扩展包，欢迎[捐赠支持我](https://yekpay.me/mahdikhanzadi) :sunglasses: :bowtie:

如需在 **Laravel** 中集成，可以使用 [shetabit/payment](https://github.com/shetabit/payment) 扩展包。

> 本扩展包支持多种驱动（driver）。如果在下方的[现有驱动列表](#list-of-available-drivers)中找不到你需要的驱动，可以自己创建自定义驱动。

- [داکیومنت فارسی][link-fa]
- [English documents][link-en]
- [中文文档][link-zh]
- [Türkçe belgeler][link-tr]
- [الوثائق العربية][link-ar]
- [हिन्दी दस्तावेज़][link-hi]

<a name="list-of-contents"></a>
# 目录

- [PHP 支付网关](#php-payment-gateway)
- [目录](#list-of-contents)
- [可用驱动列表](#list-of-available-drivers)
  - [安装](#install)
  - [配置](#configure)
  - [如何使用](#how-to-use)
    - [使用账单](#working-with-invoices)
    - [下单](#purchase-invoice)
    - [支付账单](#pay-invoice)
    - [验证支付](#verify-payment)
    - [常驻进程应用](#long-running-applications)
    - [可选功能](#optional-features)
    - [实用方法](#useful-methods)
    - [创建自定义驱动：](#create-custom-drivers)
    - [事件](#events)
  - [本地驱动（用于开发）](#local-driver)
  - [测试](#testing)
  - [更新日志](#change-log)
  - [贡献](#contributing)
  - [安全](#security)
  - [致谢](#credits)
  - [许可证](#license)

<a name="list-of-available-drivers"></a>
# 可用驱动列表

- [aqayepardakht](https://aqayepardakht.ir/) :heavy_check_mark:
- [asanpardakht](https://asanpardakht.ir/) :heavy_check_mark:
- [atipay](https://www.atipay.net/) :heavy_check_mark:
- [azkiVam（分期付款）](https://www.azkivam.com/) :heavy_check_mark:
- [bajet（Bajet / JETPAY 信用支付）](src/Drivers/Bajet/README.md) :heavy_check_mark:
- [behpardakht (mellat)](http://www.behpardakht.com/) :heavy_check_mark:
- [bitpay](https://bitpay.ir/) :heavy_check_mark:
- [cryptomus](https://cryptomus.com/) :heavy_check_mark:
- [daracard](https://daracard.co/) :heavy_check_mark:
- [digify](https://digify.ir/) :heavy_check_mark:
- [digipay](https://www.mydigipay.com/) :heavy_check_mark:
- [etebarino（分期付款）](https://etebarino.com/) :heavy_check_mark:
- [fanavacard](https://www.fanava.com/) :heavy_check_mark:
- [gooyapay](https://gooyapay.ir/) :heavy_check_mark:
- [irandargah](https://irandargah.com/) :heavy_check_mark:
- [irankish](http://irankish.com/) :heavy_check_mark:
- [jibit](https://jibit.ir/) :heavy_check_mark:
- [local](#local-driver) :heavy_check_mark:
- [minipay](https://minipay.me/) :heavy_check_mark:
- [nano (XNO)](src/Drivers/Nano/README.md) :heavy_check_mark:
- [nextpay](https://nextpay.ir/) :heavy_check_mark:
- [novinopay](https://novinopay.com/) :heavy_check_mark:
- [omidpay](https://omidpayment.ir/) :heavy_check_mark:
- [panapal](https://panapal.ir/) :heavy_check_mark:
- [parsian](https://www.pec.ir/) :heavy_check_mark:
- [parspal](https://parspal.com/) :heavy_check_mark:
- [pasargad](https://bpi.ir/) :heavy_check_mark:
- [payfa](https://payfa.com/) :heavy_check_mark:
- [paypal](http://www.paypal.com/) :heavy_check_mark:
- [payping](https://www.payping.ir/) :heavy_check_mark:
- [paystar](http://paystar.ir/) :heavy_check_mark:
- [pna](https://www.pna.co.ir/) :heavy_check_mark:
- [poolam](https://poolam.ir/) :heavy_check_mark:
- [rayanpay](https://rayanpay.com/) :heavy_check_mark:
- [refah](https://kh-poshtibani.ir/) :heavy_check_mark:
- [sadad (melli)](https://sadadpsp.ir/) :heavy_check_mark:
- [saman](https://www.sep.ir) :heavy_check_mark:
- [sep (saman electronic payment) Keshavarzi & Saderat](https://www.sep.ir) :heavy_check_mark:
- [sepehr (saderat)](https://www.sepehrpay.com/) :heavy_check_mark:
- [sepordeh](https://sepordeh.com/) :heavy_check_mark:
- [shepa](https://shepa.com/) :heavy_check_mark:
- [sizpay](https://www.sizpay.ir/) :heavy_check_mark:
- [skrill](https://www.skrill.com/) :heavy_check_mark:
- [snapppay](https://snapppay.ir/) :heavy_check_mark:
- [stripe](https://stripe.com/) :heavy_check_mark:
- [toman](https://tomanpay.net/) :heavy_check_mark:
- [torobpay（分期付款）](https://torobpay.com/) :heavy_check_mark:
- [vandar](https://vandar.io/) :heavy_check_mark:
- [vibe (credit payment)](src/Drivers/Vibe/README.md) :heavy_check_mark:
- [xendit](https://xendit.co/) :heavy_check_mark:
- [yekpay](https://yekpay.com/) :heavy_check_mark:
- [zarinpal](https://www.zarinpal.com/) :heavy_check_mark:
- [zibal](https://www.zibal.ir/) :heavy_check_mark:

- 更多驱动正在开发中。

**欢迎提交 `pull requests`，帮我接入以下网关**

- authorize
- 2checkout
- braintree
- payU
- amazon payments
- wepay
- payoneer
- paysimple

> 如果列表中没有你需要的网关，可以自己创建自定义驱动，详见下文的 `Create custom drivers`（创建自定义驱动）一节。

<a name="install"></a>
## 安装

通过 Composer 安装：

```bash
composer require shetabit/multipay
```

<a name="configure"></a>
## 配置

a. 将 `config/payment.php` 复制到项目中的任意位置（也可以在 `vendor/shetabit/multipay/config/payment.php` 路径下找到该文件）。

b. 在配置文件中，可以设置所有支付默认使用的驱动（`default driver`），也可以在运行时切换驱动。

先选好应用中要使用的网关，并将其设为默认驱动，这样就不必在每个地方都指定它。当然，一个项目中也可以同时使用多个网关。

```php
// Eg. if you want to use zarinpal.
'default' => 'zarinpal',
```

然后在 drivers 数组中填写该网关的凭据（credentials）。

```php
'drivers' => [
    'zarinpal' => [
        // Fill in the credentials here.
        'apiPurchaseUrl' => 'https://www.zarinpal.com/pg/rest/WebGate/PaymentRequest.json',
        'apiPaymentUrl' => 'https://www.zarinpal.com/pg/StartPay/',
        'apiVerificationUrl' => 'https://www.zarinpal.com/pg/rest/WebGate/PaymentVerification.json',
        'merchantId' => '',
        'callbackUrl' => 'http://yoursite.com/path/to',
        'description' => 'payment in '.config('app.name'),
    ],
    ...
]
```

c. 实例化 `Payment` 类，并像下面这样**把配置传给它**：

```php
    use Shetabit\Multipay\Payment;

    // load the config file from your project
    $paymentConfig = require('path/to/payment.php');

    $payment = new Payment($paymentConfig);
```

<a name="how-to-use"></a>
## 如何使用

`Invoice` 保存着支付的详细信息，所以我们先从 `Invoice` 类讲起。

<a name="working-with-invoices"></a>
#### 使用账单

在进行任何操作之前，都需要先用 `Invoice` 类创建一个账单（invoice）。

在代码中这样使用：

```php
// At the top of the file.
use Shetabit\Multipay\Invoice;
...

// Create new invoice.
$invoice = new Invoice;

// Set invoice amount.
$invoice->amount(1000);

// Add invoice details: There are 4 syntax available for this.
// 1
$invoice->detail(['detailName' => 'your detail goes here']);
// 2 
$invoice->detail('detailName','your detail goes here');
// 3
$invoice->detail(['name1' => 'detail1','name2' => 'detail2']);
// 4
$invoice->detail('detailName1','your detail1 goes here')
        ->detail('detailName2','your detail2 goes here');
```

可用方法：

- `uuid`：设置账单的唯一 ID
- `getUuid`：获取账单当前的唯一 ID
- `detail`：为账单附加自定义详情
- `getDetails`：获取所有自定义详情
- `amount`：设置账单金额
- `getAmount`：获取账单金额
- `transactionId`：设置账单支付的交易 ID（transaction id）
- `getTransactionId`：获取支付的交易 ID
- `referenceId`：设置网关为已验证的支付分配的参考 ID（reference id），需在交易 ID 之后设置
- `getReferenceId`：获取参考 ID
- `via`：设置用于支付该账单的驱动
- `getDriver`：获取驱动

有些网关只接受数字形式的支付订单号（order id）：asanpardakht、behpardakht、etebarino、fanavacard、gooyapay、nextpay、parsian、pasargad、pna、refah、sadad、snapppay 和 yekpay。如果账单的 uuid 是不超过 18 位的整数，这些网关会原样收到它；其他 uuid 则会被转换成由它派生出的 15 位数字，每次转换的结果都相同。驱动永远不会修改 uuid 本身。如果想在网关的记录中看到你自己的 ID，请为账单设置一个数字形式的 uuid，并且每笔支付都使用新的 uuid：其中很多网关会拒绝以前出现过的订单号，即使那笔支付失败了也一样。

```php
$invoice->uuid(1234); // For example the id of the payment in your database.
```

<a name="purchase-invoice"></a>
#### 下单

要支付账单，首先需要拿到这笔支付的交易 ID。我们通过对账单下单（purchase）来获取交易 ID：

```php
// At the top of the file.
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Payment;
...

// load the config file from your project
$paymentConfig = require('path/to/payment.php');

$payment = new Payment($paymentConfig);


// Create new invoice.
$invoice = (new Invoice)->amount(1000);

// Purchase the given invoice.
$payment->purchase($invoice,function($driver, $transactionId) {
	// We can store $transactionId in database.
});

// Purchase method accepts a callback function.
$payment->purchase($invoice, function($driver, $transactionId) {
    // We can store $transactionId in database.
});

// You can specify callbackUrl
$payment->callbackUrl('http://yoursite.com/verify')->purchase(
    $invoice,
    function($driver, $transactionId) {
    	// We can store $transactionId in database.
	}
);
```

<a name="pay-invoice"></a>
#### 支付账单

下单之后，就可以把用户重定向到银行的支付页面：

```php
// At the top of the file.
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Payment;
...

// load the config file from your project
$paymentConfig = require('path/to/payment.php');

$payment = new Payment($paymentConfig);


// Create new invoice.
$invoice = (new Invoice)->amount(1000);

// Purchase and pay the given invoice.
// You should use return statement to redirect user to the bank page.
return $payment->purchase($invoice, function($driver, $transactionId) {
    // Store transactionId in database as we need it to verify payment in the future.
})->pay()->render();

// Do all things together in a single line.
return $payment->purchase(
    (new Invoice)->amount(1000), 
    function($driver, $transactionId) {
    	// Store transactionId in database.
        // We need the transactionId to verify payment in the future.
	}
)->pay()->render();

// Retrieve json format of Redirection (in this case you can handle redirection to bank gateway)
return $payment->purchase(
    (new Invoice)->amount(1000), 
    function($driver, $transactionId) {
    	// Store transactionId in database.
        // We need the transactionId to verify payment in the future.
	}
)->pay()->toJson();
```

如果网关拒绝了这笔支付，`purchase()` 会抛出 `PurchaseFailedException`。Pasargad 要到 `pay()` 这一步才会登记支付，因此该异常也会在这一步抛出。

<a name="verify-payment"></a>
#### 验证支付

用户完成支付后，银行会把用户重定向回你的网站，这时你需要**验证支付**，以确保该 `invoice` 已经**支付成功**。

```php
// At the top of the file.
use Shetabit\Multipay\Payment;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
...

// load the config file from your project
$paymentConfig = require('path/to/payment.php');

$payment = new Payment($paymentConfig);


// You need to verify the payment to ensure the invoice has been paid successfully.
// We use transaction id to verify payments
// It is a good practice to add invoice amount as well.
try {
	$receipt = $payment->amount(1000)->transactionId($transaction_id)->verify();

    // You can show payment referenceId to the user.
    echo $receipt->getReferenceId();

    // And also you can access verify receipt detail
    echo $receipt->getDetail('give-a-name')
    // Or if you want all details
    $receiptDetails = $receipt->getDetails()
    ...
} catch (InvalidPaymentException $exception) {
    /**
    	when payment is not verified, it will throw an exception.
    	We can catch the exception to handle invalid payments.
    	getMessage method, returns a suitable message that can be used in user interface.
    **/
    echo $exception->getMessage();
}
```

支付未通过验证时，所有驱动都会抛出 `InvalidPaymentException`。有两种特殊情况的异常继承自它，因此请先捕获它们，以便加以区分：

- `PreviouslyVerifiedException`：网关之前已经验证过这笔支付，例如付款人刷新了回调页面（bajet、nano、novinopay、payping 和 zibal）。
- `TimeoutException`：网关没有响应，因此无法确定它是否已经验证了这笔支付（snapppay）；网关仍在验证这笔支付，并要求您再次验证（payping）；或者 Nano 网络还没有确认这笔支付（nano）。

<a name="long-running-applications"></a>
#### 常驻进程应用

RoadRunner、Swoole、worker 模式下的 FrankenPHP 以及 Laravel Octane 会在同一个 PHP 进程中处理许多请求。本包不会在这些请求之间保留任何自身的状态，因此只需遵守两条规则：

- 为每一笔支付创建一个 `Payment`，绝不要在请求之间共享同一个：它保存着所处理支付的账单、驱动和监听器。
- 在调用 `verify()` 之前，把网关将付款人送回时所带的请求交给这笔支付。否则驱动会读取超全局变量，而只有在 PHP 为每个请求重新启动的环境（例如 PHP-FPM）中，超全局变量才保存当前请求。

```php
use Shetabit\Multipay\Request;

// a PSR-7 request, like the one a RoadRunner worker receives
$payment->request(Request::fromPsr($request));

// or the query string and the body of any other request, like Laravel's
$payment->request(new Request($request->query(), $request->post()));

$receipt = $payment->amount(1000)->transactionId($transactionId)->verify();
```

<a name="optional-features"></a>
#### 可选功能

除了下单、支付和验证之外，有些网关还能做更多事情：查询支付、结算（settle）、退款（refund）等。这些就是驱动的可选功能（optional features）。每个功能都对应 `Shetabit\Multipay\Constants\Feature` 枚举中的一个成员（case）、`Shetabit\Multipay\Contracts` 中一个由驱动实现的小型契约（contract），以及 `Payment` 上的一个同名方法。

| 功能 | `Payment` 方法 | 契约 | 作用 | 支持的驱动 |
|---|---|---|---|---|
| `Feature::INQUIRY` | `inquiry(): Inquiry` | `Inquirable` | 向网关查询支付状态，不会对支付做任何改动。 | bajet, snapppay, torobpay, xendit, zarinpal |
| `Feature::CHECK_ELIGIBILITY` | `checkEligibility(): Eligibility` | `EligibilityCheckable` | 在下单之前询问网关：账单金额能否通过该网关支付。 | snapppay, torobpay |
| `Feature::SETTLE` | `settle(): ReceiptInterface` | `Settleable` | 结算一笔已验证的支付，适用于必须结算才能完成支付的网关，例如在商品交付之后。 | digipay, snapppay, torobpay |
| `Feature::CANCEL` | `cancel(): ReceiptInterface` | `Cancelable` | 取消整笔支付。 | asanpardakht, snapppay, torobpay |
| `Feature::REFUND` | `refund(int\|float\|null $amount = null): ReceiptInterface` | `Refundable` | 将支付中的指定金额退还给付款人；未指定金额时退还全部金额。只能退还全部金额的网关会拒绝其他金额：`supportsPartialRefunds()` 可以告诉你该驱动能否退还部分金额。 | asanpardakht, digipay, snapppay, torobpay, zarinpal |
| `Feature::UPDATE` | `update(): ReceiptInterface` | `Updatable` | 将已结算支付变更后的订单发送给网关，例如付款人退回某件商品之后。 | snapppay, torobpay |

##### 使用前先检查是否支持该功能

并不是每个驱动都支持所有功能，而且你的支付所用的驱动以后也可能更换。所以使用之前，请先确认当前驱动是否支持：

```php
use Shetabit\Multipay\Constants\Feature;
use Shetabit\Multipay\Payment;

$payment = new Payment($paymentConfig);

if ($payment->via('snapppay')->supports(Feature::CHECK_ELIGIBILITY)) {
    $eligibility = $payment->amount(1000)->checkEligibility();

    if ($eligibility->isEligible()) {
        echo $eligibility->getTitle(); // The offer of the gateway, for example "pay in 4 installments".
    }
}

// Or list the features of a driver.
$features = $payment->via('digipay')->features(); // [Feature::SETTLE, Feature::REFUND]

// And whether it can refund a part of a payment.
$partialRefunds = $payment->via('digipay')->supportsPartialRefunds(); // true
```

`supports()`、`features()` 和 `supportsPartialRefunds()` 只检查驱动的类，不会创建驱动实例，因此永远不会向网关发送请求。

如果使用了驱动不支持的功能，会在向网关发送任何内容之前抛出 `Shetabit\Multipay\Exceptions\FeatureNotSupportedException`（它是一个 `BadMethodCallException`）。如果网关拒绝执行该功能，对应的方法会抛出 `InvalidPaymentException`，其中带有网关返回的消息。`refund()` 的所有失败都会抛出 `InvalidRefundException`，它继承自 `InvalidPaymentException`，因此你可以单独捕获退款失败。

##### 使用功能

功能通过账单上的 ID 找到对应的支付：

- **交易 ID（transaction id）**：网关在下单时分配的 ID，你在下单时就会把它保存下来。
- **参考 ID（reference id）**：网关在验证支付时分配的 ID，也就是收据（receipt）上的参考 ID。`verify()` 会把它保存在账单上，所以在验证之后立即使用功能时无需额外操作。如果要稍后再使用功能，请在验证后保存参考 ID，使用时再通过 `referenceId()` 传回。设置新的交易 ID 会清除上一笔支付的参考 ID，所以请在交易 ID 之后再传入参考 ID。
- **账单的金额和详情**：供需要它们的功能使用（参见下文的各驱动说明）。

```php
use Shetabit\Multipay\Constants\Feature;
use Shetabit\Multipay\Exceptions\InvalidRefundException;

// In the callback, right after the verification.
$receipt = $payment->amount(1000)->transactionId($transactionId)->verify();

// Store $receipt->getReferenceId() with the transaction id of the order.

if ($orderCanNotBeShipped && $payment->supports(Feature::REFUND)) {
    $payment->refund();
}

// Later, in another request: give 300 of the 1000 back.
$payment = new Payment($paymentConfig);
$payment->via($order->driver)
    ->amount($order->amount)
    ->transactionId($order->transactionId)
    ->referenceId($order->referenceId);

if ($payment->supportsPartialRefunds()) {
    try {
        $receipt = $payment->refund(300);
    } catch (InvalidRefundException $exception) {
        echo $exception->getMessage();
    }
}
```

`inquiry()` 返回一个 `Inquiry`。它的 `getStatus()` 返回 `Shetabit\Multipay\Constants\PaymentStatus` 枚举的一个成员，所有驱动都一样：`PENDING`、`PAID`、`VERIFIED`、`SETTLED`、`CANCELED`、`REFUNDED`、`FAILED` 或 `UNKNOWN`。它的详情中原样保存着网关的响应。`VERIFIED` 的支付仍在等待 `settle()`。`SETTLED` 的支付已经完成：没有结算步骤的网关会把已验证的支付报告为 `SETTLED`。`REFUNDED` 的支付已在结算之前或之后，将全部或部分金额退还给付款人。

```php
use Shetabit\Multipay\Constants\PaymentStatus;

if ($payment->supports(Feature::INQUIRY)) {
    $inquiry = $payment->transactionId($transactionId)->inquiry();

    if ($inquiry->getStatus() === PaymentStatus::PAID) {
        // The payer paid, but the payment is not verified yet.
    }

    $answer = $inquiry->getDetails();
}
```

`checkEligibility()` 返回一个 `Eligibility`（提供 `isEligible()`、`getTitle()`、`getDescription()`，详情中是网关的响应）。其他功能则像 `verify()` 一样返回一个收据，详情中同样是网关的响应。

##### 各驱动说明

- **asanpardakht**：`verify()` 本身就会完成结算。`refund()` 和 `cancel()` 使用参考 ID，也就是网关的 `payGateTranID`。`refund()` 会冲正整笔支付，因此不接受其他金额。
- **bajet**：`inquiry()` 使用交易 ID，并且不会结算支付。
- **digipay**：下单需要付款人的手机号码，放在 `phone`、`cellphone` 或 `mobile` 详情中。`providerId` 详情用于设置这笔购买的 providerId；没有该详情时，使用账单的 uuid。`verify()` 会把 `providerId` 详情和回调中的追踪码一起发送；没有该详情时，则发送回调中的 providerId。`verify()` 需要账单金额：金额不同的回调不会被验证，因此 Digipay 会在 3 分钟后冲正这笔支付；金额不同的应答同样会抛出异常，但此时 Digipay 已经验证了这笔支付，需要为它退款。这些功能使用参考 ID（即追踪码，tracking code），并且需要 `type` 详情，也就是网关发送到你的回调中的 ticket 类型：`$payment->detail('type', $type)`。不带金额的 `refund()` 会冲正这笔购买，从而退还全部金额，并发送 `providerId` 详情；没有该详情时，则把交易 ID 作为 `providerId` 发送。带金额的 `refund()` 会为该金额发送退款请求，并且需要 `providerId` 详情：这是退款自己的 ID，而不是这笔购买的 providerId。`settle()` 会通知 Digipay 商品已交付：它还需要 `invoiceNumber`、`deliveryDate` 和 `products` 详情，并且只适用于类型为 5 和 13 的 ticket。`deliveryDate` 可以是一个 `DateTimeInterface`，也可以是一个 `Y-m-d` 格式的日期（时间取请求时的时间）；Digipay 收到的是以毫秒计的 epoch 时间。
- **snapppay**：支付验证之后需要进行结算；结算之前，`refund()` 会退还全部金额。`update()` 会像下单时一样发送账单金额及其 `cartList` 详情，另外还会发送可选的 `discountAmount` 和 `externalSourceAmount` 详情。
- **torobpay**：这些功能使用交易 ID。`refund()` 会退还全部金额，并且只能在验证之前使用；之后请用 `cancel()` 取消支付。`update()` 只能降低金额，并且不接受带有折扣的订单：它会像下单时一样发送账单金额及其 `cartItems` 详情。下单需要 `optionalField` 详情中的 `address`、`postalCode`、`customer_full_name`、`city`、`province` 和 `registration_phone_number` 键；该详情还接受可选的 `discountAmount` 和 `externalSourceAmount`。`inquiry()` 会把 TorobPay 的 `REVERT` 状态报告为 `PaymentStatus::FAILED`，因为 TorobPay 对失败、已冲正和已取消的订单报告的是同一个状态。
- **xendit**：这些功能使用交易 ID。
- **zarinpal**：在所有模式下，`inquiry()` 和 `refund()` 都使用交易 ID（即支付的 authority）。`refund()` 会退还全部金额，Zarinpal 只允许在支付完成后 30 分钟内这样做，并且要求你的服务器 IP 地址已在 Zarinpal 后台的终端（terminal）上设置好。`inquiry()` 只报告支付的状态：切勿用它代替 `verify()`。

##### 让代码随时可以切换到其他驱动

可选功能的设计目标，是让你以后切换到其他驱动时不必重写代码：

- 使用功能之前先用 `supports()` 检查，或者捕获 `FeatureNotSupportedException`，这样即使驱动不支持该功能，也不会打断你的业务流程。
- 退还部分金额之前先用 `supportsPartialRefunds()` 检查：大多数网关只能退还全部金额。
- 保存每笔支付的驱动、交易 ID 和参考 ID：无论是哪个驱动，之后的请求在使用功能时都需要它们。
- 根据 `Inquiry::getStatus()` 和 `PaymentStatus` 的成员做判断，而不要依赖详情：每个网关返回的详情都不一样。
- 和本扩展包的其他地方一样，金额使用账单的币种：驱动会负责为各自的网关进行换算。
- 下单时捕获 `PurchaseFailedException`，验证和使用功能时捕获 `InvalidPaymentException`：网关拒绝请求时，所有驱动都会抛出这两种异常。

<a name="useful-methods"></a>
#### 实用方法

- ###### `callbackUrl`：可用于在运行时修改回调（callback）地址。


  ```php
  // At the top of the file.
  use Shetabit\Multipay\Invoice;
  use Shetabit\Multipay\Payment;
  ...

  // load the config file from your project
  $paymentConfig = require('path/to/payment.php');

  $payment = new Payment($paymentConfig);


  // Create new invoice.
  $invoice = (new Invoice)->amount(1000);

  // Purchase the given invoice.
  $payment->callbackUrl($url)->purchase(
      $invoice, 
      function($driver, $transactionId) {
      // We can store $transactionId in database.
  	}
  );
  ```
- ###### `amount`：直接设置账单金额


  ```php
  // At the top of the file.
  use Shetabit\Multipay\Invoice;
  use Shetabit\Multipay\Payment;
  ...

  // load the config file from your project
  $paymentConfig = require('path/to/payment.php');

  $payment = new Payment($paymentConfig);


  // Purchase (we set invoice to null).
  $payment->callbackUrl($url)->amount(1000)->purchase(
      null,
      function($driver, $transactionId) {
      // We can store $transactionId in database.
  	}
  );
  ```
- ###### `via`：在运行时切换驱动


  ```php
  // At the top of the file.
  use Shetabit\Multipay\Invoice;
  use Shetabit\Multipay\Payment;
  ...

  // load the config file from your project
  $paymentConfig = require('path/to/payment.php');

  $payment = new Payment($paymentConfig);


  // Create new invoice.
  $invoice = (new Invoice)->amount(1000);

  // Purchase the given invoice.
  $payment->via('driverName')->purchase(
      $invoice, 
      function($driver, $transactionId) {
      // We can store $transactionId in database.
  	}
  );
  ```
- ###### `config`：在运行时设置驱动配置


  ```php
  // At the top of the file.
  use Shetabit\Multipay\Invoice;
  use Shetabit\Multipay\Payment;
  ...

  // load the config file from your project
  $paymentConfig = require('path/to/payment.php');

  $payment = new Payment($paymentConfig);


  // Create new invoice.
  $invoice = (new Invoice)->amount(1000);

  // Purchase the given invoice with custom driver configs.
  $payment->config('mechandId', 'your mechand id')->purchase(
      $invoice,
      function($driver, $transactionId) {
      // We can store $transactionId in database.
  	}
  );

// We can also change multiple config values at the same time.
// To use wages in Zarinpal, you can configure it as shown in the example below.
$payment->config(['wages' => [use Zarinpal documentation for values], 'key1' => 'value1', 'key2' => 'value2'])->purchase(
    $invoice,
    function ($driver, $transactionId) {
        // We can store $transactionId in the database.
    }
);
  ```
- `custom fileds`：使用网关的自定义字段（并非所有网关都支持此功能）。SEP 网关最多支持 4 个自定义字段，每个字段的值可以是最长 50 个字符的字符串。这些自定义字段只会在用户面板中查看报表时显示。

  ```php
  // At the top of the file.
  use Shetabit\Multipay\Invoice;
  ...


  // Create new invoice.
  $invoice = (new Invoice)->amount(1000);

  // Use invoice bag to store custom field values.
  $invoice->detail([
              'ResNum1' => $order->orderId,
              'ResNum2' => $customer->verifiedCode,
              'ResNum3' => $someValue,
              'ResNum4' => $someOtherValue,
              ]);
  ```
- `jibit details`：jibit 驱动在下单时会把账单的以下详情一并发送给网关，这些详情都是可选的。对于没有为你的账户开通的付款人校验，Jibit 会直接忽略。

  ```php
  // Send more about the payment to Jibit with the purchase.
  $invoice->detail([
      // The mobile number of the payer, filled in on the payment page. The `mobile` detail works too.
      'payerMobileNumber' => '09120000000',
      // Only a card of the owner of this mobile number can pay.
      'checkPayerMobileNumber' => true,
      // Only this card can pay. `payerCardNumbers` takes a list of cards instead.
      'payerCardNumber' => '6037990000000000',
      // Only a card of the owner of this national code can pay.
      'payerNationalCode' => '0012345678',
      // Paid on top of the amount, in the currency of the invoice: at most 15% of the amount.
      'wage' => 50,
      // Your id of the payer, at most 50 characters. The mobile number of the payer when missing.
      'userIdentifier' => 'user-12',
      // At most 256 characters. The description of the configuration when missing.
      'description' => 'Order 12',
      // Your own data, which Jibit keeps with the payment.
      'additionalData' => ['orderId' => 12],
      // The terminals to try first, in this order. With `autoSwitching` false, only these.
      'switching' => ['terminalIds' => ['terminal-1', 'terminal-2'], 'autoSwitching' => false],
  ]);
  ```

<a name="create-custom-drivers"></a>
#### 创建自定义驱动：

首先，在 drivers 数组中添加你的驱动名称，同时还可以指定任意需要的配置参数。

```php
'drivers' => [
    'zarinpal' => [...],
    'my_driver' => [
        ... // Your Config Params here.
    ]
]
```

接下来，需要创建一个用于支付账单的驱动映射类（Driver Map Class）。你的驱动只需继承 `Shetabit\Multipay\Abstracts\Driver` 即可。

例如，你创建了这样一个类：`App\Packages\Multipay\Driver\MyDriver`。

```php
namespace App\Packages\Multipay\Driver;

use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\{Contracts\ReceiptInterface, Invoice, RedirectionForm, Receipt};

class MyDriver extends Driver
{
    // The invoice and the settings are declared by the Driver class already,
    // do not redeclare them here.
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice); // Set the invoice.
        $this->settings = (object) $settings; // Set settings.
    }

    // Purchase the invoice, save its transactionId and finaly return it.
    public function purchase() : string|int|null {
        // Request for a payment transaction id.
        ...

        $this->invoice->transactionId($transId);

        return $transId;
    }

    // Redirect into bank using transactionId, to complete the payment.
    public function pay() : RedirectionForm {
        // It is better to set bankApiUrl in config/payment.php and retrieve it here:
        $bankUrl = $this->settings->bankApiUrl; // bankApiUrl is the config name.

        // Prepare payment url.
        $payUrl = $bankUrl.$this->invoice->getTransactionId();

        // Redirect to the bank.
        $url = $payUrl;
        $inputs = [];
        $method = 'GET';

        return $this->redirectWithForm($url, $inputs, $method);
    }
  
    // Verify the payment (we must verify to ensure that user has paid the invoice).
    public function verify(): ReceiptInterface {
        // Read what the gateway sent back from $this->getRequest(), never from $_GET or $_POST.
        $status = $this->getRequest()->input('status');

        $verifyPayment = $this->settings->verifyApiUrl;
  
        $verifyUrl = $verifyPayment.$this->invoice->getTransactionId();
  
        ...
  
        /**
			Then we send a request to $verifyUrl and if payment is not valid we throw an InvalidPaymentException with a suitable message.
        **/
        throw new InvalidPaymentException('a suitable message');
  
        /**
        	We create a receipt for this payment if everything goes normally.
        **/
        return new Receipt('driverName', 'payment_receipt_number');
    }
}
```

创建好这个类之后，需要在 `payment.php` 配置文件的 `map` 部分中注册它。

```php
'map' => [
    ...
    'my_driver' => App\Packages\Multipay\Driver\MyDriver::class,
]
```

**注意：** 必须确保 `map` 数组的键与 `drivers` 数组的键完全一致。

要提供某个[可选功能](#optional-features)，只需在驱动中实现对应的契约。`supports()`、`features()` 以及 `Payment` 的相应方法会自动识别它。

```php
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Inquiry;

class MyDriver extends Driver implements Inquirable, Refundable
{
    ...

    public function inquiry(): Inquiry
    {
        $transactionId = $this->invoice->getTransactionId();

        if ($transactionId === null || $transactionId === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        // Ask the gateway for the state of the payment.
        ...

        return new Inquiry('my_driver', PaymentStatus::SETTLED)->detail($answer);
    }

    public function refund(int|float|null $amount = null): ReceiptInterface
    {
        // Throws an InvalidRefundException when the invoice has no reference id.
        $referenceId = $this->requireReferenceId(InvalidRefundException::class);
        $amount ??= $this->invoice->getAmount();

        // Ask the gateway to refund the amount, and throw an InvalidRefundException when it refuses.
        ...

        return new Receipt('my_driver', $referenceId)->detail($answer);
    }

    public static function supportsPartialRefunds(): bool
    {
        // The gateway refunds any amount, so refund() takes a part of the payment too.
        return true;
    }
}
```

驱动的其他方法请声明为 `protected` 或 `private`。只有某一个驱动才有的公共方法，会让使用者的代码与该驱动耦合在一起。如果你的网关支持的某项操作目前还没有对应的功能，请提交一个 issue，以便为所有驱动添加这项功能。

如果你的网关只接受数字形式的订单号，请发送 `$this->numericUuid()`，而不是账单的 uuid。永远不要修改 uuid：设置它的应用之后还需要原样取回它。

`refund()` 的每一种失败都请抛出 `InvalidRefundException`。`requireReferenceId()` 接受它要抛出的异常类，默认为 `InvalidPaymentException`。如果你的网关只能退还一笔支付的全部金额，请让 `supportsPartialRefunds()` 返回 `false`，并在 `refund()` 中首先调用 `$this->requireWholeRefund($amount)`：它会在发送任何请求之前，对其他金额抛出 `InvalidRefundException`。

<a name="events"></a>
#### 事件：

**注意 1：** 事件监听器只属于添加它们的那笔支付。若要监听所有支付，请在应用创建支付的地方添加它们。

**注意 2：** 如果希望监听器正常工作，**必须**在目标事件触发之前订阅它们。

---

你可以监听以下 3 个事件：

1. **purchase**
2. **pay**
3. **verify**.

- **purchase**：账单下单时触发（在下单成功之后）。

```php
// add purchase event listener
$payment->addPurchaseListener(function($driver, $invoice) {
    echo $driver;
    echo $invoice;
});
```

- **pay**：账单准备支付时触发。

```php
// add pay event listener
$payment->addPayListener(function($driver, $invoice) {
    echo 'first listener';
});

// we can add multiple listeners
$payment->addPayListener(function($driver, $invoice) {
    echo 'second listener';
});
```

- **verify**：账单验证成功时触发。

```php
// we can add multiple listeners and also remove them!!!

$firstListener = function($driver, $invoice) {
    echo 'first listener';
};

$secondListener = function($driver, $invoice) {
    echo 'second listener';
};

$payment->addVerifyListener($firstListener);
$payment->addVerifyListener($secondListener);

// remove first listener
$payment->removeVerifyListener($firstListener);

// if we call remove listener without any arguments, it will remove all listeners
$payment->removeVerifyListener(); // remove all verify listeners :D
```

<a name="local-driver"></a>
## 本地驱动

`Local` 驱动可以在开发阶段模拟真实网关的支付流程。

可以像使用其他驱动一样发起支付：

```php
$invoice = (new Invoice)->amount(10000);
$payment->via('local')->purchase($invoice, function($driver, $transactionId) {
    // a fake transaction ID is generated and returned.
})->pay()->render();
```

<p align="center"><img src="resources/images/local-form.png?raw=true"></p>

调用 `render()` 方法会渲染一个带有**接受**和**取消**两个按钮的 `HTML` 表单，用来模拟真实支付网关上的相应操作，然后重定向到指定的回调地址。回调地址的查询字符串中始终会带上 `transactionId` 参数。

收到回调请求后，就可以验证支付：

```php
$receipt = $payment->via('local')->verify();
```

支付成功时，`$receipt` 会包含以下参数：

```php
[
'orderId' => // fake order number 
'traceNo' => // fake trace number (this should be stored in databse)
'referenceNo' => // generated transaction ID in `purchase` method callback
'cardNo' => // fake last four digits of card 
]
```

如果支付被取消，会抛出 `InvalidPaymentException`，以模拟网关验证失败的情况。

驱动的行为可以通过 `Invoice` 的详情（detail bag）进行配置。

- ###### `available parameters`（可用参数）

```php
$invoice->detail([
    // setting this value will cause `purchase` method to throw an `PurchaseFailedException` 
    // to simulate when a gateway can not initialize the payment.
        'failedPurchase' => 'custom message to decribe the error',

    // Setting this parameter will be shown in payment form.
        'orderId' => 4444,
]);
```

- ###### `appearance`（外观）

支付表单的外观可以通过 `payment.php` 文件中 `local` 驱动的配置参数进行自定义。

```php
'local' => [
    // default callback url of the driver
    'callbackUrl' => '/callback',

    // main title of the form
    'title' => 'Test gateway',
  
    // a description to show under the title for more clarification
    'description' => 'This gateway is for using in development environments only.',
  
    // custom label to show as order No.
    'orderLabel' => 'Order No.',
  
    // custom label to show as payable amount
    'amountLabel' => 'Payable amount',
  
    // custom label of successful payment button
    'payButton' => 'Successful Payment',
  
    // custom label of cancel payment button
    'cancelButton' => 'Cancel Payment',
],
```

<a name="testing"></a>
## 测试

每一个 pull request 以及每一次推送到 `master` 分支的提交都会由 [GitHub Actions][link-actions] 进行检查：测试套件会在 PHP 8.4 和 8.5 上运行（分别使用所支持的最低和最高版本的依赖），代码风格由 PHP_CodeSniffer 检查，源代码由 PHPStan 进行静态分析，同时还会测量测试套件的代码覆盖率，覆盖率必须保持在 75% 以上。

驱动的测试完全不会访问网络：测试套件会从一个预先准备好的响应队列中应答驱动发出的 HTTP 请求，同时检查驱动在此过程中发送的请求。

如果你的机器上已经安装了 PHP 和 Composer，可以在本地运行相同的检查：

```bash
composer install

composer test           # run the test suite
composer test-coverage  # run the test suite and report code coverage
composer check-style    # check the coding style
composer fix-style      # fix the coding style where possible
composer analyse        # run static analysis
composer ci             # run all of the checks above
```

如果你不想在机器上安装 PHP，可以使用包中提供的 `Dockerfile` 和 `Makefile` 在容器中运行所有检查：

```bash
make test              # run the test suite
make coverage          # run the test suite and report code coverage
make check-style       # check the coding style
make fix-style         # fix the coding style where possible
make analyse           # run static analysis
make ci                # run all of the checks above
make shell             # open a shell inside the container
make help              # list every available target
```

使用 `make test PHP_VERSION=8.5` 可以切换 PHP 版本。

<a name="change-log"></a>
## 更新日志

最近的变更详情请查看 [CHANGELOG](CHANGELOG.md)。

<a name="contributing"></a>
## 贡献

详情请查看 [CONTRIBUTING](CONTRIBUTING.md) 和 [CONDUCT](CONDUCT.md)。

<a name="security"></a>
## 安全

如果你发现了任何与安全相关的问题，请发送邮件至 khanzadimahdi@gmail.com，而不要使用 issue 跟踪器。

<a name="credits"></a>
## 致谢

- [Mahdi khanzadi][link-author]
- [所有贡献者][link-contributors]

<a name="license"></a>
## 许可证

本项目采用 MIT 许可证（The MIT License）。更多信息请查看[许可证文件](LICENSE.md)。

[ico-version]: https://img.shields.io/packagist/v/shetabit/multipay.svg?style=flat-square
[ico-download]: https://img.shields.io/packagist/dt/shetabit/multipay.svg?color=%23F18&style=flat-square
[ico-license]: https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square
[ico-tests]: https://img.shields.io/github/actions/workflow/status/shetabit/multipay/tests.yml?branch=master&label=Tests&style=flat-square
[ico-code-style]: https://img.shields.io/github/actions/workflow/status/shetabit/multipay/code-style.yml?branch=master&label=Code%20Style&style=flat-square
[ico-static-analysis]: https://img.shields.io/github/actions/workflow/status/shetabit/multipay/static-analysis.yml?branch=master&label=Static%20Analysis&style=flat-square
[ico-coverage]: https://img.shields.io/codecov/c/github/shetabit/multipay/master?label=Coverage&style=flat-square
[link-fa]: README-FA.md
[link-en]: README.md
[link-zh]: README-ZH.md
[link-tr]: README-TR.md
[link-ar]: README-AR.md
[link-hi]: README-HI.md
[link-packagist]: https://packagist.org/packages/shetabit/multipay
[link-actions]: https://github.com/shetabit/multipay/actions
[link-tests]: https://github.com/shetabit/multipay/actions/workflows/tests.yml
[link-code-style]: https://github.com/shetabit/multipay/actions/workflows/code-style.yml
[link-static-analysis]: https://github.com/shetabit/multipay/actions/workflows/static-analysis.yml
[link-coverage]: https://codecov.io/gh/shetabit/multipay
[link-author]: https://github.com/khanzadimahdi
[link-contributors]: ../../contributors
