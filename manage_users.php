<?php
session_start();
include('db.php'); // Database connection

// Delete User
if (isset($_GET['delete'])) {
    $user_type = $_GET['type'];
    $user_id = intval($_GET['id']);

    $table = ($user_type === 'client') ? 'clients' : 'workers';
    $delete_sql = "DELETE FROM $table WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    echo "<script>alert('User deleted successfully.'); window.location='manage_users.php';</script>";
}

// Fetch clients
$client_sql = "SELECT * FROM clients";
$client_result = $conn->query($client_sql);

// Fetch workers
$worker_sql = "SELECT * FROM workers";
$worker_result = $conn->query($worker_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
:root {
  --primary: #6a4028;
  --primary-light: #8b5e3c;
  --primary-dark: #4d2e1d;
  --secondary: #3498db;
  --light: #f8f9fa;
  --dark: #343a40;
  --success: #28a745;
  --danger: #dc3545;
  --warning: #ffc107;
  --gray-100: #f8f9fa;
  --gray-200: #e9ecef;
  --gray-300: #dee2e6;
  --gray-600: #6c757d;
  --gray-900: #212529;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  background-color: var(--gray-100);
  color: var(--gray-900);
  line-height: 1.6;
}

/* Dashboard Header */
.dashboard-header {
  background-color: white;
  padding: 1.25rem 1.5rem;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
  position: sticky;
  top: 0;
  z-index: 100;
}

.dashboard-title {
  color: var(--primary);
  font-size: 1.5rem;
  font-weight: 600;
}

.add-user-btn {
  background-color: var(--primary);
  color: white;
  border: none;
  padding: 0.6rem 1rem;
  border-radius: 0.375rem;
  font-weight: 500;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  transition: all 0.2s;
}

.add-user-btn:hover {
  background-color: var(--primary-dark);
  transform: translateY(-1px);
}

/* Container */
.container {
  width: 100%;
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 1rem 2rem;
}

/* Tabs */
.tabs {
  display: flex;
  border-bottom: 2px solid var(--gray-200);
  margin-bottom: 1.25rem;
  overflow-x: auto;
  scrollbar-width: none;
  -ms-overflow-style: none;
  white-space: nowrap;
}

.tabs::-webkit-scrollbar {
  display: none;
}

.tab {
  padding: 0.75rem 1.25rem;
  font-weight: 500;
  cursor: pointer;
  border-bottom: 3px solid transparent;
  color: var(--gray-600);
  transition: all 0.3s;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-shrink: 0;
}

.tab i {
  font-size: 0.9rem;
}

.tab.active {
  color: var(--primary);
  border-bottom-color: var(--primary);
}

.tab:hover:not(.active) {
  color: var(--primary-light);
  background-color: rgba(106, 64, 40, 0.05);
}

.tab-content {
  display: none;
}

.tab-content.active {
  display: block;
  animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

/* Cards */
.card {
  background-color: white;
  border-radius: 0.5rem;
  box-shadow: 0 2px 12px rgba(0,0,0,0.05);
  overflow: hidden;
  margin-bottom: 1.5rem;
}

.card-header {
  background-color: white;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--gray-200);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
}

.card-title {
  font-size: 1.125rem;
  font-weight: 600;
  color: var(--primary);
  display: flex;
  align-items: center;
  gap: 0.625rem;
}

.card-title i {
  color: var(--primary-light);
}

.card-body {
  padding: 0;
}

/* Search bar */
.search-bar {
  display: flex;
  align-items: center;
  position: relative;
  min-width: 200px;
}

.search-input {
  padding: 0.5rem 1rem 0.5rem 2.25rem;
  border: 1px solid var(--gray-300);
  border-radius: 0.375rem;
  font-size: 0.875rem;
  width: 100%;
  transition: all 0.2s;
}

.search-input:focus {
  outline: none;
  border-color: var(--primary-light);
  box-shadow: 0 0 0 3px rgba(106, 64, 40, 0.1);
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  color: var(--gray-600);
  pointer-events: none;
}

/* Tables */
.table-responsive {
  width: 100%;
  overflow-x: auto;
  scrollbar-width: thin;
  scrollbar-color: var(--gray-300) transparent;
}

.table-responsive::-webkit-scrollbar {
  height: 8px;
}

.table-responsive::-webkit-scrollbar-track {
  background: transparent;
}

.table-responsive::-webkit-scrollbar-thumb {
  background-color: var(--gray-300);
  border-radius: 20px;
}

table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  font-size: 0.875rem;
  min-width: 600px;
}

