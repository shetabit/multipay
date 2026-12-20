<?php

namespace Shetabit\Multipay\Traits;

use Shetabit\Multipay\EventEmitter;

trait HasPaymentEvents
{
    /**
     * The listeners of the events of this payment.
     */
    protected EventEmitter|null $eventEmitter = null;

    /**
     * Add purchase event listener.
     */
    public function addPurchaseListener(callable $listener): static
    {
        $this->eventEmitter()->addEventListener('purchase', $listener);

        return $this;
    }

    /**
     * Remove purchase event listener.
     */
    public function removePurchaseListener(callable|null $listener = null): static
    {
        $this->eventEmitter()->removeEventListener('purchase', $listener);

        return $this;
    }

    /**
     * Add pay event listener.
     */
    public function addPayListener(callable $listener): static
    {
        $this->eventEmitter()->addEventListener('pay', $listener);

        return $this;
    }

    /**
     * Remove pay event listener.
     */
    public function removePayListener(callable|null $listener = null): static
    {
        $this->eventEmitter()->removeEventListener('pay', $listener);

        return $this;
    }

    /**
     * Add verification event listener.
     */
    public function addVerifyListener(callable $listener): static
    {
        $this->eventEmitter()->addEventListener('verify', $listener);

        return $this;
    }

    /**
     * Remove verification event listener.
     */
    public function removeVerifyListener(callable|null $listener = null): static
    {
        $this->eventEmitter()->removeEventListener('verify', $listener);

        return $this;
    }

    /**
     * Dispatch an event.
     */
    protected function dispatchEvent(string $event, mixed ...$arguments) : void
    {
        $this->eventEmitter()->dispatch($event, ...$arguments);
    }

    /**
     * The event registrar of this payment.
     */
    private function eventEmitter() : EventEmitter
    {
        return $this->eventEmitter ??= new EventEmitter();
    }
}
