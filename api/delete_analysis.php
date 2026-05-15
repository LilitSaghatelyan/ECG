<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Only POST allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$id = isset($input['id']) ? (int)$input['id'] : 0;

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid id'], 400);
}

$analysisStmt = $pdo->prepare('
    SELECT id, patient_id, stored_file_name
    FROM analyses
    WHERE id = :id
    LIMIT 1
');
$analysisStmt->execute([':id' => $id]);
$analysis = $analysisStmt->fetch();

if (!$analysis) {
    jsonResponse(['success' => false, 'message' => 'Analysis not found'], 404);
}

$uploadPath = __DIR__ . '/../uploads/' . $analysis['stored_file_name'];
$warning = null;

try {
    $pdo->beginTransaction();

    $deleteStmt = $pdo->prepare('DELETE FROM analyses WHERE id = :id');
    $deleteStmt->execute([':id' => $id]);

    $patientCheckStmt = $pdo->prepare('SELECT COUNT(*) FROM analyses WHERE patient_id = :patient_id');
    $patientCheckStmt->execute([':patient_id' => $analysis['patient_id']]);
    $remainingAnalyses = (int)$patientCheckStmt->fetchColumn();

    if ($remainingAnalyses === 0) {
        $deletePatientStmt = $pdo->prepare('DELETE FROM patients WHERE id = :id');
        $deletePatientStmt->execute([':id' => $analysis['patient_id']]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    jsonResponse([
        'success' => false,
        'message' => 'Ջնջումը չհաջողվեց՝ ' . $e->getMessage(),
    ], 500);
}

if (is_file($uploadPath) && !@unlink($uploadPath)) {
    $warning = 'Անալիզը ջնջվեց, բայց ֆայլը չհաջողվեց հեռացնել uploads պանակից';
}

$response = [
    'success' => true,
    'message' => 'Deleted successfully',
];

if ($warning !== null) {
    $response['warning'] = $warning;
}

jsonResponse($response);