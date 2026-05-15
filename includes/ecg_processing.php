<?php
function meanValue(array $arr): float
{
    return count($arr) ? array_sum($arr) / count($arr) : 0.0;
}

function stdValue(array $arr): float
{
    $n = count($arr);
    if ($n < 2) {
        return 0.0;
    }

    $mean = meanValue($arr);
    $sum = 0.0;

    foreach ($arr as $v) {
        $sum += ($v - $mean) ** 2;
    }

    return sqrt($sum / $n);
}

function removeMean(array $signal): array
{
    $mean = meanValue($signal);
    return array_map(fn($v) => $v - $mean, $signal);
}

function movingAverageCentered(array $arr, int $windowSize): array
{
    $windowSize = max(1, $windowSize);
    if ($windowSize === 1) {
        return $arr;
    }

    $prefix = [0.0];
    $running = 0.0;

    foreach ($arr as $value) {
        $running += $value;
        $prefix[] = $running;
    }

    $half = intdiv($windowSize, 2);
    $out = [];
    $count = count($arr);

    for ($i = 0; $i < $count; $i++) {
        $start = max(0, $i - $half);
        $end = min($count - 1, $i + $half);
        $sum = $prefix[$end + 1] - $prefix[$start];
        $out[] = $sum / ($end - $start + 1);
    }

    return $out;
}

function derivativeSignal(array $signal): array
{
    $out = array_fill(0, count($signal), 0.0);

    for ($i = 1; $i < count($signal); $i++) {
        $out[$i] = $signal[$i] - $signal[$i - 1];
    }

    return $out;
}

function findLocalPeaks(array $signal, int $minDistance, float $threshold): array
{
    $peaks = [];
    $lastPeak = -$minDistance;
    $n = count($signal);

    for ($i = 1; $i < $n - 1; $i++) {
        $isPeak = $signal[$i] > $threshold
            && $signal[$i] >= $signal[$i - 1]
            && $signal[$i] > $signal[$i + 1];

        if (!$isPeak) {
            continue;
        }

        if ($i - $lastPeak >= $minDistance) {
            $peaks[] = $i;
            $lastPeak = $i;
        } else {
            $prevIndex = $peaks[count($peaks) - 1];
            if ($signal[$i] > $signal[$prevIndex]) {
                $peaks[count($peaks) - 1] = $i;
                $lastPeak = $i;
            }
        }
    }

    return $peaks;
}

function refineRPeaks(array $candidates, array $signal, int $fs): array
{
    $searchWindow = max(1, (int)round(0.08 * $fs));
    $minDistance = max(1, (int)round(0.12 * $fs));
    $refined = [];

    foreach ($candidates as $idx) {
        $start = max(0, $idx - $searchWindow);
        $end = min(count($signal) - 1, $idx + $searchWindow);

        $bestIndex = $start;
        $bestValue = $signal[$start];

        for ($i = $start + 1; $i <= $end; $i++) {
            if ($signal[$i] > $bestValue) {
                $bestValue = $signal[$i];
                $bestIndex = $i;
            }
        }

        if (!$refined) {
            $refined[] = $bestIndex;
            continue;
        }

        $last = $refined[count($refined) - 1];
        if ($bestIndex - $last >= $minDistance) {
            $refined[] = $bestIndex;
        } elseif ($signal[$bestIndex] > $signal[$last]) {
            $refined[count($refined) - 1] = $bestIndex;
        }
    }

    return $refined;
}

function nextPowerOfTwo(int $n): int
{
    $p = 1;
    while ($p < $n) {
        $p <<= 1;
    }
    return $p;
}

