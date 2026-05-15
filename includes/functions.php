<?php

function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function sanitizeString(?string $value): string
{
    return trim((string)$value);
}

function parseCsvLine(string $line): array
{
    $commaCount = substr_count($line, ',');
    $semicolonCount = substr_count($line, ';');
    $separator = $semicolonCount > $commaCount ? ';' : ',';

    return array_map('trim', str_getcsv($line, $separator));
}

function toFloatOrNull($value): ?float
{
    if ($value === null) {
        return null;
    }

    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    $value = str_replace(' ', '', $value);
    $value = str_replace(',', '.', $value);

    if (!is_numeric($value)) {
        return null;
    }

    return (float)$value;
}

function normalizeSignalType(?string $signalType, ?string $notes = ''): string
{
    $signalType = strtolower(trim((string)$signalType));

    if (in_array($signalType, ['ecg', 'ecg_wav', 'audio'], true)) {
        return $signalType;
    }

    return stripos((string)$notes, 'Signal type: audio') !== false ? 'audio' : 'ecg';
}

function cleanAnalysisNotes(?string $notes): string
{
    $notes = (string)$notes;
    $notes = preg_replace('/^\s*Signal type:\s*audio\s*/i', '', $notes) ?? $notes;

    return trim($notes);
}

function calculateDurationSeconds(array $samples, int $fs, array $times = []): float
{
    if (count($times) === count($samples) && count($times) >= 2) {
        $start = (float)$times[0];
        $end = (float)$times[count($times) - 1];

        if ($end > $start) {
            return round($end - $start, 3);
        }
    }

    return round(count($samples) / max(1, $fs), 3);
}

function parseEcgFile(string $filePath): array
{
    $content = file_get_contents($filePath);

    if ($content === false || trim($content) === '') {
        throw new RuntimeException('Ֆայլը դատարկ է կամ չի կարդացվում');
    }

    $lines = preg_split('/\r\n|\r|\n/', trim($content));
    $samples = [];
    $times = [];

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '') {
            continue;
        }

        $cells = parseCsvLine($line);
        $numbers = [];

        foreach ($cells as $cell) {
            $num = toFloatOrNull($cell);

            if ($num !== null) {
                $numbers[] = $num;
            }
        }

        if (count($numbers) >= 2) {
            $times[] = $numbers[0];
            $samples[] = $numbers[1];
        } elseif (count($numbers) === 1) {
            $samples[] = $numbers[0];
        }
    }

    if (count($samples) < 10) {
        throw new RuntimeException('Բավարար ECG տվյալներ չեն գտնվել');
    }

    if (count($times) !== count($samples)) {
        $times = [];
    }

    return [
        'signal_type' => 'ecg',
        'samples' => $samples,
        'times' => $times,
        'sampling_frequency' => null,
    ];
}

function readLittleEndianUnsigned(string $bytes): int
{
    $value = 0;
    $length = strlen($bytes);

    for ($i = 0; $i < $length; $i++) {
        $value |= ord($bytes[$i]) << ($i * 8);
    }

    return $value;
}

function readLittleEndianSigned(string $bytes, int $bitsPerSample): int
{
    $unsigned = readLittleEndianUnsigned($bytes);
    $signBit = 1 << ($bitsPerSample - 1);
    $fullScale = 1 << $bitsPerSample;

    if ($unsigned & $signBit) {
        return $unsigned - $fullScale;
    }

    return $unsigned;
}

function parseWavFile(string $filePath): array
{
    $binary = file_get_contents($filePath);

    if ($binary === false || strlen($binary) < 44) {
        throw new RuntimeException('WAV ֆայլը չի կարդացվում կամ վնասված է');
    }

    if (substr($binary, 0, 4) !== 'RIFF' || substr($binary, 8, 4) !== 'WAVE') {
        throw new RuntimeException('Ֆայլը WAV ֆորմատ չէ');
    }

    $offset = 12;
    $length = strlen($binary);
    $format = null;
    $audioData = null;

    while ($offset + 8 <= $length) {
        $chunkId = substr($binary, $offset, 4);
        $chunkSize = readLittleEndianUnsigned(substr($binary, $offset + 4, 4));
        $chunkStart = $offset + 8;

        if ($chunkStart + $chunkSize > $length) {
            break;
        }

        if ($chunkId === 'fmt ') {
            $chunk = substr($binary, $chunkStart, $chunkSize);

            $audioFormat = readLittleEndianUnsigned(substr($chunk, 0, 2));
            $channels = readLittleEndianUnsigned(substr($chunk, 2, 2));
            $sampleRate = readLittleEndianUnsigned(substr($chunk, 4, 4));
            $bitsPerSample = readLittleEndianUnsigned(substr($chunk, 14, 2));

            $format = [
                'audio_format' => $audioFormat,
                'channels' => $channels,
                'sample_rate' => $sampleRate,
                'bits_per_sample' => $bitsPerSample,
            ];
        }

        if ($chunkId === 'data') {
            $audioData = substr($binary, $chunkStart, $chunkSize);
        }

        $offset = $chunkStart + $chunkSize + ($chunkSize % 2);
    }

    if (!$format || $audioData === null) {
        throw new RuntimeException('WAV ֆայլի fmt կամ data հատվածը չի գտնվել');
    }

    if ((int)$format['audio_format'] !== 1) {
        throw new RuntimeException('Թույլատրվում է միայն PCM WAV ֆայլ');
    }

    $channels = (int)$format['channels'];
    $sampleRate = (int)$format['sample_rate'];
    $bitsPerSample = (int)$format['bits_per_sample'];

    if ($channels < 1 || $channels > 2) {
        throw new RuntimeException('WAV ֆայլը պետք է լինի mono կամ stereo');
    }

    if (!in_array($bitsPerSample, [8, 16, 24, 32], true)) {
        throw new RuntimeException('WAV bit depth-ը պետք է լինի 8, 16, 24 կամ 32-bit PCM');
    }

    if ($sampleRate < 1 || $sampleRate > 192000) {
        throw new RuntimeException('WAV sample rate-ը սխալ է');
    }

    $bytesPerSample = (int)($bitsPerSample / 8);
    $frameSize = $bytesPerSample * $channels;

    if ($frameSize <= 0) {
        throw new RuntimeException('WAV frame size-ը սխալ է');
    }

    $frameCount = intdiv(strlen($audioData), $frameSize);
    $samples = [];
    $times = [];
    $maxAbs = 0.0;

    for ($frame = 0; $frame < $frameCount; $frame++) {
        $frameOffset = $frame * $frameSize;
        $sum = 0.0;

        for ($channel = 0; $channel < $channels; $channel++) {
            $sampleOffset = $frameOffset + ($channel * $bytesPerSample);
            $sampleBytes = substr($audioData, $sampleOffset, $bytesPerSample);

            if ($bitsPerSample === 8) {
                $value = (ord($sampleBytes[0]) - 128) / 128;
            } else {
                $signed = readLittleEndianSigned($sampleBytes, $bitsPerSample);
                $value = $signed / ((1 << ($bitsPerSample - 1)) - 1);
            }

            $sum += $value;
        }

        $sample = $sum / $channels;
        $samples[] = $sample;
        $times[] = $frame / $sampleRate;
        $maxAbs = max($maxAbs, abs($sample));
    }

    if (count($samples) < 10) {
        throw new RuntimeException('WAV ֆայլում բավարար ազդանշան չկա');
    }

    if ($maxAbs > 0) {
        foreach ($samples as $i => $value) {
            $samples[$i] = $value / $maxAbs;
        }
    }

    return [
        'signal_type' => 'ecg_wav',
        'samples' => $samples,
        'times' => $times,
        'sampling_frequency' => $sampleRate,
        'wav_info' => [
            'channels' => $channels,
            'bits_per_sample' => $bitsPerSample,
            'sample_rate' => $sampleRate,
            'duration_seconds' => count($samples) / $sampleRate,
        ],
    ];
}

function parseSignalFile(string $filePath, string $extension): array
{
    $extension = strtolower($extension);

    if ($extension === 'wav') {
        return parseWavFile($filePath);
    }

    return parseEcgFile($filePath);
}