<?php
session_start();
include('db.php');

if (!isset($_SESSION['worker_username'])) {
    header("Location: login_worker.php");
    exit();
}

$worker_username = htmlspecialchars($_SESSION['worker_username']);

// Fetch Worker Info
$sql = "SELECT id, points, last_point_reset FROM workers WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $worker_username);
$stmt->execute();
$worker_result = $stmt->get_result();
$worker = $worker_result->fetch_assoc();
$worker_id = $worker['id'];
$points = $worker['points'];
$last_reset = $worker['last_point_reset'];

// Refresh points if 1 month has passed
$current_time = new DateTime();
$last_reset_time = new DateTime($last_reset);
$interval = $current_time->diff($last_reset_time);

if ($interval->m >= 1 || $interval->y > 0) {
    $points = min(500, 100); // Reset to 100, cap is 500
    $update_points = $conn->prepare("UPDATE workers SET points = ?, last_point_reset = NOW() WHERE id = ?");
    $update_points->bind_param("ii", $points, $worker_id);
    $update_points->execute();
}

// Mark Job as Completed
if (isset($_POST['done_working'])) {
    $hire_id = intval($_POST['hire_id']);

    // Update hire status to 'Completed'
    $update_hires_sql = "UPDATE hires SET status = 'Completed' WHERE worker_id = ? AND id = ?";
    $update_hires_stmt = $conn->prepare($update_hires_sql);
    $update_hires_stmt->bind_param("ii", $worker_id, $hire_id);
    $update_hires_stmt->execute();

    echo "<script>alert('Job marked as completed successfully!'); window.location='worker_home.php';</script>";
    exit();
}

// Fetch Scheduled Hires
$schedule_sql = "SELECT h.id AS hire_id, j.job_title, j.job_description, 
                        h.schedule_date, h.schedule_time, 
                        h.client_username, c.full_name AS client_name, 
                        c.begy, c.residential_address
                 FROM hires h
                 LEFT JOIN job_offers j ON h.job_id = j.id
                 LEFT JOIN clients c ON h.client_id = c.id
                 WHERE h.worker_id = ? AND (h.status = 'Accepted' OR h.status = 'On Duty')";
$schedule_stmt = $conn->prepare($schedule_sql);
$schedule_stmt->bind_param("i", $worker_id);
$schedule_stmt->execute();
$schedule_result = $schedule_stmt->get_result();

// Fetch Available Job Offers
$job_sql = "SELECT j.id, j.job_title, j.job_description, j.schedule_date, j.schedule_time, 
                    j.client_id, c.full_name AS client_name, c.begy
             FROM job_offers j
             JOIN clients c ON j.client_id = c.id
             WHERE j.status = 'Pending'";
$job_result = $conn->query($job_sql);

// Notifications
$notif_sql = "SELECT client_username, schedule_date, schedule_time, created_at
              FROM hires 
              WHERE worker_id = ? 
              ORDER BY created_at DESC";
$notif_stmt = $conn->prepare($notif_sql);
$notif_stmt->bind_param("i", $worker_id);
$notif_stmt->execute();
$notif_result = $notif_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Worker Portal</h2>
            </div>
            <div class="sidebar-nav">
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="worker_home.php" class="nav-link active">
                            <i class="fas fa-home"></i>
                            <span>Home</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="view_recommendations.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>Job & Training Recommendations</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="view_clients.php" class="nav-link">
                            <i class="fas fa-users"></i>
                            <span>View Clients</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_profile.php" class="nav-link">
                            <i class="fas fa-user"></i>
                            <span>Your Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="edit_worker_profile.php" class="nav-link">
                            <i class="fas fa-user-edit"></i>
                            <span>Edit Profile</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_wordcloud.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>Training Assesment Form</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="upload_verification.php" class="nav-link">
                            <i class="fas fa-id-card"></i>
                            <span>Upload Verification</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manage_hires.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>Manage Hires</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="worker_history.php" class="nav-link">
                            <i class="fas fa-history"></i>
                            <span>History</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="chat_client.php" class="nav-link">
                            <i class="fas fa-comment-alt"></i>
                            <span>Messages</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="buy_points.php" class="nav-link">
                            <i class="fas fa-coins"></i>
                            <span>Buy Points</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1>Hello, <?php echo $worker_username; ?>!</h1>
                <!-- Points Display -->
