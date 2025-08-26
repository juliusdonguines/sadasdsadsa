<?php
session_start();
include('db.php');

if (!isset($_SESSION['client_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_client.php';</script>";
    exit();
}

$client_username = $_SESSION['client_username'];

// Fetch client data
$sql = "SELECT * FROM clients WHERE username = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $client_username);
$stmt->execute();
$result = $stmt->get_result();
$client = $result->fetch_assoc();

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $begy = mysqli_real_escape_string($conn, $_POST['begy']);
    $residential_address = mysqli_real_escape_string($conn, $_POST['residential_address']);
    $contact_num = mysqli_real_escape_string($conn, $_POST['contact_num']);
    $age = mysqli_real_escape_string($conn, $_POST['age']);
    $password = $_POST['password'];

    // Set upload directory and allowed file types
    $target_dir = "uploads/";
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];

    // Handle profile picture upload
    $picture = $client['picture']; // Default to current picture
    if (!empty($_FILES['profile_picture']['name'])) {
        $picture = time() . '_' . basename($_FILES['profile_picture']['name']);
        $target_file = $target_dir . $picture;

        // Check file type
        if (in_array($_FILES['profile_picture']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    // Handle ID picture upload
    $id_picture = $client['id_picture']; // Default to current ID picture
    if (!empty($_FILES['id_picture']['name'])) {
        $id_picture = time() . '_id_' . basename($_FILES['id_picture']['name']);
        $target_file = $target_dir . $id_picture;

        // Check file type
        if (in_array($_FILES['id_picture']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['id_picture']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type for ID picture. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    // Handle barangay clearance upload
    $barangay_clearance = $client['barangay_clearance']; // Default to current barangay clearance
    if (!empty($_FILES['barangay_clearance']['name'])) {
        $barangay_clearance = time() . '_barangay_' . basename($_FILES['barangay_clearance']['name']);
        $target_file = $target_dir . $barangay_clearance;

        // Check file type
        if (in_array($_FILES['barangay_clearance']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['barangay_clearance']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type for Barangay Clearance. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    // Handle birth certificate upload
    $birth_certificate = $client['birth_certificate']; // Default to current birth certificate
    if (!empty($_FILES['birth_certificate']['name'])) {
        $birth_certificate = time() . '_birth_' . basename($_FILES['birth_certificate']['name']);
        $target_file = $target_dir . $birth_certificate;

        // Check file type
        if (in_array($_FILES['birth_certificate']['type'], $allowed_types)) {
            move_uploaded_file($_FILES['birth_certificate']['tmp_name'], $target_file);
        } else {
            echo "<script>alert('Invalid file type for Birth Certificate. Only JPG, JPEG, and PNG are allowed.');</script>";
        }
    }

    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $update_sql = "UPDATE clients SET full_name = ?, begy = ?, residential_address = ?, contact_num = ?, age = ?, password = ?, picture = ?, id_picture = ?, barangay_clearance = ?, birth_certificate = ? WHERE username = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("sssssssssss", $full_name, $begy, $residential_address, $contact_num, $age, $hashed_password, $picture, $id_picture, $barangay_clearance, $birth_certificate, $client_username);
    } else {
        $update_sql = "UPDATE clients SET full_name = ?, begy = ?, residential_address = ?, contact_num = ?, age = ?, picture = ?, id_picture = ?, barangay_clearance = ?, birth_certificate = ? WHERE username = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssssssss", $full_name, $begy, $residential_address, $contact_num, $age, $picture, $id_picture, $barangay_clearance, $birth_certificate, $client_username);
    }

    if ($stmt->execute()) {
        echo "<script>alert('Profile updated successfully!'); window.location='client_home.php';</script>";
    } else {
        echo "<script>alert('Error updating profile. Please try again.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Client</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <header>
            <h1>Edit Profile</h1>
            <a href="client_home.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        </header>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="profile-section">
                <div class="profile-picture-container">
                    <img class="profile-picture" 
                         src="uploads/<?php echo htmlspecialchars($client['picture']); ?>" 
                         alt="Profile Picture" id="profile_pic_preview">
                    <label for="profile_picture_upload" class="camera-icon" title="Change profile picture">
                        <i class="fas fa-camera"></i>
                    </label>
                    <input type="file" name="profile_picture" id="profile_picture_upload" accept="image/*" onchange="previewImage(this);">
                </div>
                <h3 class="username"><?php echo htmlspecialchars($client['username']); ?></h3>
            </div>
            
            <div class="section-title">
                <h2>Personal Information</h2>
                <p>Update your personal details below</p>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-control" name="full_name" id="full_name" value="<?php echo htmlspecialchars($client['full_name']); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="begy">Begy</label>
                    <div class="input-with-icon">
                        <i class="fas fa-id-card"></i>
                        <input type="text" class="form-control" name="begy" id="begy" value="<?php echo htmlspecialchars($client['begy']); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="residential_address">Residential Address</label>
                    <div class="input-with-icon">
                        <i class="fas fa-home"></i>
                        <input type="text" class="form-control" name="residential_address" id="residential_address" value="<?php echo htmlspecialchars($client['residential_address'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="contact_num">Contact Number</label>
                    <div class="input-with-icon">
                        <i class="fas fa-phone"></i>
                        <input type="text" class="form-control" name="contact_num" id="contact_num" value="<?php echo htmlspecialchars($client['contact_num']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="age">Age</label>
                    <div class="input-with-icon">
                        <i class="fas fa-calendar"></i>
                        <input type="number" class="form-control" name="age" id="age" value="<?php echo htmlspecialchars($client['age']); ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="section-title">
                <h2>Documents</h2>
                <p>Upload or update your required documents</p>
            </div>
            
            <div class="documents-grid">
                <div class="document-card">
                    <div class="document-preview">
                        <img src="uploads/<?php echo htmlspecialchars($client['id_picture']); ?>" alt="ID Picture">
                    </div>
                    <div class="document-info">
                        <h4>ID Picture</h4>

                    </div>
                </div>
                

                
                <div class="document-card">
                    <div class="document-preview">
                        <img src="uploads/<?php echo htmlspecialchars($client['birth_certificate']); ?>" alt="Birth Certificate">
                    </div>
                    <div class="document-info">
                        <h4>Birth Certificate</h4>
 
                    </div>
                </div>
            </div>
            
            <div class="section-title">
                <h2>Security</h2>
                <p>Change your password (leave blank to keep current password)</p>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="password">New Password</label>
                    <div class="input-with-icon password-toggle">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" name="password" id="password">
                        <i class="far fa-eye-slash toggle-icon" id="togglePassword"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password_confirm">Confirm New Password</label>
                    <div class="input-with-icon password-toggle">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" id="password_confirm">
                        <i class="far fa-eye-slash toggle-icon" id="toggleConfirmPassword"></i>
                    </div>
                </div>
            </div>
            
            <div class="btn-section">
                <a href="client_home.php" class="btn btn-cancel">Cancel</a>
                <button type="submit" class="btn btn-primary" id="update_btn">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
    
    <script>
        // Preview profile picture before upload
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    document.getElementById('profile_pic_preview').src = e.target.result;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordField = document.getElementById('password');
            const type = passwordField.type === 'password' ? 'text' : 'password';
            passwordField.type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const confirmPasswordField = document.getElementById('password_confirm');
            const type = confirmPasswordField.type === 'password' ? 'text' : 'password';
            confirmPasswordField.type = type;
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
    
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --accent-color: #f97316;
            --light-bg: #f8fafc;
            --card-bg: #ffffff;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --border-color: #e2e8f0;
            --danger-color: #ef4444;
            --success-color: #10b981;
            --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --border-radius: 0.5rem;
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }
        
        body {
            background-color: var(--light-bg);
            color: var(--text-dark);
            line-height: 1.6;
            padding: 0;
            margin: 0;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        h1 {
            color: var(--text-dark);
            font-size: 1.875rem;
            font-weight: 700;
            margin: 0;
        }
        
        .back-link {
            display: flex;
            align-items: center;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
        }
        
        .back-link:hover {
            background-color: rgba(37, 99, 235, 0.1);
        }
        
        .back-link i {
            margin-right: 0.5rem;
        }
        
        .profile-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            background-color: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--box-shadow);
            position: relative;
        }
        
        .profile-picture-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin-bottom: 1.5rem;
        }
        
        .profile-picture {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--card-bg);
            box-shadow: var(--box-shadow);
        }
        
        .camera-icon {
            position: absolute;
            bottom: 0;
            right: 0;
            background-color: var(--primary-color);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }
        
        .camera-icon:hover {
            background-color: var(--primary-dark);
            transform: scale(1.05);
        }
        
        #profile_picture_upload,
        #id_picture_upload,
        #barangay_clearance_upload,
        #birth_certificate_upload {
            display: none;
        }
        
        .username {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
        }
        
        .section-title {
            margin-bottom: 1.5rem;
        }
        
        .section-title h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .section-title p {
            color: var(--text-light);
            margin: 0;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-dark);
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-with-icon i:not(.toggle-icon) {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--secondary-color);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
            background-color: var(--card-bg);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
        }
        
        .password-toggle .toggle-icon {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--secondary-color);
        }
        
        .documents-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .document-card {
            background-color: var(--card-bg);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
        }
        
        .document-preview {
            height: 160px;
            overflow: hidden;
            border-bottom: 1px solid var(--border-color);
        }
        
        .document-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .document-info {
            padding: 1rem;
        }
        
        .document-info h4 {
            margin: 0 0 0.75rem 0;
            font-weight: 600;
        }
        
        .upload-btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            background-color: rgba(37, 99, 235, 0.1);
            color: var(--primary-color);
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
        }
        
        .upload-btn:hover {
            background-color: rgba(37, 99, 235, 0.2);
        }
        
        .btn-section {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            font-size: 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        
        .btn i {
            margin-right: 0.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            border: none;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-1px);
        }
        
        .btn-cancel {
            background-color: transparent;
            color: var(--secondary-color);
            border: 1px solid var(--border-color);
        }
        
        .btn-cancel:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }
        
        /* Responsive styles */
        @media (max-width: 768px) {
            .container {
                padding: 1.5rem;
            }
            
            .form-grid, .documents-grid {
                grid-template-columns: 1fr;
            }
            
            .btn-section {
                flex-direction: column-reverse;
                gap: 1rem;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>