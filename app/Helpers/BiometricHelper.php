<?php
namespace App\Helpers;

class BiometricHelper {
    const DESCRIPTOR_LENGTH = 128;

    /**
     * Validates a 128-dimensional neural face descriptor.
     * Returns normalized float array or null if invalid.
     */
    public static function validateDescriptor($descriptor): ?array {
        if (!is_array($descriptor) || count($descriptor) !== self::DESCRIPTOR_LENGTH) {
            return null;
        }

        $floats = [];
        $sumSq = 0.0;

        foreach ($descriptor as $val) {
            if (!is_numeric($val)) {
                return null;
            }
            $f = (float)$val;
            if (!is_finite($f)) {
                return null;
            }
            $floats[] = $f;
            $sumSq += $f * $f;
        }

        $norm = sqrt($sumSq);
        // Reject zero/near-zero or absurdly large vectors
        if ($norm < 0.1 || $norm > 20.0) {
            return null;
        }

        return $floats;
    }

    /**
     * Computes Euclidean distance between two 128-D descriptors.
     */
    public static function euclideanDistance(array $a, array $b): float {
        $sum = 0.0;
        for ($i = 0; $i < self::DESCRIPTOR_LENGTH; $i++) {
            $diff = $a[$i] - $b[$i];
            $sum += $diff * $diff;
        }
        return sqrt($sum);
    }

    /**
     * Computes Cosine similarity between two 128-D descriptors.
     */
    public static function cosineSimilarity(array $a, array $b): float {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        for ($i = 0; $i < self::DESCRIPTOR_LENGTH; $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }
        $denom = sqrt($normA) * sqrt($normB);
        if ($denom <= 0.0) {
            return 0.0;
        }
        return $dot / $denom;
    }

    /**
     * Validates multiple enrollment descriptors, checks internal identity consistency,
     * and computes a stable averaged 128-D template.
     *
     * @return array{valid:bool, error?:string, avg?:array, samples?:array}
     */
    public static function buildEnrollmentTemplate(array $rawDescriptors): array {
        $validDescriptors = [];
        foreach ($rawDescriptors as $raw) {
            $v = self::validateDescriptor($raw);
            if ($v !== null) {
                $validDescriptors[] = $v;
            }
        }

        if (count($validDescriptors) < 4) {
            return [
                'valid' => false,
                'error' => 'Not enough valid facial descriptors captured. Ensure your face is clearly visible inside the oval.'
            ];
        }

        // Compute mean descriptor first
        $count = count($validDescriptors);
        $avg = array_fill(0, self::DESCRIPTOR_LENGTH, 0.0);
        foreach ($validDescriptors as $desc) {
            for ($i = 0; $i < self::DESCRIPTOR_LENGTH; $i++) {
                $avg[$i] += $desc[$i];
            }
        }
        for ($i = 0; $i < self::DESCRIPTOR_LENGTH; $i++) {
            $avg[$i] /= $count;
        }

        // Consistency check: ensure all captured enrollment frames belong to the SAME person
        $outliers = 0;
        foreach ($validDescriptors as $desc) {
            $dist = self::euclideanDistance($desc, $avg);
            if ($dist > 0.55) {
                $outliers++;
            }
        }
        if ($outliers > floor($count / 3)) {
            return [
                'valid' => false,
                'error' => 'Inconsistent face detected during enrollment. Only one person may enroll their face.'
            ];
        }

        return [
            'valid' => true,
            'avg' => $avg,
            'samples' => array_slice($validDescriptors, 0, 8)
        ];
    }