<div class="alert alert-info" style="margin: 20px;">
    <strong>Your Points:</strong> <?php echo $points; ?>
</div>
                <div class="breadcrumb">Dashboard > Home</div>
            </div>

            
            
            
 <!-- Scheduled Hires Section -->
<div class="card">
    <div class="card-header">
        <h2>My Scheduled Jobs</h2>
    </div>
    <div class="card-body">
        <?php if ($schedule_result->num_rows > 0): ?>
            <!-- Table view for larger screens -->
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Client</th>
                            <th>Location</th>
                            <th>Residential Address</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($schedule = $schedule_result->fetch_assoc()): ?>
                            <?php 
                                $today = date('Y-m-d');
                                $show_map = ($today === $schedule['schedule_date']);
                                $date_formatted = date('M d, Y', strtotime($schedule['schedule_date']));
                                $time_formatted = date('h:i A', strtotime($schedule['schedule_time']));
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($schedule['job_title']); ?></strong></td>
                                <td><?php echo htmlspecialchars(substr($schedule['job_description'], 0, 50)) . (strlen($schedule['job_description']) > 50 ? '...' : ''); ?></td>
                                <td><?php echo $date_formatted; ?></td>
                                <td><?php echo $time_formatted; ?></td>
                                <td><?php echo htmlspecialchars($schedule['client_name']); ?></td>
                                <td><?php echo htmlspecialchars($schedule['begy']); ?></td>
                                <td><?php echo htmlspecialchars($schedule['residential_address']); ?></td>
                                <td>
                                    <form method="POST">
                                        <input type="hidden" name="hire_id" value="<?php echo $schedule['hire_id']; ?>">
                                        <button type="submit" name="done_working" class="btn btn-success btn-sm">
                                            <i class="fas fa-check"></i> Complete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Mobile view schedule cards -->
            <div class="schedule-grid">
                <?php 
                // Reset the result set pointer
                $schedule_result->data_seek(0);
                while ($schedule = $schedule_result->fetch_assoc()): 
                    $today = date('Y-m-d');
                    $show_map = ($today === $schedule['schedule_date']);
                    $date_formatted = date('M d, Y', strtotime($schedule['schedule_date']));
                    $time_formatted = date('h:i A', strtotime($schedule['schedule_time']));
                ?>
                    <div class="schedule-card">
                        <div class="schedule-card-header">
                            <div class="schedule-card-title"><?php echo htmlspecialchars($schedule['job_title']); ?></div>
                            <div class="badge badge-success">Scheduled</div>
                        </div>
                        <div class="schedule-card-body">
                            <div>
                                <span class="schedule-card-label">Description</span>
                                <span class="schedule-card-value"><?php echo htmlspecialchars(substr($schedule['job_description'], 0, 100)) . (strlen($schedule['job_description']) > 100 ? '...' : ''); ?></span>
                            </div>
                            <div>
                                <span class="schedule-card-label">Client</span>
                                <span class="schedule-card-value"><?php echo htmlspecialchars($schedule['client_name']); ?></span>
                            </div>
                            <div>
                                <span class="schedule-card-label">Schedule</span>
                                <span class="schedule-card-value"><?php echo $date_formatted . ' at ' . $time_formatted; ?></span>
                            </div>
                            <div>
                                <span class="schedule-card-label">Location</span>
                                <span class="schedule-card-value"><?php echo htmlspecialchars($schedule['begy']); ?></span>
                            </div>
                            <div>
                                <span class="schedule-card-label">Address</span>
                                <span class="schedule-card-value"><?php echo htmlspecialchars($schedule['residential_address']); ?></span>
                            </div>
                        </div>
                        <div class="schedule-card-footer">
                            <form method="POST">
                                <input type="hidden" name="hire_id" value="<?php echo $schedule['hire_id']; ?>">
                                <button type="submit" name="done_working" class="btn btn-success btn-sm">
                                    <i class="fas fa-check"></i> Mark as Complete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" style="text-align: center; padding: 2rem 0;">
                <i class="fas fa-calendar-alt" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                <h3>No Scheduled Jobs</h3>
                <p>You don't have any scheduled jobs at the moment. Check available job offers below.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Notifications</h2>
    </div>
    <div class="card-body">
        <?php if ($notif_result->num_rows > 0): ?>
            <div class="notification-list">
                <?php while ($notif = $notif_result->fetch_assoc()): ?>
                    <div class="notification-item">
                        <div class="notification-message">
                            <?php 
                                if (isset($notif['message'])) {
                                    echo htmlspecialchars($notif['message']);
                                } else {
                                    echo "Someone wants to hire you, Check manage hires to accept or cancel.";
                                }
                            ?>
                        </div>
                        <div class="notification-time">
                            <?php 
                                echo isset($notif['created_at']) 
                                    ? date("F j, Y, g:i A", strtotime($notif['created_at'])) 
                                    : "";
                            ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No notifications yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Appointment Notification</h2>
    </div>
    <div class="card-body">
        <?php
        // Fetch worker notifications
        $notif_sql = "SELECT message, created_at FROM notification_worker WHERE worker_id = ?";
        $notif_stmt = $conn->prepare($notif_sql);
        $notif_stmt->bind_param("i", $worker_id);
        $notif_stmt->execute();
        $notif_result = $notif_stmt->get_result();
        ?>

        <?php if ($notif_result->num_rows > 0): ?>
            <div class="notification-list">
                <?php while ($notif = $notif_result->fetch_assoc()): ?>
                    <div class="notification-item">
                        <div class="notification-message">
                            <?php 
                                echo isset($notif['message']) ? htmlspecialchars($notif['message']) : "You have a new notification.";
                            ?>
                        </div>
                        <div class="notification-time">
                            <?php 
                                echo isset($notif['created_at']) && !empty($notif['created_at']) 
                                    ? date("F j, Y, g:i A", strtotime($notif['created_at'])) 
                                    : "Unknown Date";
                            ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>No notifications yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>





            
            <!-- Available Jobs Section -->
            <div class="card">
                <div class="card-header">
                    <h2>Available Job Offers</h2>
                </div>
                <div class="card-body">
                    <?php if ($job_result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Description</th>
                                        <th>Schedule</th>
                                        <th>Client</th>
                                        <th>Location</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($job = $job_result->fetch_assoc()): ?>
                                        <?php 
                                            $date_formatted = date('M d, Y', strtotime($job['schedule_date']));
                                            $time_formatted = date('h:i A', strtotime($job['schedule_time']));
                                        ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($job['job_title']); ?></strong></td>
                                            <td><?php echo htmlspecialchars(substr($job['job_description'], 0, 50)) . (strlen($job['job_description']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo $date_formatted . ' at ' . $time_formatted; ?></td>
                                            <td><?php echo htmlspecialchars($job['client_name']); ?></td>
                                            <td><?php echo htmlspecialchars($job['begy']); ?></td>
                                            <td>
                                                <form method="POST" action="accept_job.php">
                                                    <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-handshake"></i> Accept
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        

                        
                        
                       <!-- Mobile view job cards -->
<?php if ($job_result && $job_result->num_rows > 0): ?>
    <div class="job-grid">
        <?php 
        // Reset the result set pointer
        $job_result->data_seek(0);
        while ($job = $job_result->fetch_assoc()): 
            $date_formatted = date('M d, Y', strtotime($job['schedule_date']));
            $time_formatted = date('h:i A', strtotime($job['schedule_time']));
        ?>
            <div class="job-card">
                <div class="job-card-header">
                    <div class="job-card-title"><?php echo htmlspecialchars($job['job_title']); ?></div>
                    <div class="badge badge-warning">Available</div>
                </div>
                <div class="job-card-body">
                    <div>
                        <span class="job-card-label">Description</span>
                        <span class="job-card-value"><?php echo htmlspecialchars(substr($job['job_description'], 0, 100)) . (strlen($job['job_description']) > 100 ? '...' : ''); ?></span>
                    </div>
                    <div>
                        <span class="job-card-label">Client</span>
                        <span class="job-card-value"><?php echo htmlspecialchars($job['client_name']); ?></span>
                    </div>
                    <div>
                        <span class="job-card-label">Schedule</span>
                        <span class="job-card-value"><?php echo $date_formatted . ' at ' . $time_formatted; ?></span>
                    </div>
                    <div>
                        <span class="job-card-label">Location</span>
                        <span class="job-card-value"><?php echo htmlspecialchars($job['begy']); ?></span>
                    </div>
                </div>
                <div class="job-card-footer">
                    <form method="POST" action="accept_job.php">
                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-handshake"></i> Accept Job
                        </button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state" style="text-align: center; padding: 2rem 0;">
        <i class="fas fa-briefcase" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
        <h3>No Job Offers</h3>
        <p>There are no available job offers at the moment. Please check back later.</p>
    </div>
<?php endif; ?>
<?php endif; ?>

    
    <script>
        // Add active class to current nav link
        const currentLocation = location.href;
        const menuItems = document.querySelectorAll('.nav-link');
        menuItems.forEach(item => {
            if(item.href === currentLocation) {
                item.classList.add('active');
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
<style>
       /* Enhanced responsive styles for worker_home.php */

/* Base styling */
:root {
    --primary: #2563eb;
    --primary-dark: #1d4ed8;
    --secondary: #475569;
    --light: #f8fafc;
    --dark: #1e293b;
    --success: #22c55e;
    --danger: #ef4444;
    --warning: #f59e0b;
    --info: #3b82f6;
    --border: #e2e8f0;
    --shadow: rgba(0, 0, 0, 0.05);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    background-color: #f1f5f9;
    color: var(--dark);
    line-height: 1.6;
}

.container {
    display: flex;
    min-height: 100vh;
}

/* Improved Sidebar styles with sliding functionality */
.sidebar {
    width: 250px;
    background-color: var(--dark);
    color: var(--light);
    padding: 1.5rem 0;
    position: fixed;
    height: 100vh;
    overflow-y: auto;
    transition: all 0.3s ease;
    box-shadow: 2px 0 5px var(--shadow);
    z-index: 1000;
}

.sidebar.collapsed {
    width: 70px;
}

.sidebar.collapsed .sidebar-header h2, 
.sidebar.collapsed .sidebar-header p, 
.sidebar.collapsed .nav-link span {
    display: none;
}

.sidebar.collapsed .sidebar-header {
    padding: 1rem 0;
    text-align: center;
}

.sidebar.collapsed .nav-link {
    padding: 0.75rem 0;
    justify-content: center;
}

.sidebar.collapsed .nav-link i {
    margin-right: 0;
    font-size: 1.25rem;
}

/* Toggle button for sidebar */
.sidebar-toggle {
    position: fixed;
    left: 250px;
    top: 20px;
    background-color: var(--primary);
    color: white;
    border: none;
    border-radius: 0 4px 4px 0;
    width: 24px;
    height: 36px;
    display: flex;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 1001;
    box-shadow: 2px 0 5px var(--shadow);
}

.sidebar-toggle.collapsed {
    left: 70px;
}

.sidebar-toggle i {
    transition: transform 0.3s ease;
}

.sidebar-toggle.collapsed i {
    transform: rotate(180deg);
}

.sidebar-header {
    padding: 0 1.5rem 1.5rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    margin-bottom: 1.5rem;
}

.sidebar-header h2 {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--light);
}

.sidebar-header p {
    font-size: 0.9rem;
    opacity: 0.8;
    margin-top: 0.5rem;
}

.nav-menu {
    list-style: none;
}

.nav-item {
    margin-bottom: 0.5rem;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 0.75rem 1.5rem;
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    transition: all 0.3s ease;
}

.nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1);
    color: var(--light);
}

.nav-link.active {
    background-color: var(--primary);
    color: var(--light);
    border-radius: 0 4px 4px 0;
}

.nav-link i {
    margin-right: 0.75rem;
    font-size: 1.2rem;
    width: 20px;
    text-align: center;
}

/* Main content with adjustments for sidebar collapse */
.main-content {
    flex: 1;
    margin-left: 250px;
    padding: 2rem;
    transition: all 0.3s ease;
}

.main-content.expanded {
    margin-left: 70px;
}

.page-header {
    margin-bottom: 2rem;
}

.page-header h1 {
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 0.5rem;
}

.page-header .breadcrumb {
    font-size: 0.875rem;
    color: var(--secondary);
}

/* Card styles */
.card {
    background-color: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px var(--shadow);
    margin-bottom: 2rem;
    overflow: hidden;
}

.card-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h2 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--dark);
}

.card-body {
    padding: 1.5rem;
}

/* Improved responsive table styles */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px; /* Ensure table has a minimum width */
}

