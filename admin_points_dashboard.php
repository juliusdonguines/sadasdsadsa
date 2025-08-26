<?php
session_start();
include('db.php'); // Include your database connection

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    header("Location: login_admin.php");
    exit();
}

// Retrieve the admin's username
$admin_username = htmlspecialchars($_SESSION['admin_username']);

// Process client points update if submitted
if (isset($_POST['update_client_points'])) {
    $client_id = intval($_POST['client_id']);
    $new_points = intval($_POST['points']);
    
    // Update points in the database
    $update_sql = "UPDATE clients SET points = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ii", $new_points, $client_id);
    
    if ($update_stmt->execute()) {
        // Add to log for audit purposes
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'POINTS_UPDATE', ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Updated client points from previous value to $new_points. " . 
                  (isset($_POST['notes']) ? "Notes: " . htmlspecialchars($_POST['notes']) : "");
        $log_stmt->bind_param("sis", $admin_username, $client_id, $details);
        $log_stmt->execute();
        
        $success_message = "Points updated successfully for client ID: $client_id";
    } else {
        $error_message = "Failed to update points. Please try again.";
    }
}

// Process worker points update if submitted
if (isset($_POST['update_worker_points'])) {
    $worker_id = intval($_POST['worker_id']);
    $new_points = intval($_POST['points']);
    
    // Update points in the database
    $update_sql = "UPDATE workers SET points = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ii", $new_points, $worker_id);
    
    if ($update_stmt->execute()) {
        // Add to log for audit purposes using client_id for worker_id and noting this in details
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, client_id, details, action_date) 
                    VALUES (?, 'WORKER_POINTS_UPDATE', ?, ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Worker ID: $worker_id - Updated worker points to $new_points. " . 
                  (isset($_POST['notes']) ? "Notes: " . htmlspecialchars($_POST['notes']) : "");
        $log_stmt->bind_param("sis", $admin_username, $worker_id, $details);
        $log_stmt->execute();
        
        $success_message = "Points updated successfully for worker ID: $worker_id";
    } else {
        $error_message = "Failed to update worker points. Please try again.";
    }
}

// Process bulk client reset if requested
if (isset($_POST['reset_all_client_points'])) {
    $default_points = 100; // Default points to reset to
    
    // Update all clients' points
    $reset_sql = "UPDATE clients SET points = ?, last_reset = NOW()";
    $reset_stmt = $conn->prepare($reset_sql);
    $reset_stmt->bind_param("i", $default_points);
    
    if ($reset_stmt->execute()) {
        // Log the bulk action
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, details, action_date) 
                    VALUES (?, 'BULK_POINTS_RESET', ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Reset all client points to $default_points";
        $log_stmt->bind_param("ss", $admin_username, $details);
        $log_stmt->execute();
        
        $success_message = "All clients' points have been reset to $default_points";
    } else {
        $error_message = "Failed to reset client points. Please try again.";
    }
}

// Process bulk worker reset if requested
if (isset($_POST['reset_all_worker_points'])) {
    $default_points = 100; // Default points to reset to
    
    // Update all workers' points
    $reset_sql = "UPDATE workers SET points = ?, last_point_reset = NOW()";
    $reset_stmt = $conn->prepare($reset_sql);
    $reset_stmt->bind_param("i", $default_points);
    
    if ($reset_stmt->execute()) {
        // Log the bulk action
        $log_sql = "INSERT INTO admin_actions (admin_username, action_type, details, action_date) 
                    VALUES (?, 'BULK_WORKER_POINTS_RESET', ?, NOW())";
        $log_stmt = $conn->prepare($log_sql);
        $details = "Reset all worker points to $default_points";
        $log_stmt->bind_param("ss", $admin_username, $details);
        $log_stmt->execute();
        
        $success_message = "All workers' points have been reset to $default_points";
    } else {
        $error_message = "Failed to reset worker points. Please try again.";
    }
}

// Fetch all clients with their points information
$clients_sql = "
    SELECT 
        c.id, 
        c.username,
        c.full_name,
        c.points,
        c.last_reset,
        COUNT(h.id) as total_hires,
        COUNT(CASE WHEN h.status = 'Completed' THEN 1 END) as completed_hires
    FROM 
        clients c
    LEFT JOIN 
        hires h ON c.id = h.client_id
    GROUP BY 
        c.id
    ORDER BY 
        c.points DESC
";
$clients_result = $conn->query($clients_sql);

// Fetch all workers with their points information
$workers_sql = "
    SELECT 
        w.id, 
        w.username,
        w.full_name,
        w.points,
        w.last_point_reset,
        COUNT(h.id) as total_jobs,
        COUNT(CASE WHEN h.status = 'Completed' THEN 1 END) as completed_jobs
    FROM 
        workers w
    LEFT JOIN 
        hires h ON w.id = h.worker_id
    GROUP BY 
        w.id
    ORDER BY 
        w.points DESC