    /**
     * Verifies a live descriptor (or set of live descriptors) against a stored enrollment template.
     */
    public static function verifyAgainstTemplate(array $liveDescriptors, array $storedTemplate, float $threshold = 0.60): array {
        if (empty($storedTemplate['avg'])) {
            return [
                'verified' => false,
                'score' => 0.0,
                'distance' => 1.0,
                'reason' => 'No enrolled biometric template found for this account.'
            ];
        }

        $storedAvg = self::validateDescriptor($storedTemplate['avg']);
        if ($storedAvg === null) {
            return [
                'verified' => false,
                'score' => 0.0,
                'distance' => 1.0,
                'reason' => 'Stored biometric template is corrupted. Please re-enroll.'
            ];
        }

        // Validate live descriptors and ensure consistency across live verification frames
        $validLive = [];
        foreach ($liveDescriptors as $raw) {
            $v = self::validateDescriptor($raw);
            if ($v !== null) {
                $validLive[] = $v;
            }
        }

        if (empty($validLive)) {
            return [
                'verified' => false,
                'score' => 0.0,
                'distance' => 1.0,
                'reason' => 'No valid live face embedding detected. Ensure a real human face is centered in the oval.'
            ];
        }

        // Average live frames for noise reduction
        $liveCount = count($validLive);
        $liveAvg = array_fill(0, self::DESCRIPTOR_LENGTH, 0.0);
        foreach ($validLive as $desc) {
            for ($i = 0; $i < self::DESCRIPTOR_LENGTH; $i++) {
                $liveAvg[$i] += $desc[$i];
            }
        }
        for ($i = 0; $i < self::DESCRIPTOR_LENGTH; $i++) {
            $liveAvg[$i] /= $liveCount;
        }

        // Check consistency between live frames (prevents face swap during liveness)
        // Note: face-api.js ResNet-34 128-D descriptors have L2 norm ~1.33, so same person across movement is <= 0.58
        if ($liveCount >= 2) {
            foreach ($validLive as $desc) {
                if (self::euclideanDistance($desc, $liveAvg) > 0.56) {
                    return [
                        'verified' => false,
                        'score' => 0.0,
                        'distance' => 1.0,
                        'reason' => 'Face identity changed during verification sequence. Verification blocked.'
                    ];
                }
            }
        }

        // Compare live embedding against stored averaged template AND enrolled samples
        $avgDist = self::euclideanDistance($liveAvg, $storedAvg);
        $avgCosSim = self::cosineSimilarity($liveAvg, $storedAvg);

        $bestSampleDist = $avgDist;
        $bestSampleCosSim = $avgCosSim;
        if (!empty($storedTemplate['samples']) && is_array($storedTemplate['samples'])) {
            foreach ($storedTemplate['samples'] as $rawSample) {
                $sample = self::validateDescriptor($rawSample);
                if ($sample !== null) {
                    $sd = self::euclideanDistance($liveAvg, $sample);
                    if ($sd < $bestSampleDist) {
                        $bestSampleDist = $sd;
                        $bestSampleCosSim = self::cosineSimilarity($liveAvg, $sample);
                    }
                }
            }
        }

        // Blend averaged template distance with closest enrolled sample (prevents single-angle false rejects)
        $distance = min($avgDist, ($avgDist * 0.65) + ($bestSampleDist * 0.35));
        $cosSim = max($avgCosSim, $bestSampleCosSim);

        // Calibrated for @vladmandic/face-api ResNet-34 128-D descriptors (norm ~1.33):
        // Official face-api.js threshold is 0.60; same person typically 0.15-0.55, different person 0.68-1.15.
        // Default slider 0.60 => maxDistance 0.58 (strictly rejects imposters, reliably accepts enrolled owner).
        $clampedThreshold = max(0.45, min(0.85, $threshold));
        $maxDistance = 0.58 + (0.60 - $clampedThreshold) * 0.45;
        $maxDistance = max(0.42, min(0.62, $maxDistance));

        // Similarity score on [0, 1] scale for logs & display
        $score = max(0.0, min(1.0, 1.0 - ($distance / 1.15)));

        $verified = ($distance <= $maxDistance) && ($cosSim >= 0.84);

        if (!$verified) {
            $pct = round($score * 100, 1);
            $distStr = round($distance, 3);
            return [
                'verified' => false,
                'score' => round($score, 4),
                'distance' => $distStr,
                'similarity' => round($cosSim, 4),
                'threshold' => $clampedThreshold,
                'reason' => "Face does not match the registered student profile for this account (Match: {$pct}%, Distance: {$distStr}). Access denied."
            ];
        }

        return [
            'verified' => true,
            'score' => round($score, 4),
            'distance' => round($distance, 4),
            'similarity' => round($cosSim, 4),
            'threshold' => $clampedThreshold,
            'message' => 'Biometric facial identity verified.'
        ];
    }

