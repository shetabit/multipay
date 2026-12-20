<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;

interface DriverInterface
{
    /**
     * Set payment amount.
     *
     * @throws \Exception
     */
    public function amount(mixed $amount) : static;

    /**
     * Set a piece of data to the details.
     *
     * @param array|string $key   a single detail's name, or a set of details
     * @param mixed        $value the value of a single detail
     */
    public function detail(array|string $key, mixed $value = null) : static;

    /**
     * Retrieve the invoice the driver is working on.
     */
    public function getInvoice() : Invoice;

    /**
     * Set the request the gateway sent the payer back with, which verify() reads.
     */
    public function request(Request $request) : static;

    /**
     * Create new purchase
     *
     * @return string|int the transaction's id
     */
    public function purchase() : string|int|null;

    /**
     * Pay the purchase
     */
    public function pay() : RedirectionForm;

    /**
     * verify the payment
     */
    public function verify() : ReceiptInterface;
}
