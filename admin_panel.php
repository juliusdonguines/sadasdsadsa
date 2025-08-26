<?php
// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "capstone";

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Process action if present
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        // Show approval modal instead of immediate approval
        $show_approval_modal = true;
        $assessment_id = $id;
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("DELETE FROM training_assessments WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        session_start();
        $_SESSION['message'] = "Assessment #$id has been rejected and removed.";
        $_SESSION['message_type'] = "error";

        header("Location: admin_panel.php");
        exit();
    } elseif ($action === 'pending') {
        $stmt = $conn->prepare("UPDATE training_assessments SET status = 'pending' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        header("Location: admin_panel.php");
        exit();
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM training_assessments WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        header("Location: admin_panel.php");
        exit();
    }
} elseif (isset($_POST['process_approval'])) {
    $assessment_id = intval($_POST['assessment_id']);
    $schedule_date = $_POST['schedule_date'];
    $schedule_time = $_POST['schedule_time'];
    $trainer = $_POST['trainer'];

    $stmt = $conn->prepare("UPDATE training_assessments SET 
        status = 'approved', 
        scheduled_date = ?, 
        scheduled_time = ?, 
        assigned_trainer = ? 
        WHERE id = ?");
    $stmt->bind_param("sssi", $schedule_date, $schedule_time, $trainer, $assessment_id);
    $stmt->execute();
    $stmt->close();

    session_start();
    $_SESSION['message'] = "Assessment #$assessment_id has been approved and scheduled.";
    $_SESSION['message_type'] = "success";

    header("Location: admin_panel.php");
    exit();
}

// Handle search and filtering
$where_clause = "1=1";
$params = [];
$param_types = "";

// Search by name (and optionally by email or department)
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = "%{$_GET['search']}%";
    $where_clause .= " AND (full_name LIKE ?";
    $params[] = $search;
    $param_types .= "s";

    $check_email = $conn->query("SHOW COLUMNS FROM training_assessments LIKE 'email'");
    if ($check_email->num_rows > 0) {
        $where_clause .= " OR email LIKE ?";
        $params[] = $search;
        $param_types .= "s";
    }

    $check_dept = $conn->query("SHOW COLUMNS FROM training_assessments LIKE 'department'");
    if ($check_dept->num_rows > 0) {
        $where_clause .= " OR department LIKE ?";
        $params[] = $search;
        $param_types .= "s";
    }

    $where_clause .= ")";
}

// Filter by status
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = $_GET['status'];
    $where_clause .= " AND status = ?";
    $params[] = $status;
    $param_types .= "s";
}

// Filter by training type
if (isset($_GET['training']) && !empty($_GET['training'])) {
    $training = $_GET['training'];
    $where_clause .= " AND preferred_training = ?";
    $params[] = $training;
    $param_types .= "s";
}

// Filter by location
if (isset($_GET['location']) && !empty($_GET['location'])) {
    $location = $_GET['location'];
    $where_clause .= " AND location = ?";
    $params[] = $location;
    $param_types .= "s";
}

// Filter by skill level
if (isset($_GET['skill_level']) && !empty($_GET['skill_level'])) {
    $skill_level = $_GET['skill_level'];
    $where_clause .= " AND skill_level = ?";
    $params[] = $skill_level;
    $param_types .= "s";
}

// Pagination setup
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Count total records
$count_sql = "SELECT COUNT(*) as count FROM training_assessments WHERE $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$total_count = $result->fetch_assoc()['count'];
$total_pages = ceil($total_count / $per_page);
$stmt->close();

// Fetch paginated data
$sql = "SELECT * FROM training_assessments WHERE $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);

$params[] = $per_page;
$params[] = $offset;
$param_types .= "ii";

if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$assessments = [];
while ($row = $result->fetch_assoc()) {
    $assessments[] = $row;
}
$stmt->close();

// Distinct filter options
$trainings = [];
$locations = [];
$skill_levels = [];
$trainers = [];

$result = $conn->query("SELECT DISTINCT preferred_training FROM training_assessments ORDER BY preferred_training");
while ($row = $result->fetch_assoc()) {
    $trainings[] = $row['preferred_training'];
}