table th, table td {
    padding: 0.75rem 1rem;
    text-align: left;
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}

table th {
    font-weight: 600;
    background-color: rgba(241, 245, 249, 0.5);
    color: var(--secondary);
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.025em;
    position: sticky;
    top: 0;
    z-index: 10;
}

table tr:last-child td {
    border-bottom: none;
}

table tr:hover td {
    background-color: rgba(241, 245, 249, 0.5);
}

/* Button styles */
.btn {
    display: inline-block;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    font-weight: 500;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    font-size: 0.875rem;
}

.btn-primary {
    background-color: var(--primary);
    color: white;
}

.btn-primary:hover {
    background-color: var(--primary-dark);
}

.btn-success {
    background-color: var(--success);
    color: white;
}

.btn-success:hover {
    background-color: #15803d;
}

.btn-info {
    background-color: var(--info);
    color: white;
}

.btn-info:hover {
    background-color: #2563eb;
}

.btn-sm {
    padding: 0.375rem 0.75rem;
    font-size: 0.75rem;
}

/* Status badge */
.badge {
    display: inline-block;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 500;
}

.badge-success {
    background-color: rgba(34, 197, 94, 0.1);
    color: var(--success);
}

.badge-warning {
    background-color: rgba(245, 158, 11, 0.1);
    color: var(--warning);
}

