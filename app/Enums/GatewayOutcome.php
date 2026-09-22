<?php

namespace App\Enums;

/**
 * What became of a gateway notification once it was authenticated.
 */
enum GatewayOutcome: string
{
    /** Acted on. */
    case Processed = 'processed';

    /** Already handled earlier; nothing was done. */
    case Duplicate = 'duplicate';

    /** Pending news, or about a payment we do not know. */
    case Ignored = 'ignored';

    /** Said "paid" for a different amount or currency than we asked for; not trusted. */
    case Mismatch = 'mismatch';
}
