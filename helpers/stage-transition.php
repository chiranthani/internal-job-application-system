<?php

function isValidStageTransition(string $currentStage, string $newStage): bool
{
    $allowedTransitions = AppConstants::APPLICATION_STAGE_TRANSITIONS;

    if (
        !in_array($currentStage, AppConstants::APPLICATION_STATUS, true) ||
        !in_array($newStage, AppConstants::APPLICATION_STATUS, true)
    ) {
        return false;
    }

    return in_array(
        getApplicationStageKey($newStage),
        $allowedTransitions[getApplicationStageKey($currentStage)] ?? [],
        true
    );
}

function getApplicationStageKey(string $stage, bool $isKey = true)
{
    if ($stage === '') {
        return null;
    }

    foreach (AppConstants::APPLICATION_STATUS as $key => $value) {

        if ($key === $stage || $value === $stage) {
            return $isKey ? $key : $value;
        }
    }

    return null;
}