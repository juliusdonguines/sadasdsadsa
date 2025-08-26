<?php
session_start();
include('db.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_admin.php';</script>";
    exit();
}

// Admin GCash account where 5% commission goes
$admin_gcash = "09166923071";

// Check if payments table exists
$check_payments_table = "SHOW TABLES LIKE 'payments'";
$payments_table_exists = mysqli_query($conn, $check_payments_table);

if (mysqli_num_rows($payments_table_exists) == 0) {
    echo "<div class='alert alert-warning'>Payments table does not exist yet. No earnings to display.</div>";
}

// Check if admin_earnings table exists, create if not
$check_earnings_table = "SHOW TABLES LIKE 'admin_earnings'";
$earnings_table_exists = mysqli_query($conn, $check_earnings_table);

if (mysqli_num_rows($earnings_table_exists) == 0) {
    // Create admin_earnings table
    $create_earnings_table = "CREATE TABLE admin_earnings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        payment_id INT NOT NULL,
        commission_amount DECIMAL(10,2) NOT NULL,
        worker_id INT NOT NULL,
        reference_number VARCHAR(50) NOT NULL,
        transaction_date DATETIME NOT NULL,
        FOREIGN KEY (payment_id) REFERENCES payments(id),
        FOREIGN KEY (worker_id) REFERENCES workers(id)
    )";
    
    if (!mysqli_query($conn, $create_earnings_table)) {
        echo "Error creating admin_earnings table: " . mysqli_error($conn);
    }
}

// Calculate total earnings
$total_earnings_query = "SELECT SUM(commission_amount) as total FROM admin_earnings";
$total_earnings_result = mysqli_query($conn, $total_earnings_query);
$total_earnings = mysqli_fetch_assoc($total_earnings_result)['total'] ?? 0;

// Check for new payments that don't have admin commission calculated yet
$check_new_payments_query = "SELECT p.id, p.worker_id, p.amount, p.reference_number, p.payment_date 
                            FROM payments p 
                            LEFT JOIN admin_earnings ae ON p.id = ae.payment_id 
                            WHERE ae.id IS NULL";
$new_payments_result = mysqli_query($conn, $check_new_payments_query);

// Process any new payments to calculate admin commissions
while ($payment = mysqli_fetch_assoc($new_payments_result)) {
    // Calculate 5% commission
    $commission_amount = $payment['amount'] * 0.05;
    
    // Insert into admin_earnings table
    $insert_earning_query = "INSERT INTO admin_earnings 
                            (payment_id, commission_amount, worker_id, reference_number, transaction_date)
                            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_earning_query);
    $stmt->bind_param("idiss", $payment['id'], $commission_amount, $payment['worker_id'], $payment['reference_number'], $payment['payment_date']);
    $stmt->execute();
}

// Get all earnings with worker details - paginated
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$earnings_query = "SELECT ae.id, ae.commission_amount, ae.reference_number, ae.transaction_date,
                   w.full_name as worker_name, p.amount as total_payment
                   FROM admin_earnings ae
                   JOIN workers w ON ae.worker_id = w.id
                   JOIN payments p ON ae.payment_id = p.id
                   ORDER BY ae.transaction_date DESC
                   LIMIT $offset, $per_page";
$earnings_result = mysqli_query($conn, $earnings_query);

// Get total number of records for pagination
$count_query = "SELECT COUNT(*) as count FROM admin_earnings";
$count_result = mysqli_query($conn, $count_query);
$count_data = mysqli_fetch_assoc($count_result);
$total_records = $count_data['count'];
$total_pages = ceil($total_records / $per_page);

// Calculate earnings for current month
$current_month = date('Y-m-01');
$month_end = date('Y-m-t 23:59:59');
$monthly_earnings_query = "SELECT SUM(commission_amount) as monthly_total 
                          FROM admin_earnings 
                          WHERE transaction_date BETWEEN '$current_month' AND '$month_end'";
