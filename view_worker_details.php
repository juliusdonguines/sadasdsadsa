<?php
session_start();
include('db.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Check if worker ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = "No worker ID provided!";
    $_SESSION['message_type'] = "danger";
    header("Location: admin_review.php");
    exit();
}

$worker_id = intval($_GET['id']);

// Fetch worker details
$sql = "SELECT * FROM workers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $worker_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = "Worker not found!";
    $_SESSION['message_type'] = "danger";
    header("Location: admin_review.php");
    exit();
}

$worker = $result->fetch_assoc();

// Define document list for checking
$documents = [
    'barangay_clearance' => 'Barangay Clearance',
    'voter_id' => 'Voter ID',
    'drug_test_clearance' => 'Medical Test'
];

// Count uploaded documents
$uploaded_docs = 0;
foreach ($documents as $field => $label) {
    if (!empty($worker[$field])) {
        $uploaded_docs++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Details - <?php echo htmlspecialchars($worker['full_name']); ?></title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-color-dark: #1e40af;
            --primary-color-light: #dbeafe;
            --success-color: #10b981;
            --success-bg: #ecfdf5;
            --success-text: #065f46;
            --warning-color: #f59e0b;
            --warning-bg: #fffbeb;
            --warning-text: #92400e;
            --danger-color: #ef4444;
            --danger-bg: #fef2f2;
            --danger-text: #b91c1c;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            --radius: 0.5rem;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
            color: var(--gray-800);
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .dashboard-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--gray-900);
            margin: 0;
            position: relative;
        }
        
        .dashboard-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 0;
            width: 40px;
            height: 3px;
            background-color: var(--primary-color);
            border-radius: 3px;
        }
        
        .dashboard-actions {
            display: flex;
            gap: 0.75rem;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            text-decoration: none;
            border-radius: var(--radius);
            padding: 0.625rem 1.25rem;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            border: none;
        }
        
        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }
        
        .btn-block {
            display: flex;
            width: 100%;
        }
        
        .btn i {
            margin-right: 0.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-color-dark);
            box-shadow: var(--shadow);
            transform: translateY(-1px);
        }
        
        .btn-success {
            background-color: var(--success-color);
            color: white;
        }
        
        .btn-success:hover {
            background-color: #0d9668;
            box-shadow: var(--shadow);
            transform: translateY(-1px);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #dc2626;
            box-shadow: var(--shadow);
            transform: translateY(-1px);
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }
        
        .btn-outline:hover {
            border-color: var(--gray-400);
            background-color: var(--gray-100);
            box-shadow: var(--shadow);
            transform: translateY(-1px);
        }
        
        .card {
            background-color: white;
            border-radius: 0.75rem;
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: box-shadow 0.3s ease;
        }
        
        .card:hover {
            box-shadow: var(--shadow-lg);
        }
        
        .card-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--gray-200);
            background-color: white;
        }
        
        .card-title {
            margin: 0 0 0.25rem 0;
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-800);
        }
        
        .card-subtitle {
            font-size: 0.875rem;
            color: var(--gray-500);
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .alert-success {
            background-color: var(--success-bg);
            color: var(--success-text);
            border-left: 4px solid var(--success-color);
        }
        
        .alert-danger {
            background-color: var(--danger-bg);
            color: var(--danger-text);
            border-left: 4px solid var(--danger-color);
        }
        
        .alert-warning {
            background-color: var(--warning-bg);
            color: var(--warning-text);
            border-left: 4px solid var(--warning-color);
        }
        
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 500;
            border-radius: 9999px;
        }
        
        .badge-approved {
            background-color: var(--success-bg);
            color: var(--success-text);
        }
        
        .badge-pending {
            background-color: var(--warning-bg);
            color: var(--warning-text);
        }
        
        .worker-profile {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2.5rem;
        }
        
        .profile-sidebar {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.5rem;
            background-color: var(--gray-100);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
        }
        
        .profile-image {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 1.5rem;
            border: 4px solid white;
            box-shadow: var(--shadow);
            background-color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }
        
        .profile-image img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .profile-image .no-image {
            font-size: 4rem;
            color: var(--gray-400);
        }
        
        .profile-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-800);
            margin: 0 0 0.5rem;
            text-align: center;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 1rem;
            border-radius: 9999px;
            font-weight: 500;
            font-size: 0.875rem;
            margin: 0.5rem 0 1.5rem;
        }
        
        .status-pending {
            background-color: var(--warning-bg);
            color: var(--warning-text);
        }
        
        .status-pending::before {
            content: '';
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--warning-color);
            margin-right: 0.5rem;
            animation: pulse 2s infinite;
        }
        
        .status-approved {
            background-color: var(--success-bg);
            color: var(--success-text);
        }
        
        .status-approved::before {
            content: '';
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: var(--success-color);
            margin-right: 0.5rem;
        }
        
        @keyframes pulse {
            0% {
                transform: scale(0.95);
                opacity: 1;
            }
            70% {
                transform: scale(1);
                opacity: 0.7;
            }
            100% {
                transform: scale(0.95);
                opacity: 1;
            }
        }
        
        .profile-actions {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            width: 100%;
            margin-top: 1.5rem;
        }
        
        .info-section {
            background-color: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
        }
        
        .info-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: var(--gray-800);
            margin: 0 0 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-200);
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .info-title::before {
            content: '';
            display: inline-block;
            width: 4px;
            height: 16px;
            background-color: var(--primary-color);
            margin-right: 0.75rem;
            border-radius: 2px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
        }
        
        .info-item {
            margin-bottom: 0.5rem;
        }
        
        .info-label {
            font-weight: 500;
            font-size: 0.875rem;
            color: var(--gray-500);
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            font-size: 1rem;
            color: var(--gray-800);
            word-break: break-word;
        }
        
        .document-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
        }
        
        .document-card {
            border: 1px solid var(--gray-200);
            border-radius: var(--radius);
            padding: 1.25rem 1rem;
            background-color: white;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .document-card:hover {
            box-shadow: var(--shadow);
            transform: translateY(-2px);
            border-color: var(--gray-300);
        }
        
        .document-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background-color: var(--primary-color-light);
            margin-bottom: 1rem;
        }
        
        .document-icon i {
            font-size: 1.5rem;
        }
        
        .document-uploaded {
            color: var(--primary-color);
        }
        
        .document-missing {
            color: var(--gray-400);
        }
        
        .document-title {
            font-weight: 500;
            margin-bottom: 0.5rem;
            text-align: center;
        }
        
        .document-status {
            margin-bottom: 0.75rem;
        }
        
        .skills-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .skill-tag {
            background-color: var(--primary-color-light);
            color: var(--primary-color-dark);
            padding: 0.3rem 0.8rem;
            border-radius: 2rem;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .progress-container {
            position: relative;
            background-color: var(--gray-200);
            height: 8px;
            border-radius: 9999px;
            margin: 1.5rem 0;
            overflow: hidden;
        }
        
        .progress-bar {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background-color: var(--primary-color);
            border-radius: 9999px;
            transition: width 0.3s ease;
        }
        
        .progress-text {
            display: flex;
            justify-content: space-between;
            font-size: 0.875rem;
            color: var(--gray-600);
            margin-bottom: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .worker-profile {
                grid-template-columns: 1fr;
            }
            
            .profile-sidebar {
                margin-bottom: 1.5rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .document-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 576px) {
            .document-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Worker Profile</h1>
            <div class="dashboard-actions">
                <a href="admin_review.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Review
                </a>
                <a href="admin_dashboard.php" class="btn btn-primary">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </div>
        </div>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                <i class="fas fa-info-circle" style="margin-right: 0.75rem;"></i>
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Worker #<?php echo $worker['id']; ?> Details</h2>
                <span class="card-subtitle">
                    <i class="far fa-calendar-alt" style="margin-right: 0.5rem;"></i>
                    Registered on: <?php echo date('F j, Y', strtotime($worker['created_at'])); ?>
                </span>
            </div>
            <div class="card-body">
                <div class="worker-profile">
                    <div class="profile-sidebar">
                        <div class="profile-image">
                            <?php if (!empty($worker['picture'])): ?>
                                <img src="uploads/<?php echo $worker['picture']; ?>" alt="<?php echo htmlspecialchars($worker['full_name']); ?>">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <h2 class="profile-name"><?php echo htmlspecialchars($worker['full_name']); ?></h2>
                        
                        <div class="status-badge status-<?php echo $worker['status']; ?>">
                            <?php echo ucfirst($worker['status']); ?>
                        </div>
                        
                        <!-- Document Progress -->
                        <div style="width: 100%">
                            <div class="progress-text">
                                <span>Documents Submitted</span>
                                <span><?php echo $uploaded_docs; ?></span>
                            </div>
   
                        </div>
                        
                        <div class="profile-actions">
                            <?php if ($worker['status'] == 'pending'): ?>
                                <a href="admin_review.php?action=approve&id=<?php echo $worker['id']; ?>" 
                                   class="btn btn-success btn-block" 
                                   onclick="return confirm('Are you sure you want to approve this worker?')">
                                    <i class="fas fa-check"></i> Approve Worker
                                </a>
                            <?php endif; ?>
                            
                            <a href="export_workers.php?type=pdf&worker_id=<?php echo $worker['id']; ?>" 
                               class="btn btn-primary btn-block">
                                <i class="fas fa-file-pdf"></i> Export as PDF
                            </a>
                            
                            <a href="admin_review.php?action=delete&id=<?php echo $worker['id']; ?>" 
                               class="btn btn-outline btn-block" 
                               onclick="return confirm('Are you sure you want to delete this worker? This action cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete Worker
                            </a>
                        </div>
                    </div>
                    
                    <div class="profile-content">
                        <div class="info-section">
                            <h3 class="info-title"><i class="fas fa-user" style="margin-right: 0.5rem;"></i> Personal Information</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-label">Full Name</div>
                                    <div class="info-value"><?php echo htmlspecialchars($worker['full_name']); ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Age</div>
                                    <div class="info-value"><?php echo isset($worker['age']) ? $worker['age'] : 'N/A'; ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Gender</div>
                                    <div class="info-value"><?php echo isset($worker['gender']) ? ucfirst($worker['gender']) : 'N/A'; ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Date of Birth</div>
                                    <div class="info-value">
                                    <?php echo isset($worker['date_of_birth']) ? date('F j, Y', strtotime($worker['date_of_birth'])) : 'N/A'; ?>

                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Address</div>
                                    <div class="info-value"><?php echo htmlspecialchars($worker['residential_address'] ?? 'N/A'); ?></div>
                                </div>
                                
                                <div class="info-item">
                                    <div class="info-label">Contact Number</div>
                                    <div class="info-value"><?php echo htmlspecialchars($worker['contact_num']); ?></div>
                                </div>
                                
                            
                        </div>
                        
                        <div class="info-section">
                            <h3 class="info-title"><i class="fas fa-briefcase" style="margin-right: 0.5rem;"></i> Skills & Experience</h3>
                            
                            <div class="info-item">
                                <div class="info-label">Skills</div>
                                <div class="info-value">
                                    <div class="skills-list">
                                        <?php 
                                        if (!empty($worker['skills'])) {
                                            $skills = explode(',', $worker['skills']);
                                            foreach ($skills as $skill) {
                                                echo '<span class="skill-tag">' . htmlspecialchars(trim($skill)) . '</span>';
                                            }
                                        } else {
                                            echo 'No skills listed';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <div class="info-label">Experience</div>
                                <div class="info-value">
                                    <?php echo !empty($worker['experience']) ? nl2br(htmlspecialchars($worker['experience'])) : 'No experience listed'; ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($worker['resume'])): ?>
                            <div class="info-item">
                                <div class="info-label">Resume</div>
                                <div class="info-value">
                                    <a href="uploads/<?php echo $worker['resume']; ?>" class="btn btn-primary btn-sm" target="_blank">
                                        <i class="fas fa-file-alt"></i> View Resume
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="info-section">
                            <h3 class="info-title"><i class="fas fa-file-alt" style="margin-right: 0.5rem;"></i> Documents</h3>
                            
                            <div class="document-grid">
                                <?php foreach ($documents as $field => $label): ?>
                                <div class="document-card">
                                    <div class="document-icon">
                                        <?php if (!empty($worker[$field])): ?>
                                            <i class="fas fa-file-alt document-uploaded"></i>
                                        <?php else: ?>
                                            <i class="fas fa-file-excel document-missing"></i>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="document-title"><?php echo $label; ?></div>
                                    
                                    <div class="document-status">
                                        <?php if (!empty($worker[$field])): ?>
                                            <span class="badge badge-approved">Uploaded</span>
                                        <?php else: ?>
                                            <span class="badge badge-pending">Missing</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!empty($worker[$field])): ?>
                                    <div class="document-actions" style="margin-top: 0.75rem;">
                                        <a href="uploads/<?php echo $worker[$field]; ?>" class="btn btn-primary btn-sm" target="_blank">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <?php if (!empty($worker['additional_comments'])): ?>
                        <div class="info-section">
                            <h3 class="info-title"><i class="fas fa-comment-alt" style="margin-right: 0.5rem;"></i> Additional Information</h3>
                            <div class="info-item">
                                <div class="info-value" style="padding: 0.75rem; background-color: var(--gray-100); border-radius: var(--radius);">
                                    <?php echo nl2br(htmlspecialchars($worker['additional_comments'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add smooth fade-in animation to elements
            const elements = document.querySelectorAll('.info-section, .profile-sidebar');
            elements.forEach((el, index) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(10px)';
                el.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                setTimeout(() => {
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, 100 * index);
            });
        });
    </script>
</body>
</html>