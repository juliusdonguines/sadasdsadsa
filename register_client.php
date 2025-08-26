<?php
include('db.php'); // Database connection file

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and collect form data
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $begy = mysqli_real_escape_string($conn, $_POST['begy']);
    $residential_address = mysqli_real_escape_string($conn, $_POST['residential_address']);
    $contact_num = mysqli_real_escape_string($conn, $_POST['contact_num']);
    $age = intval($_POST['age']);

    // Check if username already exists
    $check_sql = "SELECT id FROM clients WHERE username = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows > 0) {
        echo "<script>alert('Username already exists. Please choose a different one.'); window.history.back();</script>";
        exit();
    }
    $check_stmt->close();

    // Handle file uploads
    $target_dir = "uploads/";
    $picture_name = basename($_FILES["picture"]["name"]);
    $id_picture_name = basename($_FILES["id_picture"]["name"]);
    $barangay_clearance_name = basename($_FILES["barangay_clearance"]["name"]);

    $imageFileType = strtolower(pathinfo($picture_name, PATHINFO_EXTENSION));
    $id_picture_type = strtolower(pathinfo($id_picture_name, PATHINFO_EXTENSION));
    $barangay_clearance_type = strtolower(pathinfo($barangay_clearance_name, PATHINFO_EXTENSION));

    // Validate image
    $check_picture = getimagesize($_FILES["picture"]["tmp_name"]);
    if ($check_picture === false) {
        die("Picture is not a valid image.");
    }

    // Validate file size (max 2MB)
    if ($_FILES["picture"]["size"] > 2097152 || $_FILES["id_picture"]["size"] > 2097152 || $_FILES["barangay_clearance"]["size"] > 2097152) {
        die("One of your files is too large. Max size is 2MB.");
    }

    // Allow only JPG, JPEG, PNG
    $allowed_types = ['jpg', 'jpeg', 'png'];
    if (!in_array($imageFileType, $allowed_types) || !in_array($id_picture_type, $allowed_types) || !in_array($barangay_clearance_type, $allowed_types)) {
        die("Only JPG, JPEG, and PNG files are allowed.");
    }

    // Move uploaded files
    if (!move_uploaded_file($_FILES["picture"]["tmp_name"], $target_dir . $picture_name) ||
        !move_uploaded_file($_FILES["id_picture"]["tmp_name"], $target_dir . $id_picture_name) ||
        !move_uploaded_file($_FILES["barangay_clearance"]["tmp_name"], $target_dir . $barangay_clearance_name)) {
        die("Error uploading your files.");
    }

    // Insert into database - removed birth_certificate from here
    $sql = "INSERT INTO clients (username, password, full_name, begy, residential_address, contact_num, picture, id_picture, barangay_clearance, age)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssssi", $username, $password, $full_name, $begy, $residential_address, $contact_num, $picture_name, $id_picture_name, $barangay_clearance_name, $age);

    if ($stmt->execute()) {
        echo "<script>alert('Registration successful! Please log in.'); window.location='login_client.php';</script>";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Registration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>
<body>
<div class="container">
    <div class="card">
        <div class="card-header">
            <h1>Create Your Account</h1>
            <p>Join our community and unlock exclusive benefits</p>
        </div>
        <div class="card-body">
            <form action="register_client.php" method="POST" enctype="multipart/form-data">
                <div class="form-main-container">
                    <!-- Account Information Section -->
                    <div class="form-section">
                        <h3 class="section-title">Account Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="username">Username</label>
                                <div class="input-group">
                                    <input type="text" id="username" name="username" class="form-control" required>
                                    <i class="fas fa-user input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="password">Password</label>
                                <div class="input-group">
                                    <input type="password" id="password" name="password" class="form-control" required>
                                    <i class="fas fa-lock input-icon"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Personal Information Section -->
                    <div class="form-section">
                        <h3 class="section-title">Personal Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="full_name">Full Name</label>
                                <div class="input-group">
                                    <input type="text" id="full_name" name="full_name" class="form-control" required>
                                    <i class="fas fa-id-card input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="age">Age</label>
                                <div class="input-group">
                                    <input type="number" id="age" name="age" class="form-control" required>
                                    <i class="fas fa-birthday-cake input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="begy">Barangay</label>
                                <div class="input-group">
                                    <input type="text" id="begy" name="begy" class="form-control" required>
                                    <i class="fas fa-map-marker-alt input-icon"></i>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="contact_num">Contact Number</label>
                                <div class="input-group">
                                    <input type="text" id="contact_num" name="contact_num" class="form-control" required>
                                    <i class="fas fa-phone input-icon"></i>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="residential_address">Residential Address</label>
                            <div class="input-group">
                                <input type="text" id="residential_address" name="residential_address" class="form-control" required>
                                <i class="fas fa-home input-icon"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="picture">Upload Your Photo</label>
                            <input type="file" id="picture" name="picture" accept="image/*" required>
                            <label for="picture" class="file-input-label">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <span class="upload-text">Click to upload your 2x2 photo</span>
                                <p class="help-text">JPG, JPEG, or PNG (Max: 2MB)</p>
                            </label>
                            <div id="preview-container">
                                <img id="image-preview" src="#" alt="Preview">
                            </div>
                        </div>
                    </div>

                    <!-- Required Documents Section -->
                    <div class="form-section">
                        <h3 class="section-title">Required Documents</h3>
                        <div class="documents-grid">
                            <!-- Valid ID Upload -->
                            <div class="form-group">
                                <label for="id_picture">Upload Any Goverment ID</label>
                                <input type="file" id="id_picture" name="id_picture" accept="image/*" required>
                                <label for="id_picture" class="document-upload-label" id="id_picture_label">
                                    <i class="fas fa-id-card"></i>
                                    <span class="upload-text">Click to upload your Valid ID</span>
                                    <p class="help-text">JPG, JPEG, or PNG (Max: 2MB)</p>
                                </label>
                                <div class="document-preview-container" id="id_picture_preview_container">
                                    <img class="document-preview" id="id_picture_preview" src="#" alt="ID Preview">
                                    <p class="file-name" id="id_picture_filename"></p>
                                </div>
                            </div>

                            <!-- Barangay Clearance Upload -->
                            <div class="form-group">
                                <label for="barangay_clearance">Upload Barangay Clearance</label>
                                <input type="file" id="barangay_clearance" name="barangay_clearance" accept="image/*" required>
                                <label for="barangay_clearance" class="document-upload-label" id="barangay_clearance_label">
                                    <i class="fas fa-file-alt"></i>
                                    <span class="upload-text">Click to upload your Barangay Clearance</span>
                                    <p class="help-text">JPG, JPEG, or PNG (Max: 2MB)</p>
                                </label>
                                <div class="document-preview-container" id="barangay_clearance_preview_container">
                                    <img class="document-preview" id="barangay_clearance_preview" src="#" alt="Barangay Clearance Preview">
                                    <p class="file-name" id="barangay_clearance_filename"></p>
                                </div>
                            </div>

                        
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn">Create Account</button>
                
                <div class="login-link">
                    Already have an account? <a href="login_client.php">Sign in</a>
                </div>
            </form>
        </div>
    </div>
</div>
    <script>
        // Preview uploaded image
        document.getElementById('picture').addEventListener('change', function(e) {
            const preview = document.getElementById('image-preview');
            const previewContainer = document.getElementById('preview-container');
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    previewContainer.style.display = 'block';
                }
                
                reader.readAsDataURL(file);
            }
        });
        
        // Document preview functionality
