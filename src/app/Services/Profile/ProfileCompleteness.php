<?php

namespace App\Services\Profile;

/** Completeness of one YA's profile (SRS-F0-03 points 1 to 3). */
final class ProfileCompleteness
{
    /**
     * @param  array<string, mixed>  $facts
     * @return array{visible: int, answered: int, percent: int, label: string, status: string, complete: bool, open: list<array{id: string, label: string}>}
     */
    public static function evaluate(array $facts, bool $dependantsAnswered): array
    {
        $visible = ProfileQuestions::visible($facts);
        $open = [];
        $answered = 0;

        foreach ($visible as $q) {
            if (ProfileQuestions::isAnswered($q, $facts, $dependantsAnswered)) {
                $answered++;
            } else {
                $open[] = ['id' => $q['id'], 'label' => $q['label']];
            }
        }

        $count = count($visible);
        $percent = intdiv($answered * 100, $count); // whole percentage, rounded down

        return [
            'visible' => $count,
            'answered' => $answered,
            'percent' => $percent,
            'label' => "{$answered} of {$count} answered, {$percent}%",
            'status' => $open === [] ? 'Complete' : 'Incomplete',
            'complete' => $open === [],
            'open' => $open,
        ];
    }
}
