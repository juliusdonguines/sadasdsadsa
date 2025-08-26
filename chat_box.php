<?php
session_start();
include('db.php');

// Identify sender and receiver
if (isset($_SESSION['client_username'])) { 
    $sender = $_SESSION['client_username']; 
    $receiver_table = "workers"; 
    $sender_table = "clients"; 
    $sender_type = "client"; 
    $receiver_type = "worker"; 
    $account_type = "worker"; 
} elseif (isset($_SESSION['worker_username'])) { 
    $sender = $_SESSION['worker_username']; 
    $receiver_table = "clients"; 
    $sender_table = "workers"; 
    $sender_type = "worker"; 
    $receiver_type = "client"; 
    $account_type = "client"; 
} else { 
    echo "<script>alert('Unauthorized access. Please log in.'); window.location='login.php';</script>"; 
    exit(); 
}

// Get receiver username from query
$receiver_username = isset($_GET['receiver']) ? trim($_GET['receiver']) : '';

$receiver_query = "SELECT id, full_name FROM $receiver_table WHERE username = ?";
$stmt = $conn->prepare($receiver_query);
$stmt->bind_param("s", $receiver_username);
$stmt->execute();
$receiver_result = $stmt->get_result();

if ($receiver_result->num_rows === 0) {
    echo "<script>alert('Receiver not found.'); window.location='home.php';</script>";
    exit();
} else {
    $receiver_data = $receiver_result->fetch_assoc();
    $receiver_id = $receiver_data['id'];
    $receiver_name = htmlspecialchars($receiver_data['full_name']);
}

// Get sender ID from sender table
$sender_query = "SELECT id FROM $sender_table WHERE username = ?";
$stmt = $conn->prepare($sender_query);
$stmt->bind_param("s", $sender);
$stmt->execute();
$sender_result = $stmt->get_result();

if ($sender_result->num_rows === 0) {
    echo "<script>alert('Sender not found. Please log in again.'); window.location='login.php';</script>";
    exit();
}

$sender_data = $sender_result->fetch_assoc();
$sender_id = $sender_data['id'];

// Handle message submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST['message'])) { 
    $message = mysqli_real_escape_string($conn, $_POST['message']); 

    $sql = "INSERT INTO chat_messages 
            (sender_id, receiver_id, message, account_type, sender_type, receiver_type, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())"; 

    $stmt = $conn->prepare($sql); 
    $stmt->bind_param("iissss", $sender_id, $receiver_id, $message, $account_type, $sender_type, $receiver_type); 
    $stmt->execute(); 
}

// Fetch chat messages
$chat_sql = "SELECT * FROM chat_messages 
             WHERE (sender_id = ? AND receiver_id = ? AND sender_type = ? AND receiver_type = ?)
                OR (sender_id = ? AND receiver_id = ? AND sender_type = ? AND receiver_type = ?)
             ORDER BY created_at ASC"; 

