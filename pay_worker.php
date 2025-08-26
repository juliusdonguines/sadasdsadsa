<?php
session_start();
include('db.php'); // This should define $conn

// Check if the client is logged in
if (!isset($_SESSION['client_username'])) {
    header("Location: login_client.php");
    exit();
}

// Get client ID from session
$client_username = $_SESSION['client_username'];
$client_id_query = "SELECT id FROM clients WHERE username = ?";
$stmt = $conn->prepare($client_id_query);
$stmt->bind_param("s", $client_username);
$stmt->execute();
$client_result = $stmt->get_result();
$client = $client_result->fetch_assoc();
$client_id = $client['id'] ?? null;

if (!$client_id) {
    echo "Client not found.";
    exit();
}

// Create payments table if it doesn't exist
$check_table_query = "SHOW TABLES LIKE 'payments'";
$table_exists = mysqli_query($conn, $check_table_query);

if (mysqli_num_rows($table_exists) == 0) {
    $create_table_query = "CREATE TABLE payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT,
        worker_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        reference_number VARCHAR(50) NOT NULL,
        payment_date DATETIME NOT NULL,
        user_gcash VARCHAR(15),
        FOREIGN KEY (worker_id) REFERENCES workers(id),
        FOREIGN KEY (client_id) REFERENCES clients(id)
    )";

    if (!mysqli_query($conn, $create_table_query)) {
        echo "Error creating payments table: " . mysqli_error($conn);
        exit;
    }
}

// Initialize the payment stage
$stage = $_GET['stage'] ?? 'select_worker';
$worker_id = $_GET['worker_id'] ?? '';

// Handle different stages of the payment process
if ($stage === 'select_worker' && isset($_POST['proceed']) && !empty($_POST['worker_id'])) {
    $worker_id = $_POST['worker_id'];
    header("Location: pay_worker.php?stage=enter_gcash&worker_id=$worker_id");
    exit;
} elseif ($stage === 'enter_gcash' && isset($_POST['send_code'])) {
    $worker_id = $_GET['worker_id'];
    // Remove spaces from GCash number before storing
    $_SESSION['user_gcash'] = str_replace(' ', '', $_POST['user_gcash']);
    $_SESSION['verification_code'] = rand(100000, 999999);

    header("Location: pay_worker.php?stage=verify_code&worker_id=$worker_id");
    exit;
} elseif ($stage === 'verify_code' && isset($_POST['verify_code'])) {
    $worker_id = $_GET['worker_id'];
    $entered_code = $_POST['verification_code'];

    if ($entered_code == $_SESSION['verification_code']) {
        header("Location: pay_worker.php?stage=enter_mpin&worker_id=$worker_id");
        exit;
    } else {
        $verification_error = "Invalid verification code. Please try again.";
    }
} elseif ($stage === 'enter_mpin' && isset($_POST['submit_payment'])) {
    $worker_id = $_GET['worker_id'];
    $mpin = $_POST['gcash_pin'];

    // Simulate payment
    $reference_number = 'GC' . rand(1000000000, 9999999999);
    $payment_date = date('Y-m-d H:i:s');
    $user_gcash = $_SESSION['user_gcash'];

    // Get the worker's service fee
    $fee_query = "SELECT service_fee FROM workers WHERE id = ?";
    $stmt = $conn->prepare($fee_query);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $fee_result = $stmt->get_result();
    $fee_row = $fee_result->fetch_assoc();
    $amount = $fee_row['service_fee'];

    $_SESSION['reference_number'] = $reference_number;

    // Insert the payment
    $insert_query = "INSERT INTO payments (client_id, worker_id, amount, reference_number, payment_date, user_gcash) 
                     VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("iidsss", $client_id, $worker_id, $amount, $reference_number, $payment_date, $user_gcash);
    $stmt->execute();

    header("Location: pay_worker.php?stage=confirmation&worker_id=$worker_id");
    exit;
}

// Fetch worker info
$worker_info = null;
if (!empty($worker_id)) {
    $query = "SELECT full_name, gcash_number, service_fee FROM workers WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $worker_info = $result->fetch_assoc();
}

