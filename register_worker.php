<?php
session_start();
include('db.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $add_skill = mysqli_real_escape_string($conn, $_POST['add_skill']);
    $other_skills = mysqli_real_escape_string($conn, $_POST['other_skills']);
    $service_fee = floatval($_POST['service_fee']);
    $begy = mysqli_real_escape_string($conn, $_POST['begy']);
    $contact_num = mysqli_real_escape_string($conn, $_POST['contact_num']);
    $residential_address = mysqli_real_escape_string($conn, $_POST['residential_address']);
    $age = isset($_POST['age']) ? intval($_POST['age']) : 0;
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);

    $target_dir = "uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    function uploadFile($input_name, $allowed_types, $max_size, $required = false) {
        global $target_dir;

        if (empty($_FILES[$input_name]["name"])) {
            if ($required) die("Missing required file: $input_name");
            return null;
        }

        $filename = basename($_FILES[$input_name]["name"]);
        $target_file = $target_dir . $filename;
        $fileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        if (!in_array($fileType, $allowed_types)) {
            die("Invalid file type for $input_name.");
        }

        if ($_FILES[$input_name]["size"] > $max_size) {
            die("File $input_name is too large.");
        }

        if (!move_uploaded_file($_FILES[$input_name]["tmp_name"], $target_file)) {
            die("Failed to upload $input_name.");
        }

        return $filename;
    }

    // Upload files
    $picture_name = uploadFile("picture", ['jpg', 'jpeg', 'png'], 2097152, true);
    $resume_name = uploadFile("resume", ['pdf', 'doc', 'docx'], 5242880);
    $birth_cert = uploadFile("birth_certificate", ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
    $nbi_clear = uploadFile("nbi_clearance", ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
    $brgy_clear = uploadFile("barangay_clearance", ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
    $voter_id = uploadFile("voter_id", ['pdf', 'jpg', 'jpeg', 'png'], 5242880);
    $drug_test = uploadFile("drug_test_clearance", ['pdf', 'jpg', 'jpeg', 'png'], 5242880);

    // Insert into database
    $sql = "INSERT INTO workers (
        username, password, full_name, skills, other_skills, service_fee, begy, contact_num,
        residential_address, age, gender, date_of_birth, picture, resume, birth_certificate, 
        nbi_clearance, barangay_clearance, voter_id, drug_test_clearance, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssdsssssssssssss",
        $username, $password, $full_name, $add_skill, $other_skills, $service_fee, $begy, $contact_num,
        $residential_address, $age, $gender, $date_of_birth, $picture_name, $resume_name, $birth_cert,
        $nbi_clear, $brgy_clear, $voter_id, $drug_test
    );

    if ($stmt->execute()) {
        echo "<script>alert('Registration submitted successfully! An administrator will review your application before you can log in.'); window.location='login_worker.php';</script>";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}

// Fetch distinct skills from the database for the dropdown
$skills_sql = "SELECT DISTINCT skills FROM workers WHERE skills IS NOT NULL AND skills != ''";
$skills_result = $conn->query($skills_sql);

$existing_skills = [];
while ($row = $skills_result->fetch_assoc()) {
    $existing_skills[] = htmlspecialchars($row['skills']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skilled Worker Registration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="page-container">
        <div class="page-header">
            <h1>Skilled Worker Registration</h1>
            <p>Join our community of skilled professionals and connect with clients looking for your services.</p>
        </div>

        <div class="form-container">
            <div class="form-header">
                <h2>Create Your Worker Profile</h2>
                <p>Fill in the form below to showcase your skills and start receiving job requests.</p>
                <p class="approval-notice"><i class="fas fa-info-circle"></i> Note: Your account will require administrator approval before you can log in.</p>
            </div>

            <form action="register_worker.php" method="POST" enctype="multipart/form-data" id="worker-form" onsubmit="return validateForm()">
                <div class="form-body">
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="fas fa-user"></i> Account Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="username">Username</label>
                                <input type="text" id="username" name="username" class="form-control" required>
                                <div class="form-help">Use full name</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="password">Password</label>
                                <input type="password" id="password" name="password" class="form-control" required>
                                <div class="form-help">Use a strong password</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><i class="fas fa-id-card"></i> Personal Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="full_name">Full Name</label>
                                <input type="text" id="full_name" name="full_name" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="date_of_birth">Date of Birth</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="age">Age</label>
                                <input type="number" id="age" name="age" class="form-control" required min="18">
                            </div>
                        
                            <div class="form-group">
                                <label class="form-label" for="gender">Gender</label>
                                <select name="gender" id="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="contact_num">Contact Number</label>
                                <input type="text" id="contact_num" name="contact_num" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="begy">Barangay</label>
                                <input type="text" id="begy" name="begy" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="residential_address">Residential Address</label>
                                <input type="text" id="residential_address" name="residential_address" class="form-control" placeholder="e.g., Blk 10 Lot 48 Street Name" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><i class="fas fa-tools"></i> Skills & Services</h3>
                        <div class="form-grid">
                            <!-- Existing Skills Dropdown -->
                            <div class="form-group">
                                <label class="form-label" for="existing_skills">Select or Add Skills</label>
                                <div class="custom-select-wrapper">
                                    <select id="existing_skills" class="form-control form-select" onchange="setSkill()">
                                        <option value="">-- Select Skill --</option>
                                        <?php foreach ($existing_skills as $skill): ?>
                                            <option value="<?php echo $skill; ?>"><?php echo $skill; ?></option>
                                        <?php endforeach; ?>
                                        <option value="custom">Add a new skill</option>
                                    </select>
                                </div>
                                <input type="text" id="add_skill" name="add_skill" class="form-control" style="margin-top: 0.75rem;" placeholder="Type your skill here" required>
                            </div>

                            <!-- Other Skills Field -->
                            <div class="form-group">
                                <label class="form-label" for="other_skills">Other Skills (Put N/A if none)</label>
                                <textarea id="other_skills" name="other_skills" class="form-control" rows="3" placeholder=""></textarea>
                            </div>

                            <!-- Service Fee -->
                            <div class="form-group">
                                <label class="form-label" for="service_fee">Service Fee</label>
                                <div class="currency-wrapper">
                                    <input type="number" id="service_fee" name="service_fee" class="form-control currency-input" step="0.01" min="0" required>
                                    <span class="input-addon"></span>
                                </div>
                                <div class="form-help">Set your rate for the service you provide</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title"><i class="fas fa-file-upload"></i> Profile Documents</h3>
                        <div class="form-grid">
                            <!-- 2x2 Picture -->
                            <div class="form-group">
                                <label class="form-label" for="picture">2x2 Picture</label>
                                <div class="file-input-container">
                                    <input type="file" id="picture" name="picture" class="file-input" accept="image/*" required onchange="previewImage(this, 'picture-image', 'picture-preview', 'picture-name')">
                                    <label for="picture" class="file-input-label">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <span>Upload your 2x2 photo (JPG, PNG)</span>
                                    </label>
                                </div>
                                <div id="picture-preview" class="file-preview">
                                    <img id="picture-image" src="#" alt="Picture Preview">
                                    <span id="picture-name" class="file-name"></span>
                                </div>
                                <div class="form-help">Max size: 2MB. Required for your profile</div>
                            </div>

                            <!-- Resume -->
                            <div class="form-group">
                                <label class="form-label" for="resume">Resume (Optional)</label>
                                <div class="file-input-container">
                                    <input type="file" id="resume" name="resume" class="file-input" accept=".pdf,.doc,.docx" onchange="previewFile(this, 'resume-preview', 'resume-name')">
                                    <label for="resume" class="file-input-label">
                                        <i class="fas fa-file-alt"></i>
                                        <span>Upload your resume (PDF, DOC)</span>
                                    </label>
                                </div>
                                <div id="resume-preview" class="file-preview">
                                    <i class="fas fa-file-pdf fa-3x" style="color: var(--primary);"></i>
                                    <span id="resume-name" class="file-name"></span>
                                </div>
                                <div class="form-help">Max size: 5MB. Highlight your experience</div>
                            </div>



  

                            <!-- Barangay Clearance -->
                            <div class="form-group">
                                <label class="form-label" for="barangay_clearance">Barangay Clearance</label>
                                <div class="file-input-container">
                                    <input type="file" id="barangay_clearance" name="barangay_clearance" class="file-input" accept=".pdf,.jpg,.jpeg,.png" required onchange="previewFileOrImage(this, 'brgy-preview', 'brgy-name', 'brgy-image')">
                                    <label for="barangay_clearance" class="file-input-label">
                                        <i class="fas fa-home"></i>
                                        <span>Upload your Barangay Clearance</span>
                                    </label>
                                </div>
                                <div id="brgy-preview" class="file-preview">
                                    <img id="brgy-image" src="#" alt="Barangay Clearance Preview" style="display: none;">
                                    <i id="brgy-icon" class="fas fa-file-pdf fa-3x" style="color: var(--primary);"></i>
                                    <span id="brgy-name" class="file-name"></span>
                                </div>
                                <div class="form-help">Verifies your residency and good standing</div>
                            </div>

                            <!-- Voter's ID -->
                            <div class="form-group">
                                <label class="form-label" for="voter_id">Upload Any Goverment's ID</label>
                                <div class="file-input-container">
                                    <input type="file" id="voter_id" name="voter_id" class="file-input" accept=".pdf,.jpg,.jpeg,.png" required onchange="previewFileOrImage(this, 'voter-preview', 'voter-name', 'voter-image')">
                                    <label for="voter_id" class="file-input-label">
                                        <i class="fas fa-vote-yea"></i>
                                        <span>Upload your Voter's ID</span>
                                    </label>
                                </div>
                                <div id="voter-preview" class="file-preview">
                                    <img id="voter-image" src="#" alt="Voter ID Preview" style="display: none;">
                                    <i id="voter-icon" class="fas fa-file-pdf fa-3x" style="color: var(--primary);"></i>
                                    <span id="voter-name" class="file-name"></span>
                                </div>
                                <div class="form-help">Used for residency validation</div>
                            </div>



                    <div class="progress-bar">
                        <div class="progress-bar-inner" id="form-progress"></div>
                    </div>
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        <i class="fas fa-user-plus"></i> Submit Application
                    </button>
                    <div class="login-link">
                        Already registered? <a href="login_worker.php">Log in here</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Handle skill selection/custom input
    function setSkill() {
        const selectElement = document.getElementById("existing_skills");
        const inputElement = document.getElementById("add_skill");
        
        if (selectElement.value === "custom") {
            inputElement.value = "";
            inputElement.focus();
        } else {
            inputElement.value = selectElement.value;
        }
    }

    // Preview image files
    function previewImage(input, imgId, previewContainerId, fileNameId) {
        const preview = document.getElementById(imgId);
        const previewContainer = document.getElementById(previewContainerId);
        const fileNameElement = document.getElementById(fileNameId);
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                fileNameElement.textContent = input.files[0].name;
                previewContainer.style.display = 'flex';
            }
            reader.readAsDataURL(input.files[0]);
        } else {
            previewContainer.style.display = 'none';
        }
    }

    // Preview document files
    function previewFile(input, previewContainerId, fileNameId) {
        const previewContainer = document.getElementById(previewContainerId);
        const fileNameElement = document.getElementById(fileNameId);
        
        if (input.files && input.files[0]) {
            fileNameElement.textContent = input.files[0].name;
            previewContainer.style.display = 'flex';
        } else {
            previewContainer.style.display = 'none';
        }
    }

    // Preview file or image based on file type
    function previewFileOrImage(input, previewContainerId, fileNameId, imageId) {
        const previewContainer = document.getElementById(previewContainerId);
        const fileNameElement = document.getElementById(fileNameId);
        const imageElement = document.getElementById(imageId);
        const iconElement = document.getElementById(previewContainerId.replace('-preview', '-icon'));
        
        if (input.files && input.files[0]) {
            const file = input.files[0];
            fileNameElement.textContent = file.name;
            
            // Check if file is an image
            if (file.type.match('image.*')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imageElement.src = e.target.result;
                    imageElement.style.display = 'block';
                    if (iconElement) iconElement.style.display = 'none';
                }
                reader.readAsDataURL(file);
            } else {
                // It's a document
                if (imageElement) imageElement.style.display = 'none';
                if (iconElement) iconElement.style.display = 'block';
            }
            
            previewContainer.style.display = 'flex';
        } else {
            previewContainer.style.display = 'none';
        }
    }

    // Form validation
    function validateForm() {
        let isValid = true;
        const form = document.getElementById('worker-form');
        
        // Check all required fields
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('invalid');
                isValid = false;
                
                // Scroll to first invalid field
                if (isValid === false) {
                    field.focus();
                    field.scrollIntoView({behavior: 'smooth', block: 'center'});
                    isValid = false;
                }
            } else {
                field.classList.remove('invalid');
            }
        });
        
        if (!isValid) {
            alert('Please fill in all required fields before submitting.');
        }
        
        return isValid;
    }

    // Form progress tracking
    const form = document.getElementById('worker-form');
    const progressBar = document.getElementById('form-progress');
    const requiredFields = form.querySelectorAll('[required]');
    const totalRequired = requiredFields.length;

    function updateProgress() {
        let filledCount = 0;
        
        requiredFields.forEach(field => {
            if (field.value.trim() !== '') {
                filledCount++;
                field.classList.remove('invalid');
            }
        });
        
        const progressPercent = (filledCount / totalRequired) * 100;
        progressBar.style.width = progressPercent + '%';
        
        // Enable/disable submit button based on completion
        const submitBtn = document.getElementById('submit-btn');
        if (filledCount === totalRequired) {
            submitBtn.disabled = false;
        } else {
            submitBtn.disabled = true;
        }
    }

    // Listen for input on all fields
    form.querySelectorAll('input, select, textarea').forEach(field => {
        field.addEventListener('input', updateProgress);
        field.addEventListener('change', updateProgress);
        
        // Remove invalid class when user starts typing
        field.addEventListener('input', function() {
            this.classList.remove('invalid');
        });
    });

    // Initial progress update
    window.addEventListener('DOMContentLoaded', updateProgress);
    updateProgress();
    </script>
