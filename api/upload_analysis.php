<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ecg_processing.php';

const MAX_UPLOAD_SIZE_BYTES = 10485760;
const DEFAULT_FS = 250;
const MAX_SAMPLES_TO_STORE = 20000;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Only POST allowed'], 405);
}

$fullName = sanitizeString($_POST['full_name'] ?? '');
$age = isset($_POST['age']) && $_POST['age'] !== '' ? (int)$_POST['age'] : null;
$gender = sanitizeString($_POST['gender'] ?? '');
$notes = sanitizeString($_POST['notes'] ?? '');
$samplingFrequency = isset($_POST['sampling_frequency']) ? (int)$_POST['sampling_frequency'] : DEFAULT_FS;

if ($fullName === '') {
    jsonResponse(['success' => false, 'message' => 'Լրացրու անունը'], 400);
}

if ($age !== null && ($age < 1 || $age > 120)) {
    jsonResponse(['success' => false, 'message' => 'Տարիքը պետք է լինի 1-ից 120 միջակայքում'], 400);
}

if ($samplingFrequency < 1 || $samplingFrequency > 10000) {
    jsonResponse(['success' => false, 'message' => 'Sampling frequency-ը սխալ է'], 400);
}

if (!isset($_FILES['ecg_file']) || $_FILES['ecg_file']['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(['success' => false, 'message' => 'Ֆայլը չի բեռնվել'], 400);
}

$fileSize = (int)($_FILES['ecg_file']['size'] ?? 0);

if ($fileSize <= 0) {
    jsonResponse(['success' => false, 'message' => 'Ֆայլը դատարկ է'], 400);
}

if ($fileSize > MAX_UPLOAD_SIZE_BYTES) {
    jsonResponse(['success' => false, 'message' => 'Ֆայլը չափազանց մեծ է։ Առավելագույնը 10 ՄԲ'], 400);
}

$originalName = $_FILES['ecg_file']['name'] ?? '';
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

if (!in_array($extension, ['csv', 'txt', 'wav'], true)) {
    jsonResponse(['success' => false, 'message' => 'Թույլատրվում են միայն CSV, TXT կամ WAV ֆայլեր'], 400);
}

$uploadDir = __DIR__ . '/../uploads/';

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
    jsonResponse(['success' => false, 'message' => 'Չհաջողվեց ստեղծել uploads պանակը'], 500);
}

$baseName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
$baseName = trim((string)$baseName, '._');
$baseName = $baseName !== '' ? $baseName : 'ecg_signal';

$storedFileName = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '_' . $baseName . '.' . $extension;
$targetPath = $uploadDir . $storedFileName;

if (!move_uploaded_file($_FILES['ecg_file']['tmp_name'], $targetPath)) {
    jsonResponse(['success' => false, 'message' => 'Չհաջողվեց պահպանել ֆայլը'], 500);
}

