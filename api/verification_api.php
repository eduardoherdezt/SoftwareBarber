<?php
// SMS/WhatsApp Verification API using Twilio Verify Service
// Automatically handles code generation, sending, and validation

header('Content-Type: application/json');
header('Cache-Control: no-store');
session_start();

include '../config.php';
include '../config/twilio_config.php';

// Get action from request
$action = $_GET['action'] ?? $_POST['action'] ?? null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'POST required.']);
    exit;
}

// Helper function to make Twilio Verify API calls
function makeVerifyRequest($method, $endpoint, $data = []) {
    $requiredSettings = [
        'TWILIO_ACCOUNT_SID' => TWILIO_ACCOUNT_SID,
        'TWILIO_AUTH_TOKEN' => TWILIO_AUTH_TOKEN,
        'TWILIO_VERIFY_SERVICE_SID' => TWILIO_VERIFY_SERVICE_SID,
    ];
    $missingSettings = [];
    foreach ($requiredSettings as $name => $value) {
        if ($value === '') {
            $missingSettings[] = $name;
        }
    }

    if ($missingSettings) {
        return [
            'success' => false,
            'error' => 'Twilio configuration is missing environment variables: ' . implode(', ', $missingSettings),
            'http_code' => 0
        ];
    }

    $url = TWILIO_VERIFY_API_URL . $endpoint;
    
    // Create authentication header
    $auth = base64_encode(TWILIO_ACCOUNT_SID . ':' . TWILIO_AUTH_TOKEN);
    
    $options = [
        'http' => [
            'method' => $method,
            'header' => [
                'Authorization: Basic ' . $auth,
                'Content-Type: application/x-www-form-urlencoded',
                'User-Agent: Barber-PHP-Client/1.0',
            ],
            'timeout' => 10,
        ]
    ];
    
    // Add data for POST requests
    if ($method === 'POST' && !empty($data)) {
        $options['http']['content'] = http_build_query($data);
        $options['http']['header'][] = 'Content-Length: ' . strlen($options['http']['content']);
    }
    
    $context = stream_context_create($options);
    
    // Log attempt
    error_log("Twilio Verify Request: $method $url");
    
    try {
        $response = @file_get_contents($url, false, $context);
        
        // Get HTTP response metadata
        $http_response_header_var = $http_response_header ?? [];
        $http_code = 0;
        
        if (!empty($http_response_header_var)) {
            foreach ($http_response_header_var as $header) {
                if (preg_match('/^HTTP\//i', $header)) {
                    // Extract status code from "HTTP/1.1 200 OK"
                    if (preg_match('/HTTP\/\S+ (\d{3})/', $header, $matches)) {
                        $http_code = (int)$matches[1];
                    }
                }
            }
        }
        
        // Check for errors
        if ($response === false) {
            $error = error_get_last();
            error_log("Twilio Verify Error: " . print_r($error, true));
            return [
                'success' => false,
                'error' => 'Failed to connect to Twilio Verify API',
                'http_code' => $http_code,
                'php_error' => $error['message'] ?? 'Unknown'
            ];
        }
        
        return [
            'success' => true,
            'response' => json_decode($response, true),
            'raw' => $response,
            'http_code' => $http_code
        ];
        
    } catch (Exception $e) {
        error_log("Twilio Verify Exception: " . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage(),
            'http_code' => 0
        ];
    }
}