function setupFilePreview(inputId, previewContainerId, previewImageId, labelId, filenameId) {
    document.getElementById(inputId).addEventListener('change', function(e) {
        const preview = document.getElementById(previewImageId);
        const previewContainer = document.getElementById(previewContainerId);
        const filenameElement = document.getElementById(filenameId);
        const label = document.getElementById(labelId);
        const file = e.target.files[0];
        
        if (file) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                previewContainer.style.display = 'block';
                filenameElement.textContent = file.name;
                label.classList.add('document-uploaded');
            }
            
            reader.readAsDataURL(file);
        }
    });
}

// Setup preview for each document upload
setupFilePreview('id_picture', 'id_picture_preview_container', 'id_picture_preview', 'id_picture_label', 'id_picture_filename');
setupFilePreview('barangay_clearance', 'barangay_clearance_preview_container', 'barangay_clearance_preview', 'barangay_clearance_label', 'barangay_clearance_filename');
setupFilePreview('birth_certificate', 'birth_certificate_preview_container', 'birth_certificate_preview', 'birth_certificate_label', 'birth_certificate_filename');

    </script>
</body>
</html>

<style>
    /* Custom font import */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

:root {
    --primary-color: #2563eb;
    --primary-light: #60a5fa;
    --primary-dark: #1e40af;
    --accent-color: #8b5cf6;
    --light-color: #f9fafb;
    --dark-color: #1f2937;
    --success-color: #10b981;
    --error-color: #ef4444;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;
    --gray-400: #9ca3af;
    --gray-500: #6b7280;
    --text-color: #374151;
    --border-radius: 10px;
    --box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background-color: #f5f5f5;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 100 100'%3E%3Cg fill-rule='evenodd'%3E%3Cg fill='%23cecece' fill-opacity='0.2'%3E%3Cpath opacity='.5' d='M96 95h4v1h-4v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4h-9v4h-1v-4H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15v-9H0v-1h15V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h9V0h1v15h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9h4v1h-4v9zm-1 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-9-10h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm9-10v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-9-10h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm9-10v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-9-10h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm9-10v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-10 0v-9h-9v9h9zm-9-10h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9zm10 0h9v-9h-9v9z'/%3E%3Cpath d='M6 5V0H5v5H0v1h5v94h1V6h94V5H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    color: var(--text-color);
}