</body>
</html>

<style>
    select#gender {
    width: 100%;
    padding: 0.75rem 1rem;
    font-size: 1rem;
    color: var(--dark);
    background-color: var(--gray-100);
    border: 2px solid var(--gray-200);
    border-radius: var(--radius);
    transition: all 0.2s ease;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3E%3Cpath fill='%236b6b76' d='M4.646 6.646a.5.5 0 0 1 .708 0L8 9.293l2.646-2.647a.5.5 0 0 1 .708.708l-3 3a.5.5 0 0 1-.708 0l-3-3a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 1rem center;
    padding-right: 2.5rem;
    cursor: pointer;
}

select#gender:focus {
    outline: none;
    border-color: var(--primary);
    background-color: white;
    box-shadow: 0 0 0 3px rgba(232, 80, 91, 0.1);
}

select#gender option {
    background-color: white;
    color: var(--dark);
    padding: 0.5rem;
}

/* Style for when the select is open (for supported browsers) */
select#gender:active, 
select#gender:focus {
    border-bottom-left-radius: 0;
    border-bottom-right-radius: 0;
}

/* Add a nice hover effect */
select#gender:hover {
    border-color: var(--gray-300);
}

/* Style for invalid state */
select#gender.invalid {
    border-color: #ff5252;
    background-color: rgba(255, 82, 82, 0.05);
}

