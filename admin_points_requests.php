<?php
session_start();
include('db.php'); // Include your database connection

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    header("Location: login_admin.php");
    exit();
}

// Process point request approval/rejection
if (isset($_POST['approve_request'])) {
    $request_id = intval($_POST['request_id']);
    $user_id = intval($_POST['user_id']);
    $user_type = $_POST['user_type'];
    $points = intval($_POST['points']);
    $admin_notes = htmlspecialchars($_POST['admin_notes']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update the request status to approved
        $update_request_sql = "UPDATE point_requests SET status = 'approved', admin_notes = ?, processed_date = NOW() WHERE id = ?";
        $update_request_stmt = $conn->prepare($update_request_sql);
        $update_request_stmt->bind_param("si", $admin_notes, $request_id);
        $update_request_stmt->execute();
        
        // Get current user points
        if ($user_type == 'client') {
            $user_points_sql = "SELECT points FROM clients WHERE id = ?";
        } else {
            $user_points_sql = "SELECT points FROM workers WHERE id = ?";
        }
        
        $user_points_stmt = $conn->prepare($user_points_sql);
        $user_points_stmt->bind_param("i", $user_id);
        $user_points_stmt->execute();
        $user_points_result = $user_points_stmt->get_result();
        $user_points_data = $user_points_result->fetch_assoc();
        $current_points = $user_points_data['points'];
        
        // Update user points
        $new_points = $current_points + $points;
        
        if ($user_type == 'client') {
            $update_points_sql = "UPDATE clients SET points = ? WHERE id = ?";
        } else {
            $update_points_sql = "UPDATE workers SET points = ? WHERE id = ?";
        }
        
        $update_points_stmt = $conn->prepare($update_points_sql);
        $update_points_stmt->bind_param("ii", $new_points, $user_id);
        $update_points_stmt->execute();
        
        // Create notification for the user
        $message = "Your points purchase request has been approved. $points points have been added to your account.";
        
        if ($user_type == 'client') {
            $notify_sql = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
        } else {
            $notify_sql = "INSERT INTO notification_worker (worker_id, message, created_at) VALUES (?, ?, NOW())";
        }
        
        $notify_stmt = $conn->prepare($notify_sql);
        $notify_stmt->bind_param("is", $user_id, $message);
        $notify_stmt->execute();
        
        // Commit transaction
        $conn->commit();
        
        $_SESSION['success_message'] = "Request approved successfully. $points points have been added to the user's account.";
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $_SESSION['error_message'] = "Error processing request: " . $e->getMessage();
    }
    
    header("Location: admin_points_requests.php");
    exit();
}

if (isset($_POST['reject_request'])) {
    $request_id = intval($_POST['request_id']);
    $user_id = intval($_POST['user_id']);
    $user_type = $_POST['user_type'];
    $admin_notes = htmlspecialchars($_POST['admin_notes']);
    
    // Update the request status to rejected
    $update_request_sql = "UPDATE point_requests SET status = 'rejected', admin_notes = ?, processed_date = NOW() WHERE id = ?";
    $update_request_stmt = $conn->prepare($update_request_sql);
    $update_request_stmt->bind_param("si", $admin_notes, $request_id);
    
    if ($update_request_stmt->execute()) {
        // Create notification for the user
        $message = "Your points purchase request has been rejected. Please check admin notes for details.";
        
        if ($user_type == 'client') {
            $notify_sql = "INSERT INTO notifications (client_id, message, created_at) VALUES (?, ?, NOW())";
        } else {
            $notify_sql = "INSERT INTO notification_worker (worker_id, message, created_at) VALUES (?, ?, NOW())";
        }
        
        $notify_stmt = $conn->prepare($notify_sql);
        $notify_stmt->bind_param("is", $user_id, $message);
        $notify_stmt->execute();
        
        $_SESSION['success_message'] = "Request rejected successfully.";
    } else {
        $_SESSION['error_message'] = "Error rejecting request.";
    }
    
    header("Location: admin_points_requests.php");
    exit();
}

