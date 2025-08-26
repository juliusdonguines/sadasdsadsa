<?php
session_start();
include('db.php'); 

// Check if worker is logged in
if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

// Get the logged-in worker's username
$worker_username = $_SESSION['worker_username'];

// Fetch worker information based on the session username
$worker_query = "SELECT id, full_name, gcash_number FROM workers WHERE username = ?";
$stmt = $conn->prepare($worker_query);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0) {
    echo "Worker account not found. Please contact support.";
    exit;
}

$worker = $result->fetch_assoc();
$worker_id = $worker['id'];
$gcash_number = $worker['gcash_number'] ?? '';

// Process GCash number update if submitted
if(isset($_POST['update_gcash'])) {
    $new_gcash_number = $_POST['gcash_number'];
    
    // Validate phone number (basic validation for Philippines)
    if(preg_match('/^09\d{9}$/', $new_gcash_number) || preg_match('/^\+639\d{9}$/', $new_gcash_number)) {
        $update_query = "UPDATE workers SET gcash_number = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("si", $new_gcash_number, $worker_id);
        
        if($update_stmt->execute()) {
            $gcash_number = $new_gcash_number;
            $update_message = "GCash number updated successfully!";
            $update_status = "success";
        } else {
            $update_message = "Failed to update GCash number. Please try again.";
            $update_status = "error";
        }
    } else {
        $update_message = "Please enter a valid Philippine mobile number (e.g., 09XXXXXXXXX or +639XXXXXXXXX).";
        $update_status = "error";
    }
}

// Check if payments table exists, create it if it doesn't
$check_table_query = "SHOW TABLES LIKE 'payments'";
$table_exists = mysqli_query($conn, $check_table_query);

if (mysqli_num_rows($table_exists) == 0) {
    // Create payments table if it doesn't exist
    $create_table_query = "CREATE TABLE payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NULL,
        worker_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        reference_number VARCHAR(50) NOT NULL,
        payment_date DATETIME NOT NULL,
        user_gcash VARCHAR(15),
        FOREIGN KEY (worker_id) REFERENCES workers(id)
    )";
    
    if (!mysqli_query($conn, $create_table_query)) {
        echo "Error creating payments table: " . mysqli_error($conn);
        exit;
    }
}

// Fetch payments for this worker
$payments_query = "SELECT p.amount, p.reference_number, p.payment_date, p.user_gcash 
                  FROM payments p
                  WHERE p.worker_id = ? 
                  ORDER BY p.payment_date DESC";
                  
$stmt = $conn->prepare($payments_query);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$payments_result = $stmt->get_result();

// Define the commission rate (handling fee)
$commission_rate = 0.05; // 5%

// Calculate total earnings
$total_gross = 0;
$total_fees = 0;
$total_net = 0;

// Clone the result to calculate totals
$payments_for_total = $payments_result;
while($payment = $payments_for_total->fetch_assoc()) {
    $total_gross += $payment['amount'];
    $fee = $payment['amount'] * $commission_rate;
    $total_fees += $fee;
    $total_net += ($payment['amount'] - $fee);
}

