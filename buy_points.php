<?php
session_start();
include('db.php'); // Include your database connection

// Allow access if either client or worker is logged in
if (!isset($_SESSION['client_username']) && !isset($_SESSION['worker_username'])) {
    header("Location: login_client.php"); // Or a shared login page
    exit();
}

// Identify who is logged in
$user_type = '';
$user_id = 0;
$current_points = 0;

if (isset($_SESSION['client_username'])) {
    $user_type = 'client';
    $username = htmlspecialchars($_SESSION['client_username']);

    $sql = "SELECT id, points FROM clients WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $user_id = $user['id'];
    $current_points = $user['points'];
} elseif (isset($_SESSION['worker_username'])) {
    $user_type = 'worker';
    $username = htmlspecialchars($_SESSION['worker_username']);

    $sql = "SELECT id, points FROM workers WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $user_id = $user['id'];
    $current_points = $user['points'];
}

// Define available point packages
$point_packages = [
    [
        'id' => 1,
        'name' => 'Basic Package',
        'points' => 50,
        'price' => 10.00,
        'currency' => 'PHP'
    ],
    [
        'id' => 2,
        'name' => 'Standard Package',
        'points' => 100,
        'price' => 20.00,
        'currency' => 'PHP'
    ]
];

// Check if point_requests table has necessary columns (user_id, user_type)
$column_check = $conn->query("SHOW COLUMNS FROM point_requests LIKE 'user_id'");
if ($column_check->num_rows == 0) {
    // Add user_id and user_type columns
    $conn->query("ALTER TABLE point_requests ADD COLUMN user_id INT AFTER id");
    $conn->query("ALTER TABLE point_requests ADD COLUMN user_type ENUM('client', 'worker') NOT NULL AFTER user_id");
    $conn->query("UPDATE point_requests SET user_type = 'client', user_id = client_id");
    $conn->query("ALTER TABLE point_requests DROP COLUMN client_id");
}

// Process point purchase request
if (isset($_POST['request_points'])) {
    $package_id = intval($_POST['package_id']);

    // Find the selected package
    $selected_package = null;
    foreach ($point_packages as $package) {
        if ($package['id'] == $package_id) {
            $selected_package = $package;
            break;
        }
    }

    if ($selected_package) {
        // Handle file upload
        $target_dir = "uploads/payment_proofs/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES["payment_proof"]["name"], PATHINFO_EXTENSION));
        $new_filename = "payment_" . $user_type . "_" . $user_id . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;

        $check = getimagesize($_FILES["payment_proof"]["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($_FILES["payment_proof"]["tmp_name"], $target_file)) {
                // Save to DB
                $request_sql = "INSERT INTO point_requests 
                                (user_id, user_type, package_name, points_requested, amount_paid, payment_proof, status, request_date)
                                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
                $request_stmt = $conn->prepare($request_sql);
                $request_stmt->bind_param("issids", 
                    $user_id, 
                    $user_type,
                    $selected_package['name'], 
                    $selected_package['points'], 
                    $selected_package['price'],
                    $new_filename
                );

                if ($request_stmt->execute()) {
                    // Send notification
                    $message = "Your request for " . $selected_package['points'] . " points has been submitted and is awaiting admin approval.";

                    if ($user_type == 'client') {
                        $notify_sql = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
                    } else {
                        $notify_sql = "INSERT INTO notification_worker (worker_id, message, created_at) VALUES (?, ?, NOW())";
                    }

                    $notify_stmt = $conn->prepare($notify_sql);
                    $notify_stmt->bind_param("is", $user_id, $message);
                    $notify_stmt->execute();

                    $_SESSION['success_message'] = "Point request submitted successfully and is pending approval.";
                    header("Location: buy_points.php");
                    exit();
                } else {
                    $_SESSION['error_message'] = "Database error. Try again.";
                }
            } else {
                $_SESSION['error_message'] = "Failed to upload the payment proof.";
            }
        } else {
            $_SESSION['error_message'] = "Invalid image file.";
        }
    } else {
        $_SESSION['error_message'] = "Invalid package selected.";
    }
}

// Fetch point requests
$requests_sql = "SELECT id, package_name, points_requested, amount_paid, status, request_date, processed_date 
                 FROM point_requests 
                 WHERE user_id = ? AND user_type = ? 
                 ORDER BY request_date DESC";
$requests_stmt = $conn->prepare($requests_sql);
$requests_stmt->bind_param("is", $user_id, $user_type);
$requests_stmt->execute();
$requests_result = $requests_stmt->get_result();

// Fetch completed transactions
$transactions_sql = "SELECT package_name, points_requested AS points_added, amount_paid, processed_date AS transaction_date 
                     FROM point_requests 
                     WHERE user_id = ? AND user_type = ? AND status = 'approved' 
                     ORDER BY processed_date DESC 
                     LIMIT 10";