function fftRecursive(array $arr): array
{
    $n = count($arr);
    if ($n <= 1) {
        return $arr;
    }

    $even = [];
    $odd = [];

    for ($i = 0; $i < $n; $i += 2) {
        $even[] = $arr[$i];
        $odd[] = $arr[$i + 1];
    }

    $Fe = fftRecursive($even);
    $Fo = fftRecursive($odd);
    $out = array_fill(0, $n, ['re' => 0.0, 'im' => 0.0]);

    for ($k = 0; $k < $n / 2; $k++) {
        $angle = -2 * M_PI * $k / $n;
        $cos = cos($angle);
        $sin = sin($angle);

        $tre = $cos * $Fo[$k]['re'] - $sin * $Fo[$k]['im'];
        $tim = $sin * $Fo[$k]['re'] + $cos * $Fo[$k]['im'];

        $out[$k] = [
            're' => $Fe[$k]['re'] + $tre,
            'im' => $Fe[$k]['im'] + $tim,
        ];

        $out[$k + $n / 2] = [
            're' => $Fe[$k]['re'] - $tre,
            'im' => $Fe[$k]['im'] - $tim,
        ];
    }

    return $out;
}

function computeFFT(array $signal, int $fs, int $maxLength = 4096): array
{
    $signal = array_values($signal);
    $length = min(count($signal), $maxLength);
    $N = nextPowerOfTwo(max(2, $length));

    $input = [];
    for ($i = 0; $i < $N; $i++) {
        $input[] = [
            're' => $i < $length ? $signal[$i] : 0.0,
            'im' => 0.0,
        ];
    }

    $spectrum = fftRecursive($input);
    $half = (int)($N / 2);
    $freqs = [];
    $mags = [];

    for ($i = 0; $i < $half; $i++) {
        $freqs[] = $i * $fs / $N;
        $mags[] = hypot($spectrum[$i]['re'], $spectrum[$i]['im']) / $N;
    }

    return ['freqs' => $freqs, 'mags' => $mags];
}

function buildTimesIfMissing(array $samples, int $fs, array $times = []): array
{
    if ($times && count($times) === count($samples)) {
        return $times;
    }

    $times = [];
    for ($i = 0; $i < count($samples); $i++) {
        $times[] = $i / $fs;
    }

    return $times;
}

function findDominantFrequency(array $fft, float $maxFrequency): ?float
{
    $dominantFrequency = null;
    $bestMag = -INF;

    foreach ($fft['freqs'] as $i => $freq) {
        if ($freq > 0 && $freq <= $maxFrequency && $fft['mags'][$i] > $bestMag) {
            $bestMag = $fft['mags'][$i];
            $dominantFrequency = $freq;
        }
    }

    return $dominantFrequency;
}

function analyzeEcg(array $samples, int $fs, array $times = []): array
{
    $raw = removeMean($samples);

    $baselineWindow = max(1, (int)round(0.6 * $fs));
    $baseline = movingAverageCentered($raw, $baselineWindow);

    $highPassed = [];
    foreach ($raw as $i => $value) {
        $highPassed[] = $value - $baseline[$i];
    }

    $smoothWindow = max(1, (int)round(0.03 * $fs));
    $filtered = movingAverageCentered($highPassed, $smoothWindow);

    $diff = derivativeSignal($filtered);
    $squared = array_map(fn($v) => $v * $v, $diff);
    $integrated = movingAverageCentered($squared, max(1, (int)round(0.15 * $fs)));

    $minDistance = max(1, (int)round(0.25 * $fs));
    $threshold = meanValue($integrated) + 0.9 * stdValue($integrated);
    $candidates = findLocalPeaks($integrated, $minDistance, $threshold);

    if (count($candidates) < 2) {
        $threshold = meanValue($integrated) + 0.5 * stdValue($integrated);
        $candidates = findLocalPeaks($integrated, $minDistance, $threshold);
    }

    if (count($candidates) < 2) {
        $threshold = max($integrated) * 0.35;
        $candidates = findLocalPeaks($integrated, $minDistance, $threshold);
    }

    $peaks = refineRPeaks($candidates, $filtered, $fs);

    $rrSeconds = [];
    for ($i = 1; $i < count($peaks); $i++) {
        $rrSeconds[] = ($peaks[$i] - $peaks[$i - 1]) / $fs;
    }

    $rrMs = array_map(fn($v) => $v * 1000, $rrSeconds);

    $rrDiffs = [];
    for ($i = 1; $i < count($rrMs); $i++) {
        $rrDiffs[] = $rrMs[$i] - $rrMs[$i - 1];
    }

    $meanHr = count($rrSeconds) ? (60 / meanValue($rrSeconds)) : null;
    $sdnn = count($rrMs) ? stdValue($rrMs) : null;
    $rmssd = count($rrDiffs)
        ? sqrt(meanValue(array_map(fn($v) => $v * $v, $rrDiffs)))
        : null;

    $times = buildTimesIfMissing($samples, $fs, $times);
    $fft = computeFFT($filtered, $fs);

    return [
        'signal_type' => 'ecg',
        'raw' => $raw,
        'filtered' => $filtered,
        'times' => $times,
        'peaks' => $peaks,
        'rr_seconds' => $rrSeconds,
        'mean_hr' => $meanHr,
        'sdnn' => $sdnn,
        'rmssd' => $rmssd,
        'fft' => $fft,
        'dominant_frequency' => findDominantFrequency($fft, 40),
        'signal_mean' => meanValue($raw),
        'signal_std' => stdValue($raw),
        'sample_count' => count($samples),
        'peak_amplitude' => null,
        'rms_value' => null,
        'zero_crossing_rate' => null,
    ];
}