";
$workers_result = $conn->query($workers_sql);

// Get client statistics for the dashboard summary
$client_stats_sql = "
    SELECT 
        COUNT(*) as total_clients,
        AVG(points) as avg_points,
        MAX(points) as max_points,
        MIN(points) as min_points,
        SUM(points) as total_points
    FROM 
        clients
";
$client_stats_result = $conn->query($client_stats_sql);
$client_stats = $client_stats_result->fetch_assoc();

// Get worker statistics for the dashboard summary
$worker_stats_sql = "
    SELECT 
        COUNT(*) as total_workers,
        AVG(points) as avg_points,
        MAX(points) as max_points,
        MIN(points) as min_points,
        SUM(points) as total_points
    FROM 
        workers
";
$worker_stats_result = $conn->query($worker_stats_sql);
$worker_stats = $worker_stats_result->fetch_assoc();

// Get recent admin actions for activity log - FIXED to remove worker_id
$activity_sql = "
    SELECT 
        id,
        admin_username,
        action_type,
        client_id,
        details,
        action_date
    FROM 
        admin_actions
    WHERE 
        action_type IN ('POINTS_UPDATE', 'WORKER_POINTS_UPDATE', 'BULK_POINTS_RESET', 'BULK_WORKER_POINTS_RESET')
    ORDER BY 
        action_date DESC
    LIMIT 10
