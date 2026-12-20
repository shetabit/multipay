<p align="center"><img src="resources/images/payment.png?raw=true"></p>

<a name="php-payment-gateway"></a>
# PHP पेमेंट गेटवे

[![Software License][ico-license]](LICENSE.md)
[![Latest Version on Packagist][ico-version]][link-packagist]
[![Total Downloads on Packagist][ico-download]][link-packagist]
[![Tests][ico-tests]][link-tests]
[![Code Style][ico-code-style]][link-code-style]
[![Static Analysis][ico-static-analysis]][link-static-analysis]
[![Code Coverage][ico-coverage]][link-coverage]

यह पेमेंट गेटवे इंटीग्रेशन के लिए एक PHP पैकेज है। यह पैकेज `PHP 8.4+` को सपोर्ट करता है।

अगर आपको यह पैकेज पसंद आए, तो [मुझे डोनेट करें](https://yekpay.me/mahdikhanzadi) :sunglasses: :bowtie:

**Laravel** के साथ इंटीग्रेशन के लिए आप [shetabit/payment](https://github.com/shetabit/payment) पैकेज इस्तेमाल कर सकते हैं।

> यह पैकेज कई ड्राइवरों (drivers) के साथ काम करता है। अगर आपको अपना ड्राइवर [मौजूदा ड्राइवरों की सूची](#list-of-available-drivers) (नीचे दी गई सूची) में न मिले, तो आप कस्टम ड्राइवर भी बना सकते हैं।

- [داکیومنت فارسی][link-fa]
- [English documents][link-en]
- [中文文档][link-zh]
- [Türkçe belgeler][link-tr]
- [الوثائق العربية][link-ar]
- [हिन्दी दस्तावेज़][link-hi]

<a name="list-of-contents"></a>
# विषय सूची

- [PHP पेमेंट गेटवे](#php-payment-gateway)
- [विषय सूची](#list-of-contents)
- [उपलब्ध ड्राइवरों की सूची](#list-of-available-drivers)
  - [इंस्टॉलेशन](#install)
  - [कॉन्फ़िगरेशन](#configure)
  - [इस्तेमाल कैसे करें](#how-to-use)
    - [इनवॉइस के साथ काम करना](#working-with-invoices)
    - [इनवॉइस पर्चेज़ करना](#purchase-invoice)
    - [इनवॉइस का पेमेंट करना](#pay-invoice)
    - [पेमेंट वेरिफ़ाई करना](#verify-payment)
    - [लंबे समय तक चलने वाले ऐप्लिकेशन](#long-running-applications)
    - [वैकल्पिक फ़ीचर्स](#optional-features)
    - [उपयोगी मेथड्स](#useful-methods)
    - [कस्टम ड्राइवर बनाना:](#create-custom-drivers)
    - [इवेंट्स](#events)
  - [लोकल ड्राइवर (डेवलपमेंट के लिए)](#local-driver)
  - [टेस्टिंग](#testing)
  - [चेंज लॉग](#change-log)
  - [योगदान](#contributing)
  - [सुरक्षा](#security)
  - [क्रेडिट्स](#credits)
  - [लाइसेंस](#license)

<a name="list-of-available-drivers"></a>
# उपलब्ध ड्राइवरों की सूची

- [aqayepardakht](https://aqayepardakht.ir/) :heavy_check_mark:
- [asanpardakht](https://asanpardakht.ir/) :heavy_check_mark:
- [atipay](https://www.atipay.net/) :heavy_check_mark:
- [azkiVam (किस्तों में पेमेंट)](https://www.azkivam.com/) :heavy_check_mark:
- [bajet (Bajet / JETPAY क्रेडिट पेमेंट)](src/Drivers/Bajet/README.md) :heavy_check_mark:
- [behpardakht (mellat)](http://www.behpardakht.com/) :heavy_check_mark:
- [bitpay](https://bitpay.ir/) :heavy_check_mark:
- [cryptomus](https://cryptomus.com/) :heavy_check_mark:
- [daracard](https://daracard.co/) :heavy_check_mark:
- [digify](https://digify.ir/) :heavy_check_mark:
- [digipay](https://www.mydigipay.com/) :heavy_check_mark:
- [etebarino (किस्तों में पेमेंट)](https://etebarino.com/) :heavy_check_mark:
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
- [torobpay (किस्तों में पेमेंट)](https://torobpay.com/) :heavy_check_mark:
- [vandar](https://vandar.io/) :heavy_check_mark:
- [vibe (credit payment)](src/Drivers/Vibe/README.md) :heavy_check_mark:
- [xendit](https://xendit.co/) :heavy_check_mark:
- [yekpay](https://yekpay.com/) :heavy_check_mark:
- [zarinpal](https://www.zarinpal.com/) :heavy_check_mark:
- [zibal](https://www.zibal.ir/) :heavy_check_mark:

- बाकी ड्राइवरों पर काम चल रहा है।

**`pull requests` बनाकर नीचे दिए गए गेटवे जोड़ने में मेरी मदद करें**

- authorize
- 2checkout
- braintree
- payU
- amazon payments
- wepay
- payoneer
- paysimple

> अगर आपका ड्राइवर इस सूची में नहीं है, तो आप अपना कस्टम ड्राइवर खुद बना सकते हैं। इसके लिए `Create custom drivers` (कस्टम ड्राइवर बनाना) सेक्शन पढ़ें।

<a name="install"></a>
## इंस्टॉलेशन

Composer के ज़रिए

```bash
composer require shetabit/multipay
```

<a name="configure"></a>
## कॉन्फ़िगरेशन

a. `config/payment.php` को अपने प्रोजेक्ट में किसी जगह कॉपी करें। (यह फ़ाइल आपको `vendor/shetabit/multipay/config/payment.php` पाथ पर भी मिल जाएगी।)

b. कॉन्फ़िग फ़ाइल में आप `default driver` सेट कर सकते हैं, जो आपके सभी पेमेंट्स के लिए इस्तेमाल होगा। आप रनटाइम पर ड्राइवर बदल भी सकते हैं।

तय करें कि आप अपनी ऐप्लिकेशन में कौन-सा गेटवे इस्तेमाल करना चाहते हैं, और फिर उसे डिफ़ॉल्ट ड्राइवर बना दें, ताकि आपको उसे हर जगह न बताना पड़े। वैसे, आप एक ही प्रोजेक्ट में कई गेटवे भी इस्तेमाल कर सकते हैं।

```php
// Eg. if you want to use zarinpal.
'default' => 'zarinpal',
```

फिर drivers ऐरे में उस गेटवे के क्रेडेंशियल्स भरें।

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

c. `Payment` क्लास का इंस्टेंस बनाएँ और नीचे दिखाए गए तरीके से **उसे कॉन्फ़िग पास करें**:

```php
    use Shetabit\Multipay\Payment;

    // load the config file from your project
    $paymentConfig = require('path/to/payment.php');

    $payment = new Payment($paymentConfig);
```

<a name="how-to-use"></a>
## इस्तेमाल कैसे करें

आपका `Invoice` आपके पेमेंट की डिटेल्स रखता है, इसलिए सबसे पहले हम `Invoice` क्लास की बात करेंगे।

<a name="working-with-invoices"></a>
#### इनवॉइस के साथ काम करना

कुछ भी करने से पहले आपको `Invoice` क्लास से एक इनवॉइस बनाना होगा।

अपने कोड में इसे इस तरह इस्तेमाल करें:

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

उपलब्ध मेथड्स:

- `uuid`: इनवॉइस की यूनिक आईडी सेट करता है
- `getUuid`: इनवॉइस की मौजूदा यूनिक आईडी रिटर्न करता है
- `detail`: इनवॉइस में कुछ कस्टम डिटेल्स जोड़ता है
- `getDetails`: सभी कस्टम डिटेल्स रिटर्न करता है
- `amount`: इनवॉइस की राशि (amount) सेट करता है
- `getAmount`: इनवॉइस की राशि रिटर्न करता है
- `transactionId`: इनवॉइस के पेमेंट की ट्रांज़ैक्शन आईडी (transaction id) सेट करता है
- `getTransactionId`: पेमेंट की ट्रांज़ैक्शन आईडी रिटर्न करता है
- `referenceId`: वेरिफ़ाई हो चुके पेमेंट को गेटवे से मिली रेफ़रेंस आईडी (reference id) सेट करता है; इसे ट्रांज़ैक्शन आईडी के बाद सेट करें
- `getReferenceId`: रेफ़रेंस आईडी रिटर्न करता है
- `via`: वह ड्राइवर सेट करता है, जिससे इनवॉइस का पेमेंट होगा
- `getDriver`: ड्राइवर रिटर्न करता है

कुछ गेटवे पेमेंट की ऑर्डर आईडी के रूप में सिर्फ़ नंबर लेते हैं: asanpardakht, behpardakht, etebarino, fanavacard,
gooyapay, nextpay, parsian, pasargad, pna, refah, sadad, snapppay और yekpay। अगर इनवॉइस का uuid ज़्यादा से ज़्यादा 18 अंकों
की पूरी संख्या हो, तो इन्हें वह ज्यों का त्यों मिलता है; बाकी हर uuid इन्हें उससे बनी 15 अंकों की एक संख्या के रूप में मिलता है, जो हर
बार एक जैसी होती है। ड्राइवर इनवॉइस का uuid कभी नहीं बदलते। गेटवे पर अपनी ही आईडी देखने के लिए इनवॉइस को एक न्यूमेरिक uuid
दें, और हर पेमेंट के लिए एक नया: इनमें से कई गेटवे ऐसी ऑर्डर आईडी को मना कर देते हैं, जिसे वे पहले देख चुके हों, भले ही उसका
पेमेंट फ़ेल हो गया हो।

```php
$invoice->uuid(1234); // For example the id of the payment in your database.
```

<a name="purchase-invoice"></a>
#### इनवॉइस पर्चेज़ करना

इनवॉइस का पेमेंट करने के लिए हमें पेमेंट की transactionId चाहिए।
ट्रांज़ैक्शन आईडी पाने के लिए हम इनवॉइस को पर्चेज़ (purchase) करते हैं:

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
#### इनवॉइस का पेमेंट करना

इनवॉइस पर्चेज़ करने के बाद हम यूज़र को बैंक के पेमेंट पेज पर रीडायरेक्ट कर सकते हैं:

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

जब गेटवे पेमेंट को मना कर देता है, तो `purchase()` एक `PurchaseFailedException` थ्रो करता है। Pasargad पेमेंट को सिर्फ़
`pay()` में रजिस्टर करता है, इसलिए उसके मामले में यह एक्सेप्शन `pay()` से थ्रो होता है।

<a name="verify-payment"></a>
#### पेमेंट वेरिफ़ाई करना

पेमेंट पूरा होने के बाद बैंक यूज़र को आपकी वेबसाइट पर वापस रीडायरेक्ट करता है। तब यह पक्का करने के लिए कि `invoice` का **पेमेंट हो चुका है**, आपको **अपना पेमेंट वेरिफ़ाई करना होगा**।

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

पेमेंट वेरिफ़ाई न होने पर हर ड्राइवर `InvalidPaymentException` थ्रो करता है। दो खास एक्सेप्शन इसे एक्सटेंड करते हैं, इसलिए
उनमें फ़र्क करने के लिए उन्हें पहले कैच करें:

- `PreviouslyVerifiedException`: गेटवे इस पेमेंट को पहले ही वेरिफ़ाई कर चुका है, जैसे जब पेमेंट करने वाला कॉलबैक पेज
  रीलोड कर दे (bajet, nano, novinopay, payping और zibal)।
- `TimeoutException`: गेटवे ने जवाब नहीं दिया, इसलिए यह पता नहीं कि उसने पेमेंट वेरिफ़ाई किया या नहीं (snapppay), गेटवे
  अभी पेमेंट वेरिफ़ाई कर रहा है और आपसे उसे दोबारा वेरिफ़ाई करने को कहता है (payping), या Nano नेटवर्क ने अभी तक पेमेंट
  कन्फ़र्म नहीं किया है (nano)।

<a name="long-running-applications"></a>
#### लंबे समय तक चलने वाले ऐप्लिकेशन

RoadRunner, Swoole, worker mode में FrankenPHP और Laravel Octane एक ही PHP प्रोसेस में कई रिक्वेस्ट हैंडल करते हैं।
पैकेज इन रिक्वेस्ट्स के बीच अपनी कोई स्टेट नहीं रखता, इसलिए दो नियम काफ़ी हैं:

- हर पेमेंट के लिए एक `Payment` बनाइए, और किसी एक को कभी भी रिक्वेस्ट्स के बीच शेयर मत कीजिए: यह उस पेमेंट का
  इनवॉइस, ड्राइवर और लिसनर्स रखता है जिस पर यह काम कर रहा है।
- `verify()` से पहले पेमेंट को वह रिक्वेस्ट दीजिए जिसके साथ गेटवे ने पेमेंट करने वाले को वापस भेजा। वरना ड्राइवर
  सुपर ग्लोबल्स पढ़ते हैं, जिनमें मौजूदा रिक्वेस्ट सिर्फ़ वहीं होती है जहाँ PHP हर रिक्वेस्ट के लिए नए सिरे से शुरू
  होता है, जैसे PHP-FPM।

```php
use Shetabit\Multipay\Request;

// a PSR-7 request, like the one a RoadRunner worker receives
$payment->request(Request::fromPsr($request));

// or the query string and the body of any other request, like Laravel's
$payment->request(new Request($request->query(), $request->post()));

$receipt = $payment->amount(1000)->transactionId($transactionId)->verify();
```

<a name="optional-features"></a>
#### वैकल्पिक फ़ीचर्स

पर्चेज़, पेमेंट और वेरिफ़िकेशन के अलावा कुछ गेटवे और भी काम कर सकते हैं: किसी पेमेंट की स्थिति पता करना, उसे सेटल करना, उसका रिफ़ंड करना, वगैरह।
ये ड्राइवरों के वैकल्पिक फ़ीचर्स (optional features) हैं। हर फ़ीचर `Shetabit\Multipay\Constants\Feature` enum का एक केस है,
साथ ही `Shetabit\Multipay\Contracts` में एक छोटा कॉन्ट्रैक्ट, जिसे ड्राइवर इम्प्लीमेंट करता है, और `Payment` का उसी नाम वाला एक मेथड भी।

| फ़ीचर | `Payment` मेथड | कॉन्ट्रैक्ट | यह क्या करता है | ड्राइवर |
|---|---|---|---|---|
| `Feature::INQUIRY` | `inquiry(): Inquiry` | `Inquirable` | गेटवे से पेमेंट की स्थिति पूछता है, उसमें कोई बदलाव किए बिना। | bajet, snapppay, torobpay, xendit, zarinpal |
| `Feature::CHECK_ELIGIBILITY` | `checkEligibility(): Eligibility` | `EligibilityCheckable` | पर्चेज़ से पहले गेटवे से पूछता है कि क्या इनवॉइस की राशि का पेमेंट उस गेटवे से हो सकता है। | snapppay, torobpay |
| `Feature::SETTLE` | `settle(): ReceiptInterface` | `Settleable` | वेरिफ़ाई हो चुके पेमेंट को सेटल करता है। यह उन गेटवे के लिए है, जो इसके बिना पेमेंट पूरा नहीं करते, जैसे सामान डिलीवर हो जाने के बाद। | digipay, snapppay, torobpay |
| `Feature::CANCEL` | `cancel(): ReceiptInterface` | `Cancelable` | पूरे पेमेंट को कैंसल करता है। | asanpardakht, snapppay, torobpay |
| `Feature::REFUND` | `refund(int\|float\|null $amount = null): ReceiptInterface` | `Refundable` | पेमेंट में से दी गई राशि पेमेंट करने वाले को लौटाता है; कोई राशि न दी जाए, तो पूरी राशि लौटाता है। जो गेटवे सिर्फ़ पूरी राशि लौटा सकता है, वह कोई दूसरी राशि स्वीकार नहीं करता: `supportsPartialRefunds()` बताता है कि ड्राइवर राशि का कुछ हिस्सा लौटा सकता है या नहीं। | asanpardakht, digipay, snapppay, torobpay, zarinpal |
| `Feature::UPDATE` | `update(): ReceiptInterface` | `Updatable` | सेटल हो चुके पेमेंट का बदला हुआ ऑर्डर गेटवे को भेजता है, जैसे तब, जब पेमेंट करने वाले ने कोई आइटम लौटा दिया हो। | snapppay, torobpay |

<a name="check-a-feature-before-you-use-it"></a>
##### इस्तेमाल से पहले फ़ीचर की जाँच करें

हर ड्राइवर हर फ़ीचर को सपोर्ट नहीं करता, और हो सकता है कि आगे चलकर आपके पेमेंट्स का ड्राइवर बदल जाए। इसलिए पहले पेमेंट ऑब्जेक्ट से पूछ लें:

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

`supports()`, `features()` और `supportsPartialRefunds()` सिर्फ़ ड्राइवर की क्लास को देखते हैं: वे ड्राइवर का ऑब्जेक्ट नहीं बनाते,
इसलिए गेटवे को कभी कोई रिक्वेस्ट नहीं भेजते।

जिस फ़ीचर को ड्राइवर सपोर्ट नहीं करता, उसे इस्तेमाल करने पर गेटवे को कुछ भी भेजे जाने से पहले ही
`Shetabit\Multipay\Exceptions\FeatureNotSupportedException` (एक `BadMethodCallException`) थ्रो होता है। जब गेटवे किसी फ़ीचर को
मना कर देता है, तो मेथड गेटवे के मैसेज के साथ `InvalidPaymentException` थ्रो करता है। `refund()` हर नाकामी पर
`InvalidRefundException` थ्रो करता है, जो `InvalidPaymentException` को एक्सटेंड करता है, ताकि आप नाकाम रिफ़ंड को अलग से कैच कर सकें।

<a name="use-a-feature"></a>
##### फ़ीचर का इस्तेमाल

फ़ीचर इनवॉइस में रखी आईडी के ज़रिए पेमेंट को ढूँढता है:

- **ट्रांज़ैक्शन आईडी (transaction id)**: पर्चेज़ के समय गेटवे से मिली आईडी, जिसे आप इनवॉइस पर्चेज़ करते समय स्टोर करते हैं।
- **रेफ़रेंस आईडी (reference id)**: वेरिफ़िकेशन के समय गेटवे से पेमेंट को मिली आईडी, यानी रसीद (receipt) की रेफ़रेंस आईडी।
  `verify()` इसे इनवॉइस में रख लेता है, इसलिए वेरिफ़िकेशन के ठीक बाद इस्तेमाल होने वाले फ़ीचर को और कुछ नहीं चाहिए। किसी फ़ीचर को
  बाद में इस्तेमाल करने के लिए, वेरिफ़िकेशन के बाद इसे स्टोर करें और `referenceId()` से इसे वापस दें। कोई दूसरी
  ट्रांज़ैक्शन आईडी सेट करने पर पिछले पेमेंट की रेफ़रेंस आईडी हट जाती है, इसलिए रेफ़रेंस आईडी को ट्रांज़ैक्शन आईडी के बाद दें।
- **इनवॉइस की राशि और डिटेल्स**, उन फ़ीचर्स के लिए जिन्हें इनकी ज़रूरत होती है (नीचे ड्राइवरों से जुड़े नोट्स देखें)।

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

`inquiry()` एक `Inquiry` रिटर्न करता है। इसका `getStatus()` मेथड `Shetabit\Multipay\Constants\PaymentStatus` enum का एक केस देता है,
जो हर ड्राइवर के लिए एक जैसा है: `PENDING`, `PAID`, `VERIFIED`, `SETTLED`, `CANCELED`, `REFUNDED`,
`FAILED` या `UNKNOWN`। इसकी डिटेल्स में गेटवे का जवाब ज्यों का त्यों रहता है।
`VERIFIED` पेमेंट को अब भी `settle()` का इंतज़ार रहता है। `SETTLED` पेमेंट पूरा हो चुका है: जिस गेटवे में सेटलमेंट
नहीं होता, वह वेरिफ़ाई हो चुके पेमेंट को `SETTLED` बताता है।
`REFUNDED` पेमेंट की पूरी राशि या उसका कुछ हिस्सा, सेटलमेंट से पहले या बाद में, पेमेंट करने वाले को लौटा दिया गया है।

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

`checkEligibility()` एक `Eligibility` रिटर्न करता है (`isEligible()`, `getTitle()`, `getDescription()`, और इसकी डिटेल्स में
गेटवे का जवाब)। बाकी फ़ीचर्स `verify()` की तरह एक रसीद रिटर्न करते हैं, जिसकी डिटेल्स में गेटवे का जवाब होता है।

<a name="notes-on-the-drivers"></a>
##### ड्राइवरों से जुड़े नोट्स

- **asanpardakht**: `verify()` खुद ही पेमेंट को सेटल कर देता है। `refund()` और `cancel()` रेफ़रेंस आईडी इस्तेमाल करते हैं, जो
  गेटवे का `payGateTranID` है। `refund()` पूरे पेमेंट को रिवर्स करता है, इसलिए कोई दूसरी राशि स्वीकार नहीं करता।
- **bajet**: `inquiry()` ट्रांज़ैक्शन आईडी इस्तेमाल करता है, और पेमेंट को सेटल नहीं करता।
- **digipay**: पर्चेज़ के लिए पेमेंट करने वाले का मोबाइल नंबर `phone`, `cellphone` या `mobile` डिटेल में चाहिए। `providerId` डिटेल
  से पर्चेज़ का providerId तय होता है; यह डिटेल न हो, तो इनवॉइस का uuid भेजा जाता है। `verify()` कॉलबैक के ट्रैकिंग कोड के साथ
  `providerId` डिटेल भेजता है, और यह डिटेल न हो, तो कॉलबैक का providerId भेजता है। `verify()` को इनवॉइस की राशि चाहिए:
  दूसरी राशि वाला कॉलबैक वेरिफ़ाई नहीं होता, इसलिए Digipay 3 मिनट बाद उसका पेमेंट रिवर्स कर देता है; दूसरी राशि वाला जवाब भी
  एक्सेप्शन थ्रो करता है, हालाँकि Digipay उस पेमेंट को वेरिफ़ाई कर चुका होता है और उसकी राशि रिफ़ंड करनी पड़ती है। फ़ीचर्स
  रेफ़रेंस आईडी (ट्रैकिंग कोड) इस्तेमाल करते हैं और उन्हें `type` डिटेल चाहिए, यानी उस टिकट का टाइप, जो गेटवे आपके कॉलबैक को
  भेजता है: `$payment->detail('type', $type)`। बिना राशि के `refund()` पर्चेज़ को रिवर्स करता है, जिससे पूरी राशि लौट जाती है,
  और `providerId` डिटेल भेजता है, और यह डिटेल न हो, तो ट्रांज़ैक्शन आईडी भेजता है। राशि के साथ `refund()` उस राशि के लिए रिफ़ंड
  रिक्वेस्ट भेजता है, और उसे `providerId` डिटेल चाहिए: रिफ़ंड की अपनी अलग आईडी, पर्चेज़ का providerId नहीं। `settle()` Digipay
  को बताता है कि सामान डिलीवर हो चुका है: उसे `invoiceNumber`, `deliveryDate` और `products` डिटेल्स भी चाहिए, और यह सिर्फ़
  टाइप 5 और 13 वाले टिकटों के लिए काम करता है।
  `deliveryDate` एक `DateTimeInterface` है, या `Y-m-d` फ़ॉर्मैट की तारीख, जो रिक्वेस्ट के समय का वक़्त लेती है; Digipay को यह
  epoch मिलीसेकंड में मिलती है।
- **snapppay**: पेमेंट को उसके वेरिफ़िकेशन के बाद सेटल करें; उससे पहले `refund()` उसकी पूरी राशि लौटाता है। `update()` पर्चेज़ की तरह ही
  इनवॉइस की राशि और उसकी `cartList` डिटेल भेजता है, साथ ही वैकल्पिक `discountAmount` और `externalSourceAmount` डिटेल्स भी।
- **torobpay**: फ़ीचर्स ट्रांज़ैक्शन आईडी इस्तेमाल करते हैं। `refund()` पूरी राशि लौटाता है और सिर्फ़ वेरिफ़िकेशन से पहले काम करता
  है; उसके बाद पेमेंट
  को `cancel()` से कैंसल करें। `update()` सिर्फ़ राशि घटा सकता है और डिस्काउंट वाले ऑर्डर को स्वीकार नहीं करता: वह पर्चेज़
  की तरह ही इनवॉइस की राशि और उसकी `cartItems` डिटेल भेजता है। पर्चेज़ के लिए `optionalField` डिटेल में `address`,
  `postalCode`, `customer_full_name`, `city`, `province` और `registration_phone_number` keys ज़रूरी हैं; यह डिटेल
  वैकल्पिक `discountAmount` और `externalSourceAmount` भी लेती है। `inquiry()` TorobPay के `REVERT` स्टेटस को
  `PaymentStatus::FAILED` बताता है, क्योंकि TorobPay फ़ेल, रिवर्स और कैंसल हुए ऑर्डर को एक जैसा बताता है।
- **xendit**: फ़ीचर्स ट्रांज़ैक्शन आईडी इस्तेमाल करते हैं।
- **zarinpal**: `inquiry()` और `refund()` हर मोड में ट्रांज़ैक्शन आईडी (पेमेंट की authority) इस्तेमाल करते हैं। `refund()` पूरी
  राशि लौटाता है, और Zarinpal ऐसा पेमेंट होने के 30 मिनट के अंदर ही करने देता है, और वह भी तभी, जब आपके सर्वर का IP एड्रेस Zarinpal पैनल में
  टर्मिनल पर सेट हो। `inquiry()` सिर्फ़ पेमेंट की स्थिति बताता है: इसे `verify()` की जगह कभी इस्तेमाल न करें।

<a name="keep-your-code-ready-for-another-driver"></a>
##### अपने कोड को दूसरे ड्राइवर के लिए तैयार रखें

फ़ीचर्स इस तरह बनाए गए हैं कि आप बाद में अपना कोड दोबारा लिखे बिना किसी दूसरे ड्राइवर पर स्विच कर सकें:

- किसी फ़ीचर को इस्तेमाल करने से पहले `supports()` से जाँच लें, या `FeatureNotSupportedException` को कैच करें, ताकि जिस ड्राइवर में
  वह फ़ीचर नहीं है, वह आपका फ़्लो न तोड़े।
- किसी पेमेंट का कुछ हिस्सा रिफ़ंड करने से पहले `supportsPartialRefunds()` से जाँच लें: ज़्यादातर गेटवे सिर्फ़ पूरी राशि लौटाते हैं।
- हर पेमेंट का ड्राइवर, ट्रांज़ैक्शन आईडी और रेफ़रेंस आईडी स्टोर करें: बाद की किसी रिक्वेस्ट में फ़ीचर्स को इनकी ज़रूरत पड़ती है, ड्राइवर
  चाहे कोई भी हो।
- अपने फ़ैसले `Inquiry::getStatus()` और `PaymentStatus` के केसों के आधार पर लें, डिटेल्स के आधार पर नहीं: हर गेटवे की डिटेल्स अलग
  होती हैं।
- राशि इनवॉइस की करेंसी में दें, जैसा कि पूरे पैकेज में होता है: ड्राइवर उसे अपने गेटवे के लिए कन्वर्ट कर लेते हैं।
- पर्चेज़ के दौरान `PurchaseFailedException` को कैच करें, और वेरिफ़िकेशन और फ़ीचर्स के दौरान `InvalidPaymentException` को: गेटवे के
  मना करने पर हर ड्राइवर यही एक्सेप्शन थ्रो करता है।

<a name="useful-methods"></a>
#### उपयोगी मेथड्स

- ###### `callbackUrl`: इससे रनटाइम पर callbackUrl बदला जा सकता है।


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
- ###### `amount`: आप इनवॉइस की राशि सीधे सेट कर सकते हैं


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
- ###### `via`: रनटाइम पर ड्राइवर बदलें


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
- ###### `config`: रनटाइम पर ड्राइवर के कॉन्फ़िग सेट करें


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
- `custom fileds`: गेटवे के कस्टम फ़ील्ड्स इस्तेमाल करें (सभी गेटवे यह फ़ीचर सपोर्ट नहीं करते)
  SEP गेटवे 4 कस्टम फ़ील्ड्स तक सपोर्ट करता है, और हर फ़ील्ड की वैल्यू 50 कैरेक्टर तक की स्ट्रिंग हो सकती है।
  ये कस्टम फ़ील्ड्स सिर्फ़ यूज़र के पैनल में रिपोर्ट देखते समय दिखते हैं।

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
- `jibit details`: jibit ड्राइवर पर्चेज़ के साथ इनवॉइस की ये डिटेल्स भी भेजता है, और ये सभी वैकल्पिक हैं।
  पेमेंट करने वाले की जो जाँचें Jibit ने आपके अकाउंट के लिए चालू नहीं की हैं, उन्हें वह अनदेखा कर देता है।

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
#### कस्टम ड्राइवर बनाना:

सबसे पहले आपको drivers ऐरे में अपने ड्राइवर का नाम जोड़ना होगा। साथ ही, आप जो भी कॉन्फ़िग पैरामीटर चाहें, उन्हें भी यहाँ दे सकते हैं।

```php
'drivers' => [
    'zarinpal' => [...],
    'my_driver' => [
        ... // Your Config Params here.
    ]
]
```

अब आपको एक ड्राइवर मैप क्लास (Driver Map Class) बनानी होगी, जिसका इस्तेमाल इनवॉइस का पेमेंट करने के लिए होगा।
अपने ड्राइवर में आपको बस `Shetabit\Multipay\Abstracts\Driver` को एक्सटेंड करना है।

उदाहरण के लिए, आपने एक क्लास बनाई: `App\Packages\Multipay\Driver\MyDriver`।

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

यह क्लास बनाने के बाद आपको इसे `payment.php` कॉन्फ़िग फ़ाइल के `map` सेक्शन में दर्ज करना होगा।

```php
'map' => [
    ...
    'my_driver' => App\Packages\Multipay\Driver\MyDriver::class,
]
```

**नोट:** ध्यान रखें कि `map` ऐरे की key और `drivers` ऐरे की key बिल्कुल एक जैसी हों।

किसी [वैकल्पिक फ़ीचर](#optional-features) को सपोर्ट करने के लिए, अपने ड्राइवर में उसका कॉन्ट्रैक्ट इम्प्लीमेंट करें। `supports()`,
`features()` और `Payment` के मेथड्स उसे अपने-आप पहचान लेते हैं।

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

अपने ड्राइवर के बाकी मेथड्स को `protected` या `private` रखें। अगर कोई public मेथड सिर्फ़ एक ही ड्राइवर में हो, तो वह आपके यूज़र्स के
कोड को उसी ड्राइवर से बाँध देता है। अगर आपका गेटवे कुछ ऐसा कर सकता है जो अभी तक किसी फ़ीचर में शामिल नहीं है, तो कृपया एक इश्यू
खोलें, ताकि उसके लिए हर ड्राइवर पर लागू होने वाला एक फ़ीचर जोड़ा जा सके।

अगर आपका गेटवे ऑर्डर आईडी के रूप में सिर्फ़ नंबर लेता है, तो इनवॉइस के uuid की जगह `$this->numericUuid()` भेजें।
uuid को कभी न बदलें: जिस ऐप्लिकेशन ने इसे दिया है, उसे यह वापस चाहिए।

`refund()` की हर नाकामी पर `InvalidRefundException` थ्रो करें। `requireReferenceId()` उस
एक्सेप्शन की क्लास लेता है जिसे वह थ्रो करता है, जो डिफ़ॉल्ट रूप से `InvalidPaymentException` है। अगर आपका गेटवे किसी पेमेंट की
सिर्फ़ पूरी राशि लौटा सकता है, तो `supportsPartialRefunds()` से `false` लौटाएँ और `refund()` में सबसे पहले
`$this->requireWholeRefund($amount)` कॉल करें: यह कोई भी रिक्वेस्ट भेजने से पहले किसी दूसरी राशि के लिए `InvalidRefundException` थ्रो
करता है।

<a name="events"></a>
#### इवेंट्स:

**सूचना 1:** इवेंट लिसनर्स उसी पेमेंट के होते हैं जिसमें उन्हें जोड़ा गया है। हर पेमेंट को सुनने के लिए उन्हें
वहीं जोड़िए जहाँ आपकी ऐप अपने पेमेंट्स बनाती है।

**सूचना 2:** अगर आप चाहते हैं कि आपके लिसनर्स सही से काम करें, तो टारगेट इवेंट के डिस्पैच होने से पहले उन्हें सब्सक्राइब करना **ज़रूरी** है।

---

आप 3 इवेंट्स को लिसन कर सकते हैं:

1. **purchase**
2. **pay**
3. **verify**

- **purchase**: यह इवेंट तब होता है, जब कोई इनवॉइस पर्चेज़ होता है (इनवॉइस का पर्चेज़ सफलतापूर्वक पूरा होने के बाद)।

```php
// add purchase event listener
$payment->addPurchaseListener(function($driver, $invoice) {
    echo $driver;
    echo $invoice;
});
```

- **pay**: यह इवेंट तब होता है, जब कोई इनवॉइस पेमेंट के लिए तैयार होता है।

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

- **verify**: यह इवेंट तब होता है, जब कोई इनवॉइस सफलतापूर्वक वेरिफ़ाई हो जाता है।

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
## लोकल ड्राइवर

`Local` ड्राइवर डेवलपमेंट के लिए किसी असली गेटवे के पेमेंट फ़्लो को सिम्युलेट कर सकता है।

पेमेंट को किसी भी दूसरे ड्राइवर की तरह शुरू किया जा सकता है:

```php
$invoice = (new Invoice)->amount(10000);
$payment->via('local')->purchase($invoice, function($driver, $transactionId) {
    // a fake transaction ID is generated and returned.
})->pay()->render();
```

<p align="center"><img src="resources/images/local-form.png?raw=true"></p>

`render()` मेथड को कॉल करने पर एक `HTML` फ़ॉर्म रेंडर होता है, जिसमें **Accept** और **Cancel** बटन होते हैं। ये बटन असली पेमेंट गेटवे के संबंधित ऐक्शन को सिम्युलेट करते हैं और तय किए गए कॉलबैक URL पर रीडायरेक्ट करते हैं।
रीडायरेक्ट किए गए URL की query में `transactionId` पैरामीटर हमेशा मौजूद रहेगा।

कॉलबैक रिक्वेस्ट मिलने के बाद पेमेंट को वेरिफ़ाई किया जा सकता है।

```php
$receipt = $payment->via('local')->verify();
```

पेमेंट सफल होने पर `$receipt` में ये पैरामीटर होंगे:

```php
[
'orderId' => // fake order number 
'traceNo' => // fake trace number (this should be stored in databse)
'referenceNo' => // generated transaction ID in `purchase` method callback
'cardNo' => // fake last four digits of card 
]
```

पेमेंट कैंसल होने पर, गेटवे के फ़ेल हुए वेरिफ़िकेशन को सिम्युलेट करने के लिए `InvalidPaymentException` थ्रो होगा।

ड्राइवर के व्यवहार को `Invoice` के डिटेल बैग (detail bag) के ज़रिए कॉन्फ़िगर किया जा सकता है।

- ###### `available parameters` (उपलब्ध पैरामीटर)

```php
$invoice->detail([
    // setting this value will cause `purchase` method to throw an `PurchaseFailedException` 
    // to simulate when a gateway can not initialize the payment.
        'failedPurchase' => 'custom message to decribe the error',

    // Setting this parameter will be shown in payment form.
        'orderId' => 4444,
]);
```

- ###### `appearance` (रूप-रंग)

पेमेंट फ़ॉर्म के रूप-रंग को `payment.php` फ़ाइल में `local` ड्राइवर के कॉन्फ़िग पैरामीटर के ज़रिए कस्टमाइज़ किया जा सकता है।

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
## टेस्टिंग

हर पुल रिक्वेस्ट और `master` पर होने वाले हर पुश की जाँच [GitHub Actions][link-actions] से होती है: टेस्ट सूट PHP 8.4 और 8.5 पर
चलता है (सपोर्टेड डिपेंडेंसीज़ के सबसे पुराने और सबसे नए, दोनों वर्ज़न के साथ), कोडिंग स्टाइल की जाँच PHP_CodeSniffer से होती है,
सोर्स कोड का स्टैटिक एनालिसिस PHPStan से होता है, और टेस्ट सूट का कोड कवरेज मापा जाता है, जो 75% से ऊपर रहना चाहिए।

ड्राइवरों की टेस्टिंग नेटवर्क को छुए बिना होती है: टेस्ट सूट उनकी HTTP कॉल्स का जवाब पहले से तैयार रिस्पॉन्स की एक कतार (queue) से
देता है, और साथ ही उनकी भेजी गई रिक्वेस्ट्स की जाँच भी करता है।

आप ये सारी जाँचें अपनी मशीन पर भी चला सकते हैं। इसके लिए आपकी मशीन पर PHP और Composer इंस्टॉल होने चाहिए:

```bash
composer install

composer test           # run the test suite
composer test-coverage  # run the test suite and report code coverage
composer check-style    # check the coding style
composer fix-style      # fix the coding style where possible
composer analyse        # run static analysis
composer ci             # run all of the checks above
```

अगर आप अपनी मशीन पर PHP इंस्टॉल नहीं करना चाहते, तो पैकेज के साथ आने वाली `Dockerfile` और `Makefile` सब कुछ एक कंटेनर के
अंदर चलाती हैं:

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

`make test PHP_VERSION=8.5` से PHP का कोई दूसरा वर्ज़न इस्तेमाल किया जा सकता है।

<a name="change-log"></a>
## चेंज लॉग

हाल ही में क्या-क्या बदला है, इसकी ज़्यादा जानकारी के लिए कृपया [CHANGELOG](CHANGELOG.md) देखें।

<a name="contributing"></a>
## योगदान

विस्तार से जानने के लिए कृपया [CONTRIBUTING](CONTRIBUTING.md) और [CONDUCT](CONDUCT.md) देखें।

<a name="security"></a>
## सुरक्षा

अगर आपको सुरक्षा से जुड़ी कोई समस्या मिलती है, तो कृपया इश्यू ट्रैकर इस्तेमाल करने के बजाय khanzadimahdi@gmail.com पर ईमेल करें।

<a name="credits"></a>
## क्रेडिट्स

- [Mahdi khanzadi][link-author]
- [सभी योगदानकर्ता][link-contributors]

<a name="license"></a>
## लाइसेंस

MIT लाइसेंस (MIT)। ज़्यादा जानकारी के लिए कृपया [लाइसेंस फ़ाइल](LICENSE.md) देखें।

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