/* Enhanced card grid for mobile view */
.schedule-grid,
.job-grid {
    display: none;
}

/* Notification styles */
.notification-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.notification-item {
    padding: 1rem;
    border-radius: 6px;
    background-color: rgba(241, 245, 249, 0.5);
    border-left: 4px solid var(--primary);
}

.notification-message {
    font-weight: 500;
    margin-bottom: 0.5rem;
}

.notification-time {
    font-size: 0.75rem;
    color: var(--secondary);
}

.empty-state {
    text-align: center;
    padding: 2rem 0;
}

.empty-state i {
    font-size: 3rem;
    color: #cbd5e1;
    margin-bottom: 1rem;
}

.empty-state h3 {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: var(--secondary);
    max-width: 500px;
    margin: 0 auto;
}

/* Enhanced responsive styles */
@media (max-width: 992px) {
    .sidebar {
        width: 70px;
    }
    
    .sidebar-toggle {
        left: 70px;
    }
    
    .main-content {
        margin-left: 70px;
    }
    
    .sidebar.expanded {
        width: 250px;
    }
    
    .sidebar.expanded .sidebar-header h2, 
    .sidebar.expanded .sidebar-header p, 
    .sidebar.expanded .nav-link span {
        display: block;
    }
    
    .sidebar.expanded .sidebar-header {
        padding: 0 1.5rem 1.5rem;
        text-align: left;
    }
    
    .sidebar.expanded .nav-link {
        padding: 0.75rem 1.5rem;
        justify-content: flex-start;
    }
    
    .sidebar.expanded .nav-link i {
        margin-right: 0.75rem;
        font-size: 1.2rem;
    }
    
    .sidebar-toggle.expanded {
        left: 250px;
    }
}

