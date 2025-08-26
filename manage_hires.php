<?php
session_start();
include('db.php');

if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Unauthorized access. Please log in as a worker.'); window.location='login_worker.php';</script>";
    exit();
}

$worker_username = $_SESSION['worker_username'];

$sql = "SELECT id FROM workers WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$worker_result = $stmt->get_result();
$worker = $worker_result->fetch_assoc();

if (!$worker) {
    echo "<script>alert('Worker not found.'); window.location='worker_home.php';</script>";
    exit();
}

$worker_id = $worker['id'];

if (isset($_POST['submit_cancel'])) {
    $hire_id = intval($_POST['cancel_id']);
    $cancel_reason = trim($_POST['cancel_reason']);

    $update_sql = "UPDATE hires SET status = ? WHERE id = ? AND worker_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $status = "Cancelled";
    $update_stmt->bind_param("sii", $status, $hire_id, $worker_id);

    if ($update_stmt->execute()) {
        if (!empty($cancel_reason)) {
            $log_sql = "INSERT INTO hire_cancellation_logs (hire_id, worker_id, reason, created_at) VALUES (?, ?, ?, NOW())";
            $log_stmt = $conn->prepare($log_sql);
            $log_stmt->bind_param("iis", $hire_id, $worker_id, $cancel_reason);
            $log_stmt->execute();
        }

        echo "<script>alert('Cancelled successfully.'); window.location='manage_hires.php';</script>";
    } else {
        echo "<script>alert('Failed to cancel.'); window.location='manage_hires.php';</script>";
    }
}

if (isset($_GET['id']) && isset($_GET['status']) && $_GET['status'] !== 'Cancelled') {
    $hire_id = intval($_GET['id']);
    $status = $_GET['status'];

    $update_sql = "UPDATE hires SET status = ? WHERE id = ? AND worker_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sii", $status, $hire_id, $worker_id);

    if ($update_stmt->execute()) {
        echo "<script>alert('Status updated successfully!'); window.location='manage_hires.php';</script>";
    } else {
        echo "<script>alert('Failed to update status. Please try again.'); window.location='manage_hires.php';</script>";
    }
}

$fetch_sql = "SELECT h.id, h.client_username, h.schedule_date, h.schedule_time, h.status
              FROM hires h
              WHERE h.worker_id = ?
              ORDER BY 
                  CASE 
                      WHEN h.status = 'Pending' THEN 1
                      WHEN h.status = 'Accepted' THEN 2
                      WHEN h.status = 'On Duty' THEN 3
                      WHEN h.status = 'Completed' THEN 4
                      WHEN h.status = 'Cancelled' THEN 5
                      ELSE 6
                  END";