thead {
  position: sticky;
  top: 0;
  z-index: 10;
}

th {
  text-align: left;
  padding: 0.75rem 0.5rem;
  background-color: var(--light);
  color: var(--gray-600);
  font-weight: 600;
  border-bottom: 1px solid var(--gray-300);
  white-space: nowrap;
  font-size: 0.8125rem;
}

td {
  padding: 0.75rem 0.5rem;
  border-bottom: 1px solid var(--gray-200);
  vertical-align: middle;
  font-size: 0.8125rem;
}

tr:last-child td {
  border-bottom: none;
}

tbody tr {
  transition: all 0.2s;
}

tbody tr:hover {
  background-color: rgba(106, 64, 40, 0.03);
}

/* User info styles */
.user-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 180px;
}

.user-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid white;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  flex-shrink: 0;
}

.user-details {
  min-width: 0;
  flex: 1;
}

.user-name {
  font-weight: 500;
  margin-bottom: 0.125rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-username {
  color: var(--gray-600);
  font-size: 0.75rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Badges */
.badge {
  display: inline-block;
  padding: 0.25rem 0.625rem;
  border-radius: 50px;
  font-size: 0.75rem;
  font-weight: 500;
  line-height: 1;
  white-space: nowrap;
}

.badge-success {
  background-color: rgba(40, 167, 69, 0.1);
  color: var(--success);
}

.badge-primary {
  background-color: rgba(106, 64, 40, 0.1);
  color: var(--primary);
}

.badge-secondary {
  background-color: var(--gray-200);
  color: var(--gray-600);
}

/* Buttons */
.action-cell {
  white-space: nowrap;
  text-align: center;
  min-width: 120px;
}

.btn {
  padding: 0.375rem 0.5rem;
  border-radius: 0.375rem;
  font-size: 0.75rem;
  font-weight: 500;
  cursor: pointer;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  transition: all 0.2s;
  border: none;
  margin: 0.125rem;
}

.btn-edit {
  background-color: rgba(52, 152, 219, 0.1);
  color: var(--secondary);
}

.btn-edit:hover {
  background-color: rgba(52, 152, 219, 0.2);
  transform: translateY(-1px);
}

.btn-delete {
  background-color: #dc3545;
  color: white;
  font-weight: 500;
  box-shadow: 0 2px 4px rgba(220, 53, 69, 0.2);
}

.btn-delete:hover {
  background-color: #c82333;
  transform: translateY(-1px);
  box-shadow: 0 4px 6px rgba(220, 53, 69, 0.25);
}

.btn-delete:active {
  transform: translateY(0);
  box-shadow: 0 1px 2px rgba(220, 53, 69, 0.2);
}

.btn-delete:focus {
  outline: none;
  box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.3);
}

/* Document links */
.document-link, .file-link {
  display: inline-flex;
  align-items: center;
  padding: 0.35rem 0.6rem;
  background-color: rgba(59, 130, 246, 0.1);
  color: #3b82f6;
  border-radius: 0.375rem;
  text-decoration: none;
  font-size: 0.75rem;
  font-weight: 500;
  transition: all 0.2s ease;
  white-space: nowrap;
  gap: 0.375rem;
}

.document-link:hover, .file-link:hover {
  background-color: rgba(59, 130, 246, 0.2);
  transform: translateY(-1px);
}

.document-missing {
  display: inline-flex;
  align-items: center;
  color: #9ca3af;
  font-size: 0.75rem;
  white-space: nowrap;
  gap: 0.25rem;
}

.document-missing i {
  color: #ef4444;
}

/* Empty state */
.empty-state {
  padding: 2.5rem;
  text-align: center;
  color: var(--gray-600);
}

.empty-icon {
  font-size: 3rem;
  color: var(--gray-300);
  margin-bottom: 0.9375rem;
}

.empty-state p {
  margin-bottom: 0.5rem;
}

/* Fee display */
.fee {
  font-weight: 600;
  color: var(--primary);
  white-space: nowrap;
}

/* Contact info */
.contact-info {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 120px;
}

/* Workers table specific styles */
#workers-tab table {
  min-width: 1200px;
}

