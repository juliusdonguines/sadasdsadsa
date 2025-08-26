<?php 
session_start(); 
include('db.php'); 

// Check if admin is logged in 
if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Fetch all worker reports
$sql = "SELECT wr.id, w.full_name AS worker_name, wr.client_username, wr.reason, wr.created_at
        FROM worker_reports wr
        JOIN workers w ON wr.worker_id = w.id
        ORDER BY wr.created_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Reports</title>
    <style>
        * {
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 15px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: #333;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        h1 {
            color: #1e3a8a;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid #dc2626;
            font-size: 1.8rem;
            font-weight: 700;
            text-align: center;
        }
        
        .table-container {
            overflow-x: auto;
            margin: 20px 0;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            min-width: 600px;
        }
        
        table th {
            background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
            color: white;
            text-align: left;
            padding: 15px 12px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            border: none;
        }
        
        table td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            background: white;
        }
        
        table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        
        table tr:hover td {
            background-color: #fee2e2;
            transition: background-color 0.2s ease;
        }
        
        .empty-table {
            text-align: center;
            padding: 40px 20px;
            color: #6b7280;
            font-size: 16px;
            background: #f9fafb;
            border-radius: 8px;
            border: 2px dashed #d1d5db;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .back-link:hover {
            background: linear-gradient(135deg, #b91c1c 0%, #991b1b 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
        }
        
        .report-count {
            background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            margin-bottom: 20px;
            display: inline-block;
            font-weight: 600;
            font-size: 14px;
        }
        
        .date-column {
            white-space: nowrap;
            color: #4b5563;
            font-weight: 500;
        }
        
        .worker-name {
            font-weight: 600;
            color: #1e3a8a;
        }
        
        .client-name {
            color: #dc2626;
            font-weight: 500;
        }
        
        .reason-text {
            max-width: 300px;
            word-wrap: break-word;
            line-height: 1.4;
        }
        
        /* Mobile Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .container {
                padding: 15px;
                border-radius: 8px;
            }
            
            h1 {
                font-size: 1.5rem;
                text-align: center;
            }
            
            table {
                font-size: 12px;
                min-width: 500px;
            }
            
            table th,
            table td {
                padding: 8px 6px;
            }
            
            .reason-text {
                max-width: 200px;
                font-size: 11px;
            }
            
            .back-link {
                width: 100%;
                text-align: center;
                padding: 15px;
            }
            
            .report-count {
                display: block;
                text-align: center;
                margin: 0 auto 20px auto;
                width: fit-content;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 10px;
            }
            
            h1 {
                font-size: 1.3rem;
                padding-bottom: 10px;
            }
            
            table {
                min-width: 450px;
            }
            
            table th,
            table td {
                padding: 6px 4px;
            }
            
            .reason-text {
                max-width: 150px;
                font-size: 10px;
            }
        }
        
        /* Large screens */
        @media (min-width: 1200px) {
            .container {
                padding: 30px;
            }
            
            h1 {
                font-size: 2rem;
            }
            
            table {
                font-size: 15px;
            }
            
            table th,
            table td {
                padding: 15px;
            }
        }
        
        /* Print styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .container {
                box-shadow: none;
                border-radius: 0;
            }
            
            .back-link {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Worker Reports Management</h1>
        
        <?php
        $reportCount = $result->num_rows;
        echo "<div class='report-count'>Showing $reportCount report" . ($reportCount != 1 ? "s" : "") . "</div>";
        ?>
        
        <?php if ($result->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Worker Name</th>
                            <th>Reported By</th>
                            <th>Reason</th>
                            <th>Reported On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($report = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="worker-name"><?php echo htmlspecialchars($report['worker_name']); ?></td>
                                <td class="client-name"><?php echo htmlspecialchars($report['client_username']); ?></td>
                                <td class="reason-text"><?php echo htmlspecialchars($report['reason']); ?></td>
                                <td class="date-column">
                                    <?php 
                                        $date = new DateTime($report['created_at']);
                                        echo $date->format('M d, Y - g:i A');
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-table">No reports found.</div>
        <?php endif; ?>
        
        <a href="admin_dashboard.php" class="back-link">Back to Dashboard</a>
    </div>
</body>
</html>

<?php $conn->close(); ?>