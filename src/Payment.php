<?php

namespace Shetabit\Multipay;

use Shetabit\Multipay\Constants\Feature;
use Shetabit\Multipay\Contracts\Cancelable;
use Shetabit\Multipay\Contracts\DriverInterface;
use Shetabit\Multipay\Contracts\EligibilityCheckable;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Contracts\Settleable;
use Shetabit\Multipay\Contracts\Updatable;
use Shetabit\Multipay\Exceptions\DriverNotFoundException;
use Shetabit\Multipay\Exceptions\FeatureNotSupportedException;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Shetabit\Multipay\Exceptions\TimeoutException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Traits\HasPaymentEvents;
use Shetabit\Multipay\Traits\InteractsWithRedirectionForm;
use ReflectionClass;
use Exception;

/**
 * The payment that is being worked on: create one for every payment, and never share one between requests.
 */
class Payment
{
    use InteractsWithRedirectionForm;
    use HasPaymentEvents;

    /**
     * Payment Configuration.
     */
    protected array $config;

    /**
     * Settings of the current payment driver.
     */
    protected array $settings = [];

    /**
     * Name of the current payment driver.
     */
    protected string $driver = '';

    /**
     * The driver that is doing the work.
     */
    protected DriverInterface|null $driverInstance = null;

    /**
     * The invoice that is being paid.
     */
    protected Invoice $invoice;

    /**
     * The request the gateway sent the payer back with, or null to read it from the super globals.
     */
    protected Request|null $request = null;

    /**
     * PaymentManager constructor.
     *
     * @throws \Exception
     */
    public function __construct(array $config = [])
    {
        $this->config = $config === [] ? $this->loadDefaultConfig() : $config;
        $this->invoice(new Invoice());
        $this->via($this->config['default']);
    }

    /**
     * Retrieve Default config's path.
     */
    public static function getDefaultConfigPath() : string
    {
        return __DIR__.'/../config/payment.php';
    }

    /**
     * Set custom configs
     * we can use this method when we want to use dynamic configs
     *
     * @param array|string $key   a single setting's name, or a set of settings
     * @param mixed        $value the value of a single setting
     */
    public function config(array|string $key, mixed $value = null): static
    {
        $this->settings = array_merge($this->settings, is_array($key) ? $key : [$key => $value]);

        return $this;
    }

    /**
     * Set callbackUrl.
     *
     * The url becomes a setting of the driver that is selected at the time, so
     * a `via()` after it hands the driver its own callbackUrl again.
     */
    public function callbackUrl(string|null $url = null): static
    {
        $this->config('callbackUrl', $url);

        return $this;
    }

    /**
     * Reset the callbackUrl to its original that exists in configs.
     */
    public function resetCallbackUrl(): static
    {
        $settings = $this->driverConfig($this->driver);

        if (array_key_exists('callbackUrl', $settings)) {
            $this->settings['callbackUrl'] = $settings['callbackUrl'];
        } else { // the current driver has no callbackUrl of its own
            unset($this->settings['callbackUrl']);
        }

        return $this;
    }

    /**
     * Set payment amount.
     *
     * @throws \Exception
     */
    public function amount(mixed $amount): static
    {
        $this->invoice->amount($amount);

        return $this;
    }

    /**
     * Set a piece of data to the details.
     *
     * @param array|string $key   a single detail's name, or a set of details
     * @param mixed        $value the value of a single detail
     */
    public function detail(array|string $key, mixed $value = null): static
    {
        $this->invoice->detail($key, $value);

        return $this;
    }

    /**
     * Set the transaction id, which forgets the reference id of another payment.
     */
    public function transactionId(string|int|null $id): static
    {
        $this->invoice->transactionId($id);

        return $this;
    }

    /**
     * Set the reference id the gateway gave the verified payment, after its transaction id.
     */
    public function referenceId(string|int|null $id): static
    {
        $this->invoice->referenceId($id);

        return $this;
    }

    /**
     * Set the request the gateway sent the payer back with, which verify() reads.
     *
     * Without one, the drivers read the super globals, which hold the current request
     * only where PHP starts afresh for every request, like PHP-FPM.
     */
    public function request(Request $request): static
    {
        $this->request = $request;
        $this->driverInstance?->request($request);

        return $this;
    }

