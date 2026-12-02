<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

include '../config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rewards - Admin Dashboard</title>
    <link rel="stylesheet" href="../styles-dark.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }
        .navbar {
            background: linear-gradient(135deg, #000000 0%, #1e3a8a 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .navbar h1 {
            font-size: 1.5rem;
        }

        .nav-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-secondary {
            background-color: white;
            color: #1e3a8a;
        }

        .btn-secondary:hover {
            background-color: #f0f0f0;
            transform: translateY(-2px);
        }

        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .admin-container h1 {
            margin-bottom: 1.5rem;
            color: #000000;
        }

        h2 {
            margin-bottom: 1.5rem;
            color: #000000;
        }

        .rewards-form {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            color: #000000;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            background-color: white;
            color: #000000;
            font-size: 1rem;
        }

        .form-group input::placeholder {
            color: #999;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }

        .btn-submit {
            background: linear-gradient(135deg, #2a9eff 0%, #1e7bc4 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
        }

        .customers-list {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .customers-list h2 {
            color: #000000;
            margin-bottom: 1.5rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        table thead {
            background: #f8fafc;
        }

        table th {
            color: #000000;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 600;
        }

        table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            color: #000000;
        }

        table tr:hover {
            background: #f8fafc;
        }

        .progress-cell {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .mini-progress-bar {
            width: 100px;
            height: 10px;
            background: #e2e8f0;
            border-radius: 5px;
            overflow: hidden;
            border: 1px solid #ddd;
        }

        .mini-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6 0%, #2a9eff 100%);
            transition: width 0.3s ease;
        }

        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: none;
        }

        .message.success {
            background-color: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
            display: block;
        }

        .message.error {
            background-color: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
            display: block;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🎁 Manage Customer Rewards</h1>
        <div class="nav-buttons">
            <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
    </div>

    <div class="admin-container">
        <h1>🎁 Manage Customer Rewards</h1>
        
        <div id="message" class="message"></div>

        <!-- Add Cut Form -->
        <div class="rewards-form">
            <h2>Register Completed Cut</h2>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label for="customerPhone">Customer Phone Number:</label>
                    <input type="tel" id="customerPhone" placeholder="555-123-4567" required>
                </div>
                <div class="form-group">
                    <label for="serviceSelect">Service:</label>
                    <select id="serviceSelect" required>
                        <option value="">Select Service</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button class="btn-submit" onclick="registerCut()">Register Cut</button>
                </div>
            </div>
        </div>

        <!-- Customers List -->
        <div class="customers-list">
            <h2>All Customers & Their Progress</h2>
            <table id="customersTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Total Cuts</th>
                        <th>Progress (0-7)</th>
                        <th>Free Cuts Earned</th>
                        <th>Member Since</th>
                    </tr>
                </thead>
                <tbody id="customersBody">
                    <!-- Customers will be loaded here -->
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const API_URL = '../api/';

        // Load services
        function loadServices() {
            fetch(API_URL + 'get_services.php')
                .then(response => response.json())
                .then(data => {
                    const select = document.getElementById('serviceSelect');
                    data.forEach(service => {
                        const option = document.createElement('option');
                        option.value = service.id;
                        option.textContent = service.name + ' - $' + parseFloat(service.price).toFixed(2);
                        select.appendChild(option);
                    });
                })
                .catch(error => console.error('Error loading services:', error));
        }

        // Load customers
        function loadCustomers() {
            fetch(API_URL + 'rewards_api.php?action=get_all_customers')
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('customersBody');
                    tbody.innerHTML = '';
                    
                    if (data.success && data.data) {
                        data.data.forEach(customer => {
                            const progress = customer.total_cuts % 7;
                            const progressPercent = (progress / 7) * 100;
                            
                            const row = document.createElement('tr');
                            row.innerHTML = `
                                <td>${customer.customer_name || 'N/A'}</td>
                                <td>${customer.phone_number}</td>
                                <td><strong>${customer.total_cuts}</strong></td>
                                <td>
                                    <div class="progress-cell">
                                        <div class="mini-progress-bar">
                                            <div class="mini-progress-fill" style="width: ${progressPercent}%"></div>
                                        </div>
                                        <span>${progress}/7</span>
                                    </div>
                                </td>
                                <td><strong style="color: var(--gold);">${customer.free_cuts_earned}</strong></td>
                                <td>${new Date(customer.created_at).toLocaleDateString()}</td>
                            `;
                            tbody.appendChild(row);
                        });
                    }
                })
                .catch(error => console.error('Error loading customers:', error));
        }

        // Register cut
        function registerCut() {
            const phone = document.getElementById('customerPhone').value.trim();
            const serviceId = document.getElementById('serviceSelect').value;
            const messageDiv = document.getElementById('message');
            
            if (!phone || !serviceId) {
                showMessage('❌ Please fill in all fields', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'get_rewards');
            formData.append('phone', phone);
            
            // First, get the customer
            fetch(API_URL + 'rewards_api.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (!data.success) {
                    showMessage('❌ Customer not found. Please have them register first.', 'error');
                    return Promise.reject('Customer not found');
                }
                
                const customerId = data.data.id;
                
                // Now add the cut
                const addCutData = new FormData();
                addCutData.append('action', 'add_cut');
                addCutData.append('customer_id', customerId);
                addCutData.append('service_id', serviceId);
                
                return fetch(API_URL + 'rewards_api.php', {
                    method: 'POST',
                    body: addCutData
                });
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    document.getElementById('customerPhone').value = '';
                    document.getElementById('serviceSelect').value = '';
                    loadCustomers();
                } else {
                    showMessage('❌ ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('❌ Error registering cut', 'error');
            });
        }

        function showMessage(message, type) {
            const messageDiv = document.getElementById('message');
            messageDiv.textContent = message;
            messageDiv.className = 'message ' + type;
            setTimeout(() => {
                messageDiv.className = 'message';
            }, 5000);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadServices();
            loadCustomers();
            // Refresh customers list every 10 seconds
            setInterval(loadCustomers, 10000);
        });
    </script>
</body>
</html>