$transactions_stmt = $conn->prepare($transactions_sql);
$transactions_stmt->bind_param("is", $user_id, $user_type);
$transactions_stmt->execute();
$transactions_result = $transactions_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy Points - Marketplace</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-light: #dbeafe;
            --success: #16a34a;
            --success-light: #dcfce7;
            --warning: #ea580c;
            --warning-light: #ffedd5;
            --danger: #dc2626;
            --danger-light: #fee2e2;
            --dark: #1e293b;
            --gray: #64748b;
            --light-gray: #e2e8f0;
            --lighter-gray: #f8fafc;
            --white: #ffffff;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --radius: 0.5rem;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            line-height: 1.6;
            color: var(--dark);
            background-color: #f1f5f9;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Container */
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        header {
            background-color: var(--white);
            box-shadow: var(--shadow);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .brand:before {
            content: "\f0b1";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .user-nav {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .welcome-message {
            font-weight: 500;
        }

        .points-badge {
            background-color: var(--primary-light);
            color: var(--primary);
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .points-badge:before {
            content: "\f3d1";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
        }

        /* Navigation */
        nav {
            background-color: var(--white);
            border-bottom: 1px solid var(--light-gray);
            margin-bottom: 30px;
        }

        .nav-links {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 5px 0;
        }

        .nav-links a {
            color: var(--gray);
            text-decoration: none;
            padding: 8px 15px;
            border-radius: var(--radius);
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-links a:hover {
            color: var(--primary);
            background-color: var(--primary-light);
        }

        .nav-links a.active {
            color: var(--primary);
            background-color: var(--primary-light);
            font-weight: 600;
        }

        /* Main Content */
        main {
            flex: 1;
            padding-bottom: 30px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 20px;
        }

        /* Cards */
        .card {
            background-color: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            overflow: hidden;
        }

        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid var(--light-gray);
            background-color: var(--lighter-gray);
        }

        .card-title {
            font-weight: 600;
            color: var(--dark);
            margin: 0;
            font-size: 1.1rem;
        }

        .card-body {
            padding: 20px;
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: var(--radius);
            font-weight: 500;
        }

        .alert-success {
            background-color: var(--success-light);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background-color: var(--danger-light);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Payment Instructions */
        .payment-instructions {
            background-color: var(--primary-light);
            border-radius: var(--radius);
            padding: 20px;
            margin-bottom: 30px;
        }

        .payment-instructions h3 {
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .payment-instructions ol {
            margin-left: 20px;
            margin-bottom: 10px;
        }

        .payment-instructions li {
            margin-bottom: 5px;
        }

        /* Packages */
        .packages-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        .package-card {
            border: 1px solid var(--light-gray);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .package-card:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.1);
        }

        .package-card h3 {
            color: var(--dark);
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .package-points {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .package-points:after {
            content: "\f219";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            margin-left: 5px;
            font-size: 1.2rem;
        }

        .package-price {
            color: var(--gray);
            font-weight: 600;
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--dark);
        }

        input[type="file"] {
            display: block;
            width: 100%;
            padding: 8px;
            border: 1px solid var(--light-gray);
            border-radius: var(--radius);
            background-color: var(--lighter-gray);
        }

        /* Buttons */
        .btn {
            display: inline-block;
            padding: 10px 15px;
            border-radius: var(--radius);
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-family: 'Poppins', sans-serif;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background-color: var(--primary);
            color: var(--white);
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.25);
            width: 100%;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.3);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.9rem;
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary);
            color: var(--white);
        }

        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }

        .table th {
            background-color: var(--lighter-gray);
            font-weight: 600;
            color: var(--dark);
        }

        .table tbody tr:hover {
            background-color: var(--lighter-gray);
        }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .pending {
            background-color: var(--warning-light);
            color: var(--warning);
        }

        .success {
            background-color: var(--success-light);
            color: var(--success);
        }

        .danger {
            background-color: var(--danger-light);
            color: var(--danger);
        }

        /* Sidebar */
        .sidebar .card {
            position: sticky;
            top: 100px;
        }

        .sidebar ul {
            list-style-type: none;
            margin-left: 5px;
        }

        .sidebar li {
            margin-bottom: 8px;
            position: relative;
            padding-left: 25px;
        }

        .sidebar li:before {
            content: "\f058";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            left: 0;
            color: var(--primary);
        }

        /* Footer */
        footer {
            background-color: var(--white);
            border-top: 1px solid var(--light-gray);
            padding: 20px 0;
            margin-top: auto;
            text-align: center;
            color: var(--gray);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                order: -1;
            }
            
            .sidebar .card {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .header-inner {
                flex-direction: column;
                gap: 10px;
            }
            
            .user-nav {
                width: 100%;
                justify-content: space-between;
            }
            
            .nav-links {
                overflow-x: auto;
                white-space: nowrap;
                padding: 10px 0;
                justify-content: flex-start;
            }
            
            .nav-links a {
                flex-shrink: 0;
            }
            
            .packages-container {
                grid-template-columns: 1fr;
            }

            .table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
        }

        @media (max-width: 576px) {
            .welcome-message {
                display: none;
            }
            
            .card-header {
                padding: 12px 15px;
            }
            
            .card-body {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<header>
    <div class="container">
        <div class="header-inner">
            <div class="user-nav">
                <div class="welcome-message">
                    Welcome, 
                    <?php 
                    if (isset($_SESSION['client_username'])) {
                        echo htmlspecialchars($_SESSION['client_username']);  // Display client username
                    } elseif (isset($_SESSION['worker_username'])) {
                        echo htmlspecialchars($_SESSION['worker_username']);  // Display worker username
                    } else {
                        echo "Guest";  // Default message if no user is logged in
                    }
                    ?>
                </div>
                
                <!-- Back button conditional based on user type -->
                <a href="<?php echo isset($_SESSION['worker_username']) ? 'worker_home.php' : 'client_home.php'; ?>" class="btn btn-sm btn-outline">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                
                <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </div>
    </div>
</header>


    
    <nav>
        <div class="container">
            <div class="nav-links">
            </div>
        </div>
    </nav>
    
    <main>
        <div class="container">
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php 
                        echo $_SESSION['success_message']; 
                        unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php 
                        echo $_SESSION['error_message']; 
                        unset($_SESSION['error_message']);
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="dashboard-grid">
                <div class="main-content">
                    <div class="card">
                        <div class="card-header">
                        </div>
                        <div class="card-body">
                            <div class="payment-instructions">
                                <h3><i class="fas fa-info-circle"></i> How to Purchase Points:</h3>
                                <ol>
                                    <li>Choose a point package below</li>
                                    <li>Send the payment to: <strong>GCash: 09123456789</strong>
                                    <li>Take a screenshot of your payment confirmation</li>
                                    <li>Upload the screenshot below and submit your request</li>
                                    <li>Wait for admin approval (usually within 24 hours)</li>
                                </ol>
                            </div>
                            
                            <div class="packages-container">
                                <?php foreach ($point_packages as $package): ?>
                                    <div class="package-card">
                                        <h3><?php echo $package['name']; ?></h3>
                                        <div class="package-points"><?php echo $package['points']; ?></div>
                                        <div class="package-price"><?php echo $package['price']; ?> <?php echo $package['currency']; ?></div>
                                        
                                        <form method="POST" action="buy_points.php" enctype="multipart/form-data">
                                            <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>">
                                            
                                            <div class="form-group">
                                                <label for="payment_proof_<?php echo $package['id']; ?>">
                                                    <i class="fas fa-upload"></i> Upload Payment Proof:
                                                </label>
                                                <input type="file" name="payment_proof" id="payment_proof_<?php echo $package['id']; ?>" required accept="image/*">
                                            </div>
                                            
                                            <button type="submit" name="request_points" class="btn btn-primary">
                                                <i class="fas fa-check-circle"></i> Submit Request
                                            </button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title"><i class="fas fa-clock"></i> Pending Requests</h2>
                        </div>
                        <div class="card-body">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Package</th>
                                        <th>Points</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $has_pending = false;
                                    if ($requests_result->num_rows > 0):
                                        while ($request = $requests_result->fetch_assoc()):
                                            if ($request['status'] == 'pending'):
                                                $has_pending = true;
                                    ?>
                                        <tr>
                                            <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                                            <td><?php echo $request['package_name']; ?></td>
                                            <td><?php echo $request['points_requested']; ?></td>
                                            <td><?php echo $request['amount_paid']; ?> PHP</td>
                                            <td><span class="status-badge pending"><i class="fas fa-hourglass-half"></i> Pending</span></td>
                                        </tr>
                                    <?php 
                                            endif;
                                        endwhile;
                                    endif;
                                    
                                    if (!$has_pending):
                                    ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 20px;">No pending requests.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title"><i class="fas fa-history"></i> Request History</h2>
                        </div>
                        <div class="card-body">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Package</th>
                                        <th>Points</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $has_history = false;
                                    if ($requests_result->num_rows > 0):
                                        // Reset result pointer
                                        $requests_result->data_seek(0);
                                        
                                        while ($request = $requests_result->fetch_assoc()):
                                            if ($request['status'] != 'pending'):
                                                $has_history = true;
                                                $status_class = ($request['status'] == 'approved') ? 'success' : 'danger';
                                                $status_icon = ($request['status'] == 'approved') ? 'fas fa-check-circle' : 'fas fa-times-circle';
                                    ?>
                                        <tr>
                                            <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                                            <td><?php echo $request['package_name']; ?></td>
                                            <td><?php echo $request['points_requested']; ?></td>
                                            <td><?php echo $request['amount_paid']; ?> PHP</td>
                                            <td>
                                                <span class="status-badge <?php echo $status_class; ?>">
                                                    <i class="<?php echo $status_icon; ?>"></i> <?php echo ucfirst($request['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php 
                                            endif;
                                        endwhile;
                                    endif;
                                    
                                    if (!$has_history):
                                    ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 20px;">No request history available.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="sidebar">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-info-circle"></i> Points Information</h3>
        </div>
        <div class="card-body">
            <p>Points are used for posting and accepting job offers.</p>
            <ul>
                <li>Posting a job offer costs 20 points (Client).</li>
                <li>Accepting a job offer costs 20 points (Worker).</li>
            </ul>
            <p>If you need more points, you can purchase them here.</p>
        </div>
    </div>
</div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Worker Marketplace. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>