<?php
session_start();
include('db.php');

if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Define the base URL for your application - this helps with image paths in localhost
$base_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/";

// Handle file download (resume or picture)
if (isset($_GET['download_file'], $_GET['worker_id'], $_GET['file_type'])) {
    $worker_id = intval($_GET['worker_id']);
    $file_type = $_GET['file_type'];

    if (!in_array($file_type, ['resume', 'picture', 'gov_id', 'nbi_clearance', 'voter_id', 'drug_test_clearance', 'birth_certificate'])) {
        $_SESSION['message'] = "Invalid file type requested.";
        $_SESSION['message_type'] = "danger";
        header("Location: admin_review.php");
        exit();
    }

    // Adjusted query to include all document fields
    $sql = "SELECT id, resume, picture, gov_id, nbi_clearance, voter_id, drug_test_clearance, birth_certificate FROM workers WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $worker = $result->fetch_assoc();

    if (!$worker) {
        $_SESSION['message'] = "Worker not found.";
        $_SESSION['message_type'] = "danger";
        header("Location: admin_review.php");
        exit();
    }

    $file_path = '';
    $file_name = '';

    // Map file types to their appropriate fields and directories
    $file_mappings = [
        'resume' => ['field' => 'resume', 'dir' => 'uploads/resumes/'],
        'picture' => ['field' => 'picture', 'dir' => 'uploads/pictures/'],
        'gov_id' => ['field' => 'gov_id', 'dir' => 'uploads/documents/'],
        'nbi_clearance' => ['field' => 'nbi_clearance', 'dir' => 'uploads/documents/'],
        'voter_id' => ['field' => 'voter_id', 'dir' => 'uploads/documents/'],
        'drug_test_clearance' => ['field' => 'drug_test_clearance', 'dir' => 'uploads/documents/'],
        'birth_certificate' => ['field' => 'birth_certificate', 'dir' => 'uploads/documents/']
    ];

    if (isset($file_mappings[$file_type]) && !empty($worker[$file_mappings[$file_type]['field']])) {
        $field = $file_mappings[$file_type]['field'];
        $file_path = $file_mappings[$file_type]['dir'] . $worker[$field];
        $file_name = $file_type . '_' . $worker['id'] . '_' . basename($worker[$field]);
    }

    if ($file_path && file_exists($file_path) && is_file($file_path)) {
        $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        $mime_types = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];
        $content_type = $mime_types[$ext] ?? 'application/octet-stream';

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $content_type);
        header('Content-Disposition: attachment; filename="' . $file_name . '"');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        exit;
    } else {
        $_SESSION['message'] = "File not found or access denied.";
        $_SESSION['message_type'] = "danger";
        header("Location: admin_review.php");
        exit();
    }
}

// Determine export type
$type = $_GET['type'] ?? $_POST['type'] ?? null;

if (!$type) {
    $_SESSION['message'] = "Export type not specified.";
    $_SESSION['message_type'] = "danger";
    header("Location: admin_review.php");
    exit();
}

// Fetch worker data with the requested fields
$workers = [];

// Modified SQL to include all requested fields - ensure birth_certificate is included
$select_fields = "id, username, full_name, service_fee, begy, contact_num, picture, resume, 
                 skills, other_skills, residential_address, gov_id, nbi_clearance, 
                 voter_id, drug_test_clearance, age, work_history, verified, 
                 barangay, birth_certificate, barangay_clearance, status, created_at";

if (isset($_GET['worker_id'])) {
    $worker_id = intval($_GET['worker_id']);
    $stmt = $conn->prepare("SELECT $select_fields FROM workers WHERE id = ?");
    $stmt->bind_param("i", $worker_id);
    $stmt->execute();
    $workers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} elseif (isset($_POST['worker_ids']) && is_array($_POST['worker_ids'])) {
    $ids = array_map('intval', $_POST['worker_ids']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT $select_fields FROM workers WHERE id IN ($in)");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $workers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    $valid = ['pending', 'approved', 'all'];
    $status = in_array($status, $valid) ? $status : 'all';
    
    if ($status === 'all') {
        $stmt = $conn->prepare("SELECT $select_fields FROM workers ORDER BY id DESC");
    } else {
        $stmt = $conn->prepare("SELECT $select_fields FROM workers WHERE status = ? ORDER BY id DESC");
        $stmt->bind_param("s", $status);
    }

    $stmt->execute();
    $workers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

if (empty($workers)) {
    $_SESSION['message'] = "No worker data to export.";
    $_SESSION['message_type'] = "warning";
    header("Location: admin_review.php");
    exit();
}

$date = date('Y-m-d');
$filename = count($workers) === 1 ? "worker_data_{$workers[0]['id']}_$date" : "worker_data_$date";

// Export output with updated fields
switch ($type) {
    case 'csv':
        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"$filename.csv\"");
        $out = fopen("php://output", "w");
        
        // Updated CSV header with all requested fields
        fputcsv($out, [
            'ID', 'Username', 'Full Name', 'Service Fee', 'BEGY', 'Contact Number',
            'Age', 'Email', 'Skills', 'Other Skills', 'Residential Address', 'Address',
            'Experience', 'Availability', 'Gov ID', 'NBI Clearance', 'Voter ID',
            'Drug Test Clearance', 'Resume', 'Picture', 'Status', 'Registration Date'
        ]);
        
        foreach ($workers as $w) {
            fputcsv($out, [
                $w['id'], 
                $w['username'] ?? '', 
                $w['full_name'], 
                $w['service_fee'] ?? '',
                $w['begy'] ?? '', 
                $w['contact_num'] ?? '',
                $w['age'] ?? '', 
                $w['email'] ?? '',
                $w['skills'] ?? '', 
                $w['other_skills'] ?? '',
                $w['residential_address'] ?? '', 
                $w['address'] ?? '',
                $w['experience'] ?? '', 
                $w['availability'] ?? '',
                !empty($w['gov_id']) ? 'Yes' : 'No',
                !empty($w['nbi_clearance']) ? 'Yes' : 'No',
                !empty($w['voter_id']) ? 'Yes' : 'No',
                !empty($w['drug_test_clearance']) ? 'Yes' : 'No',
                !empty($w['resume']) ? 'Yes' : 'No',
                !empty($w['picture']) ? 'Yes' : 'No',
                $w['status'],
                $w['created_at'] ?? $date
            ]);
        }
        fclose($out);
        break;

    case 'excel':
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=\"$filename.xls\"");
        
        // Updated Excel table header with all requested fields
        echo "<table border='1'><tr>
            <th>ID</th>
            <th>Username</th>
            <th>Full Name</th>
            <th>Service Fee</th>
            <th>BEGY</th>
            <th>Contact Number</th>
            <th>Age</th>
            <th>Email</th>
            <th>Skills</th>
            <th>Other Skills</th>
            <th>Residential Address</th>
            <th>Address</th>
            <th>Gov ID</th>
            <th>NBI Clearance</th>
            <th>Voter ID</th>
            <th>Drug Test Clearance</th>
            <th>Resume</th>
            <th>Picture</th>
            <th>Status</th>
            <th>Registration Date</th>
        </tr>";
        
        foreach ($workers as $w) {
            // Create download links for documents
            $gov_id = !empty($w['gov_id']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=gov_id\">{$w['gov_id']}</a>" : 'No file';
            $nbi = !empty($w['nbi_clearance']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=nbi_clearance\">{$w['nbi_clearance']}</a>" : 'No file';
            $voter = !empty($w['voter_id']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=voter_id\">{$w['voter_id']}</a>" : 'No file';
            $drug = !empty($w['drug_test_clearance']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=drug_test_clearance\">{$w['drug_test_clearance']}</a>" : 'No file';
            $resume = !empty($w['resume']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=resume\">{$w['resume']}</a>" : 'No file';
            $picture = !empty($w['picture']) ? 
                "<a href=\"export_workers.php?download_file=1&worker_id={$w['id']}&file_type=picture\">{$w['picture']}</a>" : 'No file';
            
            echo "<tr>
                <td>{$w['id']}</td>
                <td>".htmlspecialchars(isset($w['username']) ? $w['username'] : '')."</td>
                <td>".htmlspecialchars($w['full_name'])."</td>
                <td>".htmlspecialchars(isset($w['service_fee']) ? $w['service_fee'] : '')."</td>
                <td>".htmlspecialchars(isset($w['begy']) ? $w['begy'] : '')."</td>
                <td>".htmlspecialchars(isset($w['contact_num']) ? $w['contact_num'] : '')."</td>
                <td>".htmlspecialchars(isset($w['age']) ? $w['age'] : '')."</td>
                <td>".htmlspecialchars(isset($w['email']) ? $w['email'] : '')."</td>
                <td>".htmlspecialchars(isset($w['skills']) ? $w['skills'] : '')."</td>
                <td>".htmlspecialchars(isset($w['other_skills']) ? $w['other_skills'] : '')."</td>
                <td>".htmlspecialchars(isset($w['residential_address']) ? $w['residential_address'] : '')."</td>
                <td>".htmlspecialchars(isset($w['address']) ? $w['address'] : '')."</td>
                <td>".htmlspecialchars(isset($w['experience']) ? $w['experience'] : '')."</td>
                <td>".htmlspecialchars(isset($w['availability']) ? $w['availability'] : '')."</td>
                <td>$gov_id</td>
                <td>$nbi</td>
                <td>$voter</td>
                <td>$drug</td>
                <td>$resume</td>
                <td>$picture</td>
                <td>{$w['status']}</td>
                <td>".(isset($w['created_at']) ? $w['created_at'] : $date)."</td>
            </tr>";
        }
        echo "</table>";
        break;

    case 'pdf':
        // Printable HTML with absolute paths for images
        header("Content-Type: text/html; charset=utf-8");
        echo "<html><head><title>Printable Worker Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                h2 { color: #333; }
                table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
                th { background-color: #f2f2f2; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
                tr:nth-child(even) { background-color: #f9f9f9; }
                .print-btn {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 10px 15px;
                    background-color: #A62C2C;
                    color: white;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 16px;
                    z-index: 1000;
                }
                .print-btn:hover {
                    background-color: #45a049;
                }
                @media print {
                    .print-btn {
                        display: none;
                    }
                }
            </style>
            <script>
                function printDocument() {
                    window.print();
                }
            </script>
            </head><body>
            
            <button class=\"print-btn\" onclick=\"printDocument()\">Print / Save PDF</button>";
        
        echo "<h2>Worker Detailed Report</h2>";
        
        // For PDF, show comprehensive information in sections
        foreach ($workers as $w) {
            echo "<h3>Worker ID: {$w['id']} - ".htmlspecialchars($w['full_name'])."</h3>";
            
            echo "<h4>Personal Information</h4>";
            echo "<table>
                <tr><th>Username</th><td>".htmlspecialchars(isset($w['username']) ? $w['username'] : 'N/A')."</td></tr>
                <tr><th>Full Name</th><td>".htmlspecialchars($w['full_name'])."</td></tr>
                <tr><th>Age</th><td>".htmlspecialchars(isset($w['age']) ? $w['age'] : 'N/A')."</td></tr>
                <tr><th>Contact Number</th><td>".htmlspecialchars(isset($w['contact_num']) ? $w['contact_num'] : 'N/A')."</td></tr>
                <tr><th>Residential Address</th><td>".htmlspecialchars(isset($w['residential_address']) ? $w['residential_address'] : 'N/A')."</td></tr>
                <tr><th>BRGY</th><td>".htmlspecialchars($w['begy'] ?? 'N/A')."</td></tr>
                <tr><th>Status</th><td>{$w['status']}</td></tr>
                <tr><th>Registration Date</th><td>".(isset($w['created_at']) ? $w['created_at'] : $date)."</td></tr>
            </table>";
            
            echo "<h4>Professional Details</h4>";
            echo "<table>
                <tr><th>Service Fee</th><td>".htmlspecialchars($w['service_fee'] ?? 'N/A')."</td></tr>
                <tr><th>Skills</th><td>".htmlspecialchars($w['skills'] ?? 'N/A')."</td></tr>
                <tr><th>Other Skills</th><td>".htmlspecialchars($w['other_skills'] ?? 'N/A')."</td></tr>
            </table>";
            
            echo "<h4>Document Status</h4>";
            echo "<table>";
    

            
 
    
            // Voter ID
            echo "<tr><th>Voter ID</th><td>";
            if (!empty($w['voter_id'])) {
                echo "<img src='{$base_url}uploads/documents/{$w['voter_id']}' style='max-width: 300px; max-height: 200px;' alt='Voter ID'>";
            } else {
                echo "Not Submitted";
            }
            echo "</td></tr>";
    
            // Drug Test Clearance
            echo "<tr><th>Medical Test Clearance</th><td>";
            if (!empty($w['drug_test_clearance'])) {
                echo "<img src='{$base_url}uploads/documents/{$w['drug_test_clearance']}' style='max-width: 300px; max-height: 200px;' alt='Medical Test Clearance'>";
            } else {
                echo "Not Submitted";
            }
            echo "</td></tr>";
    
     
    
            // Resume (if it's a PDF, it won't display properly as an image, but including for completeness)
            echo "<tr><th>Resume</th><td>";
            if (!empty($w['resume'])) {
                $ext = strtolower(pathinfo($w['resume'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    echo "<img src='{$base_url}uploads/resumes/{$w['resume']}' style='max-width: 300px; max-height: 200px;' alt='Resume'>";
                } else {
                    echo "Submitted (Document format) - <a href='{$base_url}export_workers.php?download_file=1&worker_id={$w['id']}&file_type=resume'>Download</a>";
                }
            } else {
                echo "Not Submitted";
            }
            echo "</td></tr>";
    
            // Profile Picture
            echo "<tr><th>Profile Picture</th><td>";
            if (!empty($w['picture'])) {
                echo "<img src='{$base_url}uploads/pictures/{$w['picture']}' style='max-width: 300px; max-height: 200px;' alt='Profile Picture'>";
            } else {
                echo "Not Submitted";
            }
            echo "</td></tr>";
    
            echo "</table>";
            
            echo "<hr style='margin: 30px 0;'>";
        }
        
        echo "</body></html>";
        break;

    case 'html':
        header("Content-Type: text/html; charset=utf-8");
        echo "<html><head><title>Worker Report</title>
            <style>
                body { font-family: Arial, sans-serif; }
                h1 { color: #333; text-align: center; }
                table { border-collapse: collapse; width: 100%; }
                th { background-color: #f2f2f2; font-weight: bold; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                tr:nth-child(even) { background-color: #f9f9f9; }
                .photo { max-width: 100px; max-height: 100px; }
                .doc-link { color: blue; text-decoration: underline; }
            </style>
            </head><body>";
        
        echo "<h1>Worker Report</h1>";
        echo "<table>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Age</th>
                <th>Service Fee</th>
                <th>BEGY</th>
                <th>Contact</th>
                <th>Skills</th>
                <th>Documents</th>
                <th>Picture</th>
            </tr>";
        
        foreach ($workers as $w) {
            // Create document status summary
            $docs = [
                'Gov ID' => !empty($w['gov_id']),
                'NBI' => !empty($w['nbi_clearance']),
                'Voter ID' => !empty($w['voter_id']),
                'Drug Test' => !empty($w['drug_test_clearance']),
                'Resume' => !empty($w['resume'])
            ];
            
            $doc_status = '';
            foreach ($docs as $doc_name => $has_doc) {
                $icon = $has_doc ? '✅' : '❌';
                $doc_status .= "$icon $doc_name<br>";
            }
            
            // Use absolute URL path for the picture
            $pic = !empty($w['picture']) ? 
                "<img src='{$base_url}uploads/pictures/{$w['picture']}' class='photo' alt='Profile Picture'>" : 
                "No picture";
            
            echo "<tr>
                <td>{$w['id']}</td>
                <td>".htmlspecialchars($w['username'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['full_name'])."</td>
                <td>".htmlspecialchars($w['age'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['service_fee'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['begy'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['contact_num'] ?? 'N/A')."</td>
                <td>".htmlspecialchars($w['skills'] ?? 'N/A')."</td>
                <td>$doc_status</td>
                <td>$pic</td>
            </tr>";
        }
        
        echo "</table>";
        echo "</body></html>";
        break;

    default:
        $_SESSION['message'] = "Invalid export type.";
        $_SESSION['message_type'] = "danger";
        header("Location: admin_review.php");
        exit();
}
?>