$stmt = $conn->prepare($chat_sql);
$stmt->bind_param("iissiiss", 
    $sender_id, $receiver_id, $sender_type, $receiver_type, 
    $receiver_id, $sender_id, $receiver_type, $sender_type
);
$stmt->execute();
$chat_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?php echo $receiver_name; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
        }

        .chat-container {
            width: 100%;
            max-width: 450px;
            height: 90vh;
            max-height: 700px;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }

        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            z-index: 10;
        }

        .back-btn {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: background-color 0.2s;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .back-btn:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff6b6b, #ee5a52);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
            color: white;
        }

        .user-info h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .user-status {
            font-size: 12px;
            opacity: 0.9;
        }

        .chat-messages {
            flex: 1;
            padding: 20px 15px;
            overflow-y: auto;
            background: #f8f9fa;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .chat-messages::-webkit-scrollbar {
            display: none;
        }

        .message-group {
            margin-bottom: 15px;
            display: flex;
            flex-direction: column;
        }

        .message-group.sent {
            align-items: flex-end;
        }

        .message-group.received {
            align-items: flex-start;
        }

        .message {
            max-width: 75%;
            padding: 12px 16px;
            border-radius: 20px;
            font-size: 14px;
            line-height: 1.4;
            word-wrap: break-word;
            animation: messageSlide 0.3s ease-out;
            position: relative;
            margin-bottom: 2px;
        }

        .message.sent {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 6px;
            margin-left: auto;
        }

        .message.received {
            background: white;
            color: #333;
            border: 1px solid #e1e8ed;
            border-bottom-left-radius: 6px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .message-time {
            font-size: 11px;
            opacity: 0.7;
            margin-top: 4px;
            text-align: center;
        }

        .input-container {
            padding: 15px 20px;
            background: white;
            border-top: 1px solid #e1e8ed;
            display: flex;
            align-items: end;
            gap: 10px;
        }

        .message-input {
            flex: 1;
            border: 1px solid #e1e8ed;
            border-radius: 20px;
            padding: 10px 15px;
            font-size: 14px;
            resize: none;
            outline: none;
            max-height: 100px;
            min-height: 40px;
            transition: border-color 0.2s;
            font-family: inherit;
        }

        .message-input:focus {
            border-color: #667eea;
        }

        .send-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            color: white;
            font-size: 16px;
        }

        .send-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .send-btn:active {
            transform: scale(0.95);
        }

        .send-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        @keyframes messageSlide {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            body {
                padding: 0;
            }

            .chat-container {
                max-width: 100%;
                height: 100vh;
                max-height: 100vh;
                border-radius: 0;
            }

            .chat-header {
                padding: 15px 20px;
                padding-top: calc(15px + env(safe-area-inset-top));
            }

            .message {
                max-width: 85%;
                font-size: 15px;
            }

            .input-container {
                padding: 15px;
                padding-bottom: calc(15px + env(safe-area-inset-bottom));
            }
        }

        @media (max-width: 480px) {
            .chat-header {
                padding: 12px 15px;
                padding-top: calc(12px + env(safe-area-inset-top));
            }

            .user-info h3 {
                font-size: 16px;
            }

            .message {
                max-width: 90%;
                padding: 10px 14px;
            }

            .input-container {
                padding: 12px;
                padding-bottom: calc(12px + env(safe-area-inset-bottom));
                gap: 8px;
            }

            .message-input {
                padding: 8px 12px;
                font-size: 16px; /* Prevents zoom on iOS */
            }

            .send-btn {
                width: 36px;
                height: 36px;
                font-size: 14px;
            }
        }

        /* Landscape mobile */
        @media (max-height: 500px) and (orientation: landscape) {
            .chat-container {
                height: 100vh;
                max-height: 100vh;
            }
            
            .chat-messages {
                padding: 15px 10px;
            }
        }

        /* Tablet */
        @media (min-width: 769px) and (max-width: 1024px) {
            .chat-container {
                max-width: 500px;
                height: 80vh;
            }
        }

        /* Desktop */
        @media (min-width: 1025px) {
            .chat-container {
                max-width: 450px;
                height: 85vh;
            }
        }

        /* Auto-scroll to bottom */
        .chat-messages {
            scroll-behavior: smooth;
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <!-- Header -->
        <div class="chat-header">
            <button class="back-btn" onclick="window.location='<?php echo ($sender_type == 'worker') ? 'chat_client.php' : 'chat_worker.php'; ?>'">
                <i class="fas fa-arrow-left"></i>
            </button>
            <div class="user-avatar">
                <?php echo strtoupper(substr($receiver_name, 0, 1)); ?>
            </div>
            <div class="user-info">
                <h3><?php echo $receiver_name; ?></h3>
                <div class="user-status">Active now</div>
            </div>
        </div>

        <!-- Messages -->
        <div class="chat-messages" id="chatMessages">
            <?php while ($chat = $chat_result->fetch_assoc()): ?>
                <div class="message-group <?php echo ($chat['sender_id'] == $sender_id && $chat['sender_type'] == $sender_type) ? 'sent' : 'received'; ?>">
                    <div class="message <?php echo ($chat['sender_id'] == $sender_id && $chat['sender_type'] == $sender_type) ? 'sent' : 'received'; ?>">
                        <?php echo nl2br(htmlspecialchars($chat['message'])); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Input -->
        <div class="input-container">
            <form method="POST" id="messageForm" style="display: flex; width: 100%; align-items: end; gap: 10px;">
                <textarea 
                    name="message" 
                    class="message-input" 
                    placeholder="Type a message..." 
                    required
                    rows="1"
                    id="messageInput"
                ></textarea>
                <button type="submit" class="send-btn" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>

    <script>
        // Auto-resize textarea
        const messageInput = document.getElementById('messageInput');
        const chatMessages = document.getElementById('chatMessages');
        const messageForm = document.getElementById('messageForm');
        const sendBtn = document.getElementById('sendBtn');

        // Auto-resize textarea based on content
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });

        // Submit form on Enter (but allow Shift+Enter for new lines)
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (this.value.trim()) {
                    messageForm.submit();
                }
            }
        });

        // Auto-scroll to bottom
        function scrollToBottom() {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Scroll to bottom on page load
        window.addEventListener('load', scrollToBottom);

        // Handle form submission with loading state
        messageForm.addEventListener('submit', function() {
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        });

        // Auto-refresh messages (optional - uncomment if needed)
        /*
        setInterval(function() {
            if (!document.hidden) {
                location.reload();
            }
        }, 5000); // Refresh every 5 seconds
        */

        // Handle visibility change to scroll to bottom when tab becomes active
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                setTimeout(scrollToBottom, 100);
            }
        });

        // Touch-friendly improvements for mobile
        if ('ontouchstart' in window) {
            // Add touch feedback
            document.querySelectorAll('.send-btn, .back-btn').forEach(btn => {
                btn.addEventListener('touchstart', function() {
                    this.style.opacity = '0.7';
                });
                
                btn.addEventListener('touchend', function() {
                    this.style.opacity = '1';
                });
            });
        }
    </script>
</body>
</html>

<?php $conn->close(); ?>