.container {
    width: 100%;
    max-width: 800px;
    position: relative;
}

.card {
    background-color: white;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    overflow: hidden;
    position: relative;
}

.card-header {
    padding: 30px;
    position: relative;
    text-align: center;
    background: linear-gradient(to right, var(--primary-color), var(--primary-dark));
    color: white;
}

.card-header h1 {
    font-size: 28px;
    margin: 0;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.card-header p {
    margin-top: 8px;
    font-size: 15px;
    opacity: 0.9;
}

.card-body {
    padding: 30px;
}

/* Main content container for form sections */
.form-main-container {
    display: grid;
    grid-template-columns: 1fr;
    gap: 25px;
}

/* Section styling */
.form-section {
    background-color: var(--gray-100);
    border-radius: var(--border-radius);
    padding: 20px;
    border: 1px solid var(--gray-200);
}

.section-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--primary-color);
    margin-bottom: 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--gray-300);
}

/* Form grid layout within sections */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}

.form-group {
    margin-bottom: 20px;
    position: relative;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: var(--dark-color);
    font-size: 14px;
}

.input-group {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray-400);
    transition: var(--transition);
}

.form-control {
    width: 100%;
    padding: 12px 16px 12px 45px;
    font-size: 15px;
    border: 1px solid var(--gray-300);
    border-radius: var(--border-radius);
    transition: var(--transition);
    color: var(--dark-color);
    font-family: 'Inter', sans-serif;
    background-color: white;
}

.form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
    outline: none;
}

.form-control:focus + .input-icon {
    color: var(--primary-color);
}

/* File input styling */
#picture,
#id_picture,
#barangay_clearance,
#birth_certificate {
    position: absolute;
    width: 0.1px;
    height: 0.1px;
    opacity: 0;
    overflow: hidden;
    z-index: -1;
}

.file-input-label,
.document-upload-label {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 20px 15px;
    border: 2px dashed var(--gray-300);
    border-radius: var(--border-radius);
    background-color: white;
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
}

.file-input-label:hover,
.document-upload-label:hover {
    border-color: var(--primary-color);
    background-color: rgba(37, 99, 235, 0.05);
}

.file-input-label i,
.document-upload-label i {
    font-size: 28px;
    margin-bottom: 10px;
    color: var(--primary-color);
}

.upload-text {
    font-weight: 500;
    color: var(--dark-color);
    margin-bottom: 5px;
}

.help-text {
    font-size: 12px;
    color: var(--gray-500);
    margin-top: 5px;
    line-height: 1.4;
}

/* Preview containers */
#preview-container,
.document-preview-container {
    margin-top: 15px;
    text-align: center;
    display: none;
}

#image-preview {
    width: 100px;
    height: 100px;
    border-radius: 50px;
    border: 3px solid var(--primary-light);
    object-fit: cover;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.document-preview {
    max-width: 100%;
    max-height: 120px;
    border-radius: 8px;
    border: 2px solid var(--primary-light);
    object-fit: contain;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.file-name {
    margin-top: 8px;
    font-size: 13px;
    color: var(--gray-500);
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Documents grid */
.documents-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
}

/* Submit button */
.btn {
    display: block;
    width: 100%;
    padding: 16px;
    background: linear-gradient(to right, var(--primary-color), var(--primary-dark));
    color: white;
    border: none;
    border-radius: var(--border-radius);
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    text-align: center;
    position: relative;
    overflow: hidden;
    letter-spacing: 0.5px;
    margin-top: 30px;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 7px 14px rgba(0, 0, 0, 0.12);
}

.btn:before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: 0.5s;
}

.btn:hover:before {
    left: 100%;
}

.login-link {
    text-align: center;
    margin-top: 25px;
    font-size: 15px;
    color: var(--gray-500);
}

.login-link a {
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 600;
    margin-left: 5px;
    transition: var(--transition);
}

.login-link a:hover {
    color: var(--primary-dark);
}

/* Responsive adjustments */
@media (max-width: 576px) {
    .card-body {
        padding: 20px;
    }
    
    .card-header {
        padding: 25px 20px;
    }
    
    .card-header h1 {
        font-size: 24px;
    }
}

/* Document uploaded state */
.document-uploaded {
    background-color: rgba(16, 185, 129, 0.05);
    border-color: var(--success-color);
}

.document-uploaded i {
    color: var(--success-color);
}
    </style>