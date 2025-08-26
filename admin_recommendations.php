<?php 
session_start(); 
include('db.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Unauthorized access! Please log in as admin.'); window.location='login_admin.php';</script>";
    exit();
}

// Ensure admin_id is set
if (!isset($_SESSION['admin_id'])) {
    $username = $_SESSION['admin_username'] ?? null;

    if ($username) {
        $sql = "SELECT id FROM admins WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $_SESSION['admin_id'] = $row['id']; // ✅ Now admin_id is set
        } else {
            echo "<script>alert('Admin not found! Please log in again.'); window.location='login_admin.php';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Session expired! Please log in again.'); window.location='login_admin.php';</script>";
        exit();
    }
}

// Process the form submission for posting recommendations
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $admin_id = $_SESSION['admin_id']; // ✅ Now it will not be NULL

    // Ensure the recommendations table exists
    $sql_check = "CREATE TABLE IF NOT EXISTS recommendations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        location VARCHAR(255) NOT NULL,
        admin_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
    )";
    $conn->query($sql_check);

    // Insert recommendation into the database
    $sql = "INSERT INTO recommendations (title, description, location, admin_id, created_at) 
            VALUES (?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $title, $description, $location, $admin_id);

    if ($stmt->execute()) {
        echo "<script>alert('Recommendation posted successfully!'); window.location='admin_dashboard.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error posting recommendation: " . $stmt->error . "'); window.location='admin_recommendations.php';</script>";
        exit();
    }
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Recommendation</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #5271ff;
            --secondary: #ff6b6b;
            --dark: #2c3e50;
            --light: #f8f9fa;
            --success: #2ecc71;
            --border: #e9ecef;
            --shadow: rgba(0, 0, 0, 0.05);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: var(--dark);
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 20px var(--shadow);
            overflow: hidden;
        }
        
        .header {
            background: var(--primary);
            color: white;
            padding: 20px 30px;
            position: relative;
        }
        
        .header h2 {
            font-size: 24px;
            font-weight: 600;
        }
        
        .header p {
            opacity: 0.8;
            margin-top: 5px;
        }
        
        .form-container {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(82, 113, 255, 0.1);
            outline: none;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s, transform 0.2s;
        }
        
        .btn:hover {
            background: #4262e8;
            transform: translateY(-2px);
        }
        
        .btn-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .back-link {
            color: #6c757d;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        
        .back-link i {
            margin-right: 5px;
        }
        
        .back-link:hover {
            color: var(--dark);
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2>Post a Job or Training Recommendation</h2>
        <p>Share opportunities that might benefit your clients and workers</p>
    </div>
    
    <div class="form-container">
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" class="form-control" placeholder="Enter a descriptive title" required>
            </div>

            <div class="form-group">
                <label for="description">Description and Specific date</label>
                <textarea id="description" name="description" class="form-control" placeholder="Provide details about this opportunity..." required></textarea>
            </div>

            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" class="form-control" placeholder="City, region, or remote" required>
            </div>

            <div class="form-group">
                <label for="time">Time</label>
                <input type="time" id="time" name="time" class="form-control" required>
            </div>

            <div class="btn-container">
                <a href="admin_dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                <button type="submit" class="btn">Post Recommendation</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
