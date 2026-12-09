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
        if ($liveCount >= 2) {
            foreach ($validLive as $desc) {
                if (self::euclideanDistance($desc, $liveAvg) > 0.45) {
                    return [
                        'verified' => false,
                        'score' => 0.0,
                        'distance' => 1.0,
                        'reason' => 'Face identity changed during verification sequence. Verification blocked.'
                    ];
                }
            }
        }

        // Compare averaged live embedding against stored enrolled embedding
        $distance = self::euclideanDistance($liveAvg, $storedAvg);
        $cosSim = self::cosineSimilarity($liveAvg, $storedAvg);

        // Convert threshold (default 0.60 -> max Euclidean distance 0.48)
        // Strict safety bounds: [0.30, 0.56]
        $clampedThreshold = max(0.45, min(0.85, $threshold));
        $maxDistance = 1.2 * (1.0 - $clampedThreshold);
        $maxDistance = max(0.30, min(0.56, $maxDistance));

        // Similarity score on [0, 1] scale matching threshold
        $score = max(0.0, min(1.0, 1.0 - ($distance / 1.2)));

        $verified = ($distance <= $maxDistance) && ($cosSim >= 0.72);

        if (!$verified) {
            $pct = round($score * 100, 1);
            return [
                'verified' => false,
                'score' => round($score, 4),
                'distance' => round($distance, 4),
                'similarity' => round($cosSim, 4),
                'threshold' => $clampedThreshold,
                'reason' => "Face does not match the registered student profile for this account (Match: {$pct}%). Access denied."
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

    /**
     * Validates active liveness proof submitted by the state machine.
     */
    public static function validateLivenessProof($proof, bool $requireBlink = true): array {
        if (!is_array($proof) || empty($proof['passed'])) {
            return ['valid' => false, 'reason' => 'Active liveness verification was not completed.'];
        }

        $steps = $proof['steps_completed'] ?? [];
        if (!is_array($steps)) {
            return ['valid' => false, 'reason' => 'Missing liveness step verification data.'];
        }

        $required = $requireBlink
            ? ['center_initial', 'turn_left', 'turn_right', 'blink_twice', 'center_final']
            : ['center_initial', 'turn_left', 'turn_right', 'center_final'];

        foreach ($required as $step) {
            if (!in_array($step, $steps, true)) {
                return ['valid' => false, 'reason' => "Incomplete liveness check: missing '{$step}' confirmation."];
            }
        }

        if (empty($proof['oval_validated'])) {
            return ['valid' => false, 'reason' => 'Face position inside the oval guide was not validated.'];
        }

        if (!isset($proof['left_yaw']) || (float)$proof['left_yaw'] > -0.18) {
            return ['valid' => false, 'reason' => 'Head turn LEFT was not sufficiently detected.'];
        }

        if (!isset($proof['right_yaw']) || (float)$proof['right_yaw'] < 0.18) {
            return ['valid' => false, 'reason' => 'Head turn RIGHT was not sufficiently detected.'];
        }

        if ($requireBlink) {
            $blinks = (int)($proof['blink_count'] ?? 0);
            if ($blinks < 2) {
                return ['valid' => false, 'reason' => 'Required eye blinks (2) were not detected.'];
            }
        }

        $duration = (int)($proof['duration_ms'] ?? 0);
        if ($duration < 1500) {
            return ['valid' => false, 'reason' => 'Liveness sequence completed abnormally fast. Please try again.'];
        }

        return ['valid' => true];
    }
}
