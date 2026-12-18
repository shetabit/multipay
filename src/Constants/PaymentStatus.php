<?php

namespace Shetabit\Multipay\Constants;

/**
 * The state of a payment at its gateway, the same for every driver.
 */
enum PaymentStatus: string
{
    /**
     * The payer has not completed the payment yet.
     */
    case PENDING = 'pending';

    /**
     * The payer paid, and the payment waits for its verification.
     */
    case PAID = 'paid';

    /**
     * The payment is verified, and waits for its settlement.
     */
    case VERIFIED = 'verified';

    /**
     * The payment is complete: settled, or verified at a gateway without a settlement.
     */
    case SETTLED = 'settled';

    /**
     * The payment was reversed, and its money went back to the payer.
     */
    case REVERSED = 'reversed';

    /**
     * The payment was canceled as a whole.
     */
    case CANCELED = 'canceled';

    /**
     * The money, or a part of it, went back to the payer after the payment was settled.
     */
    case REFUNDED = 'refunded';

    /**
     * The payment failed or expired.
     */
    case FAILED = 'failed';

    /**
     * The gateway reported a state the driver does not know.
     */
    case UNKNOWN = 'unknown';
}