/* Responsive Design */
@media screen and (max-width: 1400px) {
  .container {
    max-width: 100%;
    padding: 0 0.75rem 2rem;
  }
}

@media screen and (max-width: 1200px) {
  .dashboard-header {
    padding: 1rem;
  }
  
  .dashboard-title {
    font-size: 1.375rem;
  }
  
  #workers-tab table {
    min-width: 1000px;
  }
  
  .user-info {
    min-width: 160px;
  }
  
  .user-avatar {
    width: 35px;
    height: 35px;
  }
}

@media screen and (max-width: 992px) {
  .container {
    padding: 0 0.5rem 1.5rem;
  }
  
  .card-header {
    flex-direction: column;
    align-items: stretch;
    gap: 0.75rem;
  }
  
  .search-bar {
    width: 100%;
    min-width: unset;
  }
  
  table {
    min-width: 700px;
  }
  
  #workers-tab table {
    min-width: 900px;
  }
  
  th, td {
    padding: 0.5rem 0.375rem;
  }
  
  .user-info {
    min-width: 140px;
  }
  
  .contact-info {
    max-width: 100px;
  }
}

@media screen and (max-width: 768px) {
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.875rem 0.75rem;
  }
  
  .dashboard-title {
    font-size: 1.25rem;
  }
  
  .container {
    padding: 0 0.375rem 1rem;
  }
  
  .card-title {
    font-size: 1rem;
  }
  
  .tabs {
    margin-bottom: 1rem;
  }
  
  .tab {
    padding: 0.625rem 0.875rem;
    font-size: 0.875rem;
  }
  
  table {
    min-width: 600px;
  }
  
  #workers-tab table {
    min-width: 800px;
  }
  
  th, td {
    padding: 0.5rem 0.25rem;
    font-size: 0.75rem;
  }
  
  .user-info {
    min-width: 120px;
    gap: 0.5rem;
  }
  
  .user-avatar {
    width: 30px;
    height: 30px;
  }
  
  .user-name {
    font-size: 0.8125rem;
  }
  
  .user-username {
    font-size: 0.6875rem;
  }
  
  .btn {
    padding: 0.25rem 0.375rem;
    font-size: 0.6875rem;
    gap: 0.125rem;
  }
  
  .btn i {
    font-size: 0.75rem;
  }
  
  .action-cell {
    min-width: 100px;
  }
  
  .document-link, .file-link {
    padding: 0.25rem 0.375rem;
    font-size: 0.6875rem;
    gap: 0.25rem;
  }
  
  .badge {
    font-size: 0.6875rem;
    padding: 0.1875rem 0.5rem;
  }
  
  .contact-info {
    max-width: 80px;
    font-size: 0.75rem;
  }
  
  .fee {
    font-size: 0.75rem;
  }
}

@media screen and (max-width: 576px) {
  .dashboard-header {
    padding: 0.75rem 0.5rem;
  }
  
  .dashboard-title {
    font-size: 1.125rem;
  }
  
  .container {
    padding: 0 0.25rem 0.75rem;
  }
  
  .card {
    border-radius: 0.375rem;
    margin-bottom: 1rem;
  }
  
  .card-header {
    padding: 0.75rem;
  }
  
  .card-title {
    font-size: 0.9375rem;
    gap: 0.375rem;
  }
  
  .tabs {
    margin-bottom: 0.75rem;
  }
  
  .tab {
    padding: 0.5rem 0.625rem;
    font-size: 0.8125rem;
  }
  
  table {
    min-width: 500px;
  }
  
  #workers-tab table {
    min-width: 700px;
  }
  
  th, td {
    padding: 0.375rem 0.1875rem;
    font-size: 0.6875rem;
  }
  
  .user-info {
    min-width: 100px;
    gap: 0.375rem;
  }
  
  .user-avatar {
    width: 28px;
    height: 28px;
  }
  
  .user-name {
    font-size: 0.75rem;
  }
  
  .user-username {
    font-size: 0.625rem;
  }
  
  .btn {
    padding: 0.1875rem 0.25rem;
    font-size: 0.625rem;
  }
  
  .btn i {
    font-size: 0.6875rem;
  }
  
  .action-cell {
    min-width: 80px;
  }
  
  .document-link, .file-link {
    padding: 0.1875rem 0.25rem;
    font-size: 0.625rem;
  }
  
  .document-link span, .file-link span {
    display: none;
  }
  
  .badge {
    font-size: 0.625rem;
    padding: 0.125rem 0.375rem;
  }
  
  .contact-info {
    max-width: 70px;
    font-size: 0.6875rem;
  }
  
  .fee {
    font-size: 0.6875rem;
  }
  
  .empty-state {
    padding: 1.5rem 0.75rem;
  }
  
  .empty-icon {
    font-size: 2rem;
    margin-bottom: 0.5rem;
  }
  
  .empty-state p {
    font-size: 0.875rem;
  }
}

