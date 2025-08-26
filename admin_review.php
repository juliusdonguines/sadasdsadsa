<?php
session_start();
include('db.php');

if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Handle approve action
if (isset($_GET['action']) && $_GET['action'] == 'approve' && isset($_GET['id'])) {
    $worker_id = intval($_GET['id']);
    $update_sql = "UPDATE workers SET status = 'approved' WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $worker_id);

    if ($update_stmt->execute()) {
        $_SESSION['message'] = "Worker application approved successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error approving worker application: " . $conn->error;
        $_SESSION['message_type'] = "danger";
    }

    header("Location: admin_review.php");
    exit();
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $worker_id = intval($_GET['id']);

    // First get worker info to delete associated files
    $worker_sql = "SELECT picture, resume, gov_id, nbi_clearance, voter_id, drug_test_clearance, birth_certificate FROM workers WHERE id = ?";
    $worker_stmt = $conn->prepare($worker_sql);
    $worker_stmt->bind_param("i", $worker_id);
    $worker_stmt->execute();
    $worker_result = $worker_stmt->get_result();

    if ($worker_row = $worker_result->fetch_assoc()) {
        // Delete picture file if exists
        if (!empty($worker_row['picture'])) {
            $picture_path = "uploads/pictures/" . $worker_row['picture'];
            if (file_exists($picture_path)) {
                unlink($picture_path);
            }
        }

        // Delete resume file if exists
        if (!empty($worker_row['resume'])) {
            $resume_path = "uploads/resumes/" . $worker_row['resume'];
            if (file_exists($resume_path)) {
                unlink($resume_path);
            }
        }

        // Delete government ID if exists
        if (!empty($worker_row['gov_id'])) {
            $gov_id_path = "uploads/documents/" . $worker_row['gov_id'];
            if (file_exists($gov_id_path)) {
                unlink($gov_id_path);
            }
        }

        // Delete NBI clearance if exists
        if (!empty($worker_row['nbi_clearance'])) {
            $nbi_path = "uploads/documents/" . $worker_row['nbi_clearance'];
            if (file_exists($nbi_path)) {
                unlink($nbi_path);
            }
        }

        // Delete voter ID if exists
        if (!empty($worker_row['voter_id'])) {
            $voter_path = "uploads/documents/" . $worker_row['voter_id'];
            if (file_exists($voter_path)) {
                unlink($voter_path);
            }
        }

        // Delete drug test clearance if exists
        if (!empty($worker_row['drug_test_clearance'])) {
            $drug_path = "uploads/documents/" . $worker_row['drug_test_clearance'];
            if (file_exists($drug_path)) {
                unlink($drug_path);
            }
        }

        // Delete birth certificate if exists
        if (!empty($worker_row['birth_certificate'])) {
            $birth_path = "uploads/documents/" . $worker_row['birth_certificate'];
            if (file_exists($birth_path)) {
                unlink($birth_path);
            }
        }
    }

    // Delete related ratings
    $delete_ratings_sql = "DELETE FROM ratings WHERE worker_id = ?";
    $delete_ratings_stmt = $conn->prepare($delete_ratings_sql);
    $delete_ratings_stmt->bind_param("i", $worker_id);
    $delete_ratings_stmt->execute();

    // Delete related payments
    $delete_payments_sql = "DELETE FROM payments WHERE worker_id = ?";
    $delete_payments_stmt = $conn->prepare($delete_payments_sql);
    $delete_payments_stmt->bind_param("i", $worker_id);
    $delete_payments_stmt->execute();

    // Add other related deletions here if necessary (e.g. bookings, messages)

    // Now delete the worker record
    $delete_sql = "DELETE FROM workers WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $worker_id);

    if ($delete_stmt->execute()) {
        $_SESSION['message'] = "Worker application deleted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting worker application: " . $conn->error;
        $_SESSION['message_type'] = "danger";
    }

    header("Location: admin_review.php");
    exit();
}

// Get status filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
$valid_statuses = ['pending', 'approved', 'all'];
if (!in_array($status_filter, $valid_statuses)) {
    $status_filter = 'pending';
}

// Check if specific worker ID is provided
$worker_id = isset($_GET['worker_id']) ? intval($_GET['worker_id']) : null;

// Prepare the SQL query based on filter and worker ID
if ($worker_id) {
    // Fetch only the specified worker
    $sql = "SELECT * FROM workers WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $worker_id);
} else {
    // Use the original filter logic if no specific worker ID
    if ($status_filter == 'all') {
        $sql = "SELECT * FROM workers ORDER BY id DESC";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT * FROM workers WHERE status = ? ORDER BY id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $status_filter);
    }
}

// ✅ Handle Client Approve
if (isset($_GET['action']) && $_GET['action'] == 'approve_client' && isset($_GET['id'])) {
    $client_id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE clients SET status = 'approved' WHERE id = ?");
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $_SESSION['message'] = "Client approved!";
    header("Location: admin_review.php");
    exit();
}

// ✅ Handle Client Reject
if (isset($_GET['action']) && $_GET['action'] == 'reject_client' && isset($_GET['id'])) {
    $client_id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE clients SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $_SESSION['message'] = "Client rejected.";
    header("Location: admin_review.php");
    exit();
}

// ✅ Get clients (pending only)
$client_sql = "SELECT * FROM clients WHERE status = 'pending' ORDER BY id DESC";
$client_result = $conn->query($client_sql);
$clients = $client_result->fetch_all(MYSQLI_ASSOC);

// Fetch all approved clients
$approved_client_sql = "SELECT * FROM clients WHERE status = 'approved' ORDER BY id DESC";
$approved_client_result = $conn->query($approved_client_sql);
$approved_clients = $approved_client_result->fetch_all(MYSQLI_ASSOC);