    /**
     * Change the driver on the fly.
     *
     * Another driver starts afresh, while the current one keeps the payment it is working on.
     *
     * @throws \Exception
     */
    public function via(string $driver): static
    {
        if ($driver !== $this->driver) {
            $this->driverInstance = null;
        }

        $this->driver = $driver;
        $this->validateDriver();
        $this->invoice->via($driver);
        $this->settings = $this->driverConfig($driver);

        return $this;
    }

    /**
     * Purchase the invoice
     *
     * @throws PurchaseFailedException
     * @throws \Exception
     */
    public function purchase(Invoice|null $invoice = null, callable|null $finalizeCallback = null): static
    {
        if ($invoice instanceof Invoice) { // create new invoice
            $this->invoice($invoice);
        }

        $this->driverInstance = $this->getFreshDriverInstance();

        //purchase the invoice
        $transactionId = $this->driverInstance->purchase();

        if ($finalizeCallback !== null) {
            $finalizeCallback($this->driverInstance, $transactionId);
        }

        // dispatch event
        $this->dispatchEvent(
            'purchase',
            $this->driverInstance,
            $this->driverInstance->getInvoice()
        );

        return $this;
    }

    /**
     * Pay the purchased invoice.
     *
     * @throws \Exception
     */
    public function pay(callable|null $initializeCallback = null) : RedirectionForm
    {
        $this->driverInstance = $this->getDriverInstance();

        if ($initializeCallback !== null) {
            $initializeCallback($this->driverInstance);
        }

        // dispatch event
        $this->dispatchEvent(
            'pay',
            $this->driverInstance,
            $this->driverInstance->getInvoice()
        );

        return $this->prepareRedirectionForm($this->driverInstance->pay());
    }

    /**
     * Verifies the payment
     *
     * @throws InvalidPaymentException
     * @throws PreviouslyVerifiedException
     * @throws TimeoutException
     */
    public function verify(callable|null $finalizeCallback = null) : ReceiptInterface
    {
        $this->driverInstance = $this->getDriverInstance();
        $receipt = $this->driverInstance->verify();
        $this->driverInstance->getInvoice()->referenceId($receipt->getReferenceId());

        if ($finalizeCallback !== null) {
            $finalizeCallback($receipt, $this->driverInstance);
        }

        // dispatch event
        $this->dispatchEvent(
            'verify',
            $receipt,
            $this->driverInstance,
            $this->driverInstance->getInvoice()
        );

        return $receipt;
    }

    /**
     * Whether the current driver supports the given feature.
     *
     * @throws DriverNotFoundException
     */
    public function supports(Feature $feature): bool
    {
        $this->validateDriver();

        return $feature->isSupportedBy($this->config['map'][$this->driver]);
    }

    /**
     * The features the current driver supports.
     *
     * @return list<Feature>
     */
    public function features(): array
    {
        return array_values(array_filter(Feature::cases(), $this->supports(...)));
    }

    /**
     * Whether the current driver can refund a part of a payment, and not only its whole amount.
     *
     * Like supports(), it only looks at the class of the driver, without creating it.
     *
     * @throws DriverNotFoundException
     */
    public function supportsPartialRefunds(): bool
    {
        if (!$this->supports(Feature::REFUND)) {
            return false;
        }

        $driver = $this->config['map'][$this->driver];
        assert(is_a($driver, Refundable::class, true));

        return $driver::supportsPartialRefunds();
    }

    /**
     * Ask the gateway for the state of the payment, without changing it.
     *
     * @throws FeatureNotSupportedException
     * @throws InvalidPaymentException
     */
    public function inquiry(): Inquiry
    {
        $driver = $this->driverSupporting(Feature::INQUIRY);
        assert($driver instanceof Inquirable);

        return $driver->inquiry();
    }

    /**
     * Ask the gateway whether the amount of the invoice can be paid with it.
     *
     * @throws FeatureNotSupportedException
     * @throws InvalidPaymentException
     */
    public function checkEligibility(): Eligibility
    {
        $driver = $this->driverSupporting(Feature::CHECK_ELIGIBILITY);
        assert($driver instanceof EligibilityCheckable);

        return $driver->checkEligibility();
    }