@media screen and (max-width: 400px) {
  .dashboard-title {
    font-size: 1rem;
  }
  
  .tab {
    padding: 0.4375rem 0.5rem;
    font-size: 0.75rem;
  }
  
  table {
    min-width: 450px;
  }
  
  #workers-tab table {
    min-width: 600px;
  }
  
  .user-info {
    min-width: 90px;
  }
  
  .user-name, .user-username {
    font-size: 0.6875rem;
  }
  
  .contact-info {
    max-width: 60px;
  }
}

/* Animation */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

.card {
  animation: fadeIn 0.4s ease-out;
}

/* Better focus styles for accessibility */
.btn:focus, .tab:focus, .search-input:focus {
  outline: none;
  box-shadow: 0 0 0 3px rgba(106, 64, 40, 0.25);
}

/* Status indicator for documents */
.status-indicator {
  display: inline-block;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  margin-right: 0.5rem;
}

.status-success {
  background-color: var(--success);
}

.status-danger {
  background-color: var(--danger);
}
/* Back button */
.back-button {
    display: inline-block;
    margin: 10px 20px;
    padding: 10px 20px;
    background-color: var(--primary);
    color: white;
    border-radius: 6px;
    text-decoration: none;
    font-weight: bold;
    transition: background-color 0.2s ease;
}

.back-button:hover {
    background-color: var(--primary-dark);
}

    </style>
