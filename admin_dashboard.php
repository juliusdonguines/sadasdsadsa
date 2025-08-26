<?php
session_start();
include('db.php');

if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Get current year
$current_year = date('Y');

// Get available years from database for filtering
$years_sql = "SELECT DISTINCT YEAR(created_at) as year FROM job_offers ORDER BY year DESC";
$years_result = $conn->query($years_sql);

$available_years = [];
while ($year_row = $years_result->fetch_assoc()) {
    $available_years[] = $year_row['year'];
}

// Add previous years if not already in database
// Let's add 5 years back if they don't exist
for ($i = $current_year; $i >= $current_year - 5; $i--) {
    if (!in_array($i, $available_years)) {
        $available_years[] = $i;
    }
}

// Sort years in descending order
rsort($available_years);

// Default to current year if no year selected
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// For comparison functionality
$compare_enabled = isset($_GET['compare']) && $_GET['compare'] == '1';
$compare_year = isset($_GET['compare_year']) ? $_GET['compare_year'] : $selected_year - 1;

// For advanced filtering
$view_mode = isset($_GET['view_mode']) ? $_GET['view_mode'] : 'monthly'; // monthly, quarterly, yearly
$date_range = isset($_GET['date_range']) ? $_GET['date_range'] : 'all'; // all, custom
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : "$selected_year-01-01";
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : "$selected_year-12-31";

// Create date condition based on filters
if ($date_range == 'custom' && !empty($start_date) && !empty($end_date)) {
    $date_condition = "created_at BETWEEN '$start_date' AND '$end_date'";
} else {
    $date_condition = "YEAR(created_at) = '$selected_year'";
}

// Prepare grouping and labels based on view mode
$group_by = "";
$order_by = "";
$date_format = "";

switch ($view_mode) {
    case 'quarterly':
        $date_format = "CONCAT('Q', QUARTER(created_at))";
        $group_by = "QUARTER(created_at)";
        $order_by = "QUARTER(created_at)";
        break;
    case 'yearly':
        $date_format = "YEAR(created_at)";
        $group_by = "YEAR(created_at)";
        $order_by = "YEAR(created_at)";
        break;
    case 'monthly':
    default:
        $date_format = "DATE_FORMAT(created_at, '%M')";
        $group_by = "MONTH(created_at)";
        $order_by = "MONTH(created_at)";
        break;
}

// Initialize data arrays based on view mode
if ($view_mode == 'monthly') {
    $all_periods = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
    $period_count = 12;
} elseif ($view_mode == 'quarterly') {
    $all_periods = array('Q1', 'Q2', 'Q3', 'Q4');
    $period_count = 4;
} else {
    // For yearly, we'll dynamically create this based on available years
    $all_periods = $available_years;
    $period_count = count($all_periods);
}

// Total Workers
$total_workers_sql = "SELECT COUNT(*) AS total_workers FROM workers";
$total_workers_result = $conn->query($total_workers_sql);
$total_workers = $total_workers_result->fetch_assoc()['total_workers'];

// Total Clients
$total_clients_sql = "SELECT COUNT(*) AS total_clients FROM clients";
$total_clients_result = $conn->query($total_clients_sql);
$total_clients = $total_clients_result->fetch_assoc()['total_clients'];

// Overall Total (Workers + Clients)
$total_users = $total_workers + $total_clients;

// Check if the selected year is the current year (2025)
$is_current_year = ($selected_year == $current_year);