function analyzeAudio(array $samples, int $fs, array $times = []): array
{
    $raw = removeMean($samples);
    $smoothed = movingAverageCentered($raw, max(1, (int)round(0.01 * $fs)));

    $absolute = array_map(fn($v) => abs($v), $smoothed);
    $envelope = movingAverageCentered($absolute, max(1, (int)round(0.05 * $fs)));

    $minDistance = max(1, (int)round(0.35 * $fs));
    $threshold = meanValue($envelope) + 0.35 * stdValue($envelope);
    $peaks = findLocalPeaks($envelope, $minDistance, $threshold);

    if (count($peaks) < 2) {
        $threshold = meanValue($envelope) + 0.2 * stdValue($envelope);
        $peaks = findLocalPeaks($envelope, $minDistance, $threshold);
    }

    $intervals = [];
    for ($i = 1; $i < count($peaks); $i++) {
        $intervals[] = ($peaks[$i] - $peaks[$i - 1]) / $fs;
    }

    $estimatedHr = count($intervals) ? (60 / meanValue($intervals)) : null;

    $energy = 0.0;
    $peakAmplitude = 0.0;
    $zeroCrossings = 0;

    foreach ($raw as $i => $value) {
        $energy += $value * $value;
        $peakAmplitude = max($peakAmplitude, abs($value));

        if ($i > 0) {
            $previous = $raw[$i - 1];
            if (($previous < 0 && $value >= 0) || ($previous > 0 && $value <= 0)) {
                $zeroCrossings++;
            }
        }
    }

    $durationSeconds = count($raw) / max(1, $fs);
    $rmsValue = count($raw) ? sqrt($energy / count($raw)) : null;
    $zcr = $durationSeconds > 0 ? $zeroCrossings / $durationSeconds : null;

    $times = buildTimesIfMissing($samples, $fs, $times);
    $fft = computeFFT($smoothed, $fs, 8192);

    return [
        'signal_type' => 'audio',
        'raw' => $raw,
        'filtered' => $envelope,
        'times' => $times,
        'peaks' => $peaks,
        'rr_seconds' => $intervals,
        'mean_hr' => $estimatedHr,
        'sdnn' => $rmsValue,
        'rmssd' => $zcr,
        'fft' => $fft,
        'dominant_frequency' => findDominantFrequency($fft, min(300, $fs / 2)),
        'signal_mean' => meanValue($raw),
        'signal_std' => stdValue($raw),
        'sample_count' => count($samples),
        'peak_amplitude' => $peakAmplitude,
        'rms_value' => $rmsValue,
        'zero_crossing_rate' => $zcr,
    ];
}

function analyzeSignal(array $samples, int $fs, array $times = [], string $signalType = 'ecg'): array
{
    if ($signalType === 'audio') {
        return analyzeAudio($samples, $fs, $times);
    }

    return analyzeEcg($samples, $fs, $times);
}