// Fetch pending requests
$pending_sql = "SELECT pr.id, pr.user_id, pr.user_type, 
                CASE 
                    WHEN pr.user_type = 'client' THEN c.username 
                    WHEN pr.user_type = 'worker' THEN w.username 
                END as username,
                pr.package_name, pr.points_requested, pr.amount_paid, pr.payment_proof, pr.request_date 
                FROM point_requests pr
                LEFT JOIN clients c ON pr.user_id = c.id AND pr.user_type = 'client'
                LEFT JOIN workers w ON pr.user_id = w.id AND pr.user_type = 'worker'
                WHERE pr.status = 'pending'
                ORDER BY pr.request_date ASC";
$pending_result = $conn->query($pending_sql);

// Fetch processed requests (approved or rejected)
$processed_sql = "SELECT pr.id, pr.user_id, pr.user_type, 
                 CASE 
                     WHEN pr.user_type = 'client' THEN c.username 
                     WHEN pr.user_type = 'worker' THEN w.username 
                 END as username,
                 pr.package_name, pr.points_requested, pr.amount_paid, pr.payment_proof, pr.status, 
                 pr.admin_notes, pr.request_date, pr.processed_date 
                 FROM point_requests pr
                 LEFT JOIN clients c ON pr.user_id = c.id AND pr.user_type = 'client'
                 LEFT JOIN workers w ON pr.user_id = w.id AND pr.user_type = 'worker'
                 WHERE pr.status != 'pending'
                 ORDER BY pr.processed_date DESC
                 LIMIT 20";
