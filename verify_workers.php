<?php session_start(); include('db.php');  

// Fetch workers who need verification 
$query = "SELECT id, full_name, gov_id, work_history FROM workers WHERE verified = 0"; 
$result = $conn->query($query); 
?>  

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Verification Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #5271ff;
            --primary-light: #e0e6ff;
            --dark-color: #333;
            --light-gray: #f7f9fc;
            --medium-gray: #eaeef5;
            --text-color: #333;
            --shadow: 0 4px 12px rgba(82, 113, 255, 0.15);
            --red: #ff5252;
            --green: #4caf50;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light-gray);
            color: var(--text-color);
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--medium-gray);
        }
        
        .dashboard-title {
            color: var(--dark-color);
            font-size: 24px;
            font-weight: 600;
        }
        
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            padding: 18px 25px;
            font-weight: 500;
            font-size: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .verification-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .verification-table th {
            text-align: left;
            padding: 15px;
            background-color: var(--primary-light);
            color: var(--primary-color);
            font-weight: 500;
            font-size: 15px;
        }
        
        .verification-table td {
            padding: 15px;
            border-bottom: 1px solid var(--medium-gray);
            font-size: 14px;
        }
        
        .verification-table tr:last-child td {
            border-bottom: none;
        }
        
        .verification-table tr:hover {
            background-color: var(--light-gray);
        }
        
        .worker-name {
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            border: none;
        }
        
        .btn-primary:hover {
            background-color: #3f5bda;
            box-shadow: 0 2px 8px rgba(82, 113, 255, 0.3);
        }
        
        .btn-approve {
            background-color: var(--green);
            color: white;
        }
        
        .btn-approve:hover {
            background-color: #3d8b40;
            box-shadow: 0 2px 8px rgba(76, 175, 80, 0.3);
        }
        
        .btn-reject {
            background-color: var(--red);
            color: white;
        }
        
        .btn-reject:hover {
            background-color: #e53935;
            box-shadow: 0 2px 8px rgba(255, 82, 82, 0.3);
        }
        
        .view-link {
            color: var(--primary-color);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-weight: 500;
        }
        
        .view-link:hover {
            text-decoration: underline;
        }
        
        .view-link svg {
            margin-right: 5px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .empty-state svg {
            margin-bottom: 15px;
            color: #ccc;
        }
        
        .truncate-text {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fff8e1;
            color: #ffa000;
        }
        
        @media (max-width: 768px) {
            .verification-table {
                display: block;
                overflow-x: auto;
            }
            
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Worker Verification Dashboard</h1>
            <a href="admin_dashboard.php" class="btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                Back to Dashboard
            </a>
        </div>
        
        <div class="card">
            <div class="card-header">
                <span>Pending Verification Requests</span>
                <span class="status-badge status-pending">
                    <?php echo $result->num_rows; ?> Pending
                </span>
            </div>
            <div class="card-body">
                <?php if ($result->num_rows > 0) { ?>
                    <table class="verification-table">
                        <thead>
                            <tr>
                                <th>Worker Name</th>
                                <th>Government ID</th>
                                <th>Work History</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()) { ?>
                            <tr>
                                <td class="worker-name"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($row['gov_id']); ?>" target="_blank" class="view-link">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        View ID Document
                                    </a>
                                </td>
                                <td>
                                    <div class="truncate-text" title="<?php echo htmlspecialchars($row['work_history']); ?>">
                                        <?php echo htmlspecialchars($row['work_history']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="approve_worker.php?id=<?php echo $row['id']; ?>" class="btn btn-approve">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 3px;">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                            Approve
                                        </a>
                                        <a href="reject_worker.php?id=<?php echo $row['id']; ?>" class="btn btn-reject">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 3px;">
                                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                                <line x1="6" y1="6" x2="18" y2="18"></line>
                                            </svg>
                                            Reject
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                <?php } else { ?>
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M8 14s1.5 2 4 2 4-2 4-2"></path>
                            <line x1="9" y1="9" x2="9.01" y2="9"></line>
                            <line x1="15" y1="9" x2="15.01" y2="9"></line>
                        </svg>
                        <p>No pending verification requests at this time.</p>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</body>
</html>