    /**
     * Settle the verified payment: tell the gateway that it is final, for example because its goods were delivered.
     *
     * @throws FeatureNotSupportedException
     * @throws InvalidPaymentException
     */
    public function settle(): ReceiptInterface
    {
        $driver = $this->driverSupporting(Feature::SETTLE);
        assert($driver instanceof Settleable);

        return $driver->settle();
    }

    /**
     * Cancel the whole payment at the gateway.
     *
     * @throws FeatureNotSupportedException
     * @throws InvalidPaymentException
     */
    public function cancel(): ReceiptInterface
    {
        $driver = $this->driverSupporting(Feature::CANCEL);
        assert($driver instanceof Cancelable);

        return $driver->cancel();
    }

    /**
     * Give the given amount of the payment back to the payer, or its whole amount when none is given.
     *
     * @param int|float|null $amount in the currency of the invoice; the whole amount when null
     *
     * @throws FeatureNotSupportedException
     * @throws InvalidRefundException
     */
    public function refund(int|float|null $amount = null): ReceiptInterface
    {
        $driver = $this->driverSupporting(Feature::REFUND);
        assert($driver instanceof Refundable);

        return $driver->refund($amount);
    }

    /**
     * Send the changed order of the settled payment, as the invoice holds it now, to the gateway.
     *
     * @throws FeatureNotSupportedException
     * @throws InvalidPaymentException
     */
    public function update(): ReceiptInterface
    {
        $driver = $this->driverSupporting(Feature::UPDATE);
        assert($driver instanceof Updatable);

        return $driver->update();
    }

    /**
     * Retrieve default config.
     */
    protected function loadDefaultConfig() : array
    {
        return require(static::getDefaultConfigPath());
    }

    /**
     * The settings of the given driver, the way they are in the configuration.
     *
     * The settings that ship with the package are the ones a driver falls back
     * to for the keys the user did not configure themselves.
     */
    protected function driverConfig(string $driver) : array
    {
        return array_merge(
            $this->loadDefaultConfig()['drivers'][$driver] ?? [],
            $this->config['drivers'][$driver] ?? []
        );
    }

    /**
     * Set invoice instance.
     */
    protected function invoice(Invoice $invoice): static
    {
        $this->invoice = $invoice;

        return $this;
    }

    /**
     * Retrieve current driver instance or generate new one.
     *
     * @throws \Exception
     */
    protected function getDriverInstance() : DriverInterface
    {
        return $this->driverInstance ?? $this->getFreshDriverInstance();
    }

    /**
     * Retrieve the driver instance, provided its driver supports the given feature.
     *
     * The support is checked before the driver is created, because a custom
     * driver may talk to its gateway while it is being constructed.
     *
     * @throws FeatureNotSupportedException
     */
    protected function driverSupporting(Feature $feature): DriverInterface
    {
        if (!$this->supports($feature)) {
            throw new FeatureNotSupportedException($this->driver, $feature);
        }

        return $this->driverInstance = $this->getDriverInstance();
    }

    /**
     * Get new driver instance
     *
     * @throws \Exception
     */
    protected function getFreshDriverInstance() : DriverInterface
    {
        $this->validateDriver();
        $class = $this->config['map'][$this->driver];
        $driver = new $class($this->invoice, $this->settings);

        return $this->request instanceof Request ? $driver->request($this->request) : $driver;
    }

    /**
     * Validate driver.
     *
     * @throws \Exception
     */
    protected function validateDriver() : void
    {
        if (empty($this->driver)) {
            throw new DriverNotFoundException('Driver not selected or default driver does not exist.');
        }

        if (empty($this->config['drivers'][$this->driver]) || empty($this->config['map'][$this->driver])) {
            throw new DriverNotFoundException('Driver not found in config file. Try updating the package.');
        }

        if (!class_exists($this->config['map'][$this->driver])) {
            throw new DriverNotFoundException('Driver source not found. Please update the package.');
        }

        $reflect = new ReflectionClass($this->config['map'][$this->driver]);

        if (!$reflect->implementsInterface(DriverInterface::class)) {
            throw new Exception('Driver must be an instance of Contracts\DriverInterface.');
        }
    }
}
