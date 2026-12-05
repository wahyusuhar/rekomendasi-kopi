<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Data master belum cukup untuk membuat rekomendasi (segmen tanpa bobot, belum ada segmen, atau belum ada kopi berprofil).
 */
class RecommendationUnavailableException extends RuntimeException {}
