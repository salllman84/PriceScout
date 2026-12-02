<?php

namespace App\Domain\Reports\States;

use InvalidArgumentException;

final class ReportStateFactory
{
    /**
     * @var array<string, class-string<ReportStateInterface>>
     */
    private const STATE_MAP = [
        'open' => OpenReportState::class,
        'in_review' => InReviewReportState::class,
        'resolved' => ResolvedReportState::class,
        'dismissed' => DismissedReportState::class,
    ];

    public static function make(string $status): ReportStateInterface
    {
        $key = strtolower(trim($status));
        if (! isset(self::STATE_MAP[$key])) {
            throw new InvalidArgumentException("Unknown price report state: {$status}");
        }

        $class = self::STATE_MAP[$key];

        return new $class();
    }

    /**
     * @return list<ReportStateInterface>
     */
    public static function allStates(): array
    {
        return array_map(
            fn (string $class): ReportStateInterface => new $class(),
            array_values(self::STATE_MAP)
        );
    }
}
