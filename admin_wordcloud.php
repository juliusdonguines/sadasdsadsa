<?php
session_start();
include('db.php');

if (!isset($_SESSION['admin_username'])) {
    echo "<script>alert('Please log in as admin first.'); window.location='login_admin.php';</script>";
    exit();
}

// Fetch all pending training requests and related worker info
$sql = "SELECT tr.skill_to_train, tr.motivation, w.full_name, w.contact_num, w.begy
        FROM training_requests tr
        JOIN workers w ON tr.worker_username = w.username
        WHERE tr.status = 'pending'";
$result = mysqli_query($conn, $sql);

$word_counts = [];
$skill_requests = [];

while ($row = mysqli_fetch_assoc($result)) {
    $skills = explode(',', $row['skill_to_train']);
    foreach ($skills as $skill) {
        $skill = strtolower(trim($skill)); // Normalize for consistency
        if ($skill !== '') {
            $word_counts[$skill] = isset($word_counts[$skill]) ? $word_counts[$skill] + 1 : 1;
            $skill_requests[$skill][] = [
                'full_name' => $row['full_name'],
                'contact_num' => $row['contact_num'],
                'begy' => $row['begy'],
                'motivation' => $row['motivation']
            ];
        }
    }
}

// Sort by count for more prominence to popular skills
arsort($word_counts);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Training Requests Analytics</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --primary-light: #34495e;
            --accent-color: #3498db;
            --accent-light: #5dade2;
            --accent-dark: #2980b9;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --text-color: #333;
            --text-light: #666;
            --background-color: #f5f7fa;
            --card-color: #ffffff;
            --border-radius: 10px;
            --box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .dashboard-header {
            background-color: var(--primary-color);
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            position: relative;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .page-title {
            color: white;
            font-size: 24px;
            font-weight: 600;
            margin: 5px 0;
        }

        .breadcrumb {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.7);
            margin-top: 4px;
        }

        .nav-links {
            display: flex;
            gap: 10px;
        }

        .nav-link {
            display: inline-flex;
            align-items: center;
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            transition: var(--transition);
            font-weight: 500;
            margin: 5px 0;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .nav-link i {
            margin-right: 8px;
            font-size: 16px;
        }

        /* Dashboard cards */
        .dashboard-card {
            background-color: var(--card-color);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
            margin-bottom: 30px;
        }

        .card-header {
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .card-title {
            font-size: 20px;
            color: var(--primary-color);
            font-weight: 600;
        }

        .card-description {
            color: var(--text-light);
            margin-bottom: 20px;
            font-size: 15px;
        }

        /* Word Cloud */
        .word-cloud-container {
            background-color: var(--card-color);
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-top: 10px;
        }

        .word-cloud {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
            padding: 30px;
            min-height: 200px;
            background-color: #f8fafc;
            border-radius: var(--border-radius);
        }

        .word {
            padding: 8px 15px;
            border-radius: 30px;
            background-color: var(--accent-color);
            color: white;
            cursor: pointer;
            transition: var(--transition);
            user-select: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
            margin: 5px;
        }

        .word:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 8px 12px rgba(0, 0, 0, 0.15);
            background-color: var(--accent-dark);
        }

        .word.active {
            background-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.2);
        }

        /* Details Section */
        .details-container {
            margin-top: 30px;
            display: none;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }

        .skill-title {
            font-size: 22px;
            color: var(--primary-color);
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .skill-title i {
            margin-right: 10px;
            color: var(--accent-color);
        }

        .details-count {
            background-color: var(--accent-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .details-box {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: var(--transition);
            border-top: 4px solid var(--accent-color);
        }

        .details-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .details-header {
            background-color: #f8fafc;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .details-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
            display: flex;
            align-items: center;
        }

        .details-name i {
            margin-right: 8px;
            color: var(--accent-color);
        }

        .details-content {
            padding: 15px;
        }

        .details-info {
            margin-bottom: 15px;
        }

        .info-item {
            display: flex;
            margin-bottom: 8px;
            align-items: flex-start;
        }

        .info-label {
            font-weight: 600;
            min-width: 80px;
            color: var(--text-light);
            font-size: 14px;
        }

        .info-value {
            flex: 1;
            font-size: 15px;
        }

        .motivation-text {
            background-color: #f8fafc;
            padding: 12px;
            border-radius: 6px;
            border-left: 3px solid var(--accent-color);
            font-style: italic;
            color: var(--text-color);
            line-height: 1.5;
            margin-top: 5px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .nav-links {
                margin-top: 15px;
                flex-wrap: wrap;
                width: 100%;
            }
            
            .nav-link {
                width: 100%;
                justify-content: center;
            }
            
            .word-cloud {
                padding: 15px;
            }
            
            .word {
                margin: 4px;
                padding: 6px 12px;
            }
            
            .details-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .container {
                padding: 10px;
            }
            
            .dashboard-card {
                padding: 15px;
            }
            
            .card-title {
                font-size: 18px;
            }
            
            .details-box {
                margin-bottom: 15px;
            }
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 15px;
        }

        .empty-state p {
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="container">
            <div class="header-content">
                <div>
                    <h1 class="page-title">Training Requests Analytics</h1>
                    <div class="breadcrumb">Admin Dashboard > Training Analytics</div>
                </div>
                <div class="nav-links">
                    <a href="admin_recommendations.php" class="nav-link">
                        <i class="fas fa-chalkboard-teacher"></i> Post Training
                    </a>
                    <a href="admin_dashboard.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="dashboard-card">
            <div class="card-header">
                <h2 class="card-title">Most Requested Training Skills</h2>
            </div>
            <p class="card-description">
                The size of each skill represents how frequently it has been requested. Click on any skill to view detailed information about the requesters and their motivations.
            </p>
            
            <div class="word-cloud-container">
                <?php if (count($word_counts) > 0): ?>
                    <div class="word-cloud">
                        <?php foreach ($word_counts as $word => $count): 
                            // Calculate font size based on count, with min and max limits
                            // Dramatically increase the max size to make popular items stand out more
                            $minSize = 14;
                            $maxSize = 42; // Increased from 28 to 42 for more dramatic effect
                            
                            // Apply exponential scaling to make differences more pronounced
                            // Using power of 1.5 to make popular items grow much larger
                            $fontSize = $minSize + pow($count, 1.5) * 3;
                            
                            // Cap the maximum size
                            $fontSize = min($fontSize, $maxSize);
                            
                            // Set different background colors based on popularity with more vibrant colors
                            if ($count >= 5) {
                                $bgColor = '#e74c3c'; // More popular - reddish
                                $fontWeight = 700; // Bold
                                // Add a subtle glow effect to the most popular items
                                $textShadow = '0 0 5px rgba(255,255,255,0.3)';
                            } elseif ($count >= 3) {
                                $bgColor = '#f39c12'; // Medium popular - orange
                                $fontWeight = 600; // Semi-bold
                                $textShadow = 'none';
                            } else {
                                $bgColor = '#3498db'; // Less popular - blue
                                $fontWeight = 500; // Regular
                                $textShadow = 'none';
                            }
                        ?>
                            <span class="word" 
                                  data-skill="<?php echo htmlspecialchars($word); ?>" 
                                  style="font-size: <?php echo $fontSize; ?>px; background-color: <?php echo $bgColor; ?>">
                                <?php echo htmlspecialchars(ucfirst($word)); ?> 
                                <span style="margin-left: 5px; font-size: 12px; background: rgba(0,0,0,0.1); padding: 2px 6px; border-radius: 10px;">
                                    <?php echo $count; ?>
                                </span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <p>No training requests found. Check back later when workers submit new requests.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="details-container" id="details-container">
            <div class="dashboard-card">
                <div class="details-header">
                    <h3 class="skill-title">
                        <i class="fas fa-users"></i> 
                        Training Requests for: <span id="selected-skill"></span>
                    </h3>
                    <div class="details-count" id="request-count"></div>
                </div>
                <div class="details-grid" id="details-boxes"></div>
            </div>
        </div>
    </div>

    <script>
        // Store skill data from PHP
        const skillData = <?php echo json_encode($skill_requests); ?>;
        const wordElements = document.querySelectorAll('.word');
        const detailsContainer = document.getElementById('details-container');
        const detailsBoxes = document.getElementById('details-boxes');
        const selectedSkillText = document.getElementById('selected-skill');
        const requestCountElement = document.getElementById('request-count');
        
        // Track active word element
        let activeWord = null;

        wordElements.forEach(word => {
            word.addEventListener('click', () => {
                // Remove active class from previous element
                if (activeWord) {
                    activeWord.classList.remove('active');
                }
                
                // Add active class to current element
                word.classList.add('active');
                activeWord = word;
                
                const skill = word.getAttribute('data-skill');
                selectedSkillText.textContent = skill.charAt(0).toUpperCase() + skill.slice(1);
                detailsBoxes.innerHTML = '';

                if (skillData[skill]) {
                    // Update request count
                    requestCountElement.textContent = `${skillData[skill].length} Request${skillData[skill].length > 1 ? 's' : ''}`;
                    
                    // Create details boxes for each request
                    skillData[skill].forEach(entry => {
                        const box = document.createElement('div');
                        box.className = 'details-box';
                        box.innerHTML = `
                            <div class="details-header">
                                <h3 class="details-name">
                                    <i class="fas fa-user"></i>
                                    ${entry.full_name}
                                </h3>
                            </div>
                            <div class="details-content">
                                <div class="details-info">
                                    <div class="info-item">
                                        <span class="info-label">Contact</span>
                                        <span class="info-value">
                                            <i class="fas fa-phone-alt" style="margin-right:5px; color:#666;"></i>
                                            ${entry.contact_num}
                                        </span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Barangay</span>
                                        <span class="info-value">
                                            <i class="fas fa-map-marker-alt" style="margin-right:5px; color:#666;"></i>
                                            ${entry.begy}
                                        </span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Motivation</span>
                                </div>
                                <div class="motivation-text">
                                    "${entry.motivation}"
                                </div>
                            </div>
                        `;
                        detailsBoxes.appendChild(box);
                    });
                    
                    // Show details container with animation
                    detailsContainer.style.display = 'block';
                    
                    // Scroll to details section
                    setTimeout(() => {
                        detailsContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }, 100);
                }
            });
        });
    </script>
</body>
</html>