</head>
<body>
    <header class="dashboard-header">
        <h1 class="dashboard-title">User Management Dashboard</h1>
    </header>
    
    <div class="container">
        <div class="tabs">
            <div class="tab active" data-tab="clients">
                <i class="fas fa-user"></i> Clients
            </div>
            <div class="tab" data-tab="workers">
                <i class="fas fa-hard-hat"></i> Workers
            </div>
        </div>
        
        <!-- Clients Tab -->
        <div class="tab-content active" id="clients-tab">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-users"></i> Client Directory
                    </h2>
                    <div class="search-bar">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" placeholder="Search clients..." id="client-search">
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Client</th>
                                    <th>Barangay</th>
                                    <th>Contact</th>
                                    <th>Valid ID</th>
                                    <th>Barangay Clearance</th>
                                    <th>Age</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="client-table-body">
                                <?php if ($client_result->num_rows > 0): ?>
                                    <?php while ($client = $client_result->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?php echo $client['id']; ?></td>
                                            <td>
                                                <div class="user-info">
                                                    <img src="uploads/<?php echo htmlspecialchars($client['picture']); ?>" alt="<?php echo htmlspecialchars($client['full_name']); ?>" class="user-avatar">
                                                    <div class="user-details">
                                                        <div class="user-name"><?php echo htmlspecialchars($client['full_name']); ?></div>
                                                        <div class="user-username">@<?php echo htmlspecialchars($client['username']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary">
                                                    <?php echo htmlspecialchars($client['begy']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="contact-info">
                                                    <?php echo htmlspecialchars($client['contact_num']); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($client['id_picture']): ?>
                                                    <a href="uploads/<?php echo htmlspecialchars($client['id_picture']); ?>" target="_blank" class="document-link">
                                                        <i class="fas fa-id-card"></i>
                                                        <span>View ID</span>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="document-missing">
                                                        <i class="fas fa-times-circle"></i> <span>Not uploaded</span>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($client['barangay_clearance']): ?>
                                                    <a href="uploads/<?php echo htmlspecialchars($client['barangay_clearance']); ?>" target="_blank" class="document-link">
                                                        <i class="fas fa-file-alt"></i>
                                                        <span>View Clearance</span>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="document-missing">
                                                        <i class="fas fa-times-circle"></i> <span>Not uploaded</span>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($client['age']); ?></td>
                                            <td class="action-cell">
                                                <a href="edit_user.php?type=client&id=<?php echo $client['id']; ?>" class="btn btn-edit">
                                                    <i class="fas fa-edit"></i> <span>Edit</span>
                                                </a>
                                                <a href="?delete=1&type=client&id=<?php echo $client['id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this client?');">
                                                    <i class="fas fa-trash-alt"></i> <span>Delete</span>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <div class="empty-icon">
                                                    <i class="fas fa-users-slash"></i>
                                                </div>
                                                <p>No clients found in the system.</p>
                                                <p>Add a client to get started.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Workers Tab -->
        <div class="tab-content" id="workers-tab">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-hard-hat"></i> Worker Directory
                    </h2>
                    <div class="search-bar">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" class="search-input" placeholder="Search workers..." id="worker-search">
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Worker</th>
                                    <th>Barangay</th>
                                    <th>Service Fee</th>
                                    <th>Contact</th>
                                    <th>Resume</th>
                                    <th>Barangay CLR</th>
                                    <th>Medical Test</th>
                                    <th>Age</th>
                                    <th>Gender</th>
                                    <th>DOB</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="worker-table-body">
                                <?php if ($worker_result->num_rows > 0): ?>
                                    <?php while ($worker = $worker_result->fetch_assoc()): ?>
                                        <tr>
                                            <td>#<?php echo $worker['id']; ?></td>
                                            <td>
                                                <div class="user-info">
                                                    <img src="uploads/<?php echo htmlspecialchars($worker['picture']); ?>" alt="<?php echo htmlspecialchars($worker['full_name']); ?>" class="user-avatar">
                                                    <div class="user-details">
                                                        <div class="user-name"><?php echo htmlspecialchars($worker['full_name']); ?></div>
                                                        <div class="user-username">@<?php echo htmlspecialchars($worker['username']); ?></div>
                                                        </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary">
                                                    <?php echo htmlspecialchars($worker['begy']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="fee">₱<?php echo number_format($worker['service_fee'], 2); ?></span>
                                            </td>
                                            <td>
                                                <div class="contact-info">
                                                    <?php echo htmlspecialchars($worker['contact_num']); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($worker['resume']): ?>
                                                    <a href="uploads/<?php echo htmlspecialchars($worker['resume']); ?>" target="_blank" class="file-link">
                                                        <i class="fas fa-file-alt"></i>
                                                        <span>View Resume</span>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="document-missing">
                                                        <i class="fas fa-times-circle"></i> <span>Not uploaded</span>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($worker['barangay_clearance']): ?>
                                                    <a href="uploads/<?php echo htmlspecialchars($worker['barangay_clearance']); ?>" target="_blank" class="document-link">
                                                        <i class="fas fa-file-alt"></i>
                                                        <span>View Clearance</span>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="document-missing">
                                                        <i class="fas fa-times-circle"></i> <span>Not uploaded</span>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($worker['drug_test_clearance']): ?>
                                                    <a href="uploads/<?php echo htmlspecialchars($worker['drug_test_clearance']); ?>" target="_blank" class="document-link">
                                                        <i class="fas fa-file-medical"></i>
                                                        <span>View Medical</span>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="document-missing">
                                                        <i class="fas fa-times-circle"></i> <span>Not uploaded</span>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($worker['age']); ?></td>
                                            <td>
                                                <span class="badge badge-secondary">
                                                    <?php echo htmlspecialchars($worker['gender']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($worker['date_of_birth'])); ?></td>
                                            <td class="action-cell">
                                                <a href="edit_user.php?type=worker&id=<?php echo $worker['id']; ?>" class="btn btn-edit">
                                                    <i class="fas fa-edit"></i> <span>Edit</span>
                                                </a>
                                                <a href="?delete=1&type=worker&id=<?php echo $worker['id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this worker?');">
                                                    <i class="fas fa-trash-alt"></i> <span>Delete</span>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="12">
                                            <div class="empty-state">
                                                <div class="empty-icon">
                                                    <i class="fas fa-hard-hat"></i>
                                                </div>
                                                <p>No workers found in the system.</p>
                                                <p>Add a worker to get started.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Back to Home Button -->
<div style="text-align: center;">
    <a href="admin_dashboard.php" class="back-button"><i class="fas fa-arrow-left"></i> Back to Home</a>
</div>


    <script>
        // Tab switching functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const targetTab = this.getAttribute('data-tab');
                    
                    // Remove active class from all tabs and contents
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    
                    // Add active class to clicked tab and corresponding content
                    this.classList.add('active');
                    document.getElementById(targetTab + '-tab').classList.add('active');
                });
            });
            
            // Search functionality for clients
            const clientSearch = document.getElementById('client-search');
            const clientTableBody = document.getElementById('client-table-body');
            
            if (clientSearch && clientTableBody) {
                clientSearch.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const rows = clientTableBody.querySelectorAll('tr');
                    
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        let found = false;
                        
                        cells.forEach(cell => {
                            if (cell.textContent.toLowerCase().includes(searchTerm)) {
                                found = true;
                            }
                        });
                        
                        if (found || searchTerm === '') {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                });
            }
            
            // Search functionality for workers
            const workerSearch = document.getElementById('worker-search');
            const workerTableBody = document.getElementById('worker-table-body');
            
            if (workerSearch && workerTableBody) {
                workerSearch.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const rows = workerTableBody.querySelectorAll('tr');
                    
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        let found = false;
                        
                        cells.forEach(cell => {
                            if (cell.textContent.toLowerCase().includes(searchTerm)) {
                                found = true;
                            }
                        });
                        
                        if (found || searchTerm === '') {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                });
            }
            
            // Enhanced delete confirmation
            const deleteButtons = document.querySelectorAll('.btn-delete');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const userType = this.href.includes('type=client') ? 'client' : 'worker';
                    const userName = this.closest('tr').querySelector('.user-name').textContent;
                    
                    if (!confirm(`Are you sure you want to delete this ${userType}: ${userName}?\n\nThis action cannot be undone.`)) {
                        e.preventDefault();
                    }
                });
            });
            
            // Add loading state to action buttons
            const actionButtons = document.querySelectorAll('.btn');
            actionButtons.forEach(button => {
                if (button.classList.contains('btn-edit')) {
                    button.addEventListener('click', function() {
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Loading...</span>';
                    });
                }
            });
            
            // Auto-hide alerts after 5 seconds
            setTimeout(() => {
                const alerts = document.querySelectorAll('[role="alert"]');
                alerts.forEach(alert => {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                });
            }, 5000);
            
            // Add smooth scrolling to document links
            const documentLinks = document.querySelectorAll('.document-link, .file-link');
            documentLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    // Add a subtle loading indicator
                    const originalContent = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Opening...</span>';
                    
                    setTimeout(() => {
                        this.innerHTML = originalContent;
                    }, 1000);
                });
            });
            
            // Keyboard navigation for tabs
            document.addEventListener('keydown', function(e) {
                if (e.altKey && (e.key === '1' || e.key === '2')) {
                    e.preventDefault();
                    const tabIndex = parseInt(e.key) - 1;
                    const targetTab = tabs[tabIndex];
                    if (targetTab) {
                        targetTab.click();
                        targetTab.focus();
                    }
                }
            });
            
            // Add tooltips for truncated text
            const truncatedElements = document.querySelectorAll('.user-name, .contact-info');
            truncatedElements.forEach(element => {
                if (element.scrollWidth > element.clientWidth) {
                    element.title = element.textContent;
                }
            });
        });
        
        // Function to refresh data without page reload
        function refreshData() {
            location.reload();
        }
        
        // Auto-refresh every 5 minutes (optional)
        // setInterval(refreshData, 300000);
    </script>
</body>
</html>