<?php
namespace App\Helpers;

class CurlHelper {
    // Sends a POST request to the Python API
    public static function post($endpoint, array $data) {
        if (defined('PYTHON_API_MOCK') && PYTHON_API_MOCK) {
            return self::mockResponse('POST', $endpoint, $data);
        }

        $url = PYTHON_API_URL . $endpoint;
        $jsonData = json_encode($data);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($jsonData)
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30); // 30 seconds timeout for InsightFace processing

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            Logger::error("cURL error connecting to Python API at {$url}: {$error}", 'API');
            return ['success' => false, 'error' => "Connection failed: {$error}"];
        }

        if ($httpCode >= 400) {
            Logger::error("Python API returned HTTP {$httpCode} for {$endpoint}. Response: {$response}", 'API');
            return ['success' => false, 'error' => "API returned HTTP code {$httpCode}", 'response' => json_decode($response, true)];
        }

        Logger::api("POST {$endpoint} completed with code {$httpCode}");
        return json_decode($response, true);
    }

    // Sends a GET request to the Python API
    public static function get($endpoint) {
        if (defined('PYTHON_API_MOCK') && PYTHON_API_MOCK) {
            return self::mockResponse('GET', $endpoint);
        }

        $url = PYTHON_API_URL . $endpoint;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            Logger::error("cURL error connecting to Python API at {$url}: {$error}", 'API');
            return ['success' => false, 'error' => "Connection failed: {$error}"];
        }

        Logger::api("GET {$endpoint} completed with code {$httpCode}");
        return json_decode($response, true);
    }

    // Generates simulated responses for offline testing
    private static function mockResponse($method, $endpoint, $data = null) {
        // Slow down slightly to simulate processing lag
        usleep(300000); // 300ms

        switch ($endpoint) {
            case '/health':
                return ['status' => 'healthy', 'mode' => 'mocked'];
            
            case '/register-face':
                $count = isset($data['images']) ? count($data['images']) : 0;
                return [
                    'success' => true,
                    'message' => "Embeddings generated successfully (MOCKED - {$count} frames)",
                    'count' => $count,
                    'mocked' => true
                ];

            case '/verify-face':
                $mockMatch = $data['mock_match'] ?? 'success';
                if ($mockMatch === 'fail') {
                    return [
                        'verified' => false,
                        'score' => 0.38,
                        'distance' => 0.62,
                        'reason' => 'Biometric verification failed: Presenter does not match the registered user face.',
                        'mocked' => true
                    ];
                }
                return [
                    'verified' => true,
                    'score' => 0.82,
                    'distance' => 0.18,
                    'message' => 'Biometric verification successful (MOCKED)',
                    'mocked' => true
                ];

            case '/delete-face':
                return [
                    'success' => true,
                    'message' => 'Face embedding deleted successfully (MOCKED)',
                    'mocked' => true
                ];

            default:
                return ['success' => false, 'error' => 'Unknown endpoint in mock mode'];
        }
    }
}
