<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$stmt = $pdo->query('
    SELECT
        a.id,
        a.signal_type,
        a.file_name,
        a.sampling_frequency,
        a.sample_count,
        a.peak_count,
        a.mean_hr,
        a.sdnn,
        a.rmssd,
        a.rms_value,
        a.zero_crossing_rate,
        a.peak_amplitude,
        a.created_at,
        a.notes,
        p.full_name,
        p.age,
        p.gender
    FROM analyses a
    INNER JOIN patients p ON p.id = a.patient_id
    ORDER BY a.id DESC
');

$rows = $stmt->fetchAll();

foreach ($rows as &$row) {
    $row['signal_type'] = normalizeSignalType($row['signal_type'] ?? null, $row['notes'] ?? null);
    $row['notes'] = cleanAnalysisNotes($row['notes'] ?? null);
}
unset($row);

jsonResponse([
    'success' => true,
    'data' => $rows,
]);