<?php

function isValidStageTransition(string $currentStage, string $newStage): bool
{
    $allowedTransitions = [

        'APPLIED' => [
            'IN_REVIEW',
            'REJECTED'
        ],

        'IN_REVIEW' => [
            'INTERVIEW',
            'REJECTED'
        ],

        'INTERVIEW' => [
            'OFFERED',
            'REJECTED'
        ],

        'OFFERED' => [
            'OFFER_ACCEPTED',
            'OFFER_REJECTED'
        ],

        'OFFER_ACCEPTED' => [
            'HIRED'
        ],

        'OFFER_REJECTED' => [],

        'HIRED' => [],

        'REJECTED' => [],

        'WITHDRAWN' => []

    ];

    // Validate current and new stages
    if (
        !array_key_exists($currentStage, AppConstants::APPLICATION_STATUS) ||
        !array_key_exists($newStage, AppConstants::APPLICATION_STATUS)
    ) {
        return false;
    }

    return in_array(
        $newStage,
        $allowedTransitions[$currentStage] ?? [],
        true
    );
}
