<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Writes texts to the log instead of sending them. Swap in a real provider by binding SmsSender.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        Log::info('SMS to '.$to.': '.$message);
    }
}