// Reset the result pointer
$payments_result->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payments</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #3498db;
            --primary-dark: #2980b9;
            --primary-light: #e0f7fa;
            --success: #2ecc71;
            --warning: #f39c12;
            --danger: #e74c3c;
            --dark: #34495e;
            --gray: #95a5a6;
            --light: #ecf0f1;
            --lighter: #f9f9f9;
            --white: #ffffff;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: var(--dark);
            line-height: 1.6;
        }
        
        .container {
            width: 100%;
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 15px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .card {
            background-color: var(--white);
            border-radius: 10px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .card-header {
            padding: 20px 25px;
            background-color: var(--primary);
            color: var(--white);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h1 {
            font-size: 1.5rem;
            margin: 0;
            font-weight: 600;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .welcome-message {
            margin-bottom: 20px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
        }
        
        .welcome-message .icon {
            margin-right: 10px;
            color: var(--primary);
        }
        
        .info-box {
            background-color: var(--primary-light);
            border-left: 4px solid var(--primary);
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 6px;
            display: flex;
            align-items: center;
        }
        
        .info-box .icon {
            font-size: 1.5rem;
            color: var(--primary);
            margin-right: 15px;
        }
        
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dashboard-card {
            background: var(--white);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        
        .dashboard-card .value {
            font-size: 1.8rem;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .dashboard-card .label {
            color: var(--gray);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .dashboard-card.total .value {
            color: var(--primary);
        }
        
        .dashboard-card.fees .value {
            color: var(--danger);
        }
        
        .dashboard-card.net .value {
            color: var(--success);
        }
        
        .table-responsive {
            overflow-x: auto;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .payment-list {
            width: 100%;
            border-collapse: collapse;
            background: var(--white);
        }
        
        .payment-list th, .payment-list td {
            padding: 14px 15px;
            text-align: left;
        }
        
        .payment-list tr {
            border-bottom: 1px solid var(--light);
        }
        
        .payment-list thead {
            background-color: var(--lighter);
        }
        
        .payment-list th {
            font-weight: 600;
            color: var(--dark);
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        .payment-list tr:hover {
            background-color: var(--lighter);
        }
        
        .payment-list tbody tr:last-child {
            border-bottom: none;
        }
        
        .net-amount {
            font-weight: 600;
            color: var(--success);
        }
        
        .fee-column {
            color: var(--danger);
        }
        
        .reference {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .empty-message {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }
        
        .empty-message i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .empty-message p {
            font-size: 1.1rem;
            margin-bottom: 10px;
        }
        
        .empty-message .sub-text {
            font-size: 0.9rem;
        }
        
        .btn {
            display: inline-block;
            background-color: var(--primary);
            color: var(--white);
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        /* GCash Settings Section */
        .gcash-section {
            background-color: var(--white);
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .gcash-section h2 {
            font-size: 1.3rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            color: var(--dark);
        }
        
        .gcash-section h2 i {
            color: #0074e4;
            margin-right: 10px;
        }
        
        .gcash-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
            margin-top: 15px;
        }
        
        .form-group {
            flex: 1;
            min-width: 250px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light);
            border-radius: 6px;
            font-size: 1rem;
            transition: border 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .current-number {
            display: flex;
            align-items: center;
            background-color: var(--lighter);
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 15px;
        }
        
        .current-number i {
            color: var(--primary);
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        .current-number .label {
            font-weight: 500;
            margin-right: 10px;
        }
        
        .current-number .value {
            font-weight: 600;
        }
        
        .current-number .not-set {
            color: var(--gray);
            font-style: italic;
        }
        
        .update-message {
            padding: 12px 15px;
            border-radius: 6px;
            margin-top: 15px;
            display: flex;
            align-items: center;
        }
        
        .update-message.success {
            background-color: rgba(46, 204, 113, 0.15);
            color: #27ae60;
            border-left: 4px solid #27ae60;
        }
        
        .update-message.error {
            background-color: rgba(231, 76, 60, 0.15);
            color: #c0392b;
            border-left: 4px solid #c0392b;
        }
        
        .update-message i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        @media (max-width: 768px) {
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .dashboard {
                grid-template-columns: 1fr;
            }
            
            .payment-list th, .payment-list td {
                padding: 12px 10px;
            }
            
            .payment-list th:nth-child(6),
            .payment-list td:nth-child(6) {
                display: none;
            }
            
            .info-box {
                flex-direction: column;
                text-align: center;
            }
            
            .info-box .icon {
                margin-right: 0;
                margin-bottom: 10px;
            }
            
            .gcash-form {
                flex-direction: column;
            }
        }
        
        @media (max-width: 576px) {
            .container {
                margin: 15px auto;
            }
            
            .card-body {
                padding: 15px;
            }
            
            .payment-list th:nth-child(2),
            .payment-list td:nth-child(2),
            .payment-list th:nth-child(3),
            .payment-list td:nth-child(3) {
                display: none;
            }
            
            .payment-list th, .payment-list td {
                font-size: 0.9rem;
            }
            
            .welcome-message {
                font-size: 1rem;
            }
        }
        
        /* Animation for dashboard numbers */
        @keyframes countUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .value {
            animation: countUp 1s ease-out forwards;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- GCash Settings Section -->
        <div class="gcash-section">
            <h2><i class="fas fa-mobile-alt"></i> My GCash Details</h2>
            
            <div class="current-number">
                <i class="fas fa-phone"></i>
                <span class="label">Current GCash Number:</span>
                <span class="value"><?php echo !empty($gcash_number) ? htmlspecialchars($gcash_number) : '<span class="not-set">Not set</span>'; ?></span>
            </div>
            
            <form method="POST" action="" class="gcash-form">
                <div class="form-group">
                    <label for="gcash_number">Update GCash Number:</label>
                    <input type="text" id="gcash_number" name="gcash_number" placeholder="Enter your GCash number (e.g., 09XXXXXXXXX)" value="<?php echo htmlspecialchars($gcash_number); ?>" required>
                </div>
                <button type="submit" name="update_gcash" class="btn">
                    <i class="fas fa-save"></i> Update Number
                </button>
            </form>
            
            <?php if(isset($update_message)): ?>
                <div class="update-message <?php echo $update_status; ?>">
                    <i class="fas fa-<?php echo $update_status == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $update_message; ?>
                </div>
            <?php endif; ?>
        </div>
    
        <div class="card">
            <div class="card-header">
                <h1><i class="fas fa-wallet"></i> Payment History</h1>
                <a href="worker_home.php" class="btn"><i class="fas fa-home"></i> Back to Home</a>
            </div>
            <div class="card-body">
                <div class="welcome-message">
                    <span class="icon"><i class="fas fa-user-circle"></i></span>
                    <span>Welcome, <strong><?php echo htmlspecialchars($worker['full_name']); ?></strong></span>
                </div>
                
                <div class="info-box">
                    <span class="icon"><i class="fas fa-info-circle"></i></span>
                    <div>
                        <strong>Payment Policy:</strong> A 5% handling fee is automatically deducted from each payment you receive. Your net earnings are reflected in the table below.
                    </div>
                </div>
                
                <?php if($payments_result->num_rows > 0): ?>
                    <div class="dashboard">
                        <div class="dashboard-card total">
                            <div class="label">Total Gross Earnings</div>
                            <div class="value">₱<?php echo number_format($total_gross, 2); ?></div>
                        </div>
                        <div class="dashboard-card fees">
                            <div class="label">Total Fees (5%)</div>
                            <div class="value">₱<?php echo number_format($total_fees, 2); ?></div>
                        </div>
                        <div class="dashboard-card net">
                            <div class="label">Total Net Earnings</div>
                            <div class="value">₱<?php echo number_format($total_net, 2); ?></div>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="payment-list">
                            <thead>
                                <tr>
                                    <th><i class="far fa-calendar-alt"></i> Date</th>
                                    <th><i class="fas fa-coins"></i> Gross</th>
                                    <th><i class="fas fa-minus-circle"></i> Fee (5%)</th>
                                    <th><i class="fas fa-hand-holding-usd"></i> Net</th>
                                    <th><i class="fas fa-mobile-alt"></i> From</th>
                                    <th><i class="fas fa-receipt"></i> Reference</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($payment = $payments_result->fetch_assoc()): 
                                    $handling_fee = $payment['amount'] * $commission_rate;
                                    $net_amount = $payment['amount'] - $handling_fee;
                                ?>
                                    <tr>
                                        <td><?php echo date('M d, Y h:i A', strtotime($payment['payment_date'])); ?></td>
                                        <td>₱<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td class="fee-column">₱<?php echo number_format($handling_fee, 2); ?></td>
                                        <td class="net-amount">₱<?php echo number_format($net_amount, 2); ?></td>
                                        <td><?php echo htmlspecialchars($payment['user_gcash']); ?></td>
                                        <td class="reference"><?php echo htmlspecialchars($payment['reference_number']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-message">
                        <i class="far fa-money-bill-alt"></i>
                        <p>You haven't received any payments yet.</p>
                        <p class="sub-text">Payments will appear here once clients pay for your services.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Add simple animation for counting numbers
        document.addEventListener('DOMContentLoaded', function() {
            const valueElements = document.querySelectorAll('.dashboard-card .value');
            valueElements.forEach((element, index) => {
                setTimeout(() => {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>