try {
    $parsed = parseSignalFile($targetPath, $extension);

    if ($extension === 'wav' && !empty($parsed['sampling_frequency'])) {
        $samplingFrequency = (int)$parsed['sampling_frequency'];
    }

    $signalType = $parsed['signal_type'] ?? 'ecg';

    $analysis = analyzeSignal(
        $parsed['samples'],
        $samplingFrequency,
        $parsed['times'] ?? [],
        'ecg'
    );

    $durationSeconds = calculateDurationSeconds($parsed['samples'], $samplingFrequency, $analysis['times']);

    $pdo->beginTransaction();

    $patientStmt = $pdo->prepare('
        INSERT INTO patients (full_name, age, gender)
        VALUES (:full_name, :age, :gender)
    ');

    $patientStmt->execute([
        ':full_name' => $fullName,
        ':age' => $age,
        ':gender' => $gender !== '' ? $gender : null,
    ]);

    $patientId = (int)$pdo->lastInsertId();

    $finalNotes = $notes !== '' ? $notes : null;

    if ($signalType === 'ecg_wav') {
        $wavInfo = $parsed['wav_info'] ?? [];
        $wavText = 'WAV ECG ֆայլ';
        $wavText .= isset($wavInfo['channels']) ? ', channels=' . $wavInfo['channels'] : '';
        $wavText .= isset($wavInfo['bits_per_sample']) ? ', bit=' . $wavInfo['bits_per_sample'] : '';
        $finalNotes = trim(($finalNotes ? $finalNotes . "\n" : '') . $wavText);
    }

    $analysisStmt = $pdo->prepare('
        INSERT INTO analyses (
            patient_id, signal_type, file_name, stored_file_name, sampling_frequency, sample_count,
            duration_seconds, peak_count, mean_hr, sdnn, rmssd,
            dominant_frequency, signal_mean, signal_std, peak_amplitude, rms_value, zero_crossing_rate, notes
        ) VALUES (
            :patient_id, :signal_type, :file_name, :stored_file_name, :sampling_frequency, :sample_count,
            :duration_seconds, :peak_count, :mean_hr, :sdnn, :rmssd,
            :dominant_frequency, :signal_mean, :signal_std, :peak_amplitude, :rms_value, :zero_crossing_rate, :notes
        )
    ');

    $analysisStmt->execute([
        ':patient_id' => $patientId,
        ':signal_type' => $signalType,
        ':file_name' => $originalName,
        ':stored_file_name' => $storedFileName,
        ':sampling_frequency' => $samplingFrequency,
        ':sample_count' => count($parsed['samples']),
        ':duration_seconds' => $durationSeconds,
        ':peak_count' => count($analysis['peaks']),
        ':mean_hr' => $analysis['mean_hr'],
        ':sdnn' => $analysis['sdnn'],
        ':rmssd' => $analysis['rmssd'],
        ':dominant_frequency' => $analysis['dominant_frequency'],
        ':signal_mean' => $analysis['signal_mean'],
        ':signal_std' => $analysis['signal_std'],
        ':peak_amplitude' => $analysis['peak_amplitude'],
        ':rms_value' => $analysis['rms_value'],
        ':zero_crossing_rate' => $analysis['zero_crossing_rate'],
        ':notes' => $finalNotes !== '' ? $finalNotes : null,
    ]);

    $analysisId = (int)$pdo->lastInsertId();

    $sampleStmt = $pdo->prepare('
        INSERT INTO ecg_samples (analysis_id, sample_index, time_value, raw_value, filtered_value)
        VALUES (:analysis_id, :sample_index, :time_value, :raw_value, :filtered_value)
    ');

    $samplesToStore = min(count($analysis['raw']), MAX_SAMPLES_TO_STORE);

    for ($i = 0; $i < $samplesToStore; $i++) {
        $sampleStmt->execute([
            ':analysis_id' => $analysisId,
            ':sample_index' => $i,
            ':time_value' => $analysis['times'][$i] ?? null,
            ':raw_value' => $analysis['raw'][$i] ?? 0,
            ':filtered_value' => $analysis['filtered'][$i] ?? null,
        ]);
    }

    $peakStmt = $pdo->prepare('
        INSERT INTO ecg_peaks (analysis_id, peak_index, peak_time, peak_value)
        VALUES (:analysis_id, :peak_index, :peak_time, :peak_value)
    ');

    foreach ($analysis['peaks'] as $peakIndex) {
        $peakStmt->execute([
            ':analysis_id' => $analysisId,
            ':peak_index' => $peakIndex,
            ':peak_time' => $analysis['times'][$peakIndex] ?? null,
            ':peak_value' => $analysis['filtered'][$peakIndex] ?? null,
        ]);
    }

    $rrStmt = $pdo->prepare('
        INSERT INTO rr_intervals (analysis_id, rr_order_num, rr_seconds, rr_milliseconds)
        VALUES (:analysis_id, :rr_order_num, :rr_seconds, :rr_milliseconds)
    ');

    foreach ($analysis['rr_seconds'] as $i => $rrSec) {
        $rrStmt->execute([
            ':analysis_id' => $analysisId,
            ':rr_order_num' => $i + 1,
            ':rr_seconds' => $rrSec,
            ':rr_milliseconds' => $rrSec * 1000,
        ]);
    }

    $fftStmt = $pdo->prepare('
        INSERT INTO fft_bins (analysis_id, bin_order_num, frequency, magnitude)
        VALUES (:analysis_id, :bin_order_num, :frequency, :magnitude)
    ');

    foreach ($analysis['fft']['freqs'] as $i => $freq) {
        $fftStmt->execute([
            ':analysis_id' => $analysisId,
            ':bin_order_num' => $i,
            ':frequency' => $freq,
            ':magnitude' => $analysis['fft']['mags'][$i] ?? 0,
        ]);
    }

    $pdo->commit();

    $chartLimit = 2500;
    $limitedPeaks = array_values(array_filter(
        $analysis['peaks'],
        static fn($peakIndex) => $peakIndex < $chartLimit
    ));

    jsonResponse([
        'success' => true,
        'message' => 'Անալիզը հաջողությամբ պահպանվեց',
        'analysis_id' => $analysisId,
        'metrics' => [
            'source_type' => $extension === 'wav' ? 'wav' : 'text',
            'signal_type' => $signalType,
            'peak_count' => count($analysis['peaks']),
            'mean_hr' => $analysis['mean_hr'],
            'sdnn' => $analysis['sdnn'],
            'rmssd' => $analysis['rmssd'],
            'duration_seconds' => $durationSeconds,
            'dominant_frequency' => $analysis['dominant_frequency'],
            'sampling_frequency' => $samplingFrequency,
        ],
        'chart_data' => [
            'times' => array_slice($analysis['times'], 0, $chartLimit),
            'raw' => array_slice($analysis['raw'], 0, $chartLimit),
            'filtered' => array_slice($analysis['filtered'], 0, $chartLimit),
            'peaks' => $limitedPeaks,
            'fft_freqs' => $analysis['fft']['freqs'],
            'fft_mags' => $analysis['fft']['mags'],
        ],
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (is_file($targetPath)) {
        @unlink($targetPath);
    }

    jsonResponse([
        'success' => false,
        'message' => 'Սխալ՝ ' . $e->getMessage(),
    ], 500);
}