// ACTION 1: Send Verification Code
// POST: phone_number, country_code, verification_method (sms/whatsapp)
if ($action === 'send_code') {
    unset($_SESSION['rewards_pending'], $_SESSION['rewards_verified']);
    $phone_number = $_POST['phone_number'] ?? '';
    $country_code = $_POST['country_code'] ?? '';
    $mode = $_POST['mode'] ?? '';
    $customer_name = $_POST['customer_name'] ?? '';

    if (!is_string($phone_number) || !is_string($country_code) || !is_string($mode) ||
        !is_string($customer_name) || !in_array($mode, ['join', 'check'], true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid request.']);
        exit;
    }

    $customer_name = trim($customer_name);
    $full_phone = $country_code . preg_replace('/[\s()-]/', '', $phone_number);
    if (!preg_match('/^\+[1-9]\d{7,14}$/D', $full_phone) ||
        ($mode === 'join' && ($customer_name === '' || strlen($customer_name) > 100))) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Enter a valid phone number and name.']);
        exit;
    }

    // Call Twilio Verify API to send code
    $verify_data = [
        'To' => $full_phone,
        'Channel' => 'sms'
    ];
    
    $result = makeVerifyRequest(
        'POST',
        '/Services/' . TWILIO_VERIFY_SERVICE_SID . '/Verifications',
        $verify_data
    );
    
    if ($result['success']) {
        $response_data = $result['response'];
        
        if ($result['http_code'] < 200 || $result['http_code'] >= 300 ||
            !is_array($response_data) || ($response_data['status'] ?? '') !== 'pending') {
            error_log('Twilio did not confirm a pending verification.');
            http_response_code(502);
            echo json_encode(['success' => false, 'error' => 'Unable to send a verification code. Please try again.']);
            exit;
        }
        
        $_SESSION['rewards_pending'] = [
            'phone' => $full_phone,
            'mode' => $mode,
            'name' => $customer_name,
            'expires' => time() + 600
        ];
        echo json_encode([
            'success' => true,
            'message' => 'Verification code sent via SMS.'
        ]);
        
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $result['error'] ?? 'Unknown error sending verification code'
        ]);
    }
    exit;
}

// ACTION 2: Verify Code
// POST: verification_code; phone and mode come from the pending session.
elseif ($action === 'verify_code') {
    $pending = $_SESSION['rewards_pending'] ?? null;
    $code = $_POST['verification_code'] ?? '';
    if (!$pending || $pending['expires'] < time() || !is_string($code) || !preg_match('/^\d{6}$/D', $code)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Enter a valid code or request a new one.']);
        exit;
    }
    $full_phone = $pending['phone'];
    
    // Call Twilio Verify API to check code
    $verify_data = [
        'To' => $full_phone,
        'Code' => $code
    ];
    
    $result = makeVerifyRequest(
        'POST',
        '/Services/' . TWILIO_VERIFY_SERVICE_SID . '/VerificationCheck',
        $verify_data
    );
    
    if ($result['success']) {
        $response_data = $result['response'];
        
        // Check if code is valid
        if (isset($response_data['status']) && $response_data['status'] === 'approved') {
            unset($_SESSION['rewards_pending']);
            try {
                $stmt = $conn->prepare("SELECT id FROM customers WHERE phone_number = ?");
                $stmt->bind_param("s", $full_phone);
                $stmt->execute();
                $customer = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$customer && $pending['mode'] === 'check') {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'No rewards account found. Please join rewards first.']);
                    exit;
                }
                if (!$customer) {
                    $stmt = $conn->prepare("INSERT INTO customers (phone_number, customer_name) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = id");
                    $stmt->bind_param("ss", $full_phone, $pending['name']);
                    $stmt->execute();
                    $stmt->close();
                }
                $stmt = $conn->prepare("UPDATE customers SET is_verified = TRUE, verification_method = 'sms', verification_sent_at = NOW() WHERE phone_number = ?");
                $stmt->bind_param("s", $full_phone);
                $stmt->execute();
                $stmt->close();
            } catch (mysqli_sql_exception $exception) {
                error_log('Unable to verify rewards customer: ' . $exception->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Unable to access rewards. Please try again later.']);
                exit;
            }
            if (!session_regenerate_id(true)) {
                error_log('Unable to renew rewards session after verification.');
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Unable to start a rewards session. Please try again.']);
                exit;
            }
            $_SESSION['rewards_verified'] = ['phone' => $full_phone, 'expires' => time() + 900];

            echo json_encode([
                'success' => true,
                'message' => 'Phone number verified successfully!'
            ]);
            
        } else {
            // Code is invalid or expired
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid or expired verification code',
                'status' => $response_data['status'] ?? 'unknown'
            ]);
        }
        
    } else {
        // API error
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $result['error'] ?? 'Error verifying code with Twilio'
        ]);
    }
    exit;
}

// Invalid action
http_response_code(400);
echo json_encode([
    'success' => false,
    'error' => 'Invalid action. Use action=send_code or action=verify_code'
]);
?>
