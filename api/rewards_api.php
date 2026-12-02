<?php
// Rewards API
header('Content-Type: application/json');
header('Cache-Control: no-store');
session_start();
include '../config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => '', 'data' => null];
$isAdmin = isset($_SESSION['admin_logged_in']);
if (in_array($action, ['register', 'get_all_customers', 'add_cut'], true) && !$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required.']);
    exit;
}

// Register or get customer
if ($action === 'register') {
    $phone = trim($_POST['phone'] ?? '');
    $name = trim($_POST['name'] ?? '');
    
    if (!$phone) {
        $response['message'] = 'Phone number is required';
        echo json_encode($response);
        exit;
    }
    
    // Check if customer exists
    $stmt = $conn->prepare("SELECT id, total_cuts, free_cuts_earned FROM customers WHERE phone_number = ?");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $customer = $result->fetch_assoc();
        $response['success'] = true;
        $response['message'] = 'Customer already registered';
        $response['data'] = $customer;
    } else {
        // Register new customer
        $stmt = $conn->prepare("INSERT INTO customers (phone_number, customer_name) VALUES (?, ?)");
        $stmt->bind_param("ss", $phone, $name);
        
        if ($stmt->execute()) {
            $customer_id = $stmt->insert_id;
            $response['success'] = true;
            $response['message'] = 'Customer registered successfully';
            $response['data'] = [
                'id' => $customer_id,
                'phone_number' => $phone,
                'total_cuts' => 0,
                'free_cuts_earned' => 0
            ];
        } else {
            $response['message'] = 'Error registering customer: ' . $stmt->error;
        }
    }
}

// Get customer rewards
elseif ($action === 'get_rewards') {
    if ($isAdmin && (isset($_POST['phone']) || isset($_GET['phone']))) {
        $phone = trim($_POST['phone'] ?? $_GET['phone'] ?? '');
    } else {
        $verified = $_SESSION['rewards_verified'] ?? null;
        if (!$verified || $verified['expires'] < time()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Verify your phone number to check rewards.']);
            exit;
        }
        $phone = $verified['phone'];
    }
    
    if (!$phone) {
        $response['message'] = 'Phone number is required';
        echo json_encode($response);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT * FROM customers WHERE phone_number = ?");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $customer = $result->fetch_assoc();
        $progress = $customer['total_cuts'] % 7;
        $cuts_until_free = 6 - $progress;
        
        $response['success'] = true;
        $response['data'] = [
            'id' => $customer['id'],
            'phone_number' => $customer['phone_number'],
            'customer_name' => $customer['customer_name'],
            'total_cuts' => $customer['total_cuts'],
            'free_cuts_earned' => $customer['free_cuts_earned'],
            'progress' => $progress,
            'cuts_until_free' => $cuts_until_free,
            'is_free_cut_ready' => ($progress == 6)
        ];
    } else {
        $response['message'] = 'Customer not found';
    }
}

// Get all customers
elseif ($action === 'get_all_customers') {
    $stmt = $conn->prepare("SELECT * FROM customers ORDER BY created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $customers = [];
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
    
    $response['success'] = true;
    $response['data'] = $customers;
}

// Add cut to customer
elseif ($action === 'add_cut') {
    $customer_id = $_POST['customer_id'] ?? 0;
    $service_id = $_POST['service_id'] ?? 0;
    $booking_id = $_POST['booking_id'] ?? 0;
    
    if (!$customer_id) {
        $response['message'] = 'Customer ID is required';
        echo json_encode($response);
        exit;
    }
    
    // Get customer current cuts
    $stmt = $conn->prepare("SELECT total_cuts FROM customers WHERE id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        $response['message'] = 'Customer not found';
        echo json_encode($response);
        exit;
    }
    
    $customer = $result->fetch_assoc();
    $new_total_cuts = $customer['total_cuts'] + 1;
    $is_free_cut = ($new_total_cuts % 7 == 0); // Every 7th cut is free
    $free_cuts_earned = $is_free_cut ? 1 : 0;
    
    // Update customer
    $stmt = $conn->prepare("UPDATE customers SET total_cuts = total_cuts + 1, free_cuts_earned = free_cuts_earned + ? WHERE id = ?");
    $stmt->bind_param("ii", $free_cuts_earned, $customer_id);
    $stmt->execute();
    
    // Add reward record
    $today = date('Y-m-d');
    $stmt = $conn->prepare("INSERT INTO rewards (customer_id, service_id, booking_id, is_free_cut, cut_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiis", $customer_id, $service_id, $booking_id, $is_free_cut, $today);
    
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = $is_free_cut ? '🎉 Congratulations! This cut is FREE!' : 'Cut recorded successfully';
        $response['data'] = [
            'total_cuts' => $new_total_cuts,
            'is_free_cut' => $is_free_cut,
            'free_cuts_earned' => $customer['free_cuts_earned'] + $free_cuts_earned
        ];
    } else {
        $response['message'] = 'Error adding cut: ' . $stmt->error;
    }
}

echo json_encode($response);
$conn->close();
?>
