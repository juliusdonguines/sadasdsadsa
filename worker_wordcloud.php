<?php
session_start();
include('db.php');

// Check if the worker is logged in
if (!isset($_SESSION['worker_username'])) {
    echo "<script>alert('Please log in first.'); window.location='login_worker.php';</script>";
    exit();
}

$worker_username = $_SESSION['worker_username'];
$sql = "SELECT full_name, contact_num, skills, other_skills, begy FROM workers WHERE username = '$worker_username'";
$result = mysqli_query($conn, $sql);
$worker_details = mysqli_fetch_assoc($result);

// Fetch all skills from workers table
$sql_worker_skills = "SELECT skills, other_skills FROM workers";
$result_worker_skills = mysqli_query($conn, $sql_worker_skills);

// Fetch skills from training requests
$sql_training_skills = "SELECT skill_to_train FROM training_requests";
$result_training_skills = mysqli_query($conn, $sql_training_skills);

$skills_set = [];

// Process worker skills
while ($row = mysqli_fetch_assoc($result_worker_skills)) {
    // Process 'skills' column
    if (!empty($row['skills'])) {
        $skills = explode(',', $row['skills']);
        foreach ($skills as $skill) {
            $skill = trim($skill);
            if ($skill !== '') {
                $skills_set[] = $skill;
            }
        }
    }
    
    // Process 'other_skills' column
    if (!empty($row['other_skills'])) {
        $other_skills = explode(',', $row['other_skills']);
        foreach ($other_skills as $skill) {
            $skill = trim($skill);
            if ($skill !== '') {
                $skills_set[] = $skill;
            }
        }
    }
}

// Process training request skills
while ($row = mysqli_fetch_assoc($result_training_skills)) {
    if (!empty($row['skill_to_train'])) {
        $skill = trim($row['skill_to_train']);
        if ($skill !== '') {
            $skills_set[] = $skill;
        }
    }
}

// Remove duplicates and sort alphabetically
$skills_set = array_unique($skills_set);
sort($skills_set);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Training</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1e88e5;
            --primary-dark: #1565c0;
            --secondary-color: #f5f5f5;
            --text-color: #333;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background-color: white;
            padding: 15px 0;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title {
            color: var(--primary-color);
            font-size: 28px;
            font-weight: 600;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            padding: 8px 16px;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .back-link:hover {
            background-color: #f0f7ff;
            transform: translateY(-2px);
        }

        .back-link i {
            margin-right: 8px;
        }

        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            margin-bottom: 30px;
        }

        .user-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .info-item {
            padding: 15px;
            background-color: #f0f7ff;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--primary-color);
        }

        .info-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
            display: block;
        }

        .info-value {
            font-weight: 600;
            font-size: 16px;
            color: var(--text-color);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #444;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(30, 136, 229, 0.2);
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23333' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            padding-right: 40px;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .btn {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        .btn:active {
            transform: translateY(0);
        }

        .submit-container {
            text-align: center;
            margin-top: 30px;
        }

        .submit-btn {
            min-width: 180px;
        }

        #otherSkillInput {
            display: none;
            animation: fadeIn 0.3s ease;
            margin-top: 15px;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Form section styling */
        .form-section-title {
            font-size: 20px;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
        }

        /* Skills categories styling */
        .skills-category {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: var(--border-radius);
            border-left: 3px solid #ddd;
        }

        .category-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #555;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .card {
                padding: 20px;
            }
            
            .header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .page-title {
                font-size: 24px;
            }
            
            .form-control {
                padding: 10px 12px;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="header-content">
                <h1 class="page-title">Skills Training Request</h1>
                <a href="worker_home.php" class="back-link">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <div class="user-info">
                <div class="info-item">
                    <span class="info-label">Your Name</span>
                    <span class="info-value"><?php echo htmlspecialchars($worker_details['full_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Contact Number</span>
                    <span class="info-value"><?php echo htmlspecialchars($worker_details['contact_num']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Barangay</span>
                    <span class="info-value"><?php echo htmlspecialchars($worker_details['begy']); ?></span>
                </div>
            </div>

            <form action="submit_training_request.php" method="post">
                <h2 class="form-section-title">Training Details</h2>
                
                <div class="form-group">
                    <label for="skill_to_train" class="form-label">Select Skill to Train</label>
                    <select name="skill_to_train" id="skill_to_train" class="form-control" onchange="toggleOtherSkillBox()" required>
                        <option value="">--Choose Skill--</option>
                        
                        <?php if (count($skills_set) > 0): ?>
                            <optgroup label="Available Skills">
                                <?php foreach ($skills_set as $skill): ?>
                                    <option value="<?php echo htmlspecialchars($skill); ?>"><?php echo htmlspecialchars(ucfirst($skill)); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        
                        <option value="other">Other (not listed)</option>
                    </select>
                </div>

                <div class="form-group" id="otherSkillInput">
                    <label for="other_skill" class="form-label">Enter New Skill</label>
                    <input type="text" name="other_skill" id="other_skill" class="form-control" placeholder="Please specify the skill you want to learn">
                </div>

                <div class="form-group">
                    <label for="motivation" class="form-label">Why do you want to learn this skill?</label>
                    <textarea name="motivation" id="motivation" class="form-control" placeholder="Explain how this skill will benefit you and your career goals..." required></textarea>
                </div>

                <div class="submit-container">
                    <button type="submit" class="btn submit-btn">
                        <i class="fas fa-paper-plane"></i> Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleOtherSkillBox() {
            const skillSelect = document.getElementById('skill_to_train');
            const otherSkillInput = document.getElementById('otherSkillInput');
            
            if (skillSelect.value === 'other') {
                otherSkillInput.style.display = 'block';
                document.getElementById('other_skill').setAttribute('required', 'required');
            } else {
                otherSkillInput.style.display = 'none';
                document.getElementById('other_skill').removeAttribute('required');
                document.getElementById('other_skill').value = '';
            }
        }
    </script>
</body>
</html>