// If not the current year, set all data to zero
if (!$is_current_year) {
    // Set all worker data to zero
    $worker_data = array_fill(0, $period_count, 0);
    $worker_labels = $all_periods;
    
    // Set all client data to zero
    $client_data = array_fill(0, $period_count, 0);
    $client_labels = $all_periods;
    
    // Set all job posts data to zero
    $job_posts = array_fill(0, $period_count, 0);
    $job_labels = $all_periods;
    
    // Current month and year totals
    $current_month_total = 0;
    $current_year_total = 0;
    
    // Set job details to empty
    $job_details_result = $conn->query("SELECT * FROM job_offers WHERE 1=0");
} else {
    // For current year, fetch real data
    
    // Fetch data for Workers
    $worker_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                   FROM workers 
                   WHERE $date_condition
                   GROUP BY $group_by 
                   ORDER BY $order_by";
    $worker_result = $conn->query($worker_sql);

    $worker_data = array_fill(0, $period_count, 0);
    $worker_labels = $all_periods;

    // Fill in actual data where it exists
    while ($row = $worker_result->fetch_assoc()) {
        if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
            $period_index = array_search($row['period'], $all_periods);
            if ($period_index !== false) {
                $worker_data[$period_index] = (int)$row['total'];
            }
        } else {
            // For yearly view
            $year_index = array_search($row['period'], $all_periods);
            if ($year_index !== false) {
                $worker_data[$year_index] = (int)$row['total'];
            }
        }
    }

    // Fetch data for Clients
    $client_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                   FROM hires 
                   WHERE $date_condition
                   GROUP BY $group_by 
                   ORDER BY $order_by";
    $client_result = $conn->query($client_sql);

    $client_data = array_fill(0, $period_count, 0);
    $client_labels = $all_periods;

    while ($row = $client_result->fetch_assoc()) {
        if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
            $period_index = array_search($row['period'], $all_periods);
            if ($period_index !== false) {
                $client_data[$period_index] = (int)$row['total'];
            }
        } else {
            $year_index = array_search($row['period'], $all_periods);
            if ($year_index !== false) {
                $client_data[$year_index] = (int)$row['total'];
            }
        }
    }

    // Fetch Job Post Data (Monthly Total)
    $job_post_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                     FROM job_offers 
                     WHERE $date_condition
                     GROUP BY $group_by 
                     ORDER BY $order_by";
    $job_post_result = $conn->query($job_post_sql);

    $job_posts = array_fill(0, $period_count, 0);
    $job_labels = $all_periods;

    while ($row = $job_post_result->fetch_assoc()) {
        if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
            $period_index = array_search($row['period'], $all_periods);
            if ($period_index !== false) {
                $job_posts[$period_index] = (int)$row['total'];
            }
        } else {
            $year_index = array_search($row['period'], $all_periods);
            if ($year_index !== false) {
                $job_posts[$year_index] = (int)$row['total'];
            }
        }
    }

    // Total Job Posts for Current Month
    $current_month_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())";
    $current_month_result = $conn->query($current_month_sql);
    $current_month_total = $current_month_result->fetch_assoc()['total'];

    // Total Job Posts for Current Year
    $current_year_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE YEAR(created_at) = YEAR(CURRENT_DATE())";
    $current_year_result = $conn->query($current_year_sql);
    $current_year_total = $current_year_result->fetch_assoc()['total'];

    // Fetch Detailed Job List
    $job_details_sql = "SELECT j.job_title, j.status, c.full_name AS client_name, w.full_name AS worker_name 
                        FROM job_offers j
                        LEFT JOIN clients c ON j.client_id = c.id
                        LEFT JOIN workers w ON j.accepted_by = w.id
                        WHERE YEAR(j.created_at) = '$selected_year'
                        ORDER BY j.created_at DESC";
    $job_details_result = $conn->query($job_details_sql);
}

// Summary statistics - show real data only for current year
$total_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE $date_condition";
$total_result = $conn->query($total_sql);
$total_jobs = $is_current_year ? $total_result->fetch_assoc()['total'] : 0;

// Calculate current month or period total
if ($is_current_year) {
    if ($view_mode == 'monthly') {
        $current_month = date('m');
        $current_period_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE YEAR(created_at) = '$selected_year' AND MONTH(created_at) = '$current_month'";
    } elseif ($view_mode == 'quarterly') {
        $current_quarter = ceil(date('m') / 3);
        $current_period_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE YEAR(created_at) = '$selected_year' AND QUARTER(created_at) = '$current_quarter'";
    } else {
        $current_period_sql = "SELECT COUNT(*) AS total FROM job_offers WHERE YEAR(created_at) = YEAR(CURRENT_DATE())";
    }
    $current_period_result = $conn->query($current_period_sql);
    $current_period_total = $current_period_result->fetch_assoc()['total'];
} else {
    $current_period_total = 0;
}

// If comparison is enabled - handle comparison data
if ($compare_enabled) {
    $compare_condition = "YEAR(created_at) = '$compare_year'";
    $is_compare_current_year = ($compare_year == $current_year);
    
    if (!$is_compare_current_year) {
        // For non-current year comparison, set all to zero
        $worker_compare_data = array_fill(0, $period_count, 0);
        $client_compare_data = array_fill(0, $period_count, 0);
        $job_compare_data = array_fill(0, $period_count, 0);
    } else {
        // Workers comparison
        $worker_compare_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                               FROM workers 
                               WHERE $compare_condition
                               GROUP BY $group_by 
                               ORDER BY $order_by";
        $worker_compare_result = $conn->query($worker_compare_sql);
        
        $worker_compare_data = array_fill(0, $period_count, 0);
        
        while ($row = $worker_compare_result->fetch_assoc()) {
            if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
                $period_index = array_search($row['period'], $all_periods);
                if ($period_index !== false) {
                    $worker_compare_data[$period_index] = (int)$row['total'];
                }
            } else {
                $year_index = array_search($row['period'], $all_periods);
                if ($year_index !== false) {
                    $worker_compare_data[$year_index] = (int)$row['total'];
                }
            }
        }
        
        // Clients comparison
        $client_compare_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                               FROM hires 
                               WHERE $compare_condition
                               GROUP BY $group_by 
                               ORDER BY $order_by";
        $client_compare_result = $conn->query($client_compare_sql);
        
        $client_compare_data = array_fill(0, $period_count, 0);
        
        while ($row = $client_compare_result->fetch_assoc()) {
            if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
                $period_index = array_search($row['period'], $all_periods);
                if ($period_index !== false) {
                    $client_compare_data[$period_index] = (int)$row['total'];
                }
            } else {
                $year_index = array_search($row['period'], $all_periods);
                if ($year_index !== false) {
                    $client_compare_data[$year_index] = (int)$row['total'];
                }
            }
        }
        
        // Job Posts comparison
        $job_compare_sql = "SELECT $date_format AS period, COUNT(*) AS total 
                            FROM job_offers 
                            WHERE $compare_condition
                            GROUP BY $group_by 
                            ORDER BY $order_by";
        $job_compare_result = $conn->query($job_compare_sql);
        
        $job_compare_data = array_fill(0, $period_count, 0);
        
        while ($row = $job_compare_result->fetch_assoc()) {
            if ($view_mode == 'monthly' || $view_mode == 'quarterly') {
                $period_index = array_search($row['period'], $all_periods);
                if ($period_index !== false) {
                    $job_compare_data[$period_index] = (int)$row['total'];
                }
            } else {
                $year_index = array_search($row['period'], $all_periods);
                if ($year_index !== false) {
                    $job_compare_data[$year_index] = (int)$row['total'];
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #3b4863;
            --secondary: #506690;
            --accent: #85334e;
            --light: #f8f9fa;
            --dark: #344054;
            --success: #1e7c45;
            --info: #0284c7;
            --warning: #f59e0b;
            --danger: #dc2626;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --pending: #f97316;
            --completed: #10b981;
            --cancelled: #ef4444;
            --border-radius: 6px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12), 0 1px 2px rgba(0,0,0,0.14);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Roboto', sans-serif;
        }

        body {
            background-color: #f5f7fb;
            min-height: 100vh;
            display: flex;
            color: var(--dark);
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            position: fixed;
            height: 100vh;
            padding: 0;
            box-shadow: var(--shadow-lg);
            z-index: 100;
            transition: var(--transition);
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 10px;
        }

        .sidebar-brand {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .sidebar-subtitle {
            font-size: 12px;
            opacity: 0.7;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin-top: 20px;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            padding: 12px 20px;
            transition: var(--transition);
            font-weight: 500;
            position: relative;
        }

        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 4px solid var(--accent);
        }

        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.15);
        }

        .sidebar-menu a i {
            margin-right: 12px;
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .sidebar-divider {
            height: 1px;
            background-color: rgba(255, 255, 255, 0.1);
            margin: 15px 0;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 15px 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 10px;
            background-color: rgba(220, 38, 38, 0.9);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
        }

        .logout-btn:hover {
            background-color: rgba(220, 38, 38, 1);
        }

        .logout-btn i {
            margin-right: 8px;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 25px;
            transition: var(--transition);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--gray-200);
        }

        .greeting {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
        }

        .date-display {
            font-size: 14px;
            color: var(--gray-500);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-right: 15px;
            color: white;
        }

        .stat-detail {
            flex: 1;
        }

        .stat-title {
            font-size: 14px;
            color: var(--gray-600);
            margin-bottom: 8px;
            font-weight: 600;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 3px;
        }

        .stat-bg-info { background-color: rgba(2, 132, 199, 0.15); }
        .stat-bg-success { background-color: rgba(30, 124, 69, 0.15); }
        .stat-bg-warning { background-color: rgba(245, 158, 11, 0.15); }

        .stat-icon-info { background-color: var(--info); }
        .stat-icon-success { background-color: var(--success); }
        .stat-icon-warning { background-color: var(--warning); }

        /* Charts Section */
        .charts-section {
            margin-bottom: 30px;
        }

        .chart-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        .chart-card {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
        }

        .chart-card:hover {
            box-shadow: var(--shadow-md);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--gray-200);
        }

        .chart-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
        }

        .chart-period {
            font-size: 13px;
            color: var(--gray-500);
            background-color: var(--gray-100);
            padding: 5px 10px;
            border-radius: 20px;
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* Job Details Table */
        .job-details {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 30px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--gray-200);
        }

        .table-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }

        th {
            background-color: var(--gray-100);
            color: var(--gray-700);
            font-weight: 600;
            font-size: 14px;
        }

        td {
            font-size: 14px;
            color: var(--gray-700);
        }

        tr:hover {
            background-color: var(--gray-100);
        }

        tr:last-child td {
            border-bottom: none;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            color: white;
        }

        .pending { background-color: var(--pending); }
        .accepted { background-color: var(--info); }
        .completed { background-color: var(--completed); }
        .cancelled { background-color: var(--cancelled); }
        .processing { background-color: var(--warning); }

        /* Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .summary-card {
            background-color: var(--gray-100);
            border-radius: var(--border-radius);
            padding: 15px;
        }

        .summary-title {
            font-size: 14px;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 10px;
        }

        .summary-value {
            font-size: 22px;
            font-weight: 700;
            color: var(--dark);
        }

        /* Responsive */
        @media screen and (max-width: 1200px) {
            .chart-row {
                grid-template-columns: 1fr;
            }
        }

        @media screen and (max-width: 768px) {
            .sidebar {
                width: 70px;
                overflow: hidden;
            }
            
            .sidebar-brand, .sidebar-subtitle, .sidebar-menu a span {
                display: none;
            }
            
            .sidebar-menu a {
                justify-content: center;
                padding: 15px 0;
            }
            
            .sidebar-menu a i {
                margin: 0;
                font-size: 20px;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
/* Year Filter Styles */
.filter-section {
    background-color: #f9f9f9;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 25px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.filter-container {
    width: 100%;
}

.filter-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.filter-group {
    display: flex;
    flex-direction: column;
    min-width: 150px;
}

.filter-group label {
    font-weight: 600;
    margin-bottom: 5px;
    font-size: 0.9rem;
    color: #444;
}

.filter-select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background-color: white;
    font-size: 0.95rem;
}

.year-nav-container {
    display: flex;
    align-items: center;
}

.year-nav-btn {
    background-color: #f3f3f3;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 8px 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background-color 0.2s;
}

.year-nav-btn:hover {
    background-color: #e9e9e9;
}

.year-nav-btn i {
    font-size: 0.8rem;
}

.toggle-btn {
    padding: 8px 12px;
    background-color: #f3f3f3;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: background-color 0.2s;
    margin-left: auto;
}

.toggle-btn:hover {
    background-color: #e9e9e9;
}

.toggle-btn i {
    font-size: 0.8rem;
    transition: transform 0.3s;
}

.toggle-btn.active i {
    transform: rotate(180deg);
}

.adv-filters {
    padding-top: 15px;
    border-top: 1px solid #eee;
}

.date-range-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.date-range-option {
    display: flex;
    align-items: center;
}

.date-range-option label {
    margin-bottom: 0;
    margin-left: 5px;
    display: flex;
    align-items: center;
    cursor: pointer;
}

.date-inputs {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.date-input {
    min-width: 150px;
}

.date-input input {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    width: 100%;
}

.filter-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 15px;
}

.reset-btn {
    padding: 8px 15px;
    background-color: #f3f3f3;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: background-color 0.2s;
}

.reset-btn:hover {
    background-color: #e9e9e9;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .filter-row {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .toggle-btn {
        margin-left: 0;
        align-self: flex-end;
    }
}
/* Slideable Sidebar Styles */
.sidebar {
    transition: width 0.3s ease;
    overflow-x: hidden;
}

.sidebar.collapsed {
    width: 70px;
}

.main-content {
    transition: margin-left 0.3s ease;
}

.main-content.expanded {
    margin-left: 70px;
}

.sidebar-toggle {
    position: fixed;
    left: 260px;
    top: 20px;
    background: var(--primary);
    color: white;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 1000;
    transition: left 0.3s ease;
    box-shadow: var(--shadow-sm);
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

/* Hide text in collapsed sidebar */
.sidebar.collapsed .sidebar-brand,
.sidebar.collapsed .sidebar-subtitle,
.sidebar.collapsed .sidebar-menu a span {
    display: none;
}

.sidebar.collapsed .sidebar-menu a {
    justify-content: center;
    padding: 15px 0;
}

.sidebar.collapsed .sidebar-menu a i {
    margin: 0;
    font-size: 20px;
}
    </style>
</head>
<!-- Sidebar Toggle Button -->
<div class="sidebar-toggle" id="sidebarToggle">
    <i class="fas fa-chevron-left"></i>
</div>
<body>
<!-- Sidebar -->     
<div class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">Admin Panel</div>
        <div class="sidebar-subtitle">Management System</div>
    </div>
        
    <ul class="sidebar-menu">
        <li><a href="#" class="active"><i class="fas fa-chart-line"></i> <span>Dashboard</span></a></li>
        <li><a href="manage_users.php"><i class="fas fa-users"></i> <span>Manage Users</span></a></li>
        <li><a href="admin_review.php"><i class="fas fa-users"></i> <span>Worker & Client Enrollment</span></a></li>
        <li><a href="manage_jobs.php"><i class="fas fa-briefcase"></i> <span>Manage Jobs</span></a></li>
        <li><a href="feedback.php"><i class="fas fa-comment"></i> <span>View Feedback</span></a></li>
        <li><a href="admin_recommendations.php"><i class="fas fa-hard-hat"></i> <span>Recommend Jobs</span></a></li>
        <li><a href="verify_workers.php"><i class="fas fa-id-card"></i> <span>Verify Workers</span></a></li>
        <li><a href="admin_points_dashboard.php"><i class="fas fa-coins"></i> <span>User Points</span></a></li>
        <li><a href="admin_points_requests.php"><i class="fas fa-credit-card"></i> <span>Points Requests</span></a></li>
        <li><a href="admin_wordcloud.php"><i class="fas fa-graduation-cap"></i> <span>Requested Training Skills</span></a></li>
        
        <div class="sidebar-divider"></div>
            
        <li><a href="admin_worker_reports.php"><i class="fas fa-hard-hat"></i> <span>Feedback Report Employers</span></a></li>
        <li><a href="admin_client_reports.php"><i class="fas fa-user-tie"></i> <span>Feedback Report Workers</span></a></li>
    </ul>
        
    <div class="sidebar-footer">
        <a href="logout.php" class="logout-btn"><i class="fas fa-power-off"></i> Logout</a>
    </div>
</div>


    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="greeting">Welcome, Admin!</h1>
                <p class="date-display"><?php echo date('l, F j, Y'); ?></p>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card stat-bg-info">
                <div class="stat-icon stat-icon-info">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="stat-detail">
                    <div class="stat-title">Total Clients</div>
                    <div class="stat-value"><?php echo $total_clients; ?></div>
                </div>
            </div>
            
            <div class="stat-card stat-bg-success">
                <div class="stat-icon stat-icon-success">
                    <i class="fas fa-hard-hat"></i>
                </div>
                <div class="stat-detail">
                    <div class="stat-title">Total Workers</div>
                    <div class="stat-value"><?php echo $total_workers; ?></div>
                </div>
            </div>
            
            <div class="stat-card stat-bg-warning">
                <div class="stat-icon stat-icon-warning">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-detail">
                    <div class="stat-title">Total Users</div>
                    <div class="stat-value"><?php echo $total_users; ?></div>
                </div>
            </div>
        </div>

 <!-- Year Filtering Section -->
<div class="filter-section">
    <div class="filter-container">
        <form id="yearFilterForm" method="GET" action="">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="year">Select Year:</label>
                    <div class="year-nav-container">
                        <button type="button" class="year-nav-btn" onclick="navigateYear(1)">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <select id="year" name="year" class="filter-select" onchange="this.form.submit()">
                            <?php foreach ($available_years as $year): ?>
                                <option value="<?php echo $year; ?>" <?php echo ($year == $selected_year) ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="year-nav-btn" onclick="navigateYear(-1)">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
                
                <button type="button" id="toggleAdvancedFilters" class="toggle-btn">
                    <span id="toggleText">Show Advanced</span>
                    <i class="fas fa-angle-down"></i>
                </button>
            </div>
            
            <div id="advancedFilters" style="display: none;">
                <div class="filter-row adv-filters">
                    <div class="filter-group">
                        <label for="view_mode">View Mode:</label>
                        <select id="view_mode" name="view_mode" class="filter-select" onchange="this.form.submit()">
                            <option value="monthly" <?php echo $view_mode == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                            <option value="quarterly" <?php echo $view_mode == 'quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                            <option value="yearly" <?php echo $view_mode == 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                        </select>
                    </div>
                    
                    <div class="filter-group date-range-group">
                        <div class="date-range-option">
                            <label>
                                <input type="radio" name="date_range" value="all" <?php echo $date_range == 'all' ? 'checked' : ''; ?> onchange="this.form.submit()">
                                All
                            </label>
                        </div>
                        <div class="date-range-option">
                            <label>
                                <input type="radio" name="date_range" value="custom" <?php echo $date_range == 'custom' ? 'checked' : ''; ?> onchange="this.form.submit()">
                                Custom Date Range
                            </label>
                        </div>
                    </div>
                    
                    <div id="dateRangeInputs" class="date-inputs" style="<?php echo $date_range == 'custom' ? 'display: flex;' : 'display: none;'; ?>">
                        <div class="filter-group date-input">
                            <label for="start_date">Start Date:</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" onchange="this.form.submit()">
                        </div>
                        <div class="filter-group date-input">
                            <label for="end_date">End Date:</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" onchange="this.form.submit()">
                        </div>
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="button" onclick="resetFilters()" class="reset-btn">
                        <i class="fas fa-undo"></i> Reset Filters
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
    
<!-- Update the chart headers to reflect the current view mode and filters -->
<div class="chart-header">
    <div class="chart-title">Workers Registration Trend</div>
    <div class="chart-period">
        <?php 
        if ($view_mode == 'monthly') echo 'Monthly';
        elseif ($view_mode == 'quarterly') echo 'Quarterly';
        else echo 'Yearly';
        ?> 
        Data for <?php echo $selected_year; ?>
        <?php if ($compare_enabled): ?>
        vs <?php echo $compare_year; ?>
        <?php endif; ?>
    </div>
    <?php if ($selected_year < $current_year): ?>
    <div class="year-notice">Note: No data available for years before <?php echo $current_year; ?></div>
    <?php endif; ?>
</div>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-row">
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">Workers Registration Trend</div>
                        <div class="chart-period">
                            <?php 
                            if ($view_mode == 'monthly') echo 'Monthly';
                            elseif ($view_mode == 'quarterly') echo 'Quarterly';
                            else echo 'Yearly';
                            ?> 
                            Data for <?php echo $selected_year; ?>
                        </div>
                        <?php if ($selected_year < $current_year): ?>
                        <div class="year-notice">Note: No data available for years before <?php echo $current_year; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="chart-container">
                        <canvas id="workerChart"></canvas>
                    </div>
                </div>
                
                <div class="chart-card">
                    <div class="chart-header">
                        <div class="chart-title">Client Hiring Activity</div>
                        <div class="chart-period">
                            <?php 
                            if ($view_mode == 'monthly') echo 'Monthly';
                            elseif ($view_mode == 'quarterly') echo 'Quarterly';
                            else echo 'Yearly';
                            ?> 
                            Data for <?php echo $selected_year; ?>
                        </div>
                        <?php if ($selected_year < $current_year): ?>
                        <div class="year-notice">Note: No data available for years before <?php echo $current_year; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="chart-container">
                        <canvas id="clientChart"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="chart-card">
                <div class="chart-header">
                    <div class="chart-title">Job Posts Analysis</div>
                    <div class="chart-period">
                        <?php 
                        if ($view_mode == 'monthly') echo 'Monthly';
                        elseif ($view_mode == 'quarterly') echo 'Quarterly';
                        else echo 'Yearly';
                        ?> 
                        Data for <?php echo $selected_year; ?>
                    </div>
                    <?php if ($selected_year < $current_year): ?>
                    <div class="year-notice">Note: No data available for years before <?php echo $current_year; ?></div>
                    <?php endif; ?>
                </div>
                <div class="chart-container">
                    <canvas id="jobPostChart"></canvas>
                </div>
                
                <div class="summary-grid">
                    <div class="summary-card">
                        <div class="summary-title">Posts This Month</div>
                        <div class="summary-value"><?php echo $current_month_total; ?></div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-title">Posts This Year</div>
                        <div class="summary-value"><?php echo $current_year_total; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Job Details Table -->
        <div class="job-details">
            <div class="table-header">
                <div class="table-title">Recent Job Activities</div>
                <?php if ($selected_year < $current_year): ?>
                <div class="year-notice">Note: No job activities available for years before <?php echo $current_year; ?></div>
                <?php endif; ?>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Client</th>
                            <th>Worker</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($is_current_year && $job_details_result && $job_details_result->num_rows > 0): ?>
                            <?php while ($job = $job_details_result->fetch_assoc()): 
                                $status_class = strtolower($job['status']);
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($job['job_title']); ?></td>
                                    <td><?php echo htmlspecialchars($job['client_name'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($job['worker_name'] ?: 'Not Assigned'); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars($job['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">
                                    <?php if ($selected_year < $current_year): ?>
                                        No data available for <?php echo $selected_year; ?>
                                    <?php else: ?>
                                        No job details available
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Worker Chart
        const workerCtx = document.getElementById('workerChart').getContext('2d');
        new Chart(workerCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($worker_labels); ?>,
                datasets: [{
                    label: 'Workers Registered',
                    data: <?php echo json_encode($worker_data); ?>,
                    backgroundColor: 'rgba(30, 124, 69, 0.2)',
                    borderColor: '#1e7c45',
                    borderWidth: 2,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#1e7c45',
                    pointRadius: 4,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });

        // Client Chart
        const clientCtx = document.getElementById('clientChart').getContext('2d');
        new Chart(clientCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($client_labels); ?>,
                datasets: [{
                    label: 'Clients Who Hired',
                    data: <?php echo json_encode($client_data); ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: '#36a2eb',
                    borderWidth: 2,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#36a2eb',
                    pointRadius: 4,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });

        // Job Post Chart
        const jobPostCtx = document.getElementById('jobPostChart').getContext('2d');
        new Chart(jobPostCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($job_labels); ?>,
                datasets: [{
                    label: 'Job Posts',
                    data: <?php echo json_encode($job_posts); ?>,
                    backgroundColor: 'rgba(255, 159, 64, 0.2)',
                    borderColor: '#ff9f40',
                    borderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });

        // Toggle advanced filters
        document.getElementById('toggleAdvancedFilters').addEventListener('click', function() {
            const advancedFilters = document.getElementById('advancedFilters');
            const toggleText = document.getElementById('toggleText');
            const icon = this.querySelector('i');
            
            if (advancedFilters.style.display === 'none') {
                advancedFilters.style.display = 'block';
                toggleText.innerText = 'Hide Advanced';
                icon.classList.remove('fa-angle-down');
                icon.classList.add('fa-angle-up');
            } else {
                advancedFilters.style.display = 'none';
                toggleText.innerText = 'Show Advanced';
                icon.classList.remove('fa-angle-up');
                icon.classList.add('fa-angle-down');
            }
        });

        // Show/hide date range inputs based on selection
        document.querySelectorAll('input[name="date_range"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const dateRangeInputs = document.getElementById('dateRangeInputs');
                if (this.value === 'custom') {
                    dateRangeInputs.style.display = 'flex';
                } else {
                    dateRangeInputs.style.display = 'none';
                }
            });
        });

        // Year navigation function
        function navigateYear(direction) {
            const yearSelect = document.getElementById('year');
            const currentIndex = yearSelect.selectedIndex;
            const newIndex = currentIndex + direction;
            
            if (newIndex >= 0 && newIndex < yearSelect.options.length) {
                yearSelect.selectedIndex = newIndex;
                document.getElementById('yearFilterForm').submit();
            }
        }

        // Reset filters
        function resetFilters() {
            document.getElementById('year').value = '<?php echo date('Y'); ?>';
            document.getElementById('view_mode').value = 'monthly';
            document.getElementById('date_range').value = 'all';
            document.getElementById('yearFilterForm').submit();
        }
    </script>
    <script>
        // Sidebar Toggle Functionality
document.getElementById('sidebarToggle').addEventListener('click', function() {
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    const toggleBtn = document.getElementById('sidebarToggle');
    
    sidebar.classList.toggle('collapsed');
    mainContent.classList.toggle('expanded');
    toggleBtn.classList.toggle('collapsed');
    
    // Store sidebar state in localStorage
    const isCollapsed = sidebar.classList.contains('collapsed');
    localStorage.setItem('sidebarCollapsed', isCollapsed);
});

// Check sidebar state on page load
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    const toggleBtn = document.getElementById('sidebarToggle');
    
    // Get sidebar state from localStorage
    const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    
    if (isCollapsed) {
        sidebar.classList.add('collapsed');
        mainContent.classList.add('expanded');
        toggleBtn.classList.add('collapsed');
    }
});
    </script>
</body>
</html>