$processed_result = $conn->query($processed_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Points Requests</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-inner">
                <a href="admin_dashboard.php" class="brand">Admin Panel</a>
                <div class="user-nav">
                    <div class="welcome-message">Welcome, <?php echo $_SESSION['admin_username']; ?></div>
                    <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
                </div>
            </div>
        </div>
    </header>
    
    <nav>
        <div class="container">
            <div class="nav-links">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="admin_points_requests.php" class="active">Point Requests</a>
            </div>
        </div>
    </nav>
    
    <main class="container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php 
                    echo $_SESSION['success_message']; 
                    unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error_message']; 
                    unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Pending Point Purchase Requests</h2>
            </div>
            <div class="card-body">
                <?php if ($pending_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>User</th>
                                    <th>Type</th>
                                    <th>Package</th>
                                    <th>Points</th>
                                    <th>Amount</th>
                                    <th>Date Requested</th>
                                    <th>Payment Proof</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($request = $pending_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $request['id']; ?></td>
                                        <td><?php echo $request['username']; ?></td>
                                        <td><span class="badge badge-<?php echo ($request['user_type'] == 'client') ? 'primary' : 'info'; ?>"><?php echo ucfirst($request['user_type']); ?></span></td>
                                        <td><?php echo $request['package_name']; ?></td>
                                        <td><?php echo $request['points_requested']; ?></td>
                                        <td><?php echo $request['amount_paid']; ?> PHP</td>
                                        <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                                        <td>
                                            <a href="#" class="view-proof" data-img="uploads/payment_proofs/<?php echo $request['payment_proof']; ?>">
                                                View Proof
                                            </a>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-success" 
                                                    onclick="showApprovalForm(<?php echo $request['id']; ?>, <?php echo $request['user_id']; ?>, '<?php echo $request['user_type']; ?>', <?php echo $request['points_requested']; ?>)">
                                                Approve
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" 
                                                    onclick="showRejectionForm(<?php echo $request['id']; ?>, <?php echo $request['user_id']; ?>, '<?php echo $request['user_type']; ?>')">
                                                Reject
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No pending requests.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h2 class="card-title">Processed Requests</h2>
            </div>
            <div class="card-body">
                <?php if ($processed_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>User</th>
                                    <th>Type</th>
                                    <th>Package</th>
                                    <th>Points</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date Requested</th>
                                    <th>Date Processed</th>
                                    <th>Payment Proof</th>
                                    <th>Admin Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($request = $processed_result->fetch_assoc()): 
                                    $status_class = ($request['status'] == 'approved') ? 'success' : 'danger';
                                ?>
                                    <tr>
                                        <td><?php echo $request['id']; ?></td>
                                        <td><?php echo $request['username']; ?></td>
                                        <td><span class="badge badge-<?php echo ($request['user_type'] == 'client') ? 'primary' : 'info'; ?>"><?php echo ucfirst($request['user_type']); ?></span></td>
                                        <td><?php echo $request['package_name']; ?></td>
                                        <td><?php echo $request['points_requested']; ?></td>
                                        <td><?php echo $request['amount_paid']; ?> PHP</td>
                                        <td><span class="badge badge-<?php echo $status_class; ?>"><?php echo ucfirst($request['status']); ?></span></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($request['request_date'])); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($request['processed_date'])); ?></td>
                                        <td>
                                            <a href="#" class="view-proof" data-img="uploads/payment_proofs/<?php echo $request['payment_proof']; ?>">
                                                View Proof
                                            </a>
                                        </td>
                                        <td><?php echo $request['admin_notes']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No processed requests.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <!-- Modal for viewing payment proof -->
    <div id="proofModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Payment Proof</h2>
            <img id="proofImage" src="" alt="Payment Proof" style="width: 100%; max-width: 600px;">
        </div>
    </div>
    
    <!-- Modal for approval form -->
    <div id="approvalModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeApprovalModal()">&times;</span>
            <h2>Approve Point Request</h2>
            <form id="approvalForm" method="POST" action="admin_points_requests.php">
                <input type="hidden" name="request_id" id="approve_request_id">
                <input type="hidden" name="user_id" id="approve_user_id">
                <input type="hidden" name="user_type" id="approve_user_type">
                <input type="hidden" name="points" id="approve_points">
                
                <div class="form-group">
                    <label for="admin_notes">Admin Notes (optional):</label>
                    <textarea name="admin_notes" id="admin_notes" rows="3" class="form-control"></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="approve_request" class="btn btn-success">Confirm Approval</button>
                    <button type="button" onclick="closeApprovalModal()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal for rejection form -->
    <div id="rejectionModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeRejectionModal()">&times;</span>
            <h2>Reject Point Request</h2>
            <form id="rejectionForm" method="POST" action="admin_points_requests.php">
                <input type="hidden" name="request_id" id="reject_request_id">
                <input type="hidden" name="user_id" id="reject_user_id">
                <input type="hidden" name="user_type" id="reject_user_type">
                
                <div class="form-group">
                    <label for="reject_admin_notes">Reason for Rejection (will be visible to user):</label>
                    <textarea name="admin_notes" id="reject_admin_notes" rows="3" class="form-control" required></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" name="reject_request" class="btn btn-danger">Confirm Rejection</button>
                    <button type="button" onclick="closeRejectionModal()" class="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Admin Panel</p>
        </div>
    </footer>
    
    <script>
        // View payment proof
        const proofModal = document.getElementById('proofModal');
        const proofImage = document.getElementById('proofImage');
        const viewProofLinks = document.querySelectorAll('.view-proof');
        const closeButtons = document.querySelectorAll('.close');
        
        viewProofLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const imgPath = this.getAttribute('data-img');
                proofImage.src = imgPath;
                proofModal.style.display = 'block';
            });
        });
        
        closeButtons.forEach(button => {
            button.addEventListener('click', function() {
                proofModal.style.display = 'none';
                approvalModal.style.display = 'none';
                rejectionModal.style.display = 'none';
            });
        });
        
        window.addEventListener('click', function(e) {
            if (e.target == proofModal) {
                proofModal.style.display = 'none';
            }
            if (e.target == approvalModal) {
                approvalModal.style.display = 'none';
            }
            if (e.target == rejectionModal) {
                rejectionModal.style.display = 'none';
            }
        });
        
        // Approval form
        const approvalModal = document.getElementById('approvalModal');
        const approveRequestId = document.getElementById('approve_request_id');
        const approveUserId = document.getElementById('approve_user_id');
        const approveUserType = document.getElementById('approve_user_type');
        const approvePoints = document.getElementById('approve_points');
        
        function showApprovalForm(requestId, userId, userType, points) {
            approveRequestId.value = requestId;
            approveUserId.value = userId;
            approveUserType.value = userType;
            approvePoints.value = points;
            approvalModal.style.display = 'block';
        }
        
        function closeApprovalModal() {
            approvalModal.style.display = 'none';
        }
        
        // Rejection form
        const rejectionModal = document.getElementById('rejectionModal');
        const rejectRequestId = document.getElementById('reject_request_id');
        const rejectUserId = document.getElementById('reject_user_id');
        const rejectUserType = document.getElementById('reject_user_type');
        
        function showRejectionForm(requestId, userId, userType) {
            rejectRequestId.value = requestId;
            rejectUserId.value = userId;
            rejectUserType.value = userType;
            rejectionModal.style.display = 'block';
        }
        
        function closeRejectionModal() {
            rejectionModal.style.display = 'none';
        }
    </script>
    
    <style>
        /* Basic reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f7fb;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Header */
        header {
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 15px 0;
        }
        
        .header-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #4a6cf7;
            text-decoration: none;
        }
        
        .user-nav {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .welcome-message {
            font-weight: 500;
        }
        
        /* Navigation */
        nav {
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .nav-links {
            display: flex;
            gap: 20px;
            padding: 10px 0;
        }
        
        .nav-links a {
            color: #555;
            text-decoration: none;
            font-weight: 500;
            padding: 5px 0;
        }
        
        .nav-links a.active,
        .nav-links a:hover {
            color: #4a6cf7;
            border-bottom: 2px solid #4a6cf7;
        }
        
        /* Main content */
        main {
            padding: 20px 0 40px;
        }
        
        .card {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }
        
        .card-title {
            font-size: 1.2rem;
            margin: 0;
            color: #333;
        }
        
        .card-body {
            padding: 20px;
        }
        
        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, 
        .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .table th {
            background-color: #f9fafb;
            font-weight: 600;
        }
        
        /* Buttons */
        .btn {
            display: inline-block;
            font-weight: 500;
            text-align: center;
            white-space: nowrap;
            vertical-align: middle;
            user-select: none;
            border: 1px solid transparent;
            padding: 0.375rem 0.75rem;
            font-size: 1rem;
            line-height: 1.5;
            border-radius: 0.25rem;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out;
            cursor: pointer;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
            border-radius: 0.2rem;
        }
        
        .btn-outline {
            color: #4a6cf7;
            background-color: transparent;
            border-color: #4a6cf7;
        }
        
        .btn-outline:hover {
            color: #fff;
            background-color: #4a6cf7;
        }
        
        .btn-success {
            color: #fff;
            background-color: #28a745;
            border-color: #28a745;
        }
        
        .btn-success:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
        
        .btn-danger {
            color: #fff;
            background-color: #dc3545;
            border-color: #dc3545;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        
        .btn-secondary {
            color: #fff;
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }
        
        /* Alerts */
        .alert {
            position: relative;
            padding: 0.75rem 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid transparent;
            border-radius: 0.25rem;
        }
        
        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
        
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        
        /* Badge */
        .badge {
            display: inline-block;
            padding: 0.25em 0.4em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }
        
        .badge-success {
            color: #fff;
            background-color: #28a745;
        }
        
        .badge-danger {
            color: #fff;
            background-color: #dc3545;
        }
        
        .badge-primary {
            color: #fff;
            background-color: #4a6cf7;
        }
        
        .badge-info {
            color: #fff;
            background-color: #17a2b8;
        }
        
        /* Form */
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-control {
            display: block;
            width: 100%;
            padding: 0.375rem 0.75rem;
            font-size: 1rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        
        .form-control:focus {
            color: #495057;
            background-color: #fff;
            border-color: #80bdff;
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 600px;
            border-radius: 8px;
            position: relative;
        }
        
        .close {
            color: #aaa;
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
        }
        
        /* Utilities */
        .mt-4 {
            margin-top: 1.5rem;
        }
        
        /* Footer */
        footer {
            background-color: #fff;
            padding: 20px 0;
            text-align: center;
            box-shadow: 0 -2px 4px rgba(0,0,0,0.05);
            margin-top: 40px;
        }
    </style>
</body>
</html>