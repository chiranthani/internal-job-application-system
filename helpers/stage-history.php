<?php

function storeStageHistory(PDO $pdo, int $applicationId, string $newStage, ?string $remark, int $changedBy): bool
{

    $sql = "INSERT INTO stage_history (
            application_id,
            stage,
            changed_by,
            changed_at,
            remark
        ) VALUES (
            :application_id,
            :new_stage,
            :changed_by,
            NOW(),
            :remark
        )
    ";

    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        ':application_id' => $applicationId,
        ':new_stage' => $newStage,
        ':remark' => $remark,
        ':changed_by' => $changedBy
    ]);
}