$stmt->execute();
$result = $stmt->get_result();
$workers = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Review - Worker & Client Applications</title>   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">
              <?php echo $worker_id ? 'Worker Details' : 'Worker & Client Applications Review'; ?>
            </h1>
            <div class="dashboard-actions">
                <a href="admin_dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <?php if (!$worker_id): ?>
                <div class="btn-group" style="position: relative; display: inline-block;">
                
                    
                    </button>
                    <div id="exportMenu" style="display: none; position: absolute; right: 0; top: 100%; background: white; box-shadow: var(--shadow); border-radius: var(--radius); z-index: 10; min-width: 150px; margin-top: 5px;">
                        <a href="export_workers.php?type=csv&status=<?php echo $status_filter; ?>" class="btn btn-outline" style="display: block; text-align: left; border-radius: 0; border: none; border-bottom: 1px solid var(--gray-200);">
                            <i class="fas fa-file-csv"></i> Export All as CSV
                        </a>
                        <a href="export_workers.php?type=excel&status=<?php echo $status_filter; ?>" class="btn btn-outline" style="display: block; text-align: left; border-radius: 0; border: none; border-bottom: 1px solid var(--gray-200);">
                            <i class="fas fa-file-excel"></i> Export All as Excel
                        </a>
                        <a href="#" onclick="exportSelected('csv')" class="btn btn-outline" style="display: block; text-align: left; border-radius: 0; border: none; border-bottom: 1px solid var(--gray-200);">
                            <i class="fas fa-file-csv"></i> Export Selected as CSV
                        </a>
                        <a href="#" onclick="exportSelected('excel')" class="btn btn-outline" style="display: block; text-align: left; border-radius: 0; border: none;">
                            <i class="fas fa-file-excel"></i> Export Selected as Excel
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (isset($_SESSION['message'])): ?>
            
                <?php 
                    echo $_SESSION['message']; 
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$worker_id): ?>
        <div class="filter-container">
            <h2 class="filter-title">Filter Applications</h2>
            <div class="filter-options">
                <a href="?status=pending" class="filter-option <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Pending (<?php echo $conn->query("SELECT COUNT(*) FROM workers WHERE status = 'pending'")->fetch_row()[0]; ?>)
                </a>
                <a href="?status=approved" class="filter-option <?php echo $status_filter == 'approved' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Approved (<?php echo $conn->query("SELECT COUNT(*) FROM workers WHERE status = 'approved'")->fetch_row()[0]; ?>)
                </a>
                <a href="?status=all" class="filter-option <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> All Workers (<?php echo $conn->query("SELECT COUNT(*) FROM workers")->fetch_row()[0]; ?>)
                </a>
            </div>
            <!-- Add a search form for finding specific worker by ID -->
            <div class="search-container" style="margin-top: 1rem;">
                <form action="" method="get" style="display: flex; gap: 0.5rem;">
                    <input type="number" name="worker_id" placeholder="Enter Worker ID" class="form-control" style="width: 200px;" required>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Find Worker
                    </button>
                </form>
            </div>
        </div>

        
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <?php 
                    if ($worker_id) {
                        echo 'Worker ID: ' . $worker_id;
                    } else {
                        if ($status_filter == 'pending') echo 'Pending Applications';
                        elseif ($status_filter == 'approved') echo 'Approved Workers';
                        else echo 'All Workers';
                    }
                    ?>
                </h2>
                <?php if ($worker_id): ?>
                <a href="admin_review.php" class="btn btn-outline">
                    <i class="fas fa-list"></i> Back to All Workers
                </a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($workers)): ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open empty-icon"></i>
                    <h3 class="empty-title">No Applications Found</h3>
                    <p class="empty-description">
                        <?php 
                        if ($worker_id) {
                            echo "Worker with ID {$worker_id} was not found.";
                        } else {
                            if ($status_filter == 'pending') echo 'There are currently no pending worker applications to review.';
                            elseif ($status_filter == 'approved') echo 'There are no approved workers yet.';
                            else echo 'There are no worker applications in the system.';
                        }
                        ?>
                    </p>
                </div>
            <?php else: ?>
                <form id="workersForm" method="post">
                    <?php if (!$worker_id): ?>
                    <div class="select-all-container">
                        <label class="custom-checkbox">
                            <input type="checkbox" id="select-all" onchange="toggleSelectAll()">
                            <span class="checkmark"></span>
                        </label>
                        <label for="select-all">Select All</label>
                    </div>
                    <?php endif; ?>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <?php if (!$worker_id): ?>
                                    <th class="checkbox-cell">#</th>
                                    <?php endif; ?>
                                    <th>ID</th>
                                    <th>Photo</th>
                                    <th>Full Name</th>
                                    <th>Age</th>
                                    <th>Skills</th>
                                    <th>Contact</th>
                                    <th>Documents</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($workers as $worker): ?>
                                    <tr>
                                        <?php if (!$worker_id): ?>
                                        <td class="checkbox-cell">
                                            <label class="custom-checkbox">
                                                <input type="checkbox" name="selected_workers[]" value="<?php echo $worker['id']; ?>" class="worker-checkbox" onchange="updateSelectedCount()">
                                                <span class="checkmark"></span>
                                            </label>
                                        </td>
                                        <?php endif; ?>
                                        <td><?php echo $worker['id']; ?></td>
                                        <td>
                                            <?php if (!empty($worker['picture'])): ?>
                                                <img src="uploads/<?php echo $worker['picture']; ?>" alt="Worker Photo" class="worker-image">
                                            <?php else: ?>
                                                <i class="fas fa-user-circle fa-2x" style="color: var(--gray-400);"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($worker['full_name']); ?></td>
                                        <td><?php echo isset($worker['age']) ? $worker['age'] : 'N/A'; ?></td>
                                        <td><?php echo htmlspecialchars($worker['skills']); ?></td>
                                        <td><?php echo htmlspecialchars($worker['contact_num']); ?></td>
                                        <td class="document-status">
                                            <?php 
                                                $documents = [
                                                    'barangay_clearance' => 'Barangay Clearance',
                                                    'voter_id' => 'Voter ID',
                                                ];
                                                
                                                $uploaded = 0;
                                                foreach($documents as $field => $label) {
                                                    if(!empty($worker[$field])) {
                                                        $uploaded++;
                                                    }
                                                }
                                                
                                                echo '<span class="badge ' . ($uploaded == 5 ? 'badge-approved' : 'badge-pending') . '">';
                                                echo $uploaded . '/2 documents';
                                                echo '</span>';
                                                
                                                if($worker_id) {
                                                    echo '<ul class="document-list">';
                                                    foreach($documents as $field => $label) {
                                                        $icon = !empty($worker[$field]) ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-times-circle text-danger"></i>';
                                                        echo '<li>' . $icon . ' ' . $label . '</li>';
                                                    }
                                                    echo '</ul>';
                                                }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($worker['status'] == 'pending'): ?>
                                                <span class="badge badge-pending">Pending</span>
                                            <?php elseif ($worker['status'] == 'approved'): ?>
                                                <span class="badge badge-approved">Approved</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="view_worker_details.php?id=<?php echo $worker['id']; ?>" class="action-btn action-btn-view">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if ($worker['status'] == 'pending'): ?>
                                                    <a href="?action=approve&id=<?php echo $worker['id']; ?><?php echo $worker_id ? '&worker_id='.$worker_id : ''; ?>" class="action-btn action-btn-approve" onclick="return confirm('Are you sure you want to approve this worker?')">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <a href="?action=delete&id=<?php echo $worker['id']; ?>" class="action-btn action-btn-delete" onclick="return confirm('Are you sure you want to delete this worker? This action cannot be undone.')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                
                                              
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (!$worker_id): ?>
                    <div class="action-bar">
                        <div class="selection-info">
                            <span id="selected-count">0</span> worker(s) selected
                        </div>
                        <div class="bulk-actions">
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Worker Details Modal -->
    <div id="workerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Worker Details</h2>
                <span class="modal-close">&times;</span>
            </div>
            <div class="modal-body" id="worker-details-container">
                <!-- Worker details will be loaded here via AJAX -->
                <div style="text-align: center; padding: 2rem;">
                    <i class="fas fa-spinner fa-spin fa-3x" style="color: var(--primary);"></i>
                    <p style="margin-top: 1rem; color: var(--gray-500);">Loading worker details...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-close-btn">Close</button>
            </div>
        </div>
    </div>

    <!-- Add CSS for document list styling -->
    <style>
        .document-list {
            list-style: none;
            padding: 0;
            margin: 10px 0 0;
            font-size: 0.85rem;
        }
        .document-list li {
            margin-bottom: 5px;
        }
        .text-success {
            color: #10b981;
        }
        .text-danger {
            color: #ef4444;
        }
        .document-status {
            position: relative;
        }
        .document-status:hover .document-list {
            display: block;
        }
        .document-list {
            display: none;
            position: absolute;
            background: white;
            border: 1px solid var(--gray-200);
            padding: 10px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            z-index: 5;
            width: 200px;
            top: 100%;
            left: 0;
        }
    </style>

    <!-- Update the worker details view JavaScript -->
    <script>
        // Existing JavaScript functions...
        
        // Add function to handle document verification in the modal
        function loadWorkerDocuments(workerId) {
            fetch('get_worker_documents.php?id=' + workerId)
                .then(response => response.json())
                .then(data => {
                    const documentsContainer = document.getElementById('worker-documents');
                    if (documentsContainer) {
                        let html = '<div class="document-grid">';
                        
                        // Define document types
                        const documents = {
                            'birth_certificate': 'Birth Certificate',
                            'nbi_clearance': 'NBI Clearance',
                            'barangay_clearance': 'Barangay Clearance',
                            'voter_id': 'Voter ID',
                            'drug_test_clearance': 'Drug Test Clearance'
                        };
                        
                        // Generate document cards
                        for (const [key, label] of Object.entries(documents)) {
                            const status = data[key] ? 'Submitted' : 'Missing';
                            const statusClass = data[key] ? 'document-submitted' : 'document-missing';
                            
                            html += `
                                <div class="document-card ${statusClass}">
                                    <div class="document-icon">
                                        <i class="fas ${data[key] ? 'fa-file-alt' : 'fa-file-excel'}"></i>
                                    </div>
                                    <div class="document-info">
                                        <h4>${label}</h4>
                                        <p class="document-status">${status}</p>
                                        ${data[key] ? `<a href="uploads/${data[key]}" target="_blank" class="btn btn-sm btn-primary">View Document</a>` : ''}
                                    </div>
                                </div>
                            `;
                        }
                        
                        html += '</div>';
                        documentsContainer.innerHTML = html;
                    }
                })
                .catch(error => {
                    console.error('Error loading worker documents:', error);
                });
        }
    </script>
    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Management Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --success: #2ecc71;
            --danger: #e74c3c;
            --text-dark: #2d3748;
            --text-light: #718096;
            --gray-100: #f7fafc;
            --gray-200: #edf2f7;
            --gray-300: #e2e8f0;
            --gray-400: #cbd5e0;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --radius: 8px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Roboto, -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: #f8fafc;
            color: var(--text-dark);
            line-height: 1.6;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-300);
        }

        .dashboard-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .dashboard-subtitle {
            font-size: 0.875rem;
            color: var(--text-light);
        }

        .section-card {
            background-color: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .section-header {
            padding: 1.25rem 1.5rem;
            background-color: white;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-title i {
            color: var(--primary);
        }

        .section-content {
            padding: 1rem;
        }

        .clients-table {
            width: 100%;
            border-collapse: collapse;
        }

        .clients-table th {
            background-color: var(--gray-100);
            text-align: left;
            padding: 0.75rem 1rem;
            font-weight: 600;
            color: var(--text-light);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--gray-300);
        }

        .clients-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--gray-200);
            vertical-align: middle;
        }

        .clients-table tr:last-child td {
            border-bottom: none;
        }

        .clients-table tr:hover {
            background-color: var(--gray-100);
        }

        .client-profile {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .profile-thumbnail {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .client-name {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }

        .client-username {
            color: var(--primary);
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .client-age {
            color: var(--text-light);
            font-size: 0.875rem;
        }

        .contact-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-dark);
        }

        .contact-info i {
            color: var(--primary-light);
        }

        .address-info div {
            margin-bottom: 0.25rem;
            font-size: 0.875rem;
        }

        .address-label, .barangay-label {
            color: var(--text-light);
            font-weight: 500;
        }

        /* Document display */
        .documents-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }

        .document-item {
            position: relative;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            background-color: var(--gray-100);
            height: 60px;
        }

        .document-thumbnail {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: all 0.2s;
        }

        .document-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: rgba(0, 0, 0, 0.6);
            color: white;
            font-size: 0.7rem;
            padding: 4px 8px;
            text-align: center;
            transition: all 0.2s;
        }

        .document-item:hover .document-thumbnail {
            transform: scale(1.05);
        }

        .document-item:hover .document-overlay {
            background-color: rgba(67, 97, 238, 0.8);
        }

        .document-preview {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(0, 0, 0, 0.5);
            opacity: 0;
            transition: opacity 0.2s;
            cursor: pointer;
        }

        .document-preview i {
            color: white;
            font-size: 1.25rem;
        }

        .document-item:hover .document-preview {
            opacity: 1;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: var(--radius);
            font-weight: 500;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            outline: none;
        }

        .approve-btn {
            background-color: var(--success);
            color: white;
        }

        .approve-btn:hover {
            background-color: #27ae60;
            box-shadow: 0 2px 4px rgba(46, 204, 113, 0.3);
        }

        .reject-btn {
            background-color: var(--danger);
            color: white;
        }

        .reject-btn:hover {
            background-color: #c0392b;
            box-shadow: 0 2px 4px rgba(231, 76, 60, 0.3);
        }

        .empty-state {
            padding: 3rem 1rem;
            text-align: center;
            color: var(--text-light);
            font-size: 1rem;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--gray-400);
        }

        /* Improved Modal Styles - Fixed centering issue */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.85);
            animation: fadeIn 0.3s;
            overflow: hidden;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Center the image container */
        .modal-container {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 90%;
            max-width: 1000px;
            height: 80%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            max-width: 100%;
            max-height: 100%;
            display: block;
            margin: auto;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            animation: zoomIn 0.3s;
            object-fit: contain;
        }

        @keyframes zoomIn {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .modal-header {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: linear-gradient(to bottom, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0) 100%);
            color: white;
            z-index: 1002;
        }

        .modal-title {
            font-weight: 500;
            font-size: 1.125rem;
        }

        .close {
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            transition: color 0.2s;
        }

        .close:hover {
            color: var(--danger);
        }

        .zoom-controls {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background-color: rgba(0, 0, 0, 0.7);
            border-radius: 20px;
            padding: 0.5rem;
            display: flex;
            gap: 0.5rem;
            z-index: 1001;
        }

        .zoom-controls button {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background-color: white;
            color: var(--text-dark);
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .zoom-controls button:hover {
            background-color: var(--primary);
            color: white;
        }

        .tabs {
            display: flex;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--gray-300);
            overflow-x: auto;
        }

        .tab {
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            color: var(--text-light);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .tab:hover:not(.active) {
            color: var(--text-dark);
            background-color: var(--gray-100);
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
        }

        .badge-pending {
            background-color: #FFEAA7;
            color: #B7791F;
        }

        .badge-approved {
            background-color: #C6F6D5;
            color: #276749;
        }

        .badge-rejected {
            background-color: #FED7D7;
            color: #9B2C2C;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background-color: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
        }

        .stat-title {
            font-size: 0.875rem;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .stat-subtitle {
            font-size: 0.875rem;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .positive {
            color: var(--success);
        }

        .negative {
            color: var(--danger);
        }

        @media (max-width: 768px) {
            .clients-table {
                display: block;
                overflow-x: auto;
            }
            
            .dashboard-title {
                font-size: 1.5rem;
            }
            
            .section-title {
                font-size: 1.125rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .documents-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .modal-container {
                width: 95%;
                height: 75%;
            }
        }
        
        @media (max-width: 480px) {
            .documents-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .zoom-controls {
                padding: 0.25rem;
            }
            
            .zoom-controls button {
                width: 30px;
                height: 30px;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">Client Management</h1>
                <p class="dashboard-subtitle">Manage all client requests and approvals</p>
            </div>
        </div>
        
        <div class="stats-container">
            <div class="stat-card">
                <span class="stat-title">Pending Clients</span>
                <span class="stat-value">
                    <?php echo !empty($clients) ? count($clients) : 0; ?>
                </span>
                <span class="stat-subtitle">
                    <i class="fas fa-clock"></i> Awaiting review
                </span>
            </div>
            <div class="stat-card">
                <span class="stat-title">Approved Clients</span>
                <span class="stat-value">
                    <?php echo !empty($approved_clients) ? count($approved_clients) : 0; ?>
                </span>
                <span class="stat-subtitle">
                    <i class="fas fa-check-circle positive"></i> Total approved
                </span>
            </div>
            <div class="stat-card">
                <span class="stat-title">Approval Rate</span>
                <span class="stat-value">
                    <?php 
                        $total = (!empty($clients) ? count($clients) : 0) + (!empty($approved_clients) ? count($approved_clients) : 0);
                        echo $total > 0 ? round(((!empty($approved_clients) ? count($approved_clients) : 0) / $total) * 100) . '%' : '0%';
                    ?>
                </span>
                <span class="stat-subtitle">
                    <i class="fas fa-chart-line positive"></i> Overall
                </span>
            </div>
        </div>
        
        <div class="tabs">
            <div class="tab active"><i class="fas fa-clock"></i> Pending Clients</div>
            <div class="tab"><i class="fas fa-check-circle"></i> Approved Clients</div>
        </div>
        
        <!-- Pending Clients Section -->
        <div class="section-card" id="pending-clients">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-user-clock"></i> Pending Clients</h2>
            </div>
            <div class="section-content">
                <?php if (!empty($clients)): ?>
                <table class="clients-table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Contact</th>
                            <th>Location</th>
                            <th>Documents</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clients as $client): ?>
                        <tr>
                            <td>
                                <div class="client-profile">
                                    <img src="uploads/<?= htmlspecialchars($client['picture']) ?>" class="profile-thumbnail" alt="Profile picture">
                                    <div>
                                        <div class="client-name"><?= htmlspecialchars($client['full_name']) ?></div>
                                        <div class="client-username">@<?= htmlspecialchars($client['username']) ?></div>
                                        <div class="client-age">Age: <?= htmlspecialchars($client['age']) ?></div>
                                    </div>
                                </div>
                            </td>
                            
                            <td>
                                <div class="contact-info">
                                    <i class="fas fa-phone-alt"></i>
                                    <?= htmlspecialchars($client['contact_num']) ?>
                                </div>
                            </td>
                            
                            <td>
                                <div class="address-info">
                                    <div>
                                        <span class="address-label">Address:</span> <?= htmlspecialchars($client['residential_address']) ?>
                                    </div>
                                    <div>
                                        <span class="barangay-label">Barangay:</span> <?= htmlspecialchars($client['begy']) ?>
                                    </div>
                                </div>
                            </td>
                            
                            <td>
                                <!-- Document display -->
                                <div class="documents-grid">
                                    <div class="document-item">
                                        <img src="uploads/<?= $client['id_picture'] ?>" class="document-thumbnail" alt="ID">
                                        <div class="document-overlay">ID Card</div>
                                        <div class="document-preview" onclick="openModal('uploads/<?= $client['id_picture'] ?>', 'ID Card')">
                                            <i class="fas fa-search"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="document-item">
                                        <img src="uploads/<?= $client['barangay_clearance'] ?>" class="document-thumbnail" alt="Clearance">
                                        <div class="document-overlay">Clearance</div>
                                        <div class="document-preview" onclick="openModal('uploads/<?= $client['barangay_clearance'] ?>', 'Barangay Clearance')">
                                            <i class="fas fa-search"></i>
                                        </div>
                                    </div>
                                    
          
                            
                            <td>
                                <div class="action-buttons">
                                    <button class="btn approve-btn" onclick="return confirm('Approve this client?') ? window.location.href='?action=approve_client&id=<?= $client['id'] ?>' : false;">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button class="btn reject-btn" onclick="return confirm('Reject this client?') ? window.location.href='?action=reject_client&id=<?= $client['id'] ?>' : false;">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No pending clients found.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Approved Clients Section -->
        <div class="section-card" id="approved-clients" style="display: none;">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-user-check"></i> Approved Clients</h2>
            </div>
            <div class="section-content">
                <?php if (!empty($approved_clients)): ?>
                <table class="clients-table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th>Documents</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approved_clients as $client): ?>
                        <tr>
                            <td>
                                <div class="client-profile">
                                    <img src="uploads/<?= htmlspecialchars($client['picture']) ?>" class="profile-thumbnail" alt="Profile picture">
                                    <div>
                                        <div class="client-name"><?= htmlspecialchars($client['full_name']) ?></div>
                                        <div class="client-username">@<?= htmlspecialchars($client['username']) ?></div>
                                        <div class="client-age">Age: <?= htmlspecialchars($client['age']) ?></div>
                                    </div>
                                </div>
                            </td>
                            
                            <td>
                                <div class="contact-info">
                                    <i class="fas fa-phone-alt"></i>
                                    <?= htmlspecialchars($client['contact_num']) ?>
                                </div>
                            </td>
                            
                            <td>
                                <div class="address-info">
                                    <div>
                                        <span class="address-label">Address:</span> <?= htmlspecialchars($client['residential_address']) ?>
                                    </div>
                                    <div>
                                        <span class="barangay-label">Barangay:</span> <?= htmlspecialchars($client['begy']) ?>
                                    </div>
                                </div>
                            </td>
                            
                            <td>
                                <!-- Document display -->
                                <div class="documents-grid">
                                    <div class="document-item">
                                        <img src="uploads/<?= $client['id_picture'] ?>" class="document-thumbnail" alt="ID">
                                        <div class="document-overlay">ID Card</div>
                                        <div class="document-preview" onclick="openModal('uploads/<?= $client['id_picture'] ?>', 'ID Card')">
                                            <i class="fas fa-search"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="document-item">
                                        <img src="uploads/<?= $client['barangay_clearance'] ?>" class="document-thumbnail" alt="Clearance">
                                        <div class="document-overlay">Clearance</div>
                                        <div class="document-preview" onclick="openModal('uploads/<?= $client['barangay_clearance'] ?>', 'Barangay Clearance')">
                                            <i class="fas fa-search"></i>
                                        </div>
                                    </div>
                                    
                       
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <p>No approved clients found.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Completely redesigned modal for properly centered documents -->
    <div id="imageModal" class="modal">
        <div class="modal-header">
            <div class="modal-title" id="modalTitle">Document Preview</div>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        
        <div class="modal-container">
            <img class="modal-content" id="modalImg">
        </div>
        
        <div class="zoom-controls">
            <button onclick="zoomIn()"><i class="fas fa-search-plus"></i></button>
            <button onclick="resetZoom()"><i class="fas fa-sync-alt"></i></button>
            <button onclick="zoomOut()"><i class="fas fa-search-minus"></i></button>
            <button onclick="rotateImage()"><i class="fas fa-redo"></i></button>
            <button onclick="downloadImage()"><i class="fas fa-download"></i></button>
        </div>
    </div>
    
    <script>
        // Enhanced modal functionality with proper centering
        let modalImg = document.getElementById("modalImg");
        let modalTitle = document.getElementById("modalTitle");
        let modal = document.getElementById("imageModal");
        let zoomLevel = 1;
        let rotation = 0;
        let currentImageSrc = '';
        
        function openModal(imgSrc, title) {
            modal.style.display = "block";
            modalImg.src = imgSrc;
            modalTitle.textContent = title || 'Document Preview';
            currentImageSrc = imgSrc;
            resetZoom();
            rotation = 0;
            updateImageTransform();
        }
        
        function closeModal() {
            modal.style.display = "none";
        }
        
        function zoomIn() {
            zoomLevel = Math.min(zoomLevel + 0.25, 3);
            updateImageTransform();
        }
        
        function zoomOut() {
            zoomLevel = Math.max(zoomLevel - 0.25, 0.5);
            updateImageTransform();
        }
        
        function resetZoom() {
            zoomLevel = 1;
            updateImageTransform();
        }
        
        function rotateImage() {
            rotation = (rotation + 90) % 360;
            updateImageTransform();
        }
        
        function updateImageTransform() {
            modalImg.style.transform = `scale(${zoomLevel}) rotate(${rotation}deg)`;
        }
        
        function downloadImage() {
            const a = document.createElement('a');
            a.href = currentImageSrc;
            a.download = modalTitle.textContent.replace(/\s+/g, '_').toLowerCase() + '.jpg';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }
        
        // Close modal when clicking outside the image
        window.onclick = function(event) {
            if (event.target === modal) {
                closeModal();
            }
        }
        
        // Tab switching functionality
        const tabs = document.querySelectorAll('.tab');
        const pendingSection = document.getElementById('pending-clients');
        const approvedSection = document.getElementById('approved-clients');
        
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => {
                // Remove active class from all tabs
                tabs.forEach(t => t.classList.remove('active'));
                
                // Add active class to clicked tab
                tab.classList.add('active');
                
                // Show corresponding section
                if (index === 0) {
                    pendingSection.style.display = 'block';
                    approvedSection.style.display = 'none';
                } else {
                    pendingSection.style.display = 'none';
                    approvedSection.style.display = 'block';
                }
            });
        });
    </script>
</body>
</html>

<script>
// JavaScript for the modal/lightbox functionality with zoom
let currentZoom = 1;
const zoomFactor = 0.2;

function openModal(imgSrc) {
  var modal = document.getElementById("imageModal");
  var modalImg = document.getElementById("modalImg");
  
  // Reset zoom when opening a new image
  currentZoom = 1;
  modalImg.style.transform = `scale(${currentZoom})`;
  
  modal.style.display = "block";
  modalImg.src = imgSrc;
}

function closeModal() {
  document.getElementById("imageModal").style.display = "none";
}

function zoomIn() {
  currentZoom += zoomFactor;
  updateZoom();
}

function zoomOut() {
  if (currentZoom > zoomFactor) {
    currentZoom -= zoomFactor;
    updateZoom();
  }
}

function resetZoom() {
  currentZoom = 1;
  updateZoom();
}

function updateZoom() {
  document.getElementById("modalImg").style.transform = `scale(${currentZoom})`;
}

// Close the modal if user clicks outside of the image
window.onclick = function(event) {
  var modal = document.getElementById("imageModal");
  if (event.target == modal) {
    modal.style.display = "none";
  }
}

// Add mouse wheel zoom support
document.addEventListener('DOMContentLoaded', function() {
  const modalImg = document.getElementById("modalImg");
  modalImg.addEventListener('wheel', function(e) {
    e.preventDefault();
    if (e.deltaY < 0) {
      zoomIn();
    } else {
      zoomOut();
    }
  });
});
</script>

    
    <!-- Export Modal -->
    <div id="exportModal" class="modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2 class="modal-title">Export Selected Workers</h2>
                <span class="modal-close" onclick="closeExportModal()">&times;</span>
            </div>
            <div class="modal-body">
                <p style="margin-bottom: 1.5rem;">Choose the export format for the selected worker(s):</p>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <a href="#" onclick="confirmExport('csv')" class="btn btn-outline" style="display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-file-csv" style="margin-right: 0.5rem;"></i> Export as CSV
                    </a>
                    <a href="#" onclick="confirmExport('excel')" class="btn btn-outline" style="display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-file-excel" style="margin-right: 0.5rem;"></i> Export as Excel
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeExportModal()">Cancel</button>
            </div>
        </div>
    </div>
    
    <script>
        // Show worker details modal
        function viewWorker(workerId) {
            const modal = document.getElementById("workerModal");
            const detailsContainer = document.getElementById("worker-details-container");
            
            // Show the modal
            modal.style.display = "block";
            
            // Load worker details via AJAX
            fetch(`get_worker_details.php?id=${workerId}`)
                .then(response => response.text())
                .then(data => {
                    detailsContainer.innerHTML = data;
                })
                .catch(error => {
                    detailsContainer.innerHTML = `<div class="alert alert-danger">Error loading worker details: ${error}</div>`;
                });
        }
        
        // Close modals
        document.querySelectorAll(".modal-close, .modal-close-btn").forEach(el => {
            el.addEventListener("click", function() {
                document.querySelectorAll(".modal").forEach(modal => {
                    modal.style.display = "none";
                });
            });
        });
        
        // Close modal when clicking outside
        window.addEventListener("click", function(event) {
            document.querySelectorAll(".modal").forEach(modal => {
                if (event.target == modal) {
                    modal.style.display = "none";
                }
            });
        });
        
        // Toggle export menu
        function toggleExportMenu() {
            const menu = document.getElementById("exportMenu");
            menu.style.display = menu.style.display === "none" ? "block" : "none";
        }
        
        // Toggle individual export menu
        function toggleIndividualExport(workerId) {
            const menu = document.getElementById(`exportMenu${workerId}`);
            
            // Close all other export menus first
            document.querySelectorAll('[id^="exportMenu"]').forEach(el => {
                if (el.id !== `exportMenu${workerId}` && el.id !== "exportMenu") {
                    el.style.display = "none";
                }
            });
            
            menu.style.display = menu.style.display === "none" ? "block" : "none";
        }
        
        // Toggle select all checkboxes
        function toggleSelectAll() {
            const selectAllCheckbox = document.getElementById("select-all");
            const workerCheckboxes = document.querySelectorAll(".worker-checkbox");
            
            workerCheckboxes.forEach(checkbox => {
                checkbox.checked = selectAllCheckbox.checked;
            });
            
            updateSelectedCount();
        }
        
        // Update selected count
        function updateSelectedCount() {
            const selectedCount = document.querySelectorAll(".worker-checkbox:checked").length;
            document.getElementById("selected-count").textContent = selectedCount;
        }
        
        // Export selected workers
        function exportSelectedWorkers() {
            const selectedWorkers = document.querySelectorAll(".worker-checkbox:checked");
            
            if (selectedWorkers.length === 0) {
                alert("Please select at least one worker to export.");
                return;
            }
            
            // Show export modal
            document.getElementById("exportModal").style.display = "block";
        }
        
        // Close export modal
        function closeExportModal() {
            document.getElementById("exportModal").style.display = "none";
        }
        
        // Confirm and execute export
        function confirmExport(format) {
            const selectedWorkers = Array.from(document.querySelectorAll(".worker-checkbox:checked")).map(cb => cb.value);
            
            if (selectedWorkers.length === 0) {
                alert("Please select at least one worker to export.");
                return;
            }
            
            // Create a form and submit it
            const form = document.createElement("form");
            form.method = "post";
            form.action = "export_workers.php";
            
            // Add type parameter
            const typeInput = document.createElement("input");
            typeInput.type = "hidden";
            typeInput.name = "type";
            typeInput.value = format;
            form.appendChild(typeInput);
            
            // Add worker IDs
            selectedWorkers.forEach(workerId => {
                const workerInput = document.createElement("input");
                workerInput.type = "hidden";
                workerInput.name = "worker_ids[]";
                workerInput.value = workerId;
                form.appendChild(workerInput);
            });
            
            document.body.appendChild(form);
            form.submit();
            
            // Close the modal
            closeExportModal();
        }
        
        // Close dropdown menus when clicking outside
        document.addEventListener("click", function(event) {
            if (!event.target.closest('.btn-group')) {
                document.querySelectorAll('[id^="exportMenu"]').forEach(el => {
                    el.style.display = "none";
                });
            }
        });
        
        // Initialize
        document.addEventListener("DOMContentLoaded", function() {
            updateSelectedCount();
        });
    </script>
</body>
</html>
<style>
    /* Main container styling */
.client-dashboard {
    max-width: 1200px;
    margin: 0 auto;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Header styling */
.dashboard-header {
    color: #333;
    font-size: 24px;
    font-weight: 600;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #f0f0f0;
}

/* Table styling */
.clients-table {
    width: 100%;
    border-collapse: collapse;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 30px;
}

.clients-table th {
    background-color: #3a7bd5;
    color: white;
    font-weight: 500;
    text-align: left;
    padding: 12px 15px;
}

.clients-table tr {
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s;
}

.clients-table tr:last-child {
    border-bottom: none;
}

.clients-table tr:hover {
    background-color: #f9fafb;
}

.clients-table td {
    padding: 12px 15px;
    vertical-align: middle;
}

/* Client information styling */
.client-name {
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 4px;
}

.client-username {
    color: #718096;
    font-size: 14px;
}

.client-contact, .client-age, .client-address {
    font-size: 14px;
    color: #4a5568;
    margin-bottom: 4px;
}

.address-label, .barangay-label {
    color: #718096;
    font-weight: 500;
}

/* Image styling */
.thumbnail {
    width: 60px;
    height: 60px;
    border-radius: 4px;
    object-fit: cover;
    border: 1px solid #e2e8f0;
    transition: transform 0.2s;
}

.profile-thumbnail {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e2e8f0;
}

.thumbnail:hover {
    transform: scale(1.05);
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.document-cell {
    text-align: center;
}

/* Button styling */
.action-buttons {
    display: flex;
    gap: 8px;
}

.approve-btn, .reject-btn {
    padding: 8px 12px;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 500;
    font-size: 14px;
    border: none;
    display: inline-flex;
    align-items: center;
    transition: all 0.2s;
}

.approve-btn {
    background-color: #48bb78;
    color: white;
}

.approve-btn:hover {
    background-color: #38a169;
}

.reject-btn {
    background-color: #f56565;
    color: white;
}

.reject-btn:hover {
    background-color: #e53e3e;
}

.btn-icon {
    margin-right: 6px;
}

/* Empty state styling */
.empty-state {
    text-align: center;
    padding: 40px;
    background-color: #f7fafc;
    border-radius: 8px;
    color: #718096;
    font-size: 16px;
    border: 1px dashed #cbd5e0;
}

/* Responsive adjustments */
@media (max-width: 992px) {
    .clients-table {
        display: block;
        overflow-x: auto;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}

@media (max-width: 768px) {
    .dashboard-header {
        font-size: 20px;
    }
    
    .clients-table th, 
    .clients-table td {
        padding: 10px;
    }
}
        /* Custom properties */
        :root {
            --primary: #e8505b;
            --primary-dark: #d9303c;
            --secondary: #14b8a6;
            --accent: #ffc639;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #272343;
            --light: #ffffff;
            --gray-100: #f7f7fc;
            --gray-200: #e9e9ef;
            --gray-300: #d1d1db;
            --gray-400: #9e9ea7;
            --gray-500: #6b6b76;
            --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.05), 0 5px 15px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --font-sans: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --radius-sm: 0.25rem;
            --radius: 0.5rem;
            --radius-lg: 1rem;
        }

        /* Global styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--gray-100);
            color: var(--dark);
            line-height: 1.6;
            padding: 40px 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .dashboard-title {
            color: var(--primary);
            font-size: 2rem;
        }

        .dashboard-actions {
            display: flex;
            gap: 1rem;
        }

        .filter-container {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .filter-title {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: var(--gray-500);
        }

        .filter-options {
            display: flex;
            gap: 1rem;
        }

        .filter-option {
            padding: 0.75rem 1.5rem;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
        }

        .filter-option.active {
            background-color: var(--primary);
            color: white;
        }

        .filter-option:not(.active) {
            background-color: var(--gray-200);
            color: var(--gray-500);
        }

        .filter-option:hover:not(.active) {
            background-color: var(--gray-300);
        }

        .alert {
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background-color: rgba(16, 185, 129, 0.1);
            border: 1px solid var(--success);
            color: var(--success);
        }

        .alert-danger {
            background-color: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--danger);
            color: var(--danger);
        }
        
        .card {
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 1.25rem;
            color: var(--primary);
        }

        .card-actions {
            display: flex;
            gap: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: var(--radius);
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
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
            background-color: #0d9668;
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background-color: #dc2626;
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--gray-300);
            color: var(--gray-500);
        }

        .btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn i {
            margin-right: 0.5rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }

        table th {
            background-color: var(--gray-100);
            font-weight: 600;
            color: var(--gray-500);
        }

        table tr:last-child td {
            border-bottom: none;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            text-align: center;
        }

        .badge-pending {
            background-color: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .badge-approved {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .worker-actions {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: var(--radius-sm);
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            color: white;
        }

        .action-btn-view {
            background-color: var(--secondary);
        }

        .action-btn-view:hover {
            background-color: #0e9182;
        }

        .action-btn-approve {
            background-color: var(--success);
        }

        .action-btn-approve:hover {
            background-color: #0d9668;
        }

        .action-btn-delete {
            background-color: var(--danger);
        }

        .action-btn-delete:hover {
            background-color: #dc2626;
        }

        .worker-image {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--gray-200);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 2rem;
            border-radius: var(--radius-lg);
            max-width: 600px;
            position: relative;
            animation: modalFadeIn 0.3s;
        }

        @keyframes modalFadeIn {
            from {transform: translateY(-30px); opacity: 0;}
            to {transform: translateY(0); opacity: 1;}
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-title {
            font-size: 1.5rem;
            color: var(--primary);
        }

        .modal-close {
            cursor: pointer;
            font-size: 1.5rem;
            color: var(--gray-400);
        }

        .modal-body {
            margin-bottom: 1.5rem;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        .worker-detail {
            display: flex;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }

        .worker-profile-pic {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: var(--radius);
            border: 2px solid var(--gray-200);
        }

        .worker-info {
            flex: 1;
        }

        .info-group {
            margin-bottom: 1rem;
        }

        .info-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--gray-500);
            margin-bottom: 0.25rem;
        }

        .info-value {
            font-size: 1rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
        }

        .empty-icon {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: 1rem;
        }

        .empty-title {
            font-size: 1.5rem;
            color: var(--gray-500);
            margin-bottom: 0.5rem;
        }

        .empty-description {
            color: var(--gray-400);
            max-width: 500px;
            margin: 0 auto;
        }
        
        /* New styles for checkboxes and export actions */
        .checkbox-cell {
            width: 40px;
            text-align: center;
        }
        
        .select-all-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: var(--gray-100);
            padding: 0.5rem 1rem;
        }
        
        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background-color: var(--gray-100);
            border-top: 1px solid var(--gray-200);
        }
        
        .selection-info {
            font-size: 0.875rem;
            color: var(--gray-500);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .worker-detail {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .filter-options {
                flex-direction: column;
            }
            
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .dashboard-actions {
                width: 100%;
            }
            
            .btn {
                width: 100%;
            }
        }
        
        /* Custom checkbox style */
        .custom-checkbox {
            position: relative;
            display: inline-block;
            width: 20px;
            height: 20px;
            margin-right: 10px;
            cursor: pointer;
        }
        
        .custom-checkbox input {
            position: absolute;
            opacity: 0;
            cursor: pointer;
            height: 0;
            width: 0;
        }
        
        .checkmark {
            position: absolute;
            top: 0;
            left: 0;
            height: 20px;
            width: 20px;
            background-color: #eee;
            border-radius: 4px;
            transition: all 0.2s ease;
        }
        
        .custom-checkbox:hover input ~ .checkmark {
            background-color: #ccc;
        }
        
        .custom-checkbox input:checked ~ .checkmark {
            background-color: var(--primary);
        }
        
        .checkmark:after {
            content: "";
            position: absolute;
            display: none;
        }
        
        .custom-checkbox input:checked ~ .checkmark:after {
            display: block;
        }
        
        .custom-checkbox .checkmark:after {
            left: 7px;
            top: 3px;
            width: 6px;
            height: 10px;
            border: solid white;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }
    </style>