@media (max-width: 768px) {
    .table-responsive {
        display: none;
    }
    
    .schedule-grid,
    .job-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .schedule-card,
    .job-card {
        background-color: white;
        border-radius: 8px;
        box-shadow: 0 2px 10px var(--shadow);
        padding: 1rem;
    }
    
    .schedule-card-header,
    .job-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid var(--border);
    }
    
    .schedule-card-title,
    .job-card-title {
        font-weight: 600;
        font-size: 1.1rem;
    }
    
    .schedule-card-body div,
    .job-card-body div {
        margin-bottom: 0.5rem;
    }
    
    .schedule-card-label,
    .job-card-label {
        font-size: 0.8rem;
        color: var(--secondary);
        display: block;
    }
    
    .schedule-card-value,
    .job-card-value {
        font-weight: 500;
    }
    
    .schedule-card-footer,
    .job-card-footer {
        margin-top: 1rem;
        padding-top: 0.75rem;
        border-top: 1px solid var(--border);
        display: flex;
        justify-content: flex-end;
    }
}

@media (max-width: 576px) {
    .sidebar {
        transform: translateX(-100%);
        width: 250px;
    }
    
    .sidebar.collapsed {
        transform: translateX(-100%);
    }
    
    .sidebar.expanded {
        transform: translateX(0);
        width: 250px;
    }
    
    .sidebar-toggle {
        left: 0;
    }
    
    .sidebar-toggle.expanded {
        left: 250px;
    }
    
    .main-content {
        margin-left: 0;
        padding: 1rem;
    }
    
    .main-content.expanded {
        margin-left: 0;
    }
    
    .card-body {
        padding: 1rem;
    }
    
    .page-header h1 {
        font-size: 1.5rem;
    }
}
    </style>
    <script>
        // Add this script to the bottom of your page, right before the closing </body> tag

