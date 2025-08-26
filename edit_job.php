<?php
session_start();
include('db.php'); // Database connection

// Check if job ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('No job ID provided'); window.location='manage_jobs.php';</script>";
    exit;
}

$job_id = intval($_GET['id']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $job_title = $_POST['job_title'];
    $job_description = $_POST['job_description'];
    $schedule_date = $_POST['schedule_date'];
    $schedule_time = $_POST['schedule_time'];
    
    // Update job offer
    $update_sql = "UPDATE job_offers SET 
                    job_title = ?, 
                    job_description = ?, 
                    schedule_date = ?, 
                    schedule_time = ?
                   WHERE id = ?";
                   
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssssi", $job_title, $job_description, $schedule_date, $schedule_time, $job_id);
    
    if ($stmt->execute()) {
        echo "<script>
                Swal.fire({
                    title: 'Success!',
                    text: 'Job offer updated successfully.',
                    icon: 'success',
                    confirmButtonText: 'Continue'
                }).then((result) => {
                    window.location = 'manage_jobs.php';
                });
             </script>";
    } else {
        echo "<script>
                Swal.fire({
                    title: 'Error!',
                    text: 'Failed to update job offer: " . $conn->error . "',
                    icon: 'error',
                    confirmButtonText: 'Try Again'
                });
             </script>";
    }
}

// Fetch job data
$job_sql = "
    SELECT j.*, c.full_name AS client_name, c.id AS client_id
    FROM job_offers j
    JOIN clients c ON j.client_id = c.id
    WHERE j.id = ?
";

$stmt = $conn->prepare($job_sql);
$stmt->bind_param("i", $job_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Job not found'); window.location='manage_jobs.php';</script>";
    exit;
}

$job = $result->fetch_assoc();

