<?php

namespace App\Services;

use RuntimeException;

/**
 * AI からまとめをもらえなかったときのエラー
 */
class ReviewSummaryException extends RuntimeException
{
}