";
$activity_result = $conn->query($activity_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Points Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4a6fdc;
            --danger-color: #dc3545;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --gray-color: #6c757d;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        header {
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1rem 0;
            margin-bottom: 2rem;
        }
        
        .header-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
        }
        
        .brand:before {
            content: "Admin";
        }
        
        .user-nav {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        nav {
            background-color: #fff;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .nav-links {
            display: flex;
            gap: 1rem;
            padding: 0.5rem 0;
        }
        
        .nav-links a {
            color: var(--gray-color);
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: all 0.2s;
        }
        
        .nav-links a:hover {
            background-color: #f0f0f0;
        }
        
        .nav-links a.active {
            color: var(--primary-color);
            background-color: rgba(74, 111, 220, 0.1);
            font-weight: 500;
        }
        
        h1 {
            margin-bottom: 1.5rem;
            color: var(--dark-color);
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .card {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .full-width {
            grid-column: 1 / -1;
        }
        
        .card-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0;
            color: var(--dark-color);
        }
        
        .card-tools {
            display: flex;
            gap: 0.5rem;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        input, textarea, select {
            width: 100%;
            padding: 0.6rem 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            font-size: inherit;
        }
        
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(74, 111, 220, 0.1);
        }
        
        .form-control-plaintext {
            padding: 0.6rem 0;
            border: none;
            background: transparent;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
        }
        
        .stat-item {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 6px;
            text-align: center;
        }
        
        .stat-item h3 {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 0.8rem 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .btn {
            display: inline-block;
            font-weight: 500;
            text-align: center;
            vertical-align: middle;
            cursor: pointer;
            background-color: transparent;
            border: 1px solid transparent;
            padding: 0.6rem 1rem;
            font-size: 1rem;
            line-height: 1.5;
            border-radius: 4px;
            transition: all 0.15s ease-in-out;
        }
        
        .btn-sm {
            padding: 0.3rem 0.6rem;
            font-size: 0.875rem;
        }
        
        .btn-primary {
            color: #fff;
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #3a5dc9;
            border-color: #3a5dc9;
        }
        
        .btn-secondary {
            color: #fff;
            background-color: var(--gray-color);
            border-color: var(--gray-color);
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #5a6268;
        }
        
        .btn-danger {
            color: #fff;
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        
        .btn-outline {
            color: var(--gray-color);
            border-color: var(--gray-color);
        }
        
        .btn-outline:hover {
            color: #fff;
            background-color: var(--gray-color);
        }
        
        .text-success {
            color: var(--success-color);
        }
        
        .text-danger {
            color: var(--danger-color);
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .alert {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        
        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.2);
            color: var(--success-color);
        }
        
        .alert-danger {
            background-color: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.2);
            color: var(--danger-color);
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.4);
        }
        
        .modal-content {
            background-color: #fff;
            margin: 10% auto;
            padding: 0;
            width: 90%;
            max-width: 500px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .modal-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #333;
        }
        
        .tabs {
            display: flex;
            border-bottom: 1px solid #eee;
            margin-bottom: 1.5rem;
        }
        
        .tab {
            padding: 0.75rem 1.5rem;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            font-weight: 500;
        }
        
        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .card-tools {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-inner">
                <a href="admin_dashboard.php" class="brand"></a>
                <div class="user-nav">
                    <div class="welcome-message">Admin: <?php echo $admin_username; ?></div>
                    <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
                </div>
            </div>
        </div>
    </header>
    
    <nav>
        <div class="container">
            <div class="nav-links">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="admin_points_dashboard.php" class="active">Points Management</a>
                <a href="admin_points_requests.php" class="active">Points Request</a>
            </div>
        </div>
    </nav>
    
    <main class="container">
        <h1>Points Management Dashboard</h1>
        
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="tabs">
            <div class="tab active" onclick="switchTab('clients')">Clients</div>
            <div class="tab" onclick="switchTab('workers')">Workers</div>
        </div>
        
        <!-- CLIENTS TAB -->
        <div id="clients-tab" class="tab-content active">
            <div class="dashboard-grid">
                <!-- Clients Summary Cards -->
                <div class="card summary-card">
                    <div class="card-header">
                        <h2 class="card-title">Client Points Overview</h2>
                    </div>
                    <div class="card-body">
                        <div class="stats-grid">
                            <div class="stat-item">
                                <h3>Total Clients</h3>
                                <p class="stat-value"><?php echo $client_stats['total_clients']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Maximum Points</h3>
                                <p class="stat-value"><?php echo $client_stats['max_points']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Minimum Points</h3>
                                <p class="stat-value"><?php echo $client_stats['min_points']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Total Points</h3>
                                <p class="stat-value"><?php echo $client_stats['total_points']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Clients Bulk Actions Card -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Client Bulk Actions</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="admin_points_dashboard.php" onsubmit="return confirm('Are you sure you want to reset ALL client points to 100? This action cannot be undone.');">
                            <div class="form-group">
                                <button type="submit" name="reset_all_client_points" class="btn btn-danger">Reset All Client Points to 100</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Client Points Table -->
                <div class="card full-width">
                    <div class="card-header">
                        <h2 class="card-title">Client Points Management</h2>
                        <div class="card-tools">
                            <input type="text" id="clientSearch" class="form-control" placeholder="Search clients...">
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Current Points</th>
                                        <th>Last Reset</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($clients_result && $clients_result->num_rows > 0): ?>
                                        <?php while ($client = $clients_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $client['id']; ?></td>
                                                <td><?php echo htmlspecialchars($client['username']); ?></td>
                                                <td><?php echo htmlspecialchars($client['full_name']); ?></td>
                                                <td><?php echo $client['points']; ?></td>
                                                <td><?php echo $client['last_reset']; ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" 
                                                            onclick="openEditClientModal(<?php echo $client['id']; ?>, 
                                                                                '<?php echo htmlspecialchars($client['username']); ?>', 
                                                                                <?php echo $client['points']; ?>)">
                                                        Edit Points
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No clients found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- WORKERS TAB -->
        <div id="workers-tab" class="tab-content">
            <div class="dashboard-grid">
                <!-- Workers Summary Cards -->
                <div class="card summary-card">
                    <div class="card-header">
                        <h2 class="card-title">Worker Points Overview</h2>
                    </div>
                    <div class="card-body">
                        <div class="stats-grid">
                            <div class="stat-item">
                                <h3>Total Workers</h3>
                                <p class="stat-value"><?php echo $worker_stats['total_workers']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Average Points</h3>
                                <p class="stat-value"><?php echo round($worker_stats['avg_points'], 1); ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Maximum Points</h3>
                                <p class="stat-value"><?php echo $worker_stats['max_points']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Minimum Points</h3>
                                <p class="stat-value"><?php echo $worker_stats['min_points']; ?></p>
                            </div>
                            <div class="stat-item">
                                <h3>Total Points</h3>
                                <p class="stat-value"><?php echo $worker_stats['total_points']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Workers Bulk Actions Card -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Worker Bulk Actions</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="admin_points_dashboard.php" onsubmit="return confirm('Are you sure you want to reset ALL worker points to 100? This action cannot be undone.');">
                            <div class="form-group">
                                <button type="submit" name="reset_all_worker_points" class="btn btn-danger">Reset All Worker Points to 100</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Worker Points Table -->
                <div class="card full-width">
                    <div class="card-header">
                        <h2 class="card-title">Worker Points Management</h2>
                        <div class="card-tools">
                            <input type="text" id="workerSearch" class="form-control" placeholder="Search workers...">
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Current Points</th>
                                        <th>Last Reset</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($workers_result && $workers_result->num_rows > 0): ?>
                                        <?php while ($worker = $workers_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $worker['id']; ?></td>
                                                <td><?php echo htmlspecialchars($worker['username']); ?></td>
                                                <td><?php echo htmlspecialchars($worker['full_name']); ?></td>
                                                <td><?php echo $worker['points']; ?></td>
                                                <td><?php echo $worker['last_point_reset']; ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" 
                                                            onclick="openEditWorkerModal(<?php echo $worker['id']; ?>, 
                                                                                '<?php echo htmlspecialchars($worker['username']); ?>', 
                                                                                <?php echo $worker['points']; ?>)">
                                                        Edit Points
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                        <td colspan="6" class="text-center">No workers found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Activity Log Section -->
        <div class="card full-width">
            <div class="card-header">
                <h2 class="card-title">Recent Points Activity</h2>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Admin</th>
                                <th>Action</th>
    
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($activity_result && $activity_result->num_rows > 0): ?>
                                <?php while ($activity = $activity_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $activity['action_date']; ?></td>
                                        <td><?php echo htmlspecialchars($activity['admin_username']); ?></td>
                                        <td>
                                            <?php
                                            $action_type = $activity['action_type'];
                                            switch ($action_type) {
                                                case 'POINTS_UPDATE':
                                                    echo 'Client Points Update';
                                                    break;
                                                case 'WORKER_POINTS_UPDATE':
                                                    echo 'Worker Points Update';
                                                    break;
                                                case 'BULK_POINTS_RESET':
                                                    echo 'Bulk Client Reset';
                                                    break;
                                                case 'BULK_WORKER_POINTS_RESET':
                                                    echo 'Bulk Worker Reset';
                                                    break;
                                                default:
                                                    echo htmlspecialchars($action_type);
                                            }
                                            ?>
                                        </td>

                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No recent activity</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Client Edit Points Modal -->
    <div id="editClientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="card-title">Edit Client Points</h2>
                <span class="close" onclick="closeModal('editClientModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="admin_points_dashboard.php">
                    <input type="hidden" id="client_id" name="client_id">
                    
                    <div class="form-group">
                        <label for="client_username">Username:</label>
                        <input type="text" id="client_username" class="form-control-plaintext" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="client_points">Points:</label>
                        <input type="number" id="client_points" name="points" class="form-control" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="client_notes">Admin Notes (optional):</label>
                        <textarea id="client_notes" name="notes" class="form-control" rows="3" placeholder="Reason for points update"></textarea>
                    </div>
                    
                    <button type="submit" name="update_client_points" class="btn btn-primary">Update Points</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Worker Edit Points Modal -->
    <div id="editWorkerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="card-title">Edit Worker Points</h2>
                <span class="close" onclick="closeModal('editWorkerModal')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="admin_points_dashboard.php">
                    <input type="hidden" id="worker_id" name="worker_id">
                    
                    <div class="form-group">
                        <label for="worker_username">Username:</label>
                        <input type="text" id="worker_username" class="form-control-plaintext" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="worker_points">Points:</label>
                        <input type="number" id="worker_points" name="points" class="form-control" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="worker_notes">Admin Notes (optional):</label>
                        <textarea id="worker_notes" name="notes" class="form-control" rows="3" placeholder="Reason for points update"></textarea>
                    </div>
                    
                    <button type="submit" name="update_worker_points" class="btn btn-primary">Update Points</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Tab switching functionality
        function switchTab(tabName) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => {
                content.classList.remove('active');
            });
            
            // Deactivate all tabs
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Activate selected tab and content
            document.getElementById(tabName + '-tab').classList.add('active');
            document.querySelector(`.tab[onclick="switchTab('${tabName}')"]`).classList.add('active');
        }
        
        // Client modal functions
        function openEditClientModal(id, username, points) {
            document.getElementById('client_id').value = id;
            document.getElementById('client_username').value = username;
            document.getElementById('client_points').value = points;
            document.getElementById('editClientModal').style.display = 'block';
        }
        
        // Worker modal functions
        function openEditWorkerModal(id, username, points) {
            document.getElementById('worker_id').value = id;
            document.getElementById('worker_username').value = username;
            document.getElementById('worker_points').value = points;
            document.getElementById('editWorkerModal').style.display = 'block';
        }
        
        // Close modal function
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Search functionality for clients
        document.getElementById('clientSearch').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const clientsTable = document.querySelector('#clients-tab table tbody');
            const rows = clientsTable.querySelectorAll('tr');
            
            rows.forEach(row => {
                const username = row.cells[1].textContent.toLowerCase();
                const fullName = row.cells[2].textContent.toLowerCase();
                
                if (username.includes(searchValue) || fullName.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Search functionality for workers
        document.getElementById('workerSearch').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const workersTable = document.querySelector('#workers-tab table tbody');
            const rows = workersTable.querySelectorAll('tr');
            
            rows.forEach(row => {
                const username = row.cells[1].textContent.toLowerCase();
                const fullName = row.cells[2].textContent.toLowerCase();
                
                if (username.includes(searchValue) || fullName.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>