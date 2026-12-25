<p align="center"><img src="resources/images/payment.png?raw=true"></p>

<div dir="rtl">

<a name="php-payment-gateway"></a>
# بوابة الدفع لـ PHP

[![Software License][ico-license]](LICENSE.md)
[![Latest Version on Packagist][ico-version]][link-packagist]
[![Total Downloads on Packagist][ico-download]][link-packagist]
[![Tests][ico-tests]][link-tests]
[![Code Style][ico-code-style]][link-code-style]
[![Static Analysis][ico-static-analysis]][link-static-analysis]
[![Code Coverage][ico-coverage]][link-coverage]

هذه حزمة PHP للتكامل مع بوابات الدفع الإلكتروني. تدعم هذه الحزمة `PHP 8.4+`.

[ادعمني بتبرّع](https://yekpay.me/mahdikhanzadi) إذا أعجبتك هذه الحزمة :sunglasses: :bowtie:

للتكامل مع **Laravel** يمكنك استخدام حزمة [shetabit/payment](https://github.com/shetabit/payment).

> تعمل هذه الحزمة مع عدة مشغّلات (drivers)، ويمكنك إنشاء مشغّلات مخصّصة إذا لم تجد ما تحتاجه في [قائمة المشغّلات الحالية](#list-of-available-drivers) (القائمة أدناه).

- [داکیومنت فارسی][link-fa]
- [English documents][link-en]
- [中文文档][link-zh]
- [Türkçe belgeler][link-tr]
- [الوثائق العربية][link-ar]
- [हिन्दी दस्तावेज़][link-hi]

<a name="list-of-contents"></a>
# جدول المحتويات

- [بوابة الدفع لـ PHP](#php-payment-gateway)
- [جدول المحتويات](#list-of-contents)
- [قائمة المشغّلات المتاحة](#list-of-available-drivers)
  - [التثبيت](#install)
  - [الإعداد](#configure)
  - [طريقة الاستخدام](#how-to-use)
    - [التعامل مع الفواتير](#working-with-invoices)
    - [إنشاء طلب الدفع للفاتورة](#purchase-invoice)
    - [دفع الفاتورة](#pay-invoice)
    - [التحقق من الدفع](#verify-payment)
    - [التطبيقات طويلة التشغيل](#long-running-applications)
    - [الميزات الاختيارية](#optional-features)
    - [دوال مفيدة](#useful-methods)
    - [إنشاء مشغّلات مخصّصة:](#create-custom-drivers)
    - [الأحداث](#events)
  - [المشغّل المحلي (للتطوير)](#local-driver)
  - [الاختبارات](#testing)
  - [سجل التغييرات](#change-log)
  - [المساهمة](#contributing)
  - [الأمان](#security)
  - [الشكر والتقدير](#credits)
  - [الترخيص](#license)

<a name="list-of-available-drivers"></a>
# قائمة المشغّلات المتاحة

- [aqayepardakht](https://aqayepardakht.ir/) :heavy_check_mark:
- [asanpardakht](https://asanpardakht.ir/) :heavy_check_mark:
- [atipay](https://www.atipay.net/) :heavy_check_mark:
- [azkiVam (الدفع بالتقسيط)](https://www.azkivam.com/) :heavy_check_mark:
- [bajet (الدفع الائتماني عبر Bajet / JETPAY)](src/Drivers/Bajet/README.md) :heavy_check_mark:
- [behpardakht (mellat)](http://www.behpardakht.com/) :heavy_check_mark:
- [bitpay](https://bitpay.ir/) :heavy_check_mark:
- [cryptomus](https://cryptomus.com/) :heavy_check_mark:
- [daracard](https://daracard.co/) :heavy_check_mark:
- [digify](https://digify.ir/) :heavy_check_mark:
- [digipay](https://www.mydigipay.com/) :heavy_check_mark:
- [etebarino (الدفع بالتقسيط)](https://etebarino.com/) :heavy_check_mark:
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
- [torobpay (الدفع بالتقسيط)](https://torobpay.com/) :heavy_check_mark:
- [vandar](https://vandar.io/) :heavy_check_mark:
- [vibe (credit payment)](src/Drivers/Vibe/README.md) :heavy_check_mark:
- [xendit](https://xendit.co/) :heavy_check_mark:
- [yekpay](https://yekpay.com/) :heavy_check_mark:
- [zarinpal](https://www.zarinpal.com/) :heavy_check_mark:
- [zibal](https://www.zibal.ir/) :heavy_check_mark:

- مشغّلات أخرى قيد التطوير.

**ساعدني في إضافة البوابات التالية عبر إنشاء `pull requests`**

- authorize
- 2checkout
- braintree
- payU
- amazon payments
- wepay
- payoneer
- paysimple

> يمكنك إنشاء مشغّلاتك المخصّصة إذا لم يكن المشغّل الذي تحتاجه موجودًا في القائمة، راجع قسم «إنشاء مشغّلات مخصّصة» (`Create custom drivers`).

<a name="install"></a>
## التثبيت

عبر Composer

</div>

```bash
composer require shetabit/multipay
```

<div dir="rtl">

<a name="configure"></a>
## الإعداد

أ. انسخ الملف `config/payment.php` إلى أي مكان في مشروعك. (يمكنك أيضًا العثور عليه في المسار `vendor/shetabit/multipay/config/payment.php`).

ب. في ملف الإعدادات يمكنك ضبط `default driver`، أي المشغّل الافتراضي الذي سيُستخدم في جميع عمليات الدفع، كما يمكنك تغيير المشغّل أثناء التشغيل.

اختر البوابة التي تريد استخدامها في تطبيقك، ثم اجعلها المشغّل الافتراضي حتى لا تضطر إلى تحديدها في كل مكان. ومع ذلك، يمكنك أيضًا استخدام عدة بوابات في المشروع نفسه.

</div>

```php
// Eg. if you want to use zarinpal.
'default' => 'zarinpal',
```

<div dir="rtl">

بعد ذلك، املأ بيانات الاعتماد (credentials) الخاصة بتلك البوابة في مصفوفة المشغّلات (drivers).

</div>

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

<div dir="rtl">

ج. أنشئ كائنًا من الكلاس `Payment` و**مرّر الإعدادات إليه** كما يلي:

</div>

```php
    use Shetabit\Multipay\Payment;

    // load the config file from your project
    $paymentConfig = require('path/to/payment.php');

    $payment = new Payment($paymentConfig);
```

<div dir="rtl">

<a name="how-to-use"></a>
## طريقة الاستخدام

يحتفظ كائن `Invoice` بتفاصيل عملية الدفع، لذلك سنبدأ بالحديث عن الكلاس `Invoice`.

<a name="working-with-invoices"></a>
#### التعامل مع الفواتير

قبل أي شيء، عليك استخدام الكلاس `Invoice` لإنشاء فاتورة.

استخدمه في الكود الخاص بك على النحو التالي:

</div>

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

<div dir="rtl">

الدوال المتاحة:

- `uuid`: تعيين المُعرّف الفريد للفاتورة
- `getUuid`: جلب المُعرّف الفريد الحالي للفاتورة
- `detail`: إرفاق تفاصيل مخصّصة بالفاتورة
- `getDetails`: جلب جميع التفاصيل المخصّصة
- `amount`: تعيين مبلغ الفاتورة
- `getAmount`: جلب مبلغ الفاتورة
- `transactionId`: تعيين مُعرّف معاملة الدفع للفاتورة
- `getTransactionId`: جلب مُعرّف معاملة الدفع
- `referenceId`: تعيين الرقم المرجعي الذي منحته البوابة للدفعة بعد التحقق منها، ويُعيَّن بعد مُعرّف المعاملة
- `getReferenceId`: جلب الرقم المرجعي
- `via`: تحديد المشغّل الذي نستخدمه لدفع الفاتورة
- `getDriver`: جلب المشغّل

لا تقبل بعض البوابات إلا رقمًا كمُعرّف للطلب (order id) في عملية الدفع: asanpardakht، behpardakht، etebarino، fanavacard،
gooyapay، nextpay، parsian، pasargad، pna، refah، sadad، snapppay وyekpay. تستلم هذه البوابات المُعرّف الفريد للفاتورة (uuid)
كما هو إذا كان عددًا صحيحًا لا يزيد على 18 خانة، وتستلم أي مُعرّف فريد آخر على شكل رقم من 15 خانة مُشتق منه، وهو الرقم نفسه
في كل مرة. لا تُغيّر المشغّلات المُعرّف الفريد نفسه أبدًا. ولكي ترى مُعرّفك الخاص لدى البوابة، أعطِ الفاتورة مُعرّفًا فريدًا رقميًا،
وجديدًا لكل عملية دفع: فكثير من هذه البوابات ترفض مُعرّف طلب سبق أن استلمته، حتى إن فشلت عملية الدفع الخاصة به.

</div>

```php
$invoice->uuid(1234); // For example the id of the payment in your database.
```

<div dir="rtl">

<a name="purchase-invoice"></a>
#### إنشاء طلب الدفع للفاتورة

لكي ندفع الفاتورة، نحتاج إلى مُعرّف المعاملة (transactionId) الخاص بالدفع.
لذلك نُنشئ طلب الدفع (purchase) للفاتورة للحصول على مُعرّف المعاملة:

</div>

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

<div dir="rtl">

<a name="pay-invoice"></a>
#### دفع الفاتورة

بعد إنشاء طلب الدفع للفاتورة، يمكننا إعادة توجيه المستخدم إلى صفحة الدفع في البنك:

</div>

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

<div dir="rtl">

عندما ترفض البوابة عملية الدفع، تُطلق `purchase()` الاستثناء `PurchaseFailedException`. أما Pasargad فلا تُسجّل
عملية الدفع إلا في `pay()`، فيُطلَق الاستثناء من هناك.

<a name="verify-payment"></a>
#### التحقق من الدفع

عندما يُكمل المستخدم عملية الدفع، يُعيد البنك توجيهه إلى موقعك، وعندها عليك **التحقق من الدفع** للتأكد من أن الفاتورة (`invoice`) قد **دُفعت** فعلًا.

</div>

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

<div dir="rtl">

يُطلق كل مشغّل الاستثناء `InvalidPaymentException` عندما لا يتم التحقق من الدفع. وهناك حالتان خاصتان ترثان منه، لذا
التقطهما أولًا لتمييزهما عنه:

- `PreviouslyVerifiedException`: سبق أن تحققت البوابة من الدفع، مثلًا عندما يُعيد الدافع تحميل صفحة callback
  (bajet، nano، novinopay، payping وzibal).
- `TimeoutException`: لم تستجب البوابة، لذا لا يُعرف ما إذا كانت قد تحققت من الدفع (snapppay)، أو ما زالت البوابة
  تتحقق من الدفع وتطلب منك التحقق منه مرة أخرى (payping)، أو لم تؤكد شبكة Nano الدفع بعد (nano).

<a name="long-running-applications"></a>
#### التطبيقات طويلة التشغيل (long-running)

تعالج RoadRunner وSwoole وFrankenPHP في وضع worker وLaravel Octane طلبات كثيرة في عملية PHP واحدة. لا تحتفظ الحزمة
بأي حالة خاصة بها بين هذه الطلبات، لذا تكفي قاعدتان:

- أنشئ `Payment` لكل دفعة، ولا تشارك واحدة بين الطلبات أبدًا: فهي تحتفظ بالفاتورة والمشغّل والمستمعات الخاصة بالدفعة
  التي تعمل عليها.
- أعطِ الدفعة الطلب الذي أعادت به البوابة الدافع، قبل `verify()`. وإلا تقرأ المشغّلات المتغيرات العامة (super globals)،
  التي لا تحمل الطلب الحالي إلا حيث يبدأ PHP من جديد مع كل طلب، مثل PHP-FPM.

</div>

```php
use Shetabit\Multipay\Request;

// a PSR-7 request, like the one a RoadRunner worker receives
$payment->request(Request::fromPsr($request));

// or the query string and the body of any other request, like Laravel's
$payment->request(new Request($request->query(), $request->post()));

$receipt = $payment->amount(1000)->transactionId($transactionId)->verify();
```

<div dir="rtl">

<a name="optional-features"></a>
#### الميزات الاختيارية

إلى جانب إنشاء طلب الدفع والدفع والتحقق منه، تستطيع بعض البوابات القيام بالمزيد: الاستعلام عن الدفعة، أو تسويتها، أو استرداد مبلغها، وغير ذلك.
هذه هي الميزات الاختيارية (optional features) للمشغّلات. كل ميزة عبارة عن حالة (case) في التعداد (enum) `Shetabit\Multipay\Constants\Feature`، وعقد (contract) صغير في `Shetabit\Multipay\Contracts` يُطبّقه المشغّل، ودالة في `Payment` تحمل الاسم نفسه.

| الميزة | دالة `Payment` | العقد | ما تفعله | المشغّلات |
|---|---|---|---|---|
| `Feature::INQUIRY` | `inquiry(): Inquiry` | `Inquirable` | تسأل البوابة عن حالة الدفعة دون أن تُغيّرها. | bajet، snapppay، torobpay، xendit، zarinpal |
| `Feature::CHECK_ELIGIBILITY` | `checkEligibility(): Eligibility` | `EligibilityCheckable` | تسأل البوابة، قبل إنشاء طلب الدفع، عمّا إذا كان بالإمكان دفع مبلغ الفاتورة من خلالها. | snapppay، torobpay |
| `Feature::SETTLE` | `settle(): ReceiptInterface` | `Settleable` | تُسوّي دفعةً تم التحقق منها، وذلك في البوابات التي لا تُتمّ الدفع من دون تسوية، مثلًا بعد تسليم بضائعها. | digipay، snapppay، torobpay |
| `Feature::CANCEL` | `cancel(): ReceiptInterface` | `Cancelable` | تُلغي الدفعة بالكامل. | asanpardakht، snapppay، torobpay |
| `Feature::REFUND` | `refund(int\|float\|null $amount = null): ReceiptInterface` | `Refundable` | تردّ إلى الدافع المبلغ المُحدَّد من دفعة، أو كامل مبلغها إذا لم يُحدَّد أي مبلغ. والبوابة التي لا تردّ إلا كامل المبلغ ترفض أي مبلغ آخر: وتُبيّن `supportsPartialRefunds()` ما إذا كان المشغّل يستطيع ردّ جزء منه. | asanpardakht، digipay، snapppay، torobpay، zarinpal |
| `Feature::UPDATE` | `update(): ReceiptInterface` | `Updatable` | تُرسل إلى البوابة الطلبَ المُعدَّل لدفعة مُسوّاة، مثلًا بعد أن يُعيد الدافع أحد المنتجات. | snapppay، torobpay |

##### تحقّق من دعم الميزة قبل استخدامها

لا يدعم كل مشغّل جميع الميزات، وقد يتغيّر المشغّل الذي تُنفَّذ به عمليات الدفع لديك لاحقًا. لذا اسأل كائن الدفع أولًا:

</div>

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

<div dir="rtl">

تكتفي `supports()` و`features()` و`supportsPartialRefunds()` بفحص كلاس المشغّل: فهي لا تُنشئ المشغّل، ولذلك لا ترسل أي طلب إلى البوابة على الإطلاق.

يؤدي استخدام ميزة لا يدعمها المشغّل إلى إطلاق الاستثناء `Shetabit\Multipay\Exceptions\FeatureNotSupportedException` (وهو من نوع `BadMethodCallException`) قبل إرسال أي شيء إلى البوابة. وعندما ترفض البوابة الميزة، تُطلق الدالة استثناء `InvalidPaymentException` يحمل رسالة البوابة. وتُطلق كل حالات فشل `refund()` الاستثناء `InvalidRefundException`، وهو يرث من `InvalidPaymentException`، لذا يمكنك التقاط فشل الاسترداد وحده.

##### استخدام ميزة

تعثر الميزة على الدفعة من خلال مُعرّفات الفاتورة:

- **مُعرّف المعاملة (transaction id)**: المُعرّف الذي منحته البوابة لطلب الدفع، والذي تحفظه عند إنشاء طلب الدفع للفاتورة.
- **الرقم المرجعي (reference id)**: المُعرّف الذي منحته البوابة للدفعة عند التحقق منها، أي الرقم المرجعي للإيصال.
  تحفظه `verify()` في الفاتورة، لذا لا تحتاج الميزة التي تستخدمها مباشرةً بعد التحقق إلى أي شيء إضافي. ولاستخدام ميزة
  في وقت لاحق، احفظه بعد التحقق ثم مرّره مجددًا عبر `referenceId()`. وتعيين مُعرّف معاملة آخر يمحو الرقم
  المرجعي للدفعة السابقة، لذا مرّر الرقم المرجعي بعد مُعرّف المعاملة.
- **مبلغ الفاتورة وتفاصيلها**، للميزات التي تحتاج إليها (راجع الملاحظات الخاصة بالمشغّلات أدناه).

</div>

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

<div dir="rtl">

تُعيد `inquiry()` كائنًا من نوع `Inquiry`. وتُعطي دالته `getStatus()` حالةً من التعداد `Shetabit\Multipay\Constants\PaymentStatus`،
وهي موحّدة لجميع المشغّلات: `PENDING`، `PAID`، `VERIFIED`، `SETTLED`، `CANCELED`، `REFUNDED`،
`FAILED` أو `UNKNOWN`. أما تفاصيله فتحتوي على ردّ البوابة كما هو.
الدفعة ذات الحالة `VERIFIED` ما زالت تنتظر `settle()`. أما الدفعة ذات الحالة `SETTLED` فقد اكتملت: البوابة التي لا
تسوية فيها تُبلغ عن الدفعة التي تم التحقق منها بالحالة `SETTLED`.
والدفعة ذات الحالة `REFUNDED` رُدّ مبلغها أو جزء منه إلى الدافع، قبل تسويتها أو بعدها.

</div>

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

<div dir="rtl">

تُعيد `checkEligibility()` كائنًا من نوع `Eligibility` (مع `isEligible()` و`getTitle()` و`getDescription()`، وردّ
البوابة في تفاصيله). أما بقية الميزات فتُعيد إيصالًا، كما تفعل `verify()`، يحتوي على ردّ البوابة في تفاصيله.

##### ملاحظات حول المشغّلات

- **asanpardakht**: تُسوّي `verify()` الدفعة بنفسها. وتستخدم `refund()` و`cancel()` الرقم المرجعي، وهو قيمة
  `payGateTranID` لدى البوابة. وتعكس `refund()` الدفعة كاملةً، لذا لا تقبل أي مبلغ آخر.
- **bajet**: تستخدم `inquiry()` مُعرّف المعاملة، ولا تُسوّي الدفعة.
- **digipay**: يحتاج إنشاء طلب الدفع إلى رقم الهاتف المحمول للدافع ضمن التفاصيل `phone` أو `cellphone` أو `mobile`.
  وتُحدِّد القيمة `providerId` ضمن التفاصيل قيمة providerId لعملية الشراء، وبدونها يُستخدم المُعرّف الفريد للفاتورة (uuid).
  ترسل `verify()` القيمة `providerId` من التفاصيل مع رمز التتبّع الوارد إلى callback، أو قيمة providerId الواردة إلى
  callback إذا لم تكن هذه القيمة ضمن التفاصيل. وتحتاج `verify()` إلى مبلغ الفاتورة: فلا يتم التحقق من callback بمبلغ آخر،
  لذا تعكس Digipay دفعته بعد 3 دقائق، كما يُطلق الرد بمبلغ آخر استثناءً أيضًا، مع أن Digipay قد تحققت من تلك الدفعة
  ويجب عندئذٍ استرداد مبلغها. تستخدم الميزات الرقم المرجعي (رمز التتبّع)، وتحتاج إلى القيمة `type` ضمن
  التفاصيل، وهي نوع التذكرة (ticket) الذي ترسله البوابة إلى رابط callback الخاص بك: `$payment->detail('type', $type)`.
  تعكس `refund()` من دون مبلغ عملية الشراء، فتردّ كامل مبلغها، وترسل القيمة `providerId` من التفاصيل، أو مُعرّف المعاملة
  إذا لم تكن هذه القيمة ضمن التفاصيل. وترسل `refund()` مع مبلغ طلب استرداد لذلك المبلغ، وتحتاج إلى القيمة `providerId` ضمن
  التفاصيل، وهي مُعرّف خاص بعملية الاسترداد نفسها، لا قيمة providerId لعملية الشراء. وتُبلغ `settle()` شركة Digipay بأن
  البضائع قد سُلِّمت: وتحتاج أيضًا إلى القيم `invoiceNumber` و`deliveryDate` و`products` ضمن التفاصيل، ولا تعمل إلا مع
  التذاكر من النوعين 5 و13. وتكون `deliveryDate` كائنًا من نوع `DateTimeInterface`، أو تاريخًا بالصيغة `Y-m-d` يأخذ وقت الطلب؛
  وتتلقاها Digipay بالميلي ثانية منذ Epoch.
- **snapppay**: قم بتسوية الدفعة بعد التحقق منها؛ وقبل التسوية تردّ `refund()` كامل مبلغها. ترسل `update()` مبلغ الفاتورة وقيمة
  `cartList` من تفاصيلها، كما يحدث عند إنشاء طلب الدفع، بالإضافة إلى القيمتين الاختياريتين `discountAmount`
  و`externalSourceAmount` من التفاصيل.
- **torobpay**: تستخدم الميزات مُعرّف المعاملة. تردّ `refund()` كامل المبلغ، ولا تعمل إلا قبل التحقق؛ وبعد ذلك ألغِ الدفعة باستخدام
  `cancel()`. لا تستطيع `update()` إلا تخفيض المبلغ، ولا تقبل طلبًا عليه خصم: ترسل مبلغ الفاتورة وقيمة `cartItems` من
  تفاصيلها، كما يحدث عند إنشاء طلب الدفع. يحتاج إنشاء طلب الدفع إلى المفاتيح `address`، `postalCode`،
  `customer_full_name`، `city`، `province` و`registration_phone_number` في قيمة `optionalField` من التفاصيل، والتي
  تقبل أيضًا المفتاحين الاختياريين `discountAmount` و`externalSourceAmount`. وتُبلغ `inquiry()` عن الحالة `REVERT` في
  TorobPay بوصفها `PaymentStatus::FAILED`، لأن TorobPay تُبلغ عن الطلب الفاشل والمعكوس والملغى بالحالة نفسها.
- **xendit**: تستخدم الميزات مُعرّف المعاملة.
- **zarinpal**: تستخدم `inquiry()` و`refund()` مُعرّف المعاملة (قيمة authority الخاصة بالدفعة)، في جميع الأوضاع.
  وتردّ `refund()` كامل المبلغ، ولا تسمح Zarinpal بذلك إلا خلال 30 دقيقة من إجراء الدفعة، وبشرط أن يكون عنوان IP الخاص بخادمك مُعيَّنًا على الطرفية
  (terminal) في لوحة تحكم Zarinpal. تكتفي `inquiry()` بالإبلاغ عن حالة الدفعة: لا تستخدمها أبدًا بدلًا
  من `verify()`.

##### اجعل الكود الخاص بك جاهزًا لمشغّل آخر

صُمّمت الميزات بحيث يمكنك الانتقال إلى مشغّل آخر لاحقًا دون إعادة كتابة الكود الخاص بك:

- تحقّق عبر `supports()` قبل استخدام أي ميزة، أو التقط الاستثناء `FeatureNotSupportedException`، حتى لا يُعطّل
  مشغّلٌ لا يدعم الميزة سيرَ العمل لديك.
- تحقّق عبر `supportsPartialRefunds()` قبل ردّ جزء من دفعة: فمعظم البوابات لا تردّ إلا كامل المبلغ.
- احفظ المشغّل ومُعرّف المعاملة والرقم المرجعي لكل دفعة: فالميزات التي تستدعيها في طلب لاحق تحتاج إليها، أيًّا كان
  المشغّل.
- اعتمد في قراراتك على `Inquiry::getStatus()` وحالات `PaymentStatus`، لا على التفاصيل: فالتفاصيل تختلف من بوابة
  إلى أخرى.
- مرّر المبالغ بعملة الفاتورة، كما هو الحال في كل أجزاء الحزمة: فالمشغّلات تتولّى تحويلها بما يناسب بواباتها.
- التقط الاستثناء `PurchaseFailedException` عند إنشاء طلب الدفع، والاستثناء `InvalidPaymentException` عند التحقق
  وعند استخدام الميزات: فكل مشغّل يُطلقهما عندما ترفض البوابة.

<a name="useful-methods"></a>
#### دوال مفيدة

- ###### `callbackUrl`: تُستخدم لتغيير callbackUrl أثناء التشغيل.

</div>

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

<div dir="rtl">

- ###### `amount`: يمكنك من خلالها تعيين مبلغ الفاتورة مباشرةً

</div>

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

<div dir="rtl">

- ###### `via`: تغيير المشغّل أثناء التشغيل

</div>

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

<div dir="rtl">

- ###### `config`: ضبط إعدادات المشغّل أثناء التشغيل

</div>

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

<div dir="rtl">

- `custom fileds`: استخدام الحقول المخصّصة للبوابة (لا تدعم جميع البوابات هذه الميزة)
  تدعم بوابة SEP ما يصل إلى 4 حقول مخصّصة، ويمكنك تعيين قيمة كل حقل إلى نص لا يتجاوز طوله 50 حرفًا.
  ولا تظهر هذه الحقول المخصّصة إلا عند عرض التقارير في لوحة تحكم المستخدم.

</div>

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

<div dir="rtl">

- `jibit details`: يرسل المشغّل jibit تفاصيل الفاتورة التالية مع طلب الدفع، وجميعها اختيارية.
  وتتجاهل Jibit أي تحقّق من الدافع لم تفعّله لحسابك.

</div>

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

<div dir="rtl">

<a name="create-custom-drivers"></a>
#### إنشاء مشغّلات مخصّصة:

أولًا، عليك إضافة اسم المشغّل الخاص بك إلى مصفوفة المشغّلات (drivers)، ويمكنك أيضًا تحديد أي خيارات إعداد تريدها.

</div>

```php
'drivers' => [
    'zarinpal' => [...],
    'my_driver' => [
        ... // Your Config Params here.
    ]
]
```

<div dir="rtl">

الآن عليك إنشاء كلاس للمشغّل (Driver Map Class) سيُستخدم لدفع الفواتير.
وكل ما عليك فعله في المشغّل الخاص بك هو أن يرث (extend) الكلاس `Shetabit\Multipay\Abstracts\Driver`.

مثلًا: أنشأت كلاسًا باسم `App\Packages\Multipay\Driver\MyDriver`.

</div>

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

<div dir="rtl">

بعد إنشاء هذا الكلاس، عليك تحديده في قسم `map` من ملف الإعدادات `payment.php`.

</div>

```php
'map' => [
    ...
    'my_driver' => App\Packages\Multipay\Driver\MyDriver::class,
]
```

<div dir="rtl">

**ملاحظة:** عليك التأكد من أن مفتاح المصفوفة `map` مطابق تمامًا لمفتاح المصفوفة `drivers`.

لتوفير [ميزة اختيارية](#optional-features)، طبّق العقد الخاص بها في المشغّل الخاص بك. وستعثر عليها `supports()`
و`features()` ودوال `Payment` تلقائيًا.

</div>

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

<div dir="rtl">

اجعل بقية دوال المشغّل `protected` أو `private`. فالدالة العامة (public) الموجودة في مشغّل واحد فقط تربط كود مستخدميك
بذلك المشغّل. وإذا كانت بوابتك قادرة على القيام بشيء لا تغطيه أي ميزة حتى الآن، فيُرجى فتح issue لكي تُضاف ميزة تخدم
جميع المشغّلات.

إذا كانت بوابتك لا تقبل إلا رقمًا كمُعرّف للطلب، فأرسل `$this->numericUuid()` بدلًا من المُعرّف الفريد للفاتورة (uuid).
ولا تُغيّر المُعرّف الفريد أبدًا: فالتطبيق الذي عيّنه يحتاج إلى استعادته.

أطلِق الاستثناء `InvalidRefundException` عند كل فشل في `refund()`. وتأخذ `requireReferenceId()` صنف
الاستثناء الذي تُطلقه، وهو `InvalidPaymentException` افتراضيًا. إذا كانت بوابتك لا تردّ إلا كامل مبلغ الدفعة، فأعِد `false` من
`supportsPartialRefunds()` واستدعِ `$this->requireWholeRefund($amount)` أولًا في `refund()`: فهي تُطلق `InvalidRefundException` لأي مبلغ آخر قبل إرسال أي طلب.

<a name="events"></a>
#### الأحداث:

**تنبيه 1:** تنتمي مستمعات الأحداث (event listeners) إلى الدفعة التي أُضيفت إليها. للاستماع إلى جميع عمليات الدفع،
أضفها حيث ينشئ تطبيقك عمليات الدفع.

**تنبيه 2:** إذا أردت أن تعمل المستمعات بشكل صحيح، **يجب** أن تُسجّلها قبل إطلاق الحدث المستهدف.

---

يمكنك الاستماع إلى 3 أحداث:

1. **purchase**
2. **pay**
3. **verify**.

- **purchase**: يقع عند إنشاء طلب الدفع للفاتورة (بعد إتمام إنشاء طلب الدفع بنجاح).

</div>

```php
// add purchase event listener
$payment->addPurchaseListener(function($driver, $invoice) {
    echo $driver;
    echo $invoice;
});
```

<div dir="rtl">

- **pay**: يقع عندما تصبح الفاتورة جاهزة للدفع.

</div>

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

<div dir="rtl">

- **verify**: يقع عند نجاح التحقق من دفع الفاتورة.

</div>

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

<div dir="rtl">

<a name="local-driver"></a>
## المشغّل المحلي

يستطيع المشغّل `Local` محاكاة مسار الدفع في بوابة حقيقية لأغراض التطوير.

يمكن بدء عملية الدفع كما هو الحال مع أي مشغّل آخر

</div>

```php
$invoice = (new Invoice)->amount(10000);
$payment->via('local')->purchase($invoice, function($driver, $transactionId) {
    // a fake transaction ID is generated and returned.
})->pay()->render();
```

<p align="center"><img src="resources/images/local-form.png?raw=true"></p>

<div dir="rtl">

يؤدي استدعاء الدالة `render()` إلى عرض نموذج `HTML` يحتوي على الزرَّين **قبول** و**إلغاء** اللذين يحاكيان الإجراء المقابل في بوابة دفع حقيقية، ثم يُعيدان التوجيه إلى رابط callback المُحدَّد.
وسيكون المُعامِل `transactionId` متاحًا دائمًا في سلسلة الاستعلام (query string) لرابط العودة.

يمكن التحقق من الدفع بعد استلام طلب callback.

</div>

```php
$receipt = $payment->via('local')->verify();
```

<div dir="rtl">

في حال نجاح الدفع، سيحتوي `$receipt` على القيم التالية

</div>

```php
[
'orderId' => // fake order number 
'traceNo' => // fake trace number (this should be stored in databse)
'referenceNo' => // generated transaction ID in `purchase` method callback
'cardNo' => // fake last four digits of card 
]
```

<div dir="rtl">

في حال إلغاء الدفع، سيُطلَق الاستثناء `InvalidPaymentException` لمحاكاة فشل التحقق لدى البوابة.

يمكن ضبط سلوك المشغّل من خلال حقيبة التفاصيل (detail bag) في `Invoice`.

- ###### `available parameters`

</div>

```php
$invoice->detail([
    // setting this value will cause `purchase` method to throw an `PurchaseFailedException` 
    // to simulate when a gateway can not initialize the payment.
        'failedPurchase' => 'custom message to decribe the error',

    // Setting this parameter will be shown in payment form.
        'orderId' => 4444,
]);
```

<div dir="rtl">

- ###### `appearance`

يمكن تخصيص مظهر نموذج الدفع عبر خيارات إعداد المشغّل `local` في الملف `payment.php`.

</div>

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

<div dir="rtl">

<a name="testing"></a>
## الاختبارات

يُفحص كل pull request وكل push إلى الفرع `master` بواسطة [GitHub Actions][link-actions]: تُشغَّل مجموعة الاختبارات على
PHP 8.4 و8.5 (مع أدنى وأعلى إصدارات الاعتماديات المدعومة)، ويُفحص نمط كتابة الكود باستخدام PHP_CodeSniffer، وتُحلَّل
الشيفرة المصدرية باستخدام PHPStan، كما تُقاس نسبة تغطية الكود في مجموعة الاختبارات، ويجب أن تبقى فوق 75%.

تُختبر المشغّلات دون الاتصال بالشبكة: إذ تُجيب مجموعة الاختبارات عن طلبات HTTP التي ترسلها المشغّلات من طابور (queue)
من الاستجابات المُعدّة مسبقًا، وتتحقق في أثناء ذلك من الطلبات التي ترسلها.

يمكنك تشغيل الفحوصات نفسها محليًا، إذا كان PHP وComposer مثبّتَين على جهازك:

</div>

```bash
composer install

composer test           # run the test suite
composer test-coverage  # run the test suite and report code coverage
composer check-style    # check the coding style
composer fix-style      # fix the coding style where possible
composer analyse        # run static analysis
composer ci             # run all of the checks above
```

<div dir="rtl">

وإذا كنت تفضّل عدم تثبيت PHP على جهازك، فإن الملفين `Dockerfile` و`Makefile` المرفقين مع الحزمة يُشغّلان كل شيء داخل
حاوية (container):

</div>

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

<div dir="rtl">

يمكن استخدام إصدار آخر من PHP عبر `make test PHP_VERSION=8.5`.

<a name="change-log"></a>
## سجل التغييرات

يُرجى الاطلاع على [CHANGELOG](CHANGELOG.md) لمزيد من المعلومات حول ما تغيّر مؤخرًا.

<a name="contributing"></a>
## المساهمة

يُرجى الاطلاع على [CONTRIBUTING](CONTRIBUTING.md) و[CONDUCT](CONDUCT.md) لمعرفة التفاصيل.

<a name="security"></a>
## الأمان

إذا اكتشفت أي مشكلة تتعلق بالأمان، يُرجى مراسلة khanzadimahdi@gmail.com عبر البريد الإلكتروني بدلًا من استخدام متتبّع المشكلات (issue tracker).

<a name="credits"></a>
## الشكر والتقدير

- [Mahdi khanzadi][link-author]
- [جميع المساهمين][link-contributors]

<a name="license"></a>
## الترخيص

الحزمة مرخّصة بموجب رخصة MIT (The MIT License). يُرجى الاطلاع على [ملف الترخيص](LICENSE.md) لمزيد من المعلومات.

</div>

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
