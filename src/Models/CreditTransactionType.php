<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

/**
 * The kinds of bookings on the balance.
 */
enum CreditTransactionType: string
{
    /** A top-up. */
    case Purchase = 'purchase';

    /** The charge of a transcription. */
    case Usage = 'usage';

    /** The charge of a failed transcription paid back. */
    case Refund = 'refund';

    case Bonus = 'bonus';

    /** A top-up taken back by a returned direct debit or a card chargeback. */
    case Chargeback = 'chargeback';

    /** A chargeback decided in favour of Podscribe. */
    case ChargebackReversal = 'chargeback_reversal';

    /** A top-up paid back through a Stripe refund. */
    case PaymentRefund = 'payment_refund';

    /** A Stripe refund that failed, so the top-up counts again. */
    case PaymentRefundReversal = 'payment_refund_reversal';
}
