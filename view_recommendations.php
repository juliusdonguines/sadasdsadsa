<?php 
session_start(); 
include('db.php');  

// First, let's create the registrations table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS user_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recommendation_id INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_registration (user_id, recommendation_id)
)";
$conn->query($create_table_sql);

// Assume user_id is stored in session, or use a default for now
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1;

// Handle registration via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $recommendation_id = intval($_POST['recommendation_id']);
    
    $register_sql = "INSERT IGNORE INTO user_registrations (user_id, recommendation_id) VALUES (?, ?)";
    $stmt = $conn->prepare($register_sql);
    $stmt->bind_param("ii", $user_id, $recommendation_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    exit();
}

// Fetch recommendations from the database 
$sql = "SELECT r.*, ur.user_id as is_registered 
        FROM recommendations r 
        LEFT JOIN user_registrations ur ON r.id = ur.recommendation_id AND ur.user_id = ?
        ORDER BY r.created_at DESC"; 
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>  

<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8">     
    <meta name="viewport" content="width=device-width, initial-scale=1.0">     
    <title>Career Opportunities Hub</title>     
    <link rel="stylesheet" href="styles.css"> <!-- Keep your existing CSS file -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #5271ff;
            --secondary: #6f8aff;
            --dark: #34495e;
            --light: #ecf0f1;
            --accent: #f39c12;
            --success: #27ae60;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }
        
        .header-section {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 40px;
            position: relative;
            min-height: 60px;
        }
        
        .back-button {
            position: absolute;
            left: 0;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 25px;
            font-size: 0.95rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(82, 113, 255, 0.3);
            z-index: 10;
            cursor: pointer;
        }
        
        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(82, 113, 255, 0.4);
            text-decoration: none;
            color: white;
        }
        
        .back-button:active {
            transform: translateY(0);
        }
        
        h2 {
            text-align: center;
            font-size: 2.5rem;
            color: var(--dark);
            margin: 0;
            position: relative;
            padding-bottom: 15px;
        }
        
        h2:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--primary);
            border-radius: 2px;
        }
        
        .recommendation-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .recommendation-card {
            background-color: white;
            border-radius: 12px;
            overflow: visible; /* Changed from hidden to visible */
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            opacity: 0;
            animation: fadeIn 0.5s forwards;
        }
        
        @keyframes fadeIn {
            to { opacity: 1; }
        }
        
        .recommendation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .recommendation-card h3 {
            background-color: var(--primary);
            color: white;
            padding: 15px 20px;
            margin: 0;
            font-size: 1.3rem;
            border-radius: 12px 12px 0 0;
        }
        
        .card-content {
            padding: 20px;
        }
        
        .recommendation-card p {
            margin-bottom: 12px;
            font-size: 0.95rem;
        }
        
        .recommendation-card p:last-child {
            margin-bottom: 0;
        }
        
        .recommendation-card p strong {
            color: var(--dark);
            display: inline-block;
            width: 100px;
        }
        
        .location-badge {
            display: inline-flex;
            align-items: center;
            background-color: #e6eaff;
            color: var(--primary);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin-bottom: 15px;
            font-weight: 500;
        }
        
        .location-badge i {
            margin-right: 5px;
        }
        
        .date-time {
            color: #777;
            font-size: 0.9rem;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .date-time i {
            color: var(--primary);
            margin-right: 5px;
        }
        
        .date, .time {
            display: inline-block;
            margin-right: 15px;
        }
        
        .register-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            text-align: center;
        }
        
        .register-btn {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(82, 113, 255, 0.3);
        }
        
        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(82, 113, 255, 0.4);
        }
        
        .register-btn:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .register-btn:disabled:hover {
            transform: none;
            box-shadow: none;
        }
        
        .registered-status {
            background: linear-gradient(135deg, var(--success), #2ecc71);
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
            animation: registrationSuccess 0.5s ease-out;
            position: relative;
        }
        
        .menu-dots {
            background: none;
            border: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 8px; /* Increased padding for better clickability */
            border-radius: 50%;
            transition: background-color 0.3s ease;
            margin-left: 5px;
        }
        
        .menu-dots:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .proof-menu {
            position: absolute;
            top: calc(100% + 10px); /* Positioned below the registered status */
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            padding: 20px;
            width: 320px;
            z-index: 9999; /* Very high z-index */
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            border: 1px solid #e0e0e0;
        }
        
        .proof-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .proof-menu::before {
            content: '';
            position: absolute;
            top: -8px;
            right: 20px;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-bottom: 8px solid white;
        }
        
        .proof-content {
            text-align: left;
            color: #333;
        }
        
        .proof-title {
            font-weight: 600;
            color: var(--success);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1.1rem;
        }
        
        .proof-details {
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 10px;
            color: #555;
        }
        
        .proof-details strong {
            color: #333;
            display: inline-block;
            width: 80px;
        }
        
        .proof-id {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 12px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: var(--primary);
            text-align: center;
            margin: 15px 0;
            border: 2px dashed var(--primary);
        }
        
        .close-menu {
            position: absolute;
            top: 10px;
            right: 15px;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #999;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: all 0.2s ease;
        }
        
        .close-menu:hover {
            color: #333;
            background-color: #f0f0f0;
        }
        
        @keyframes registrationSuccess {
            0% {
                opacity: 0;
                transform: scale(0.8);
            }
            100% {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
        
        .error-message {
            background: #e74c3c;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .recommendation-list {
                grid-template-columns: 1fr;
            }
            
            h2 {
                font-size: 2rem;
            }
            
            .back-button {
                position: static;
                transform: none;
                margin-bottom: 20px;
                display: inline-flex;
            }
            
            .back-button:hover {
                transform: translateY(-2px);
            }
            
            .header-section {
                text-align: center;
            }
            
            .header-section h2 {
                margin-top: 20px;
            }
            
            .proof-menu {
                width: 280px;
                right: -20px; /* Adjust for mobile */
            }
        }
    </style>
</head> 
<body>     
    <div class="header-section">
        <a href="worker_home.php" class="back-button">
            <i class="fas fa-arrow-left"></i>
            Back to Home
        </a>
        <h2>Job & Training Recommendations</h2>
    </div>          

    <div class="recommendation-list">  
        <?php while ($row = $result->fetch_assoc()): ?>             
            <div class="recommendation-card">                 
                <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                <div class="card-content">
                    <div class="location-badge">
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo htmlspecialchars($row['location']); ?>
                    </div>
                    
                    <p><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                    <div class="time">
                        <i class="far fa-clock"></i>
                        <?php echo date("g:i A", strtotime($row['created_at'])); ?>
                    </div>
                    
                    <div class="date-time">
                        <div class="date">
                            <i class="far fa-calendar-alt"></i>
                            <?php echo date("F j, Y", strtotime($row['created_at'])); ?>
                        </div>
                    </div>
                    
                    <div class="register-section">
                        <?php if ($row['is_registered']): ?>
                            <div class="registered-status">
                                <i class="fas fa-check-circle"></i>
                                Registered to this training
                                <button class="menu-dots" onclick="toggleProofMenu(<?php echo $row['id']; ?>, this)">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="proof-menu" id="proof-menu-<?php echo $row['id']; ?>">
                                    <button class="close-menu" onclick="hideProofMenu(<?php echo $row['id']; ?>)">×</button>
                                    <div class="proof-content">
                                        <div class="proof-title">
                                            <i class="fas fa-certificate"></i>
                                            Registration Proof
                                        </div>
                                        <div class="proof-details">
                                            <strong>Training:</strong> <?php echo htmlspecialchars($row['title']); ?>
                                        </div>
                                        <div class="proof-details">
                                            <strong>Location:</strong> <?php echo htmlspecialchars($row['location']); ?>
                                        </div>
                                        <div class="proof-details">
                                            <strong>Date:</strong> <?php echo date("F j, Y", strtotime($row['created_at'])); ?>
                                        </div>
                                        <div class="proof-id">
                                            Registration ID: REG-<?php echo str_pad($row['id'], 6, '0', STR_PAD_LEFT); ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: #666; text-align: center; margin-top: 15px;">
                                            Show this proof when you arrive at the training location
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <button class="register-btn" onclick="registerForTraining(<?php echo $row['id']; ?>, this, '<?php echo htmlspecialchars($row['title']); ?>', '<?php echo htmlspecialchars($row['location']); ?>', '<?php echo date("F j, Y", strtotime($row['created_at'])); ?>')">
                                <i class="fas fa-user-plus"></i>
                                Register Now
                            </button>
                        <?php endif; ?>
                    </div>
                </div>             
            </div>         
        <?php endwhile; ?>     
    </div>

    <script>
        function registerForTraining(recommendationId, buttonElement, title, location, date) {
            // Disable the button and show loading state
            buttonElement.disabled = true;
            buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering...';
            buttonElement.classList.add('loading');
            
            // Create FormData for the AJAX request
            const formData = new FormData();
            formData.append('action', 'register');
            formData.append('recommendation_id', recommendationId);
            
            // Send AJAX request
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Find the register section for this button
                    const registerSection = buttonElement.closest('.register-section');
                    
                    // Replace button with registered status including proof menu
                    registerSection.innerHTML = `
                        <div class="registered-status">
                            <i class="fas fa-check-circle"></i>
                            Registered to this training
                            <button class="menu-dots" onclick="toggleProofMenu(${recommendationId}, this)">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <div class="proof-menu" id="proof-menu-${recommendationId}">
                                <button class="close-menu" onclick="hideProofMenu(${recommendationId})">×</button>
                                <div class="proof-content">
                                    <div class="proof-title">
                                        <i class="fas fa-certificate"></i>
                                        Registration Proof
                                    </div>
                                    <div class="proof-details">
                                        <strong>Training:</strong> ${title}
                                    </div>
                                    <div class="proof-details">
                                        <strong>Location:</strong> ${location}
                                    </div>
                                    <div class="proof-details">
                                        <strong>Date:</strong> ${date}
                                    </div>
                                    <div class="proof-id">
                                        Registration ID: REG-${String(recommendationId).padStart(6, '0')}
                                    </div>
                                    <div style="font-size: 0.8rem; color: #666; text-align: center; margin-top: 15px;">
                                        Show this proof when you arrive at the training location
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                } else {
                    // Show error message
                    const registerSection = buttonElement.closest('.register-section');
                    registerSection.innerHTML += `
                        <div class="error-message">
                            Registration failed: ${data.error || 'Unknown error'}
                        </div>
                    `;
                    
                    // Re-enable the button
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = '<i class="fas fa-user-plus"></i> Register Now';
                    buttonElement.classList.remove('loading');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                
                // Show error message
                const registerSection = buttonElement.closest('.register-section');
                registerSection.innerHTML += `
                    <div class="error-message">
                        Registration failed. Please try again.
                    </div>
                `;
                
                // Re-enable the button
                buttonElement.disabled = false;
                buttonElement.innerHTML = '<i class="fas fa-user-plus"></i> Register Now';
                buttonElement.classList.remove('loading');
            });
        }
        
        function toggleProofMenu(recommendationId, buttonElement) {
            const menu = document.getElementById(`proof-menu-${recommendationId}`);
            const isVisible = menu.classList.contains('show');
            
            // Hide all other menus first
            document.querySelectorAll('.proof-menu').forEach(m => m.classList.remove('show'));
            
            // Toggle current menu
            if (!isVisible) {
                menu.classList.add('show');
                // Prevent event bubbling
                event.stopPropagation();
            }
        }
        
        function hideProofMenu(recommendationId) {
            const menu = document.getElementById(`proof-menu-${recommendationId}`);
            menu.classList.remove('show');
        }
        
        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.registered-status')) {
                document.querySelectorAll('.proof-menu').forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });
        
        // Prevent menu from closing when clicking inside it
        document.addEventListener('click', function(event) {
            if (event.target.closest('.proof-menu')) {
                event.stopPropagation();
            }
        });
        
        // Optional JavaScript for staggered card appearance
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.recommendation-card');
            
            cards.forEach((card, index) => {
                card.style.animationDelay = (index * 100) + 'ms';
            });
        });
    </script>
</body> 
</html>