/* Placeholder styling (first option) */
select#gender option:first-child {
    color: var(--gray-400);
}
        /* Custom properties */
        :root {
            --primary: #e8505b;
            --primary-dark: #d9303c;
            --secondary: #14b8a6;
            --accent: #ffc639;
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
            background-image: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23bbb' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E");
            padding: 40px 20px;
            min-height: 100vh;
        }

        .page-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .page-header {
            text-align: center;
            margin-bottom: 1rem;
        }

        .page-header h1 {
            color: var(--primary);
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            position: relative;
            display: inline-block;
        }

        .page-header h1::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            width: 80px;
            height: 4px;
            background: var(--accent);
            transform: translateX(-50%);
            border-radius: 2px;
        }

        .page-header p {
            color: var(--gray-500);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 1.5rem auto 0;
        }

        .form-container {
            background: var(--light);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            position: relative;
        }

        .form-header {
            background: var(--primary);
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }

        .form-header::before {
            content: '';
            position: absolute;
            top: -80px;
            right: -80px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .form-header::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: -50px;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .form-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .form-header p {
            opacity: 0.9;
            font-size: 1rem;
            max-width: 500px;
            position: relative;
            z-index: 1;
        }

        .approval-notice {
            margin-top: 1rem;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: var(--radius);
            display: inline-block;
        }
        
        .approval-notice i {
            margin-right: 0.5rem;
        }

        .form-body {
            padding: 2rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .form-section {
            margin-bottom: 2rem;
        }

        .form-section-title {
            font-size: 1.2rem;
            color: var(--dark);
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-200);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .form-section-title i {
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--gray-500);
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            color: var(--dark);
            background-color: var(--gray-100);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius);
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            background-color: white;
            box-shadow: 0 0 0 3px rgba(232, 80, 91, 0.1);
        }

        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 16 16'%3E%3Cpath fill='%236b6b76' d='M4.646 6.646a.5.5 0 0 1 .708 0L8 9.293l2.646-2.647a.5.5 0 0 1 .708.708l-3 3a.5.5 0 0 1-.708 0l-3-3a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            padding-right: 2.5rem;
        }

        .form-help {
            font-size: 0.85rem;
            color: var(--gray-400);
            margin-top: 0.5rem;
        }

        .file-input-container {
            position: relative;
        }

        .file-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background-color: var(--gray-100);
            border: 2px dashed var(--gray-300);
            border-radius: var(--radius);
            text-align: center;
            color: var(--gray-500);
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .file-input-label:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .file-input-label i {
            font-size: 1.5rem;
            margin-right: 0.75rem;
        }

        .file-preview {
            margin-top: 1rem;
            text-align: center;
            display: none;
        }

        .file-preview img {
            max-width: 150px;
            max-height: 150px;
            border-radius: var(--radius);
            border: 2px solid var(--gray-200);
            padding: 0.25rem;
            background: white;
        }

        .file-name {
            display: block;
            margin-top: 0.5rem;
            font-size: 0.85rem;
            color: var(--gray-500);
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .form-footer {
            padding: 1.5rem 2rem;
            background-color: var(--gray-100);
            border-top: 1px solid var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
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
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .btn i {
            margin-right: 0.5rem;
        }

        .login-link {
            color: var(--gray-500);
            font-size: 0.9rem;
        }

        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .currency-wrapper {
            position: relative;
        }

        .currency-wrapper::before {
            content: '₱';
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-500);
        }

        .currency-input {
            padding-left: 2rem;
        }

        .input-addon {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-500);
            font-size: 0.9rem;
        }

        /* Section transition effect */
        .form-section {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeIn 0.5s forwards;
        }

        .form-section:nth-child(1) { animation-delay: 0.1s; }
        .form-section:nth-child(2) { animation-delay: 0.3s; }
        .form-section:nth-child(3) { animation-delay: 0.5s; }

        @keyframes fadeIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-body, .form-header {
                padding: 1.5rem;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
        }

        /* Custom dropdown styling */
        .custom-select-wrapper {
            position: relative;
        }

        .custom-select {
            position: relative;
            display: block;
            width: 100%;
        }

        /* Progress indicator */
        .progress-bar {
            height: 6px;
            background-color: var(--gray-200);
            border-radius: 3px;
            overflow: hidden;
            margin-top: 1rem;
        }

        .progress-bar-inner {
            height: 100%;
            background-color: var(--secondary);
            transition: width 0.3s ease;
            width: 0;
        }
    </style>