// Fetch all workers
$all_workers_query = "SELECT id, full_name FROM workers ORDER BY full_name";
$all_workers_result = mysqli_query($conn, $all_workers_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GCash Payment System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #007AFF;
            --primary-dark: #0056b3;
            --primary-light: #E3F2FD;
            --success: #28a745;
            --danger: #dc3545;
            --dark: #333333;
            --light: #f8f9fa;
            --gray: #6c757d;
            --white: #ffffff;
            --border: #dee2e6;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
            max-width: 650px;
            margin: 30px auto;
            padding: 0 15px;
        }
        
        .card {
            background-color: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary), #0090ff);
            color: var(--white);
            padding: 18px 20px;
            text-align: center;
            position: relative;
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            font-size: 1rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(0, 122, 255, 0.2);
        }
        
        .btn {
            display: block;
            width: 100%;
            padding: 14px;
            font-size: 1rem;
            font-weight: 500;
            text-align: center;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
        }
        
        .alert {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        
        .alert-danger {
            background-color: #fff2f2;
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }
        
        .alert-success {
            background-color: #f0fff4;
            color: var(--success);
            border-left: 4px solid var(--success);
        }
        
        .payment-info {
            background-color: var(--primary-light);
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        
        .payment-info h3 {
            color: var(--primary-dark);
            margin-bottom: 12px;
            font-size: 1.1rem;
        }
        
        .payment-info p {
            margin-bottom: 10px;
            font-size: 0.95rem;
        }
        
        .payment-highlight {
            color: var(--primary);
            font-weight: 600;
        }
        
        .verification-code {
            font-size: 28px;
            letter-spacing: 5px;
            text-align: center;
            padding: 10px;
            font-weight: 600;
            color: var(--primary);
            background-color: var(--primary-light);
            border-radius: 8px;
            margin: 20px 0;
        }
        
        /* Progress steps */
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        
        .progress-steps:before {
            content: '';
            position: absolute;
            top: 17px;
            left: 20px;
            right: 20px;
            height: 2px;
            background-color: #e0e0e0;
            z-index: 1;
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        
        .step-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: #e0e0e0;
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .step-text {
            font-size: 0.75rem;
            text-align: center;
            color: var(--gray);
            transition: all 0.3s ease;
        }
        
        .step.active .step-icon,
        .step.completed .step-icon {
            background-color: var(--primary);
        }
        
        .step.active .step-text {
            color: var(--primary);
            font-weight: 600;
        }
        
        .step.completed .step-text {
            color: var(--primary);
        }
        
        /* Success animation */
        .success-checkmark {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            position: relative;
        }
        
        .success-checkmark .check-icon {
            width: 80px;
            height: 80px;
            position: relative;
            border-radius: 50%;
            box-sizing: content-box;
            border: 4px solid var(--success);
        }
        
        .success-checkmark .check-icon:before {
            content: "";
            width: 5px;
            height: 2px;
            position: absolute;
            left: 28px;
            top: 45px;
            background-color: var(--success);
            transform: rotate(45deg);
            animation: check-before 0.3s ease-in-out;
        }
        
        .success-checkmark .check-icon:after {
            content: "";
            width: 15px;
            height: 2px;
            position: absolute;
            left: 34px;
            top: 44px;
            background-color: var(--success);
            transform: rotate(-45deg);
            animation: check-after 0.3s ease-in-out;
        }
        
        @keyframes check-before {
            0% { width: 0; }
            100% { width: 5px; }
        }
        
        @keyframes check-after {
            0% { width: 0; }
            100% { width: 15px; }
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                padding: 0 10px;
                margin: 15px auto;
            }
            
            .card-body {
                padding: 20px 15px;
            }
            
            .step-text {
                font-size: 0.7rem;
            }
        }
        
        @media (max-width: 480px) {
            .progress-steps:before {
                left: 15px;
                right: 15px;
            }
            
            .step-icon {
                width: 30px;
                height: 30px;
                font-size: 14px;
            }
            
            .step-text {
                font-size: 0.65rem;
            }
            
            .verification-code {
                font-size: 22px;
                letter-spacing: 3px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="progress-steps">
            <div class="step <?= $stage == 'select_worker' ? 'active' : ($stage != 'select_worker' ? 'completed' : '') ?>">
                <div class="step-icon">
                    <?php if($stage != 'select_worker'): ?>
                        <i class="fas fa-check"></i>
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
                <div class="step-text">Select Worker</div>
            </div>
            <div class="step <?= $stage == 'enter_gcash' ? 'active' : ($stage != 'select_worker' && $stage != 'enter_gcash' ? 'completed' : '') ?>">
                <div class="step-icon">
                    <?php if($stage != 'select_worker' && $stage != 'enter_gcash'): ?>
                        <i class="fas fa-check"></i>
                    <?php else: ?>
                        <i class="fas fa-phone"></i>
                    <?php endif; ?>
                </div>
                <div class="step-text">Enter GCash</div>
            </div>
            <div class="step <?= $stage == 'verify_code' ? 'active' : ($stage == 'enter_mpin' || $stage == 'confirmation' ? 'completed' : '') ?>">
                <div class="step-icon">
                    <?php if($stage == 'enter_mpin' || $stage == 'confirmation'): ?>
                        <i class="fas fa-check"></i>
                    <?php else: ?>
                        <i class="fas fa-shield-alt"></i>
                    <?php endif; ?>
                </div>
                <div class="step-text">Verify Code</div>
            </div>
            <div class="step <?= $stage == 'enter_mpin' ? 'active' : ($stage == 'confirmation' ? 'completed' : '') ?>">
                <div class="step-icon">
                    <?php if($stage == 'confirmation'): ?>
                        <i class="fas fa-check"></i>
                    <?php else: ?>
                        <i class="fas fa-lock"></i>
                    <?php endif; ?>
                </div>
                <div class="step-text">Enter MPIN</div>
            </div>
            <div class="step <?= $stage == 'confirmation' ? 'active' : '' ?>">
                <div class="step-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="step-text">Confirmation</div>
            </div>
        </div>

        <?php if ($stage == 'select_worker'): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-user-friends"></i> Select Worker to Pay</h2>
                </div>
                <div class="card-body">
                    <form action="" method="POST">
                        <div class="form-group">
                            <label for="worker_id" class="form-label">Choose a worker:</label>
                            <select name="worker_id" id="worker_id" class="form-control" required>
                                <option value="">-- Select a Worker --</option>
                                <?php while($worker = mysqli_fetch_assoc($all_workers_result)): ?>
                                    <option value="<?= htmlspecialchars($worker['id']) ?>">
                                        <?= htmlspecialchars($worker['full_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" name="proceed" class="btn btn-primary">
                                <i class="fas fa-arrow-right"></i> Continue
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        
        <?php elseif ($stage == 'enter_gcash' && $worker_info): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-wallet"></i> GCash Payment</h2>
                </div>
                <div class="card-body">
                    <div class="payment-info">
                        <h3>Payment Details</h3>
                        <p><strong>Worker:</strong> <?= htmlspecialchars($worker_info['full_name']) ?></p>
                        <p><strong>Recipient GCash:</strong> <span class="payment-highlight"><?= htmlspecialchars($worker_info['gcash_number']) ?></span></p>
                        <p><strong>Amount:</strong> <span class="payment-highlight">₱<?= htmlspecialchars($worker_info['service_fee']) ?></span></p>
                    </div>
                    
                    <form action="" method="POST" id="gcashForm">
                        <div class="form-group">
                            <label for="user_gcash" class="form-label">Enter your GCash number:</label>
                            <input type="text" id="user_gcash" name="user_gcash" class="form-control" placeholder="09XX XXX XXXX" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" name="send_code" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Send Verification Code
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        
        <?php elseif ($stage == 'verify_code' && $worker_info): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-shield-alt"></i> Verify SMS Code</h2>
                </div>
                <div class="card-body">
                    <?php if (isset($verification_error)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?= $verification_error ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="payment-info">
                        <p><strong>Worker:</strong> <?= htmlspecialchars($worker_info['full_name']) ?></p>
                        <p><strong>Recipient GCash:</strong> <span class="payment-highlight"><?= htmlspecialchars($worker_info['gcash_number']) ?></span></p>
                        <p><strong>Amount:</strong> <span class="payment-highlight">₱<?= htmlspecialchars($worker_info['service_fee']) ?></span></p>
                    </div>
                    
                    <?php
                    // For demonstration purposes only - in a real app, this would be an actual SMS
                    echo "<div class='alert alert-success'><i class='fas fa-info-circle'></i> For demonstration purposes: Your verification code is:</div>";
                    echo "<div class='verification-code'>{$_SESSION['verification_code']}</div>";
                    ?>
                    
                    <form action="" method="POST">
                        <div class="form-group">
                            <label for="verification_code" class="form-label">Enter the 6-digit code sent to your phone:</label>
                            <input type="text" id="verification_code" name="verification_code" class="form-control" placeholder="6-digit code" required pattern="[0-9]{6}">
                        </div>
                        <div class="form-group">
                            <button type="submit" name="verify_code" class="btn btn-primary">
                                <i class="fas fa-check"></i> Verify Code
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        
        <?php elseif ($stage == 'enter_mpin' && $worker_info): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-lock"></i> Enter GCash MPIN</h2>
                </div>
                <div class="card-body">
                    <div class="payment-info">
                        <h3>Payment Details</h3>
                        <p><strong>Worker:</strong> <?= htmlspecialchars($worker_info['full_name']) ?></p>
                        <p><strong>Send to:</strong> <span class="payment-highlight"><?= htmlspecialchars($worker_info['gcash_number']) ?></span></p>
                        <p><strong>Amount:</strong> <span class="payment-highlight">₱<?= htmlspecialchars($worker_info['service_fee']) ?></span></p>
                    </div>
                    
                    <form action="" method="POST">
                        <div class="form-group">
                            <label for="gcash_pin" class="form-label">Enter your 4-digit MPIN:</label>
                            <input type="password" id="gcash_pin" name="gcash_pin" class="form-control" placeholder="MPIN" required pattern="[0-9]{4}">
                        </div>
                        <div class="form-group">
                            <button type="submit" name="submit_payment" class="btn btn-primary">
                                <i class="fas fa-money-bill-wave"></i> Pay Now
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        
        <?php elseif ($stage == 'confirmation' && $worker_info): ?>
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-check-circle"></i> Payment Confirmation</h2>
                </div>
                <div class="card-body">
                    <div class="success-checkmark">
                        <div class="check-icon"></div>
                    </div>
                    
                    <div class="alert alert-success" style="text-align: center; margin-bottom: 25px;">
                        <h3 style="font-size: 1.5rem; margin-bottom: 10px;">Payment Successful!</h3>
                    </div>
                    
                    <div class="payment-info">
                        <p><strong>Worker:</strong> <?= htmlspecialchars($worker_info['full_name']) ?></p>
                        <p><strong>Recipient GCash:</strong> <span class="payment-highlight"><?= htmlspecialchars($worker_info['gcash_number']) ?></span></p>
                        <p><strong>Amount:</strong> <span class="payment-highlight">₱<?= htmlspecialchars($worker_info['service_fee']) ?></span></p>
                        <p><strong>Reference Number:</strong> <span class="payment-highlight"><?= htmlspecialchars($_SESSION['reference_number']) ?></span></p>
                        <p><strong>Date:</strong> <?= date('F j, Y h:i A') ?></p>
                    </div>
                    
                    <div class="form-group">
                        <a href="client_home.php" class="btn btn-primary">
                            <i class="fas fa-home"></i> Back to Home
                        </a>
                    </div>
                </div>
            </div>
        
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> Worker information not found or invalid stage.
                    </div>
                    <div class="form-group">
                        <a href="client_home.php" class="btn btn-primary">
                            <i class="fas fa-home"></i> Back to Home
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Add some interactive elements
        document.addEventListener('DOMContentLoaded', function() {
            // Highlight form fields on focus
            const formControls = document.querySelectorAll('.form-control');
            formControls.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.boxShadow = '0 0 0 2px rgba(0, 122, 255, 0.25)';
                });
                
                input.addEventListener('blur', function() {
                    this.style.boxShadow = 'none';
                });
            });
            
            // Format GCash number input with spaces
            const gcashInput = document.getElementById('user_gcash');
            if (gcashInput) {
                gcashInput.addEventListener('input', function(e) {
                    // Remove any non-digit characters first
                    let value = e.target.value.replace(/[^\d]/g, '');
                    
                    // Format with spaces if needed
                    if (value.length > 4 && value.length <= 7) {
                        value = value.substring(0, 4) + ' ' + value.substring(4);
                    } else if (value.length > 7) {
                        value = value.substring(0, 4) + ' ' + value.substring(4, 7) + ' ' + value.substring(7);
                    }
                    e.target.value = value;
                });
                
                // Validate GCash number before form submission
                const gcashForm = document.getElementById('gcashForm');
                if (gcashForm) {
                    gcashForm.addEventListener('submit', function(e) {
                        // Remove spaces to check the raw number
                        const rawValue = gcashInput.value.replace(/\s/g, '');
                        
                        // Check if it's a valid GCash number (starting with 09 followed by 9 digits)
                        if (!/^09\d{9}$/.test(rawValue)) {
                            e.preventDefault();
                            alert('Please enter a valid GCash number (09XX XXX XXXX)');
                        }
                    });
                }
            }
        });
    </script>
</body>
</html>