$result = $conn->query("SELECT DISTINCT location FROM training_assessments ORDER BY location");
while ($row = $result->fetch_assoc()) {
    $locations[] = $row['location'];
}

$result = $conn->query("SELECT DISTINCT skill_level FROM training_assessments ORDER BY skill_level");
while ($row = $result->fetch_assoc()) {
    $skill_levels[] = $row['skill_level'];
}

// Load trainers if trainers table exists
$check_trainers_table = $conn->query("SHOW TABLES LIKE 'trainers'");
if ($check_trainers_table->num_rows > 0) {
    $result = $conn->query("SELECT id, name FROM trainers ORDER BY name");
    while ($row = $result->fetch_assoc()) {
        $trainers[$row['id']] = $row['name'];
    }
} else {
    $trainers = [
        "John Smith" => "John Smith",
        "Maria Rodriguez" => "Maria Rodriguez",
        "David Johnson" => "David Johnson",
        "Sarah Lee" => "Sarah Lee"
    ];
}

// Display session messages
session_start();
$message = isset($_SESSION['message']) ? $_SESSION['message'] : "";
$message_type = isset($_SESSION['message_type']) ? $_SESSION['message_type'] : "";
unset($_SESSION['message'], $_SESSION['message_type']);

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Training Needs Admin Panel</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f6f3ef;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        h1, h2, h3 {
            color: #333;
        }
        .card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #f2f2f2;
        }
        .button {
            background-color: #8d6748;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-right: 5px;
            font-size: 0.9rem;
        }
        .button:hover {
            background-color: #7b5a3e;
        }
        .button-approve {
            background-color: #28a745;
        }
        .button-approve:hover {
            background-color: #218838;
        }
        .button-reject {
            background-color: #dc3545;
        }
        .button-reject:hover {
            background-color: #c82333;
        }
        .button-pending {
            background-color: #ffc107;
            color: #212529;
        }
        .button-pending:hover {
            background-color: #e0a800;
        }
        .button-delete {
            background-color: #6c757d;
        }
        .button-delete:hover {
            background-color: #5a6268;
        }
        .status-dot {
            height: 10px;
            width: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .status-pending {
            background-color: #ffc107;
        }
        .status-approved {
            background-color: #28a745;
        }
        .status-rejected {
            background-color: #dc3545;
        }
        .filters {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .filter-item {
            margin-bottom: 10px;
        }
        .filter-item label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .filter-item select, .filter-item input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .search-box {
            display: flex;
            margin-bottom: 20px;
        }
        .search-box input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px 0 0 4px;
        }
        .search-box button {
            padding: 10px 15px;
            background: #8d6748;
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            cursor: pointer;
        }
        .search-box button:hover {
            background: #7b5a3e;
        }
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        .pagination a {
            color: black;
            padding: 8px 16px;
            text-decoration: none;
            transition: background-color .3s;
            border: 1px solid #ddd;
            margin: 0 4px;
        }
        .pagination a.active {
            background-color: #8d6748;
            color: white;
            border: 1px solid #8d6748;
        }
        .pagination a:hover:not(.active) {
            background-color: #ddd;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 500px;
            border-radius: 8px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
        .actions {
            white-space: nowrap;
        }
        .detail-row {
            display: flex;
            margin-bottom: 10px;
        }
        .detail-label {
            font-weight: bold;
            width: 150px;
        }
        .detail-value {
            flex: 1;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-group textarea {
            height: 100px;
        }
        .form-row {
            display: flex;
            gap: 15px;
        }
        .form-row .form-group {
            flex: 1;
        }
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Training Needs Admin Panel</h1>
            <div>
            </div>
        </div>
        
        <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $message_type ?>">
            <?= $message ?>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Manage Training Assessments</h2>
            
            <!-- Search and Filters -->
            <form action="" method="GET">
                <div class="search-box">
                </div>
                
                <div class="filters">
                    <div class="filter-item">
                        <label for="status">Status</label>
                        <select name="status" id="status" onchange="this.form.submit()">
                            <option value="">All Statuses</option>
                            <option value="pending" <?= (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="approved" <?= (isset($_GET['status']) && $_GET['status'] === 'approved') ? 'selected' : '' ?>>Approved</option>
                            <option value="rejected" <?= (isset($_GET['status']) && $_GET['status'] === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>
                    
                    <div class="filter-item">
                        <label for="training">Training Type</label>
                        <select name="training" id="training" onchange="this.form.submit()">
                            <option value="">All Trainings</option>
                            <?php foreach ($trainings as $training): ?>
                                <option value="<?= htmlspecialchars($training) ?>" <?= (isset($_GET['training']) && $_GET['training'] === $training) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($training) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-item">
                        <label for="location">Location</label>
                        <select name="location" id="location" onchange="this.form.submit()">
                            <option value="">All Locations</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= htmlspecialchars($location) ?>" <?= (isset($_GET['location']) && $_GET['location'] === $location) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($location) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-item">
                        <label for="skill_level">Skill Level</label>
                        <select name="skill_level" id="skill_level" onchange="this.form.submit()">
                            <option value="">All Skill Levels</option>
                            <?php foreach ($skill_levels as $level): ?>
                                <option value="<?= htmlspecialchars($level) ?>" <?= (isset($_GET['skill_level']) && $_GET['skill_level'] === $level) ? 'selected' : '' ?>>
                                    <?= ucfirst(htmlspecialchars($level)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>
            
      <!-- Assessment Table -->
<table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Location</th>
            <th>Training</th>
            <th>Skill Level</th>
            <th>Status</th>
            <th>Submitted</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($assessments)): ?>
            <tr>
                <td colspan="7" style="text-align: center; padding: 20px;">No assessments found.</td>
            </tr>
        <?php endif; ?>

        <?php foreach ($assessments as $assessment): ?>
            <tr>
                <td><?= htmlspecialchars($assessment['full_name']) ?></td>
                <td><?= htmlspecialchars($assessment['location']) ?></td>
                <td><?= htmlspecialchars($assessment['preferred_training']) ?></td>
                <td><?= ucfirst(htmlspecialchars($assessment['skill_level'])) ?></td>
                <td>
                    <span class="status-dot status-<?= $assessment['status'] ?>"></span>
                    <?= ucfirst($assessment['status']) ?>
                </td>
                <td><?= date('M d, Y', strtotime($assessment['created_at'])) ?></td>
                <td class="actions">
                    <button class="button" onclick="showDetails(
                        '<?= htmlspecialchars(addslashes($assessment['full_name'])) ?>',
                        '<?= htmlspecialchars(addslashes($assessment['location'])) ?>',
                        '<?= htmlspecialchars(addslashes($assessment['preferred_training'])) ?>',
                        '<?= htmlspecialchars(addslashes($assessment['skill_level'])) ?>',
                        '<?= isset($assessment['training_reason']) ? htmlspecialchars(addslashes($assessment['training_reason'])) : '' ?>',
                        '<?= isset($assessment['additional_comments']) ? htmlspecialchars(addslashes($assessment['additional_comments'])) : '' ?>',
                        '<?= $assessment['status'] ?>',
                        '<?= date('M d, Y', strtotime($assessment['created_at'])) ?>',
                        <?= $assessment['id'] ?>
                    )">View</button>
                    <button class="button button-approve" onclick="showApprovalModal(<?= $assessment['id'] ?>, '<?= htmlspecialchars(addslashes($assessment['full_name'])) ?>')">Approve</button>
                    <a href="?action=reject&id=<?= $assessment['id'] ?>" class="button button-reject" onclick="return confirm('Are you sure you want to reject and delete this assessment?')">Reject</a>
                    <a href="?action=pending&id=<?= $assessment['id'] ?>" class="button button-pending">Pending</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?><?= isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '' ?><?= isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : '' ?><?= isset($_GET['training']) ? '&training=' . urlencode($_GET['training']) : '' ?><?= isset($_GET['location']) ? '&location=' . urlencode($_GET['location']) : '' ?><?= isset($_GET['skill_level']) ? '&skill_level=' . urlencode($_GET['skill_level']) : '' ?>">&laquo;</a>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    if ($start_page > 1) {
                        echo '<a href="?page=1' . (isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '') . (isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : '') . (isset($_GET['training']) ? '&training=' . urlencode($_GET['training']) : '') . (isset($_GET['location']) ? '&location=' . urlencode($_GET['location']) : '') . (isset($_GET['skill_level']) ? '&skill_level=' . urlencode($_GET['skill_level']) : '') . '">1</a>';
                        if ($start_page > 2) {
                            echo '<span>...</span>';
                        }
                    }
                    
                    for ($i = $start_page; $i <= $end_page; $i++) {
                        echo '<a href="?page=' . $i . (isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '') . (isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : '') . (isset($_GET['training']) ? '&training=' . urlencode($_GET['training']) : '') . (isset($_GET['location']) ? '&location=' . urlencode($_GET['location']) : '') . (isset($_GET['skill_level']) ? '&skill_level=' . urlencode($_GET['skill_level']) : '') . '"' . ($page == $i ? ' class="active"' : '') . '>' . $i . '</a>';
                    }
                    
                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<span>...</span>';
                        }
                        echo '<a href="?page=' . $total_pages . (isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '') . (isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : '') . (isset($_GET['training']) ? '&training=' . urlencode($_GET['training']) : '') . (isset($_GET['location']) ? '&location=' . urlencode($_GET['location']) : '') . (isset($_GET['skill_level']) ? '&skill_level=' . urlencode($_GET['skill_level']) : '') . '">' . $total_pages . '</a>';
                    }
                    ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?><?= isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : '' ?><?= isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : '' ?><?= isset($_GET['training']) ? '&training=' . urlencode($_GET['training']) : '' ?><?= isset($_GET['location']) ? '&location=' . urlencode($_GET['location']) : '' ?><?= isset($_GET['skill_level']) ? '&skill_level=' . urlencode($_GET['skill_level']) : '' ?>">&raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('detailsModal')">&times;</span>
            <h2>Assessment Details</h2>
            <div id="assessmentDetails">
                <div class="detail-row">
                    <div class="detail-label">Full Name:</div>
                    <div class="detail-value" id="detail-name"></div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Location:</div>
                    <div class="detail-value" id="detail-location"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Preferred Training:</div>
                    <div class="detail-value" id="detail-training"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Skill Level:</div>
                    <div class="detail-value" id="detail-skill"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Status:</div>
                    <div class="detail-value" id="detail-status"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Submitted:</div>
                    <div class="detail-value" id="detail-date"></div>
                </div>
                <div class="detail-row" id="reason-row">
                    <div class="detail-label">Training Reason:</div>
                    <div class="detail-value" id="detail-reason"></div>
                </div>
                <div class="detail-row" id="comments-row">
                    <div class="detail-label">Additional Comments:</div>
                    <div class="detail-value" id="detail-comments"></div>
                </div>
            </div>
            <div style="margin-top: 20px; text-align: right;">
            <button class="button button-approve" onclick="showApprovalModal(document.getElementById('detail-id').textContent, document.getElementById('detail-name').textContent)">Approve</button>
                <a href="?action=reject&id=" id="detail-reject-link" class="button button-reject" onclick="return confirm('Are you sure you want to reject and delete this assessment?')">Reject</a>
                <a href="?action=pending&id=" id="detail-pending-link" class="button button-pending">Pending</a>
                <a href="?action=delete&id=" id="detail-delete-link" class="button button-delete" onclick="return confirm('Are you sure you want to delete this assessment?')">Delete</a>
            </div>
        </div>
    </div>
    
    <!-- Approval Modal -->
    <div id="approvalModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('approvalModal')">&times;</span>
            <h2>Schedule Training for <span id="approval-name"></span></h2>
            <form action="" method="POST">
                <input type="hidden" name="assessment_id" id="approval-id">
                <input type="hidden" name="process_approval" value="1">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="schedule_date">Schedule Date</label>
                        <input type="date" id="schedule_date" name="schedule_date" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label for="schedule_time">Schedule Time</label>
                        <input type="time" id="schedule_time" name="schedule_time" required>
                    </div>
                </div>
                
    
                <div class="form-row">
                    <div class="form-group">
                        <label for="municipality">Municipality/City</label>
                        <select id="municipality" name="municipality" required onchange="updateBarangays()">
                            <option value="">Select Municipality/City</option>
                            <option value="Alaminos">Alaminos</option>
                            <option value="Bay">Bay</option>
                            <option value="Biñan">Biñan</option>
                            <option value="Cabuyao">Cabuyao</option>
                            <option value="Calamba">Calamba</option>
                            <option value="Los Baños">Los Baños</option>
                            <option value="Santa Rosa">Santa Rosa</option>
                            <!-- Add other municipalities as needed -->
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="barangay">Barangay</label>
                        <select id="barangay" name="trainer" required>
                            <option value="">Select Barangay</option>
                            <!-- Options will be populated by JavaScript -->
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="approval_notes">Notes (optional)</label>
                    <textarea id="approval_notes" name="approval_notes" placeholder="Any special instructions or notes for this training..."></textarea>
                </div>
                
                <div style="text-align: right; margin-top: 20px;">
                    <button type="button" class="button" onclick="closeModal('approvalModal')">Cancel</button>
                    <button type="submit" class="button button-approve">Schedule & Approve</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Object containing barangays per city/municipality
    const barangayData = { /* ... existing barangayData ... */ };

    function updateBarangays() {
        const municipalitySelect = document.getElementById('municipality');
        const barangaySelect = document.getElementById('barangay');

        barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
        const selectedMunicipality = municipalitySelect.value;

        if (selectedMunicipality && barangayData[selectedMunicipality]) {
            barangayData[selectedMunicipality].forEach(barangay => {
                const option = document.createElement('option');
                option.value = barangay;
                option.textContent = barangay;
                barangaySelect.appendChild(option);
            });
        }
    }

    // Show the details modal with updated parameters (no ID, email, department)
    function showDetails(name, location, training, skill, reason, comments, status, date, id) {
        document.getElementById('detail-name').textContent = name;
        document.getElementById('detail-location').textContent = location;
        document.getElementById('detail-training').textContent = training;
        document.getElementById('detail-skill').textContent = ucfirst(skill);
        document.getElementById('detail-status').textContent = ucfirst(status);
        document.getElementById('detail-date').textContent = date;

        if (reason) {
            document.getElementById('detail-reason').textContent = reason;
            document.getElementById('reason-row').style.display = '';
        } else {
            document.getElementById('reason-row').style.display = 'none';
        }

        if (comments) {
            document.getElementById('detail-comments').textContent = comments;
            document.getElementById('comments-row').style.display = '';
        } else {
            document.getElementById('comments-row').style.display = 'none';
        }

        document.getElementById('detail-reject-link').href = '?action=reject&id=' + id;
        document.getElementById('detail-pending-link').href = '?action=pending&id=' + id;
        document.getElementById('detail-delete-link').href = '?action=delete&id=' + id;

        document.getElementById('detailsModal').style.display = 'block';
    }

    function showApprovalModal(id, name) {
        document.getElementById('approval-id').value = id;
        document.getElementById('approval-name').textContent = name;

        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.getElementById('schedule_date').value = tomorrow.toISOString().split('T')[0];
        document.getElementById('schedule_time').value = '10:00';

        document.getElementById('approvalModal').style.display = 'block';
        closeModal('detailsModal');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    function ucfirst(string) {
        return string.charAt(0).toUpperCase() + string.slice(1);
    }

    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }

    <?php if (isset($show_approval_modal) && $show_approval_modal): ?>
    window.onload = function() {
        const id = <?= $assessment_id ?>;
        const rows = document.querySelectorAll('table tbody tr');
        let name = '';

        for (let i = 0; i < rows.length; i++) {
            const cells = rows[i].querySelectorAll('td');
            if (cells.length > 0 && rows[i].innerHTML.includes("showApprovalModal(" + id)) {
                name = cells[0].textContent;
                break;
            }
        }

        showApprovalModal(id, name);
    };
    <?php endif; ?>
</script>

</body>
</html>