// Fetch clients for dropdown
$clients_sql = "SELECT id, full_name FROM clients ORDER BY full_name";
$clients_result = $conn->query($clients_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Job Offer</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #5a4534;
            --primary-light: #8b6e4f;
            --primary-dark: #3e2e22;
            --secondary: #1e88e5;
            --secondary-light: #4aa0ff;
            --danger: #e53935;
            --success: #43a047;
            --gray-light: #f8f9fa;
            --gray: #e9ecef;
            --dark: #343a40;
            --text: #212529;
            --border-radius: 8px;
            --box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            --transition: all 0.25s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--gray-light);
            color: var(--text);
            line-height: 1.6;
            padding-bottom: 30px;
        }
        
        .dashboard {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background-color: var(--primary);
            color: white;
            padding: 20px 0;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            position: fixed;
            height: 100%;
            z-index: 10;
            transition: var(--transition);
        }
        
        .logo {
            text-align: center;
            padding: 15px 0;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .logo h1 {
            font-size: 24px;
            letter-spacing: 1px;
        }
        
        .nav-list {
            list-style: none;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-light);
            color: white;
            border-left: 4px solid white;
        }
        
        .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            flex: 1;
            padding: 30px;
            margin-left: 250px;
            transition: var(--transition);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--gray);
        }
        
        .page-title {
            font-size: 24px;
            color: var(--primary);
            font-weight: 600;
        }
        
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #6c757d;
        }
        
        .breadcrumb a {
            color: var(--secondary);
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .breadcrumb i {
            font-size: 12px;
        }
        
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            margin-bottom: 30px;
            transition: var(--transition);
        }
        
        .card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }
        
        .card-header {
            padding: 18px 25px;
            background-color: white;
            border-bottom: 1px solid var(--gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-title {
            font-size: 18px;
            color: var(--primary);
            font-weight: 600;
            margin: 0;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .action-button {
            background-color: var(--secondary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
        }
        
        .action-button:hover {
            background-color: var(--secondary-light);
            transform: translateY(-2px);
        }
        
        .action-button.primary {
            background-color: var(--primary);
        }
        
        .action-button.primary:hover {
            background-color: var(--primary-light);
        }
        
        .action-button.danger {
            background-color: var(--danger);
        }
        
        .action-button.danger:hover {
            background-color: #f44336;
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
            border: 1px solid var(--gray);
            border-radius: var(--border-radius);
            background-color: white;
            font-size: 15px;
            transition: var(--transition);
        }
        
        .form-control:focus {
            border-color: var(--primary-light);
            outline: none;
            box-shadow: 0 0 0 3px rgba(90, 69, 52, 0.25);
        }
        
        .form-control::placeholder {
            color: #adb5bd;
        }
        
        select.form-control {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 12 12"><path fill="%23343a40" d="M10.293 3.293L6 7.586 1.707 3.293A1 1 0 00.293 4.707l5 5a1 1 0 001.414 0l5-5a1 1 0 10-1.414-1.414z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 15px center;
            padding-right: 30px;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .form-footer {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--gray);
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-col {
            flex: 1;
        }
        
        /* Responsiveness */
        .hamburger-menu {
            display: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--primary);
            margin-right: 15px;
            transition: var(--transition);
        }
        
        .hamburger-menu:hover {
            color: var(--primary-light);
        }
        
        .close-menu {
            display: none;
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 24px;
            cursor: pointer;
            color: white;
            transition: var(--transition);
        }
        
        .close-menu:hover {
            color: var(--gray-light);
        }
        
        @media screen and (max-width: 992px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }
        
        @media screen and (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1000;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .hamburger-menu, .close-menu {
                display: block;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .breadcrumb {
                margin-bottom: 10px;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .form-footer {
                flex-direction: column;
            }
            
            .action-button {
                width: 100%;
                justify-content: center;
            }
        }
        
        /* Enhanced form styling */
        .form-hint {
            font-size: 13px;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .form-control:disabled {
            background-color: var(--gray-light);
            cursor: not-allowed;
        }
        
        .client-details {
            background-color: rgba(90, 69, 52, 0.05);
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 25px;
        }
        
        .client-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .status-pending {
            background-color: #ffecb3;
            color: #ff8f00;
        }
        
        .status-accepted {
            background-color: #c8e6c9;
            color: var(--success);
        }
        
        /* Floating labels */
        .floating-label {
            position: relative;
            margin-bottom: 20px;
        }
        
        .floating-label label {
            position: absolute;
            top: 0;
            left: 15px;
            padding: 12px 0;
            color: #6c757d;
            pointer-events: none;
            transition: 0.2s ease all;
        }
        
        .floating-label input:focus ~ label,
        .floating-label input:not(:placeholder-shown) ~ label,
        .floating-label textarea:focus ~ label,
        .floating-label textarea:not(:placeholder-shown) ~ label {
            top: -10px;
            left: 10px;
            font-size: 12px;
            padding: 2px 5px;
            background-color: white;
            color: var(--primary);
            font-weight: 500;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .card {
            animation: fadeIn 0.5s ease;
        }
        
        /* Overlay */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0,0,0,0.5);
            z-index: 999;
        }
        
        .overlay.active {
            display: block;
        }
    </style>
</head>
<body>
  
        
        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="page-header">
                <div>
                    <div class="hamburger-menu" id="hamburgerMenu">
                        <i class="fas fa-bars"></i>
                    </div>
                    <h1 class="page-title">Edit Job Offer</h1>
                    <div class="breadcrumb">
                        <a href="admin_dashboard.php">Dashboard</a>
                        <i class="fas fa-chevron-right"></i>
                        <a href="manage_jobs.php">Job Offers</a>
                        <i class="fas fa-chevron-right"></i>
                        <span>Edit Job</span>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-edit"></i> Modify Job Details
                    </h2>
                </div>
                <div class="card-body">
                    <div class="client-details">
                        <div class="client-name">
                            <i class="fas fa-user-tie"></i> 
                            Client: <?php echo htmlspecialchars($job['client_name']); ?>
                            <?php if (empty($job['accepted_by'])): ?>
                                <span class="status-badge status-pending">
                                    <i class="fas fa-clock"></i> Pending
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-accepted">
                                    <i class="fas fa-check-circle"></i> Accepted
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="client-info">
                            <i class="fas fa-id-card"></i> Job ID: #<?php echo $job_id; ?>
                        </div>
                    </div>
                    
                    <form action="" method="POST">
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="job_title">Job Title</label>
                                    <input type="text" id="job_title" name="job_title" class="form-control" 
                                           value="<?php echo htmlspecialchars($job['job_title']); ?>" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="client_id">Client</label>
                                    <select id="client_id" name="client_id" class="form-control" disabled>
                                        <?php while ($client = $clients_result->fetch_assoc()): ?>
                                        <option value="<?php echo $client['id']; ?>" 
                                            <?php echo ($client['id'] == $job['client_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($client['full_name']); ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <p class="form-hint">Client can't be changed. Create a new job offer if needed.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="job_description">Job Description</label>
                            <textarea id="job_description" name="job_description" class="form-control" 
                                      rows="6" required><?php echo htmlspecialchars($job['job_description']); ?></textarea>
                            <p class="form-hint">Provide detailed information about the job requirements and expectations.</p>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="schedule_date">Schedule Date</label>
                                    <input type="date" id="schedule_date" name="schedule_date" class="form-control" 
                                           value="<?php echo htmlspecialchars($job['schedule_date']); ?>" required>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label class="form-label" for="schedule_time">Schedule Time</label>
                                    <input type="time" id="schedule_time" name="schedule_time" class="form-control" 
                                           value="<?php echo htmlspecialchars($job['schedule_time']); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-footer">
                            <a href="manage_jobs.php" class="action-button danger">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="action-button primary">
                                <i class="fas fa-save"></i> Update Job
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Initialize date picker
        flatpickr("#schedule_date", {
            minDate: "today",
            dateFormat: "Y-m-d"
        });
        
        // Initialize time picker
        flatpickr("#schedule_time", {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true
        });
        
        // Mobile menu toggle
        const hamburgerMenu = document.getElementById('hamburgerMenu');
        const closeMenu = document.getElementById('closeMenu');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        
        hamburgerMenu.addEventListener('click', () => {
            sidebar.classList.add('active');
            overlay.classList.add('active');
        });
        
        closeMenu.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
        
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
        
        // Form validation
        const form = document.querySelector('form');
        form.addEventListener('submit', function(event) {
            const jobTitle = document.getElementById('job_title').value.trim();
            const jobDescription = document.getElementById('job_description').value.trim();
            
            if (!jobTitle || !jobDescription) {
                event.preventDefault();
                Swal.fire({
                    title: 'Validation Error',
                    text: 'Please fill in all required fields',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            }
        });
    </script>
</body>
</html>