    const ALL_CHALLENGES = ['turn_left', 'turn_right', 'blink', 'open_mouth'];

    /**
     * Generates a fresh randomized sequence of active liveness challenges.
     */
    public static function generateChallenges(int $count = 2): array {
        $pool = self::ALL_CHALLENGES;
        shuffle($pool);
        return array_slice($pool, 0, max(1, min($count, count($pool))));
    }

    /**
     * Returns human-readable metadata for each challenge type.
     */
    public static function getChallengeMeta(string $challenge): array {
        $map = [
            'turn_left' => [
                'title' => 'Turn Head Left',
                'desc' => 'Gently turn your head slightly to the left.',
                'icon' => 'fa-arrow-left'
            ],
            'turn_right' => [
                'title' => 'Turn Head Right',
                'desc' => 'Gently turn your head slightly to the right.',
                'icon' => 'fa-arrow-right'
            ],
            'blink' => [
                'title' => 'Blink Your Eyes',
                'desc' => 'Look straight and blink naturally.',
                'icon' => 'fa-eye'
            ],
            'open_mouth' => [
                'title' => 'Open Your Mouth',
                'desc' => 'Open your mouth slightly then close it.',
                'icon' => 'fa-face-surprise'
            ]
        ];
        return $map[$challenge] ?? ['title' => 'Follow Prompt', 'desc' => 'Complete the on-screen movement.', 'icon' => 'fa-user-check'];
    }

    /**
     * Validates active liveness proof against the server-issued randomized challenges.
     */
    public static function validateLivenessProof($proof, array $expectedChallenges = []): array {
        if (!is_array($proof) || empty($proof['passed'])) {
            return ['valid' => false, 'reason' => 'Active liveness verification was not completed.'];
        }

        $steps = $proof['steps_completed'] ?? [];
        if (!is_array($steps)) {
            return ['valid' => false, 'reason' => 'Missing liveness step verification data.'];
        }

        if (empty($proof['oval_validated'])) {
            return ['valid' => false, 'reason' => 'Face position inside the oval guide was not validated.'];
        }

        // Always require initial center + final capture confirmation + all server-issued random challenges
        $required = array_merge(['center_initial'], $expectedChallenges, ['center_final']);
        foreach ($required as $step) {
            if (!in_array($step, $steps, true)) {
                return ['valid' => false, 'reason' => "Incomplete liveness check: required step '{$step}' was not completed."];
            }
        }

        // Validate real measured biometric telemetry for every issued challenge
        $metrics = is_array($proof['metrics'] ?? null) ? $proof['metrics'] : $proof;

        foreach ($expectedChallenges as $ch) {
            if ($ch === 'turn_left') {
                if (!isset($metrics['left_yaw']) || (float)$metrics['left_yaw'] > -0.12) {
                    return ['valid' => false, 'reason' => 'Head turn LEFT was not genuinely detected.'];
                }
            } elseif ($ch === 'turn_right') {
                if (!isset($metrics['right_yaw']) || (float)$metrics['right_yaw'] < 0.12) {
                    return ['valid' => false, 'reason' => 'Head turn RIGHT was not genuinely detected.'];
                }
            } elseif ($ch === 'blink') {
                if ((int)($metrics['blink_count'] ?? 0) < 1) {
                    return ['valid' => false, 'reason' => 'Natural eye blink was not detected.'];
                }
            } elseif ($ch === 'open_mouth') {
                if (!isset($metrics['max_mar']) || (float)$metrics['max_mar'] < 0.25) {
                    return ['valid' => false, 'reason' => 'Mouth opening movement was not detected.'];
                }
            }
        }

        $duration = (int)($proof['duration_ms'] ?? 0);
        if ($duration < 800) {
            return ['valid' => false, 'reason' => 'Liveness sequence completed abnormally fast. Please try again.'];
        }

        return ['valid' => true];
    }
}
