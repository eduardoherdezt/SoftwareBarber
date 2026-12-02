<?php
// Quick test to debug verification API

header('Content-Type: application/json');

// Log all errors to stderr instead of displaying
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '../error.log');

try {
    // Test file inclusion
    if (!file_exists('../config.php')) {
        echo json_encode(['success' => false, 'error' => 'config.php not found']);
        exit;
    }
    
    include '../config.php';
    
    if (!file_exists('../config/twilio_config.php')) {
        echo json_encode(['success' => false, 'error' => 'twilio_config.php not found']);
        exit;
    }
    
    include '../config/twilio_config.php';
    
    // Test database connection
    if (!isset($conn) || $conn->connect_error) {
        echo json_encode(['success' => false, 'error' => 'Database connection failed']);
        exit;
    }
    
    // Get action
    $action = $_GET['action'] ?? $_POST['action'] ?? null;
    
    if (!$action) {
        echo json_encode(['success' => false, 'error' => 'No action specified']);
        exit;
    }
    
    // Test send_code
    if ($action === 'send_code') {
        $phone_number = $_POST['phone_number'] ?? null;
        $method = $_POST['method'] ?? 'sms';
        
        if (!$phone_number) {
            echo json_encode(['success' => false, 'error' => 'Phone number required']);
            exit;
        }
        
        // For testing, just return success without actually sending
        $code = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));
        
        echo json_encode([
            'success' => true,
            'message' => "Test: Verification code sent via " . strtoupper($method),
            'code' => $code,
            'expires_at' => $expires_at,
            'phone' => $phone_number
        ]);
        exit;
    }
    
    echo json_encode(['success' => false, 'error' => 'Unknown action']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