document.addEventListener('DOMContentLoaded', function() {
    // Create toggle button for sidebar
    const sidebarToggle = document.createElement('button');
    sidebarToggle.className = 'sidebar-toggle';
    sidebarToggle.innerHTML = '<i class="fas fa-chevron-left"></i>';
    document.body.appendChild(sidebarToggle);
    
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    // Check for saved state in localStorage
    const sidebarState = localStorage.getItem('sidebarCollapsed');
    
    // Set initial state based on screen size and saved preference
    if (window.innerWidth <= 992 || sidebarState === 'true') {
        sidebar.classList.add('collapsed');
        mainContent.classList.add('expanded');
        sidebarToggle.classList.add('collapsed');
    }
    
    // Toggle sidebar when button is clicked
    sidebarToggle.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        sidebar.classList.toggle('expanded');
        mainContent.classList.toggle('expanded');
        sidebarToggle.classList.toggle('collapsed');
        sidebarToggle.classList.toggle('expanded');
        
        // Save state to localStorage
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
    });
    
    // If on mobile, add an overlay to close sidebar when clicking outside
    if (window.innerWidth <= 576) {
        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        overlay.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none;';
        document.body.appendChild(overlay);
        
        sidebarToggle.addEventListener('click', function() {
            if (sidebar.classList.contains('expanded')) {
                overlay.style.display = 'block';
            } else {
                overlay.style.display = 'none';
            }
        });
        
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('expanded');
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
            sidebarToggle.classList.add('collapsed');
            sidebarToggle.classList.remove('expanded');
            overlay.style.display = 'none';
        });
    }
});
    </script>