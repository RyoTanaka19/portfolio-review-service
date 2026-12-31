<?php

namespace App\Services;

use RuntimeException;

/**
 * サイトの住所（ドメイン）が見つからない
 */
class HostNotFoundException extends RuntimeException {}
