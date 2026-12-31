<?php

namespace App\Services;

use RuntimeException;

/**
 * AI からアドバイスをもらえなかったときのエラー
 */
class AIAdviceException extends RuntimeException
{
}
