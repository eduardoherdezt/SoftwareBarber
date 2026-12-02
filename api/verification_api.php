<?php
// SMS/WhatsApp Verification API using Twilio Verify Service
// Automatically handles code generation, sending, and validation

header('Content-Type: application/json');

include '../config.php';
include '../config/twilio_config.php';

// Get action from request
$action = $_GET['action'] ?? $_POST['action'] ?? null;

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
    
    // Prepare context for API call with SSL verification disabled for testing
    $options = [
        'http' => [
            'method' => $method,
            'header' => [
                'Authorization: Basic ' . $auth,
                'Content-Type: application/x-www-form-urlencoded',
                'User-Agent: Barber-PHP-Client/1.0',
            ],
            'timeout' => 10,
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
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
        
        error_log("Twilio Verify Response ($http_code): " . substr($response, 0, 200));
        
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
    $phone_number = $_POST['phone_number'] ?? null;
    $country_code = $_POST['country_code'] ?? '+52';
    $verification_method = $_POST['verification_method'] ?? TWILIO_VERIFY_CHANNEL;
    $customer_name = $_POST['customer_name'] ?? null;
    
    // Validate inputs
    if (!$phone_number) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Phone number is required'
        ]);
        exit;
    }
    
    // Format phone number with country code
    $full_phone = $country_code . $phone_number;
    if (!str_starts_with($full_phone, '+')) {
        $full_phone = '+' . $full_phone;
    }
    
    // Validate channel
    if (!in_array($verification_method, ['sms', 'whatsapp', 'email'])) {
        $verification_method = 'sms';
    }
    
    // Check if customer already exists
    $check_stmt = $conn->prepare("SELECT id, customer_name FROM customers WHERE phone_number = ?");
    $check_stmt->bind_param("s", $full_phone);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows == 0) {
        // New customer - create record
        $insert_stmt = $conn->prepare("INSERT INTO customers (phone_number, customer_name) VALUES (?, ?)");
        $insert_stmt->bind_param("ss", $full_phone, $customer_name);
        $insert_stmt->execute();
        $insert_stmt->close();
    } else {
        // Existing customer - update name if provided
        $existing = $check_result->fetch_assoc();
        if ($customer_name && empty($existing['customer_name'])) {
            $update_stmt = $conn->prepare("UPDATE customers SET customer_name = ? WHERE phone_number = ?");
            $update_stmt->bind_param("ss", $customer_name, $full_phone);
            $update_stmt->execute();
            $update_stmt->close();
        }
    }
    $check_stmt->close();
    
    // Call Twilio Verify API to send code
    $verify_data = [
        'To' => $full_phone,
        'Channel' => $verification_method
    ];
    
    $result = makeVerifyRequest(
        'POST',
        '/Services/' . TWILIO_VERIFY_SERVICE_SID . '/Verifications',
        $verify_data
    );
    
    if ($result['success']) {
        $response_data = $result['response'];
        
        // Check if Twilio returned an error
        if (isset($response_data['error_code']) && $response_data['error_code'] !== null) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $response_data['message'] ?? 'Failed to send verification code',
                'twilio_error' => $response_data['error_code'] ?? null
            ]);
            exit;
        }
        
        // Success - Twilio will send the code
        echo json_encode([
            'success' => true,
            'message' => 'Verification code sent via ' . $verification_method,
            'phone' => $full_phone,
            'method' => $verification_method,
            'sid' => $response_data['sid'] ?? null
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
// POST: phone_number, country_code, verification_code
elseif ($action === 'verify_code') {
    $phone_number = $_POST['phone_number'] ?? null;
    $country_code = $_POST['country_code'] ?? '+52';
    $code = $_POST['verification_code'] ?? null;
    
    // Validate inputs
    if (!$phone_number || !$code) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Phone number and verification code are required'
        ]);
        exit;
    }
    
    // Format phone number with country code
    $full_phone = $country_code . $phone_number;
    if (!str_starts_with($full_phone, '+')) {
        $full_phone = '+' . $full_phone;
    }
    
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
            // Code is valid! Now update database to mark customer as verified
            
            // Find customer by phone number
            $stmt = $conn->prepare("SELECT id FROM customers WHERE phone_number = ?");
            $stmt->bind_param("s", $full_phone);
            $stmt->execute();
            $result_query = $stmt->get_result();
            
            if ($result_query->num_rows > 0) {
                $customer = $result_query->fetch_assoc();
                $customer_id = $customer['id'];
                
                // Update customer as verified
                $update_stmt = $conn->prepare(
                    "UPDATE customers SET is_verified = TRUE, verification_method = ?, verification_sent_at = NOW() WHERE id = ?"
                );
                $method = 'sms'; // Default to SMS, could extract from request if needed
                $update_stmt->bind_param("si", $method, $customer_id);
                $update_stmt->execute();
                $update_stmt->close();
            }
            $stmt->close();
            
            // Return success
            echo json_encode([
                'success' => true,
                'message' => 'Phone number verified successfully!',
                'phone' => $full_phone,
                'status' => 'verified'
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