$fetch_stmt = $conn->prepare($fetch_sql);
$fetch_stmt->bind_param("i", $worker_id);
$fetch_stmt->execute();
$result = $fetch_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Hires</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
            --cancel-color: #e74c3c;
            --pending-color: #3498db;
            --accepted-color: #e74c3c;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            width: 100%;
        }

        /* Navigation Link Styling */
        .nav-link {
            display: inline-block;
            color: #3498db;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            font-weight: bold;
            transition: all 0.3s ease;
            margin-bottom: 20px;
            border: 2px solid transparent;
        }

        .nav-link:hover {
            background-color: #3498db;
            color: white;
            box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
            border-color: #2980b9;
        }

        .nav-link:active {
            transform: translateY(1px);
        }

        h2 {
            font-size: 32px;
            color: var(--secondary-color);
            margin-bottom: 30px;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 10px;
            position: relative;
        }

        h2:after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 80px;
            height: 2px;
            background-color: var(--accent-color);
        }

        .requests-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .request {
            background-color: #fff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border-left: 5px solid;
        }

        .request:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .request.pending {
            border-left-color: var(--pending-color);
        }

        .request.accepted {
            border-left-color: var(--accepted-color);
        }

        .request.onduty {
            border-left-color: var(--accent-color);
        }

        .request.completed {
            border-left-color: var(--success-color);
        }

        .request.cancelled {
            border-left-color: var(--cancel-color);
        }

        .request p {
            margin-bottom: 12px;
            font-size: 15px;
            word-break: break-word;
        }

        .request strong {
            color: var(--dark-color);
            font-weight: 600;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.pending {
            background-color: var(--pending-color);
        }

        .status-badge.accepted {
            background-color: var(--accepted-color);
        }

        .status-badge.onduty {
            background-color: var(--accent-color);
        }

        .status-badge.completed {
            background-color: var(--success-color);
        }

        .status-badge.cancelled {
            background-color: var(--cancel-color);
        }

        .btn-container {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            color: #fff;
            white-space: nowrap;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            min-height: 40px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .btn.accept {
            background: linear-gradient(135deg, var(--accepted-color), #c0392b);
        }

        .btn.accept:hover {
            background: linear-gradient(135deg, #c0392b, var(--accepted-color));
        }

        .btn.duty {
            background: linear-gradient(135deg, var(--accent-color), #c0392b);
        }

        .btn.duty:hover {
            background: linear-gradient(135deg, #c0392b, var(--accent-color));
        }

        .btn.complete {
            background: linear-gradient(135deg, #17a2b8, #138496);
        }

        .btn.complete:hover {
            background: linear-gradient(135deg, #138496, #17a2b8);
        }

        .btn.cancel {
            background: linear-gradient(135deg, var(--cancel-color), #c0392b);
        }

        .btn.cancel:hover {
            background: linear-gradient(135deg, #c0392b, var(--cancel-color));
        }

        .status-text {
            margin-top: 15px;
            font-weight: 600;
            font-style: italic;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-text.cancelled {
            color: var(--cancel-color);
        }

        .status-text.completed {
            color: var(--success-color);
        }

        .no-requests {
            text-align: center;
            padding: 60px 20px;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            font-size: 18px;
            color: #777;
            grid-column: 1 / -1;
        }

        .no-requests i {
            font-size: 48px;
            margin-bottom: 15px;
            display: block;
            color: #bdc3c7;
        }

        /* Agreement text styling */
        .agreement-text {
            font-size: 13px;
            color: #666;
            font-style: italic;
            margin-bottom: 15px;
            padding: 12px;
            background-color: #f8f9fa;
            border-left: 4px solid var(--warning-color);
            border-radius: 4px;
            line-height: 1.4;
        }

        /* Cancel Modal Styles */
        #cancelModal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(3px);
        }

        .modal-content {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-content h3 {
            margin-bottom: 20px;
            color: var(--dark-color);
            font-size: 20px;
        }

        .modal-content textarea {
            width: 100%;
            height: 120px;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            resize: vertical;
            font-family: inherit;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .modal-content textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .modal-buttons {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .modal-button {
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            border: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            min-width: 80px;
        }

        .modal-close {
            background-color: #95a5a6;
            color: white;
        }

        .modal-close:hover {
            background-color: #7f8c8d;
        }

        .modal-submit {
            background-color: var(--primary-color);
            color: white;
        }

        .modal-submit:hover {
            background-color: #2980b9;
        }

        /* Enhanced Responsive Styles */
        @media (max-width: 1200px) {
            .requests-container {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 18px;
            }
        }

        @media (max-width: 992px) {
            .container {
                padding: 18px;
            }
            
            .requests-container {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 16px;
            }
            
            h2 {
                font-size: 28px;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            h2 {
                font-size: 24px;
                margin-bottom: 25px;
            }
            
            .requests-container {
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
                gap: 15px;
            }
            
            .request {
                padding: 20px;
            }
            
            .btn-container {
                gap: 8px;
            }
            
            .btn {
                padding: 8px 14px;
                font-size: 13px;
                min-height: 36px;
            }
        }

        @media (max-width: 576px) {
            .container {
                padding: 12px;
            }
            
            .requests-container {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            h2 {
                font-size: 22px;
                margin-bottom: 20px;
            }
            
            .request {
                padding: 18px;
            }
            
            .btn-container {
                flex-direction: column;
                gap: 8px;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
                padding: 12px;
                font-size: 14px;
                min-height: 44px;
            }
            
            .status-badge {
                padding: 6px 12px;
                font-size: 12px;
            }
            
            .agreement-text {
                font-size: 12px;
                padding: 10px;
            }
            
            .modal-content {
                padding: 25px;
                margin: 15px;
            }
            
            .modal-buttons {
                flex-direction: column;
                gap: 8px;
            }
            
            .modal-button {
                width: 100%;
                padding: 12px;
            }
        }

        @media (max-width: 400px) {
            .container {
                padding: 10px;
            }
            
            .request {
                padding: 15px;
            }
            
            h2 {
                font-size: 20px;
            }
            
            .request p {
                font-size: 14px;
            }
            
            .status-badge {
                font-size: 11px;
                padding: 5px 10px;
            }
            
            .agreement-text {
                font-size: 11px;
                padding: 8px;
            }
        }

        @media (max-width: 320px) {
            .modal-content {
                padding: 20px;
                margin: 10px;
            }
            
            .modal-content h3 {
                font-size: 18px;
            }
            
            .modal-content textarea {
                height: 100px;
                padding: 10px;
            }
        }

        /* High DPI and Retina Display Support */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 2dppx) {
            .request {
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            }
            
            .request:hover {
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.12);
            }
        }

        /* Landscape orientation adjustments for mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .requests-container {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
        }

        /* Print styles */
        @media print {
            .btn-container, .modal-content, #cancelModal {
                display: none !important;
            }
            
            .request {
                break-inside: avoid;
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Manage Hires</h2>
        <a href="worker_home.php" class="nav-link">
            <i class="fas fa-home"></i> Home
        </a>

        <?php if ($result->num_rows > 0): ?>
            <div class="requests-container">
                <?php while ($hire = $result->fetch_assoc()): 
                    $statusClass = strtolower(str_replace(' ', '', $hire['status']));
                ?>
                    <div class="request <?php echo $statusClass; ?>">
                        <div class="status-badge <?php echo $statusClass; ?>">
                            <?php 
                                switch($hire['status']) {
                                    case 'Pending': echo '<i class="fas fa-clock"></i> '; break;
                                    case 'Accepted': echo '<i class="fas fa-thumbs-up"></i> '; break;
                                    case 'On Duty': echo '<i class="fas fa-briefcase"></i> '; break;
                                    case 'Completed': echo '<i class="fas fa-check-circle"></i> '; break;
                                    case 'Cancelled': echo '<i class="fas fa-times-circle"></i> '; break;
                                }
                                echo htmlspecialchars($hire['status']); 
                            ?>
                        </div>

                        <p><strong>Client Username:</strong> <?php echo htmlspecialchars($hire['client_username']); ?></p>
                        <p><strong>Schedule Date:</strong> <?php echo htmlspecialchars($hire['schedule_date']); ?></p>
                        <p><strong>Schedule Time:</strong> <?php echo htmlspecialchars($hire['schedule_time']); ?></p>

                        <div class="btn-container">
                            <?php if ($hire['status'] === 'Accepted'): ?>
                                <a href="javascript:void(0);" onclick="openCancelModal(<?php echo $hire['id']; ?>)" class="btn cancel">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                                <a href='manage_hires.php?id=<?php echo $hire['id']; ?>&status=On Duty' class="btn duty">
                                    <i class="fas fa-briefcase"></i> On Duty
                                </a>
                            <?php elseif ($hire['status'] === 'Pending'): ?>
                                <div class="agreement-text">
                                    <i class="fas fa-info-circle"></i>
                                    By accepting this request, I agree to deliver the service professionally and on time as scheduled. I understand that failure to fulfill the commitment may lead to accountability actions, including a report to PESO Los Baños.
                                </div>
                                <a href='manage_hires.php?id=<?php echo $hire['id']; ?>&status=Accepted' class="btn accept">
                                    <i class="fas fa-check"></i> Accept
                                </a>
                                <a href="javascript:void(0);" onclick="openCancelModal(<?php echo $hire['id']; ?>)" class="btn cancel">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            <?php elseif ($hire['status'] === 'On Duty'): ?>
                                <a href='manage_hires.php?id=<?php echo $hire['id']; ?>&status=Completed' class="btn complete">
                                    <i class="fas fa-check-circle"></i> Complete
                                </a>
                            <?php elseif ($hire['status'] === 'Cancelled'): ?>
                                <p class="status-text cancelled">
                                    <i class="fas fa-times-circle"></i> Request Cancelled
                                </p>
                            <?php elseif ($hire['status'] === 'Completed'): ?>
                                <p class="status-text completed">
                                    <i class="fas fa-check-circle"></i> Job Completed
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="requests-container">
                <p class="no-requests">
                    <i class="fas fa-inbox"></i>
                    No service requests found.
                </p>
            </div>
        <?php endif; ?>
    </div>

    <div id="cancelModal">
        <div class="modal-content">
            <h3>
                <i class="fas fa-exclamation-triangle"></i>
                Reason for Cancellation
            </h3>
            <form method="POST" action="manage_hires.php">
                <input type="hidden" name="cancel_id" id="cancel_id">
                <textarea name="cancel_reason" placeholder="Please provide a reason for cancellation (optional)..."></textarea>
                <div class="modal-buttons">
                    <button type="button" onclick="closeModal()" class="modal-button modal-close">
                        <i class="fas fa-times"></i> Close
                    </button>
                    <button type="submit" name="submit_cancel" class="modal-button modal-submit">
                        <i class="fas fa-check"></i> Submit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCancelModal(hireId) {
            document.getElementById('cancel_id').value = hireId;
            document.getElementById('cancelModal').style.display = 'flex';
            document.body.style.overflow = 'hidden'; // Prevent background scrolling
        }

        function closeModal() {
            document.getElementById('cancelModal').style.display = 'none';
            document.body.style.overflow = 'auto'; // Restore scrolling
        }

        window.onclick = function(event) {
            const modal = document.getElementById('cancelModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // Close modal on Escape key press
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });

        // Add loading state to buttons
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('a[href*="manage_hires.php"]');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    if (this.classList.contains('btn') && !this.onclick) {
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                        this.style.pointerEvents = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>