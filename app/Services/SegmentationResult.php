<?php

namespace App\Services;

use App\Models\Segment;

final readonly class SegmentationResult
{
    public const RESOLVED_BY_SCORE = 'score';

    public const RESOLVED_BY_SERVING = 'serving';

    public const RESOLVED_BY_PRIORITY = 'priority';

    /**
     * @param  list<array{segment_id: int, name: string, score: float}>  $scores
     */
    public function __construct(
        public Segment $segment,
        public array $scores,
        public string $resolvedBy,
        public string $reason,
    ) {}
}