$monthly_earnings_result = mysqli_query($conn, $monthly_earnings_query);
$monthly_earnings = mysqli_fetch_assoc($monthly_earnings_result)['monthly_total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Earnings Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #e9efff;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --dark: #212529;
            --light: #f8f9fa;
            --gray: #6c757d;
            --gray-light: #f0f0f0;
            --shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            --shadow-lg: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            --border-radius: 0.5rem;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f6f9fc;
            color: var(--dark);
            line-height: 1.6;
        }
        
        .container {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 1.5rem;
        }
        
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            padding: 1.25rem 1.5rem;
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        h1 {
            font-size: 1.75rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }
        
        h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1rem;
        }
        
        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 0.375rem;
            transition: all 0.3s ease;
            font-weight: 500;
            cursor: pointer;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
            border: 1px solid var(--primary);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary-light);
        }
        
        .gcash-info {
            background-color: var(--primary-light);
            border-radius: var(--border-radius);
            padding: 1.25rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .gcash-info i {
            font-size: 2rem;
            color: var(--primary);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-card h3 {
            font-size: 1rem;
            color: var(--gray);
            margin-bottom: 0.75rem;
        }
        
        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }
        
        .stat-description {
            font-size: 0.875rem;
            color: var(--gray);
        }
        
        .table-responsive {
            overflow-x: auto;
            width: 100%;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
        }
        
        th {
            background-color: var(--gray-light);
            font-weight: 600;
        }
        
        tr {
            border-bottom: 1px solid var(--gray-light);
        }
        
        tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .empty-message {
            text-align: center;
            padding: 3rem 1.5rem;
            color: var(--gray);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }
        
        .pagination a, .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.5rem;
            height: 2.5rem;
            padding: 0 0.75rem;
            border-radius: 0.375rem;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .pagination a {
            background-color: white;
            color: var(--dark);
            border: 1px solid rgba(0,0,0,0.1);
        }
        
        .pagination a:hover {
            background-color: var(--primary-light);
            color: var(--primary);
            border-color: var(--primary-light);
        }
        
        .pagination .active {
            background-color: var(--primary);
            color: white;
            border: 1px solid var(--primary);
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
        }
        
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            h1 {
                font-size: 1.5rem;
            }
            
            h2 {
                font-size: 1.25rem;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .gcash-info {
                flex-direction: column;
            }
            
            th, td {
                padding: 0.75rem 0.5rem;
                font-size: 0.875rem;
            }
            
            .stat-card {
                padding: 1.25rem;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 1rem;
            }
            
            .card-body {
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 0.875rem;
            }
            
            th, td {
                padding: 0.625rem 0.375rem;
            }
            
            .pagination a, .pagination span {
                min-width: 2rem;
                height: 2rem;
                padding: 0 0.5rem;
                font-size: 0.875rem;
            }
        }
        
        /* Custom table responsive behavior */
        @media (max-width: 576px) {
            table {
                display: block;
            }
            
            thead, tbody, th, td, tr { 
                display: block; 
            }
            
            thead tr { 
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            
            tr {
                margin-bottom: 1rem;
                border: 1px solid var(--gray-light);
                border-radius: 0.375rem;
                overflow: hidden;
            }
            
            td { 
                border: none;
                position: relative;
                padding-left: 50%;
                text-align: right;
                border-bottom: 1px solid rgba(0,0,0,0.05);
            }
            
            td:last-child {
                border-bottom: none;
            }
            
            td:before { 
                position: absolute;
                top: 0.625rem;
                left: 0.625rem;
                width: 45%; 
                padding-right: 10px; 
                white-space: nowrap;
                text-align: left;
                font-weight: 600;
            }
            
            td:nth-of-type(1):before { content: "Date"; }
            td:nth-of-type(2):before { content: "Worker"; }
            td:nth-of-type(3):before { content: "Reference #"; }
            td:nth-of-type(4):before { content: "Payment Amount"; }
            td:nth-of-type(5):before { content: "Commission (5%)"; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1>Admin Earnings Dashboard</h1>
                <a href="admin_dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
            
            <div class="card-body">
                <div class="gcash-info">
                    <i class="fas fa-wallet"></i>
                    <div>
                        <h3>Commission Collection Account</h3>
                        <p>All 5% commissions are automatically sent to GCash account: <strong><?php echo $admin_gcash; ?></strong></p>
                    </div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Earnings</h3>
                        <div class="stat-value">₱<?php echo number_format($total_earnings, 2); ?></div>
                        <p class="stat-description">Lifetime earnings from commissions</p>
                    </div>
                    <div class="stat-card">
                        <h3>This Month</h3>
                        <div class="stat-value">₱<?php echo number_format($monthly_earnings, 2); ?></div>
                        <p class="stat-description">Earnings for <?php echo date('F Y'); ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Commission Rate</h3>
                        <div class="stat-value">5%</div>
                        <p class="stat-description">Current commission percentage</p>
                    </div>
                </div>
                
                <h2>Commission Transaction History</h2>
                
                <?php if (mysqli_num_rows($earnings_result) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Worker</th>
                                    <th>Reference #</th>
                                    <th>Payment Amount</th>
                                    <th>Commission (5%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($earning = mysqli_fetch_assoc($earnings_result)): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y h:i A', strtotime($earning['transaction_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($earning['worker_name']); ?></td>
                                        <td><?php echo htmlspecialchars($earning['reference_number']); ?></td>
                                        <td>₱<?php echo number_format($earning['total_payment'], 2); ?></td>
                                        <td>₱<?php echo number_format($earning['commission_amount'], 2); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php
                            // Calculate range of pages to display
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $start_page + 4);
                            if ($end_page - $start_page < 4) {
                                $start_page = max(1, $end_page - 4);
                            }
                            
                            // Show first page if not in range
                            if ($start_page > 1) {
                                echo '<a href="?page=1">1</a>';
                                if ($start_page > 2) {
                                    echo '<span>...</span>';
                                }
                            }
                            
                            // Show page numbers
                            for ($i = $start_page; $i <= $end_page; $i++) {
                                if ($i == $page) {
                                    echo '<span class="active">' . $i . '</span>';
                                } else {
                                    echo '<a href="?page=' . $i . '">' . $i . '</a>';
                                }
                            }
                            
                            // Show last page if not in range
                            if ($end_page < $total_pages) {
                                if ($end_page < $total_pages - 1) {
                                    echo '<span>...</span>';
                                }
                                echo '<a href="?page=' . $total_pages . '">' . $total_pages . '</a>';
                            }
                            ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="empty-message">
                        <i class="fas fa-receipt fa-3x" style="color: #ddd; margin-bottom: 1rem;"></i>
                        <p>No commission transactions found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>