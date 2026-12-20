<p align="center"><img src="resources/images/payment.png?raw=true"></p>

<a name="php-payment-gateway"></a>
# PHP Ödeme Geçidi

[![Software License][ico-license]](LICENSE.md)
[![Latest Version on Packagist][ico-version]][link-packagist]
[![Total Downloads on Packagist][ico-download]][link-packagist]
[![Tests][ico-tests]][link-tests]
[![Code Style][ico-code-style]][link-code-style]
[![Static Analysis][ico-static-analysis]][link-static-analysis]
[![Code Coverage][ico-coverage]][link-coverage]

Bu, ödeme geçitlerini (payment gateway) PHP uygulamalarına entegre etmek için hazırlanmış bir pakettir. Paket `PHP 8.4+` sürümlerini destekler.

Bu paketi beğendiyseniz [bağış yaparak destek olabilirsiniz](https://yekpay.me/mahdikhanzadi) :sunglasses: :bowtie:

**Laravel** entegrasyonu için [shetabit/payment](https://github.com/shetabit/payment) paketini kullanabilirsiniz.

> Bu paket birden fazla sürücüyle (driver) çalışır. Aradığınız sürücüyü [mevcut sürücüler listesinde](#list-of-available-drivers) (aşağıdaki liste) bulamazsanız kendi özel sürücünüzü oluşturabilirsiniz.

- [داکیومنت فارسی][link-fa]
- [English documents][link-en]
- [中文文档][link-zh]
- [Türkçe belgeler][link-tr]
- [الوثائق العربية][link-ar]
- [हिन्दी दस्तावेज़][link-hi]

<a name="list-of-contents"></a>
# İçindekiler

- [PHP Ödeme Geçidi](#php-payment-gateway)
- [İçindekiler](#list-of-contents)
- [Mevcut sürücülerin listesi](#list-of-available-drivers)
  - [Kurulum](#install)
  - [Yapılandırma](#configure)
  - [Kullanım](#how-to-use)
    - [Faturalarla çalışma](#working-with-invoices)
    - [Ödeme talebi oluşturma](#purchase-invoice)
    - [Faturayı ödeme](#pay-invoice)
    - [Ödemeyi doğrulama](#verify-payment)
    - [Uzun süre çalışan uygulamalar](#long-running-applications)
    - [İsteğe bağlı özellikler](#optional-features)
    - [Faydalı metotlar](#useful-methods)
    - [Özel sürücü oluşturma:](#create-custom-drivers)
    - [Olaylar](#events)
  - [Yerel sürücü (geliştirme için)](#local-driver)
  - [Testler](#testing)
  - [Değişiklik günlüğü](#change-log)
  - [Katkıda bulunma](#contributing)
  - [Güvenlik](#security)
  - [Emeği geçenler](#credits)
  - [Lisans](#license)

<a name="list-of-available-drivers"></a>
# Mevcut sürücülerin listesi

- [aqayepardakht](https://aqayepardakht.ir/) :heavy_check_mark:
- [asanpardakht](https://asanpardakht.ir/) :heavy_check_mark:
- [atipay](https://www.atipay.net/) :heavy_check_mark:
- [azkiVam (Taksitli ödeme)](https://www.azkivam.com/) :heavy_check_mark:
- [bajet (Bajet / JETPAY kredili ödeme)](src/Drivers/Bajet/README.md) :heavy_check_mark:
- [behpardakht (mellat)](http://www.behpardakht.com/) :heavy_check_mark:
- [bitpay](https://bitpay.ir/) :heavy_check_mark:
- [cryptomus](https://cryptomus.com/) :heavy_check_mark:
- [daracard](https://daracard.co/) :heavy_check_mark:
- [digify](https://digify.ir/) :heavy_check_mark:
- [digipay](https://www.mydigipay.com/) :heavy_check_mark:
- [etebarino (Taksitli ödeme)](https://etebarino.com/) :heavy_check_mark:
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
- [torobpay (Taksitli ödeme)](https://torobpay.com/) :heavy_check_mark:
- [vandar](https://vandar.io/) :heavy_check_mark:
- [vibe (credit payment)](src/Drivers/Vibe/README.md) :heavy_check_mark:
- [xendit](https://xendit.co/) :heavy_check_mark:
- [yekpay](https://yekpay.com/) :heavy_check_mark:
- [zarinpal](https://www.zarinpal.com/) :heavy_check_mark:
- [zibal](https://www.zibal.ir/) :heavy_check_mark:

- Diğerleri üzerinde çalışılıyor.

**Aşağıdaki ödeme geçitlerinin eklenmesine `pull requests` göndererek yardım edin**

- authorize
- 2checkout
- braintree
- payU
- amazon payments
- wepay
- payoneer
- paysimple

> Kullanmak istediğiniz ödeme geçidi listede yoksa kendi özel sürücünüzü oluşturabilirsiniz; bunun için `Create custom drivers` (Özel sürücü oluşturma) bölümünü okuyun.

<a name="install"></a>
## Kurulum

Composer ile

```bash
composer require shetabit/multipay
```

<a name="configure"></a>
## Yapılandırma

a. `config/payment.php` dosyasını projenizde uygun bir yere kopyalayın (dosyayı `vendor/shetabit/multipay/config/payment.php` yolunda da bulabilirsiniz).

b. Yapılandırma dosyasında tüm ödemelerinizde kullanılacak varsayılan sürücüyü (`default driver`) belirleyebilirsiniz; sürücüyü çalışma zamanında da değiştirebilirsiniz.

Uygulamanızda hangi ödeme geçidini kullanmak istediğinizi seçin ve onu varsayılan sürücü yapın; böylece sürücüyü her yerde ayrıca belirtmeniz gerekmez. Yine de bir projede birden fazla ödeme geçidi kullanabilirsiniz.

```php
// Eg. if you want to use zarinpal.
'default' => 'zarinpal',
```

Ardından o ödeme geçidinin kimlik bilgilerini drivers dizisine girin.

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

c. `Payment` sınıfından bir nesne oluşturun ve aşağıdaki gibi **yapılandırmayı ona aktarın**:

```php
    use Shetabit\Multipay\Payment;

    // load the config file from your project
    $paymentConfig = require('path/to/payment.php');

    $payment = new Payment($paymentConfig);
```

<a name="how-to-use"></a>
## Kullanım

Ödemenizin ayrıntıları `Invoice` nesnesinde tutulur; bu yüzden önce `Invoice` sınıfını ele alalım.

<a name="working-with-invoices"></a>
#### Faturalarla çalışma

Herhangi bir işlem yapmadan önce `Invoice` sınıfıyla bir fatura oluşturmanız gerekir.

Kodunuzda aşağıdaki gibi kullanabilirsiniz:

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

Kullanılabilir metotlar:

- `uuid`: faturanın benzersiz kimliğini ayarlar
- `getUuid`: faturanın mevcut benzersiz kimliğini döndürür
- `detail`: faturaya özel ayrıntılar ekler
- `getDetails`: tüm özel ayrıntıları döndürür
- `amount`: fatura tutarını ayarlar
- `getAmount`: fatura tutarını döndürür
- `transactionId`: faturanın ödeme işlem kimliğini (transaction id) ayarlar
- `getTransactionId`: ödemenin işlem kimliğini döndürür
- `referenceId`: ödeme geçidinin doğrulanmış ödemeye verdiği referans kimliğini (reference id) işlem kimliğinden sonra ayarlar
- `getReferenceId`: referans kimliğini döndürür
- `via`: faturayı ödemek için kullanılacak sürücüyü ayarlar
- `getDriver`: sürücüyü döndürür

Bazı ödeme geçitleri bir ödemenin sipariş kimliği (order id) olarak yalnızca sayı kabul eder: asanpardakht, behpardakht,
etebarino, fanavacard, gooyapay, nextpay, parsian, pasargad, pna, refah, sadad, snapppay ve yekpay. Faturanın uuid'si en
fazla 18 haneli bir tam sayıysa bu ödeme geçitlerine olduğu gibi, diğer her uuid ise ondan türetilen ve her seferinde
aynı olan 15 haneli bir sayı olarak gönderilir. Sürücüler uuid'nin kendisini hiçbir zaman değiştirmez. Ödeme geçidinde
kendi verdiğiniz kimliği görmek istiyorsanız faturaya sayısal bir uuid verin ve her ödemede yenisini kullanın: bu ödeme
geçitlerinin çoğu, daha önce gördüğü bir sipariş kimliğini, o ödeme başarısız olmuş olsa bile reddeder.

```php
$invoice->uuid(1234); // For example the id of the payment in your database.
```

<a name="purchase-invoice"></a>
#### Ödeme talebi oluşturma

Faturayı ödeyebilmek için ödemenin işlem kimliğine (transactionId) ihtiyacımız var.
İşlem kimliğini almak için faturanın ödeme talebini oluştururuz (purchase):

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
#### Faturayı ödeme

Ödeme talebini oluşturduktan sonra kullanıcıyı bankanın ödeme sayfasına yönlendirebiliriz:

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

Ödeme geçidi ödemeyi reddettiğinde `purchase()` bir `PurchaseFailedException` fırlatır. Pasargad ödemeyi yalnızca
`pay()` içinde kaydeder, bu yüzden istisna orada fırlatılır.

<a name="verify-payment"></a>
#### Ödemeyi doğrulama

Kullanıcı ödemeyi tamamladığında banka onu web sitenize geri yönlendirir. Ardından faturanın (`invoice`) gerçekten **ödendiğinden** emin olmak için **ödemeyi doğrulamanız** gerekir.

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

Ödeme doğrulanmadığında her sürücü bir `InvalidPaymentException` fırlatır. Bu istisnayı genişleten iki özel durum
vardır; bunları ayırt edebilmek için önce bu ikisini yakalayın:

- `PreviouslyVerifiedException`: ödeme geçidi ödemeyi daha önce doğrulamıştır; örneğin ödeme yapan kişi callback
  sayfasını yeniden yüklediğinde (bajet, nano, novinopay, payping ve zibal).
- `TimeoutException`: ödeme geçidi yanıt vermemiştir, bu yüzden ödemeyi doğrulayıp doğrulamadığı bilinmez (snapppay);
  ödeme geçidi ödemeyi hâlâ doğrulamaktadır ve sizden onu yeniden doğrulamanızı ister (payping); ya da Nano ağı ödemeyi
  henüz onaylamamıştır (nano).

<a name="long-running-applications"></a>
#### Uzun süre çalışan uygulamalar

RoadRunner, Swoole, worker modundaki FrankenPHP ve Laravel Octane birçok isteği aynı PHP sürecinde işler. Paket bu
istekler arasında kendine ait hiçbir durum tutmaz, bu yüzden iki kural yeterlidir:

- Her ödeme için bir `Payment` oluşturun ve birini asla istekler arasında paylaşmayın: üzerinde çalıştığı ödemenin
  faturasını, sürücüsünü ve dinleyicilerini tutar.
- `verify()` çağrısından önce ödemeye, ödeme geçidinin ödeme yapan kişiyi geri gönderdiği isteği verin. Aksi halde
  sürücüler süper global değişkenleri okur; bunlar güncel isteği yalnızca PHP'nin her istek için baştan başladığı
  yerlerde tutar, PHP-FPM gibi.

```php
use Shetabit\Multipay\Request;

// a PSR-7 request, like the one a RoadRunner worker receives
$payment->request(Request::fromPsr($request));

// or the query string and the body of any other request, like Laravel's
$payment->request(new Request($request->query(), $request->post()));

$receipt = $payment->amount(1000)->transactionId($transactionId)->verify();
```

<a name="optional-features"></a>
#### İsteğe bağlı özellikler

Bazı ödeme geçitleri purchase, pay ve verify adımlarının ötesinde daha fazlasını da yapabilir: bir ödemeyi sorgulamak,
kesinleştirmek, iade etmek gibi.
Bunlar sürücülerin isteğe bağlı özellikleridir (optional features). Her özelliğin üç karşılığı vardır:
`Shetabit\Multipay\Constants\Feature` enum'unda bir değer (case), `Shetabit\Multipay\Contracts` altında bir sürücünün
uyguladığı küçük bir sözleşme (contract) ve `Payment` sınıfında aynı adı taşıyan bir metot.

| Özellik | `Payment` metodu | Sözleşme | Ne yapar | Sürücüler |
|---|---|---|---|---|
| `Feature::INQUIRY` | `inquiry(): Inquiry` | `Inquirable` | Ödemenin durumunu, üzerinde hiçbir değişiklik yapmadan ödeme geçidine sorar. | bajet, snapppay, torobpay, xendit, zarinpal |
| `Feature::CHECK_ELIGIBILITY` | `checkEligibility(): Eligibility` | `EligibilityCheckable` | Ödeme talebi oluşturulmadan önce, fatura tutarının bu ödeme geçidiyle ödenip ödenemeyeceğini ödeme geçidine sorar. | snapppay, torobpay |
| `Feature::SETTLE` | `settle(): ReceiptInterface` | `Settleable` | Doğrulanmış bir ödemeyi kesinleştirir (settle); bu adım olmadan ödemeyi tamamlamayan ödeme geçitleri içindir, örneğin ürünler teslim edildikten sonra. | digipay, snapppay, torobpay |
| `Feature::CANCEL` | `cancel(): ReceiptInterface` | `Cancelable` | Ödemenin tamamını iptal eder. | asanpardakht, snapppay, torobpay |
| `Feature::REFUND` | `refund(int\|float\|null $amount = null): ReceiptInterface` | `Refundable` | Bir ödemenin belirtilen tutarını, tutar belirtilmezse tamamını ödeme yapan kişiye iade eder. Yalnızca tutarın tamamını iade edebilen bir ödeme geçidi başka bir tutarı reddeder: `supportsPartialRefunds()`, sürücünün tutarın bir kısmını iade edip edemeyeceğini söyler. | asanpardakht, digipay, snapppay, torobpay, zarinpal |
| `Feature::UPDATE` | `update(): ReceiptInterface` | `Updatable` | Kesinleşmiş bir ödemenin değişen siparişini ödeme geçidine gönderir; örneğin ödeme yapan kişi bir ürünü iade ettikten sonra. | snapppay, torobpay |

##### Bir özelliği kullanmadan önce kontrol edin

Her sürücü her özelliği desteklemez ve ödemelerinizin sürücüsü ileride değişebilir. Bu yüzden önce ödeme nesnesine sorun:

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

`supports()`, `features()` ve `supportsPartialRefunds()` yalnızca sürücünün sınıfına bakar: sürücüyü oluşturmazlar, bu
yüzden ödeme geçidine asla istek göndermezler.

Sürücünün desteklemediği bir özelliği kullanmaya çalışırsanız, ödeme geçidine hiçbir şey gönderilmeden önce bir
`Shetabit\Multipay\Exceptions\FeatureNotSupportedException` (bir `BadMethodCallException`) fırlatılır. Ödeme geçidi bir
özelliği reddettiğinde ise metot, ödeme geçidinin mesajını içeren bir `InvalidPaymentException` fırlatır. `refund()` her
başarısızlıkta, `InvalidPaymentException` sınıfını genişleten bir `InvalidRefundException` fırlatır; böylece başarısız bir
iadeyi ayrıca yakalayabilirsiniz.

##### Bir özelliği kullanma

Bir özellik, ödemeyi faturadaki kimlikler üzerinden bulur:

- **İşlem kimliği (transaction id)**: ödeme geçidinin ödeme talebine verdiği kimlik; faturanın ödeme talebini
  oluştururken bunu saklarsınız.
- **Referans kimliği (reference id)**: ödeme geçidinin ödemeye doğrulama sırasında verdiği kimlik, yani makbuzun
  referans kimliği. `verify()` bunu faturada tutar; bu yüzden doğrulamanın hemen ardından kullanılan bir özelliğin
  başka bir şeye ihtiyacı olmaz. Bir özelliği daha sonra kullanmak için bu kimliği doğrulamadan sonra saklayın ve
  `referenceId()` ile geri verin. Başka bir işlem kimliği ayarlandığında önceki ödemenin referans kimliği unutulur; bu
  yüzden referans kimliğini işlem kimliğinden sonra verin.
- **Faturanın tutarı ve ayrıntıları**: bunlara ihtiyaç duyan özellikler için (aşağıdaki sürücü notlarına bakın).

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

`inquiry()` bir `Inquiry` döndürür. Bu nesnenin `getStatus()` metodu, `Shetabit\Multipay\Constants\PaymentStatus` enum'unun
her sürücü için aynı olan değerlerinden birini verir: `PENDING`, `PAID`, `VERIFIED`, `SETTLED`, `CANCELED`,
`REFUNDED`, `FAILED` veya `UNKNOWN`. Ayrıntıları ise ödeme geçidinin yanıtını olduğu gibi içerir.
`VERIFIED` durumundaki bir ödeme hâlâ `settle()` bekler. `SETTLED` durumundaki bir ödeme tamamlanmıştır: kesinleştirme
adımı olmayan bir ödeme geçidi, doğrulanmış bir ödemeyi `SETTLED` olarak bildirir.
`REFUNDED` durumundaki bir ödemenin tutarının tamamı ya da bir kısmı, kesinleştirmeden önce ya da sonra ödeme
yapan kişiye iade edilmiştir.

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

`checkEligibility()` bir `Eligibility` döndürür (`isEligible()`, `getTitle()`, `getDescription()` ve ayrıntılarında
ödeme geçidinin yanıtı). Diğer özellikler, tıpkı `verify()` gibi, ayrıntılarında ödeme geçidinin yanıtını taşıyan bir
makbuz (receipt) döndürür.

##### Sürücülere ilişkin notlar

- **asanpardakht**: `verify()` ödemeyi zaten kesinleştirir. `refund()` ve `cancel()`, referans kimliğini, yani ödeme
  geçidinin `payGateTranID` değerini kullanır. `refund()` ödemenin tamamını geri alır, bu yüzden başka bir tutar kabul
  etmez.
- **bajet**: `inquiry()` işlem kimliğini kullanır ve ödemeyi kesinleştirmez.
- **digipay**: ödeme talebi oluşturmak için ödeme yapan kişinin cep telefonu numarası `phone`, `cellphone` veya
  `mobile` ayrıntısında verilmelidir. `providerId` ayrıntısı satın alımın providerId değerini belirler; bu ayrıntı
  yoksa faturanın uuid'si kullanılır. `verify()`, `providerId` ayrıntısını callback'teki takip koduyla birlikte
  gönderir; bu ayrıntı yoksa callback'teki providerId'yi gönderir. `verify()` faturanın tutarına ihtiyaç duyar:
  başka tutarda bir callback doğrulanmaz, bu yüzden Digipay o ödemeyi 3 dakika sonra geri alır; başka tutarda bir
  yanıt da istisna fırlatır, ancak Digipay o ödemeyi doğrulamıştır ve tutarının iade edilmesi gerekir. Özellikler
  referans kimliğini (takip kodu) kullanır ve `type` ayrıntısına, yani ödeme geçidinin callback'inize gönderdiği
  ticket türüne ihtiyaç duyar: `$payment->detail('type', $type)`. Tutar verilmeden çağrılan `refund()`, satın alımı
  geri alarak tutarın tamamını iade eder ve `providerId` ayrıntısını gönderir; bu ayrıntı yoksa işlem kimliğini
  gönderir. Tutarla çağrılan `refund()` o tutar için bir iade talebi gönderir ve `providerId` ayrıntısı gerektirir:
  satın alımın providerId'si değil, iadeye ait ayrı bir kimlik. `settle()`, ürünlerin teslim edildiğini Digipay'e
  bildirir: ayrıca `invoiceNumber`, `deliveryDate` ve `products` ayrıntılarına ihtiyaç duyar ve yalnızca 5 ve 13
  numaralı ticket türlerinde çalışır. `deliveryDate` bir
  `DateTimeInterface` ya da isteğin saatini alan `Y-m-d` biçiminde bir tarihtir; Digipay bunu epoch milisaniyesi
  olarak alır.
- **snapppay**: ödemeyi doğrulamanın ardından kesinleştirin; kesinleştirmeden önce `refund()` tutarın tamamını iade eder.
  `update()`, ödeme talebi oluşturulurken olduğu gibi fatura tutarını ve `cartList` ayrıntısını, ayrıca isteğe bağlı
  `discountAmount` ve `externalSourceAmount` ayrıntılarını gönderir.
- **torobpay**: özellikler işlem kimliğini kullanır. `refund()` tutarın tamamını iade eder ve yalnızca doğrulamadan
  önce çalışır; sonrasında
  ödemeyi `cancel()` ile iptal edin. `update()` yalnızca tutarı düşürebilir ve indirimli bir siparişi kabul etmez:
  ödeme talebi oluşturulurken olduğu gibi fatura tutarını ve `cartItems` ayrıntısını gönderir. Ödeme talebi,
  `optionalField` ayrıntısında `address`, `postalCode`, `customer_full_name`, `city`, `province` ve
  `registration_phone_number` anahtarlarını gerektirir; bu ayrıntı isteğe bağlı `discountAmount` ve
  `externalSourceAmount` anahtarlarını da alır. `inquiry()`, TorobPay'in `REVERT` durumunu `PaymentStatus::FAILED`
  olarak bildirir, çünkü TorobPay başarısız, geri alınmış ve iptal edilmiş bir siparişi aynı şekilde bildirir.
- **xendit**: özellikler işlem kimliğini kullanır.
- **zarinpal**: `inquiry()` ve `refund()`, her modda işlem kimliğini (ödemenin authority değeri) kullanır.
  `refund()` tutarın tamamını iade eder; Zarinpal buna yalnızca ödemeden sonraki 30 dakika içinde ve yalnızca
  sunucunuzun IP adresi Zarinpal panelindeki terminalde tanımlıysa izin verir. `inquiry()` yalnızca bir ödemenin durumunu bildirir: onu asla
  `verify()` yerine kullanmayın.

##### Kodunuzu başka bir sürücüye hazır tutun

Özellikler, ileride kodunuzu yeniden yazmadan başka bir sürücüye geçebilmeniz için tasarlanmıştır:

- Bir özelliği kullanmadan önce `supports()` ile kontrol edin ya da `FeatureNotSupportedException` istisnasını
  yakalayın; böylece o özelliği desteklemeyen bir sürücü akışınızı bozmaz.
- Bir ödemenin bir kısmını iade etmeden önce `supportsPartialRefunds()` ile kontrol edin: çoğu ödeme geçidi yalnızca
  tutarın tamamını iade eder.
- Her ödemenin sürücüsünü, işlem kimliğini ve referans kimliğini saklayın: sürücü hangisi olursa olsun, sonraki bir
  istekte kullanılan özellikler bunlara ihtiyaç duyar.
- Kararlarınızı ayrıntılara göre değil, `Inquiry::getStatus()` ve `PaymentStatus` değerlerine göre verin: ayrıntılar
  her ödeme geçidinde farklıdır.
- Tutarları, paketin her yerinde olduğu gibi faturanın para biriminde verin: sürücüler bunları kendi ödeme geçitleri
  için dönüştürür.
- Ödeme talebi oluşturulurken `PurchaseFailedException`, doğrulama ve özellikler kullanılırken ise
  `InvalidPaymentException` istisnasını yakalayın: ödeme geçidi reddettiğinde her sürücü bunları fırlatır.

<a name="useful-methods"></a>
#### Faydalı metotlar

- ###### `callbackUrl`: callbackUrl değerini çalışma zamanında değiştirmek için kullanılır.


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
- ###### `amount`: fatura tutarını doğrudan ayarlayabilirsiniz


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
- ###### `via`: sürücüyü çalışma anında değiştirir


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
- ###### `config`: sürücü ayarlarını çalışma anında belirler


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
- `custom fileds`: ödeme geçidinin özel alanlarını kullanma (bu özelliği her ödeme geçidi desteklemez)
  SEP ödeme geçidi en fazla 4 özel alanı destekler ve her birine en fazla 50 karakterlik bir metin atayabilirsiniz.
  Bu özel alanlar yalnızca kullanıcı panelindeki raporlar görüntülenirken gösterilir.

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
- `jibit details`: jibit sürücüsü, ödeme talebiyle birlikte faturanın aşağıdaki ayrıntılarını gönderir; hepsi isteğe bağlıdır.
  Jibit, hesabınız için etkinleştirmediği ödeme yapan kişi kontrollerini yok sayar.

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
#### Özel sürücü oluşturma:

Önce sürücünüzün adını drivers dizisine eklemeniz gerekir; isterseniz yapılandırma parametrelerini de burada belirtebilirsiniz.

```php
'drivers' => [
    'zarinpal' => [...],
    'my_driver' => [
        ... // Your Config Params here.
    ]
]
```

Şimdi faturaları ödemek için kullanılacak bir sürücü sınıfı (Driver Map Class) oluşturmanız gerekir.
Sürücünüzde yapmanız gereken tek şey `Shetabit\Multipay\Abstracts\Driver` sınıfını genişletmektir (extend).

Örneğin `App\Packages\Multipay\Driver\MyDriver` adında bir sınıf oluşturduğunuzu varsayalım.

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

Sınıfı oluşturduktan sonra onu `payment.php` yapılandırma dosyasının `map` bölümünde tanımlamanız gerekir.

```php
'map' => [
    ...
    'my_driver' => App\Packages\Multipay\Driver\MyDriver::class,
]
```

**Not:** `map` dizisindeki anahtarın `drivers` dizisindeki anahtarla birebir aynı olduğundan emin olun.

Bir [isteğe bağlı özelliği](#optional-features) sunmak için sürücünüzde o özelliğin sözleşmesini uygulayın (implement).
`supports()`, `features()` ve `Payment` sınıfının metotları bunu kendiliğinden bulur.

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

Sürücünüzün diğer metotlarını `protected` veya `private` tutun. Yalnızca tek bir sürücüde bulunan public bir metot,
kullanıcılarınızın kodunu o sürücüye bağlar. Ödeme geçidiniz henüz hiçbir özelliğin kapsamadığı bir şey yapabiliyorsa
lütfen bir issue açın; böylece her sürücü için kullanılabilecek bir özellik eklenebilir.

Ödeme geçidiniz sipariş kimliği olarak yalnızca sayı kabul ediyorsa, faturanın uuid'si yerine `$this->numericUuid()`
gönderin. Faturanın uuid'sini ise asla değiştirmeyin: onu veren uygulama bu değeri geri bekler.

`refund()` içindeki her başarısızlık için bir `InvalidRefundException` fırlatın. `requireReferenceId()`,
fırlatacağı istisnanın sınıfını alır; varsayılanı `InvalidPaymentException`'dır. Ödeme
geçidiniz bir ödemenin yalnızca tamamını iade edebiliyorsa, `supportsPartialRefunds()` metodundan `false` döndürün ve
`refund()` içinde önce `$this->requireWholeRefund($amount)` çağırın: bu metot, hiçbir istek gönderilmeden başka bir tutar için `InvalidRefundException` fırlatır.

<a name="events"></a>
#### Olaylar:

**Not 1:** olay dinleyicileri (event listener) eklendikleri ödemeye aittir. Tüm ödemeleri dinlemek için onları
uygulamanızın ödemeleri oluşturduğu yerde ekleyin.

**Not 2:** dinleyicilerinizin doğru çalışmasını istiyorsanız, onları hedef olay tetiklenmeden önce **mutlaka** kaydetmelisiniz.

---

Şu 3 olayı dinleyebilirsiniz:

1. **purchase**
2. **pay**
3. **verify**.

- **purchase**: Bir fatura için ödeme talebi oluşturulduğunda (talep başarıyla oluşturulduktan sonra) tetiklenir.

```php
// add purchase event listener
$payment->addPurchaseListener(function($driver, $invoice) {
    echo $driver;
    echo $invoice;
});
```

- **pay**: Bir fatura ödemeye hazırlandığında tetiklenir.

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

- **verify**: Bir fatura başarıyla doğrulandığında tetiklenir.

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
## Yerel sürücü

`Local` sürücüsü, geliştirme amacıyla gerçek bir ödeme geçidinin ödeme akışını simüle edebilir.

Ödeme, diğer tüm sürücülerde olduğu gibi başlatılabilir:

```php
$invoice = (new Invoice)->amount(10000);
$payment->via('local')->purchase($invoice, function($driver, $transactionId) {
    // a fake transaction ID is generated and returned.
})->pay()->render();
```

<p align="center"><img src="resources/images/local-form.png?raw=true"></p>

`render()` metodunu çağırdığınızda **Onay** ve **İptal** düğmeleri olan bir `HTML` formu oluşturulur. Bu düğmeler gerçek bir ödeme geçidindeki ilgili işlemleri simüle eder ve belirtilen callback adresine yönlendirir.
`transactionId` parametresi, dönüş adresinin sorgu parametrelerinde (query string) her zaman bulunur.

Callback isteği alındıktan sonra ödeme doğrulanabilir.

```php
$receipt = $payment->via('local')->verify();
```

Ödeme başarılı olursa `$receipt` aşağıdaki parametreleri içerir:

```php
[
'orderId' => // fake order number 
'traceNo' => // fake trace number (this should be stored in databse)
'referenceNo' => // generated transaction ID in `purchase` method callback
'cardNo' => // fake last four digits of card 
]
```

Ödeme iptal edilirse, ödeme geçidindeki başarısız doğrulamayı simüle etmek için `InvalidPaymentException` fırlatılır.

Sürücünün davranışı `Invoice` ayrıntıları (detail bag) üzerinden yapılandırılabilir.

- ###### `available parameters` (kullanılabilir parametreler)

```php
$invoice->detail([
    // setting this value will cause `purchase` method to throw an `PurchaseFailedException` 
    // to simulate when a gateway can not initialize the payment.
        'failedPurchase' => 'custom message to decribe the error',

    // Setting this parameter will be shown in payment form.
        'orderId' => 4444,
]);
```

- ###### `appearance` (görünüm)

Ödeme formunun görünümü, `payment.php` dosyasındaki `local` sürücüsünün yapılandırma parametreleriyle özelleştirilebilir.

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
## Testler

Her pull request ve `master` dalına yapılan her push [GitHub Actions][link-actions] ile kontrol edilir: testler PHP 8.4
ve 8.5 üzerinde (desteklenen bağımlılıkların hem en düşük hem en yüksek sürümleriyle) çalıştırılır, kod stili
PHP_CodeSniffer ile denetlenir, kaynak kod PHPStan ile analiz edilir ve testlerin kod kapsamı (code coverage) ölçülür;
bu oranın %75'in üzerinde kalması gerekir.

Sürücüler ağa hiç çıkmadan test edilir: testler, sürücülerin HTTP çağrılarını önceden hazırlanmış yanıtlardan oluşan
bir kuyruktan yanıtlar ve bu sırada sürücülerin gönderdiği istekleri de kontrol eder.

Aynı kontrolleri yerel olarak da çalıştırabilirsiniz. Bilgisayarınızda PHP ve Composer kuruluysa:

```bash
composer install

composer test           # run the test suite
composer test-coverage  # run the test suite and report code coverage
composer check-style    # check the coding style
composer fix-style      # fix the coding style where possible
composer analyse        # run static analysis
composer ci             # run all of the checks above
```

Bilgisayarınıza PHP kurmak istemiyorsanız, paketle birlikte gelen `Dockerfile` ve `Makefile` her şeyi bir konteyner
içinde çalıştırır:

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

Başka bir PHP sürümü kullanmak için `make test PHP_VERSION=8.5` komutunu çalıştırabilirsiniz.

<a name="change-log"></a>
## Değişiklik günlüğü

Son zamanlarda nelerin değiştiğine dair daha fazla bilgi için lütfen [CHANGELOG](CHANGELOG.md) dosyasına bakın.

<a name="contributing"></a>
## Katkıda bulunma

Ayrıntılar için lütfen [CONTRIBUTING](CONTRIBUTING.md) ve [CONDUCT](CONDUCT.md) dosyalarına bakın.

<a name="security"></a>
## Güvenlik

Güvenlikle ilgili bir sorun fark ederseniz, lütfen issue tracker'ı kullanmak yerine khanzadimahdi@gmail.com adresine e-posta gönderin.

<a name="credits"></a>
## Emeği geçenler

- [Mahdi khanzadi][link-author]
- [Tüm katkıda bulunanlar][link-contributors]

<a name="license"></a>
## Lisans

MIT Lisansı (MIT). Daha fazla bilgi için lütfen [Lisans dosyasına](LICENSE.md) bakın.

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
