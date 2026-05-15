<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid id'], 400);
}

$analysisStmt = $pdo->prepare('
    SELECT a.*, p.full_name, p.age, p.gender
    FROM analyses a
    INNER JOIN patients p ON p.id = a.patient_id
    WHERE a.id = :id
');

$analysisStmt->execute([':id' => $id]);
$analysis = $analysisStmt->fetch();

if (!$analysis) {
    jsonResponse(['success' => false, 'message' => 'Analysis not found'], 404);
}

$analysis['signal_type'] = normalizeSignalType($analysis['signal_type'] ?? null, $analysis['notes'] ?? null);
$analysis['notes'] = cleanAnalysisNotes($analysis['notes'] ?? null);

$samplesStmt = $pdo->prepare('
    SELECT sample_index, time_value, raw_value, filtered_value
    FROM ecg_samples
    WHERE analysis_id = :id
    ORDER BY sample_index ASC
    LIMIT 2500
');
$samplesStmt->execute([':id' => $id]);
$samples = $samplesStmt->fetchAll();

$peaksStmt = $pdo->prepare('
    SELECT peak_index, peak_time, peak_value
    FROM ecg_peaks
    WHERE analysis_id = :id
    ORDER BY peak_index ASC
');
$peaksStmt->execute([':id' => $id]);
$peaks = $peaksStmt->fetchAll();

$rrStmt = $pdo->prepare('
    SELECT rr_order_num, rr_seconds, rr_milliseconds
    FROM rr_intervals
    WHERE analysis_id = :id
    ORDER BY rr_order_num ASC
');
$rrStmt->execute([':id' => $id]);
$rr = $rrStmt->fetchAll();

$fftStmt = $pdo->prepare('
    SELECT bin_order_num, frequency, magnitude
    FROM fft_bins
    WHERE analysis_id = :id
    ORDER BY bin_order_num ASC
    LIMIT 1200
');
$fftStmt->execute([':id' => $id]);
$fft = $fftStmt->fetchAll();

jsonResponse([
    'success' => true,
    'analysis' => $analysis,
    'samples' => $samples,
    'peaks' => $peaks,
    'rr_intervals' => $rr,
    'fft' => $fft,
]);