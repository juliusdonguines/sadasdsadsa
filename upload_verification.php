<?php 
session_start(); 
include('db.php');  

if (!isset($_SESSION['worker_username'])) {     
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";     
    exit(); 
}  

$worker_username = $_SESSION['worker_username'];  

// Fetch worker ID and verification status based on session username
$query = "SELECT id, verified, gov_id, work_history FROM workers WHERE username = ?"; 
$stmt = $conn->prepare($query); 
$stmt->bind_param("s", $worker_username); 
$stmt->execute(); 
$result = $stmt->get_result(); 
$worker = $result->fetch_assoc(); 
$worker_id = $worker['id'];

// Check verification status
$isVerified = ($worker['verified'] == 1);
$hasSubmittedVerification = (!empty($worker['gov_id']) && trim($worker['gov_id']) != '' && $worker['gov_id'] != null && strpos($worker['gov_id'], 'uploads/') !== false);
$isPendingVerification = ($hasSubmittedVerification && !$isVerified);

// Handle form submission (only if not already verified)
if ($_SERVER["REQUEST_METHOD"] == "POST" && !$isVerified) {     
    $work_history = trim($_POST['work_history']);      
    
    if (isset($_FILES['gov_id']) && $_FILES['gov_id']['error'] == 0) {         
        $target_dir = "uploads/ids/";          
        
        // Ensure directory exists         
        if (!is_dir($target_dir)) {             
            mkdir($target_dir, 0777, true);         
        }          
        
        $file_name = basename($_FILES["gov_id"]["name"]);         
        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);         
        $new_filename = "worker_" . $worker_username . "_" . time() . "." . $file_ext;         
        $target_file = $target_dir . $new_filename;          
        
        if (move_uploaded_file($_FILES["gov_id"]["tmp_name"], $target_file)) {             
            // Update worker profile             
            $sql = "UPDATE workers SET gov_id = ?, work_history = ?, verified = 0 WHERE id = ?";             
            $stmt = $conn->prepare($sql);             
            $stmt->bind_param("ssi", $target_file, $work_history, $worker_id);              
            
            if ($stmt->execute()) {                 
                echo "<script>alert('Verification request submitted! Please wait for admin approval.'); window.location='worker_home.php';</script>";             
            } else {                 
                echo "<script>alert('Error updating profile: " . $stmt->error . "');</script>";             
            }         
        } else {             
            echo "<script>alert('Error uploading file!');</script>";         
        }     
    } else {         
        echo "<script>alert('Please upload a valid ID!');</script>";     
    } 
} 
?>  

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Verification</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #5271ff;
            --primary-light: #e0e6ff;
            --success-color: #5271ff;
            --success-light: #e0e6ff;
            --warning-color: #dc3545;
            --warning-light: #f8d7da;
            --dark-color: #333;
            --light-gray: #f7f9fc;
            --medium-gray: #eaeef5;
            --text-color: #333;
            --shadow: 0 4px 12px rgba(82, 113, 255, 0.15);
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
            max-width: 800px;
            margin: 40px auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 25px 30px;
            position: relative;
        }
        
        .header.verified {
            background-color: var(--primary-color);
        }
        
        .header.pending {
            background-color: var(--warning-color);
            color: white;
        }
        
        .header h2 {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 24px;
        }
        
        .header p {
            opacity: 0.9;
            font-weight: 300;
            font-size: 15px;
        }
        
        .status-badge {
            position: absolute;
            top: 25px;
            right: 30px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .status-verified {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
        }
        
        .status-pending {
            background-color: rgba(0, 0, 0, 0.1);
            color: var(--dark-color);
        }
        
        .form-container {
            padding: 30px;
        }
        
        .info-section {
            background-color: var(--light-gray);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        
        .info-section.verified {
            background-color: var(--success-light);
            border: 1px solid var(--success-color);
        }
        
        .info-section.pending {
            background-color: var(--warning-light);
            border: 1px solid var(--warning-color);
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-color);
            font-size: 15px;
        }
        
        input[type="file"] {
            width: 100%;
            padding: 12px;
            background-color: var(--primary-light);
            border: 2px dashed var(--primary-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-upload {
            position: relative;
            display: block;
        }
        
        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 50px 20px;
            background-color: var(--primary-light);
            border: 2px dashed var(--primary-color);
            border-radius: 12px;
            color: var(--primary-color);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .file-upload-label:hover {
            background-color: rgba(82, 113, 255, 0.1);
        }
        
        .file-upload input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-info {
            margin-top: 10px;
            font-size: 13px;
            color: #666;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--medium-gray);
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(82, 113, 255, 0.2);
        }
        
        .form-control:disabled {
            background-color: var(--light-gray);
            cursor: not-allowed;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 16px;
            font-weight: 500;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-block;
            box-shadow: 0 4px 12px rgba(82, 113, 255, 0.3);
        }
        
        .btn:hover {
            background-color: #3f5bda;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(82, 113, 255, 0.4);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .section-title {
            color: #5271ff;
            font-size: 18px;
            margin-bottom: 16px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e0e6ff;
        }
        
        .help-text {
            font-size: 13px;
            color: #666;
            margin-top: 6px;
        }
        
        .file-name {
            font-size: 14px;
            font-weight: 500;
            color: var(--primary-color);
            margin-top: 8px;
            display: none;
        }
        
        .submitted-file {
            padding: 12px;
            background-color: var(--light-gray);
            border-radius: 8px;
            border: 1px solid var(--medium-gray);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .file-icon {
            width: 24px;
            height: 24px;
            margin-right: 10px;
        }
        
        .back-button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background-color: var(--medium-gray);
            color: var(--dark-color);
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .back-button:hover {
            background-color: #d4d8e0;
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 20px auto;
            }
            
            .header {
                padding: 20px;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .status-badge {
                position: static;
                margin-top: 15px;
                display: inline-block;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header <?php echo $isVerified ? 'verified' : ($isPendingVerification ? 'pending' : ''); ?>">
            <h2>Worker Verification</h2>
            <p>
                <?php if ($isVerified): ?>
                    Your verification has been approved
                <?php elseif ($isPendingVerification): ?>
                    Your verification is pending admin approval
                <?php else: ?>
                    Upload your documents to complete the verification process
                <?php endif; ?>
            </p>
            <?php if ($isVerified): ?>
                <div class="status-badge status-verified">Verified</div>
            <?php elseif ($isPendingVerification): ?>
                <div class="status-badge status-pending">Pending</div>
            <?php endif; ?>
        </div>
        
        <div class="form-container">
            <?php if ($isVerified): ?>
                <div class="info-section verified">
                    <h3 style="color: var(--success-color); margin-bottom: 15px;">✓ Verification Approved</h3>
                    <p>Your account has been successfully verified. You can view your submitted information below.</p>
                </div>
            <?php elseif ($isPendingVerification): ?>
                <div class="info-section pending">
                    <h3 style="color: var(--warning-color); margin-bottom: 15px;">⏳ Verification Pending</h3>
                    <p>Your verification documents have been submitted and are waiting for admin approval. You can view your submitted information below.</p>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="verificationForm">
                <h3 class="section-title">Identity Verification</h3>
                
                <div class="form-group">
                    <label for="gov_id">Government-Issued ID</label>
                    
                    <?php if ($hasSubmittedVerification): ?>
                        <div class="submitted-file">
                            <div style="display: flex; align-items: center;">
                                <svg class="file-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                    <polyline points="10 9 9 9 8 9"></polyline>
                                </svg>
                                <span>ID Document Submitted</span>
                            </div>
                            <span style="color: var(--success-color); font-weight: 500;">
                                <?php echo $isVerified ? 'Verified' : 'Pending'; ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <div class="file-upload">
                            <label for="gov_id" class="file-upload-label" id="uploadLabel">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                                <span style="margin-left: 10px;">Click to upload your ID</span>
                            </label>
                            <input type="file" name="gov_id" id="gov_id" accept="image/*,.pdf" required <?php echo $isVerified ? 'disabled' : ''; ?>>
                            <div class="file-name" id="fileName"></div>
                        </div>
                    <?php endif; ?>
                    
                    <p class="help-text">Accepted formats: JPG, PNG, PDF (Max 5MB)</p>
                </div>
                
                <h3 class="section-title">Professional Experience</h3>
                
                <div class="form-group">
                    <label for="work_history">Work History</label>
                    <textarea name="work_history" id="work_history" class="form-control" 
                              <?php echo ($isVerified || $isPendingVerification) ? 'readonly' : 'required'; ?> 
                              placeholder="Please provide details of your previous work experience, including job titles, employers, and dates of employment."><?php echo htmlspecialchars($worker['work_history'] ?? ''); ?></textarea>
                    <p class="help-text">Include your job title, company name, and duration of employment</p>
                </div>
                
                <?php if (!$isVerified && !$isPendingVerification): ?>
                    <button type="submit" class="btn">Submit for Verification</button>
                <?php elseif ($isVerified): ?>
                    <button type="button" class="btn" disabled>Already Verified</button>
                <?php else: ?>
                    <button type="button" class="btn" disabled>Verification Pending</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Back to Home Button -->
    <div style="text-align: center;">
        <a href="worker_home.php" class="back-button">← Back to Home</a>
    </div>

    <script>
        <?php if (!$isVerified && !$isPendingVerification): ?>
        document.getElementById('gov_id').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'No file selected';
            document.getElementById('fileName').textContent = fileName;
            document.getElementById('fileName').style.display = 'block';
            document.getElementById('uploadLabel').innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg><span style="margin-left: 10px;">File selected</span>';
        });
        <?php endif; ?>
    </script>
</body>
</html>