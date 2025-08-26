<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Registration Portal</title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #f39c12;
            --text-color: #333;
            --light-bg: #f5f5f5;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: var(--light-bg);
            margin: 0;
            padding: 0;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px 0;
            text-align: center;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            box-shadow: var(--box-shadow);
        }
        
        h1 {
            margin: 0;
            font-size: 2.5rem;
        }
        
        .tagline {
            font-style: italic;
            margin-top: 8px;
        }
        
        .policy-container {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .policy-box {
            flex: 1;
            background: white;
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            max-height: 500px;
            overflow-y: auto;
        }
        
        h2 {
            color: var(--primary-color);
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 10px;
        }
        
        h3 {
            margin-top: 20px;
            margin-bottom: 10px;
            color: var(--secondary-color);
        }
        
        ul {
            padding-left: 20px;
        }
        
        .important-text {
            font-weight: bold;
            color: var(--accent-color);
        }
        
        .agreement {
            background: white;
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 20px;
            text-align: center;
        }
        
        .checkbox-container {
            margin: 20px 0;
        }
        
        .btn-proceed {
            background-color: var(--primary-color);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1.1rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
            display: inline-block;
            text-decoration: none;
            box-shadow: var(--box-shadow);
        }
        
        .btn-proceed:hover {
            background-color: var(--secondary-color);
        }
        
        @media (max-width: 768px) {
            .policy-container {
                flex-direction: column;
            }
            
            .policy-box {
                max-height: 300px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <h1>Community Registration Portal</h1>
            <p class="tagline">Connect with verified members of your community</p>
        </div>
    </header>
    
    <div class="container">
        <div class="policy-container">
            <div class="policy-box">
                <h2>Data Privacy Policy</h2>
                
                <h3>1. Collection of Personal Data</h3>
                <p>We collect your personal information such as full name, age, barangay, contact number, residential address, and supporting documents (e.g., valid ID, barangay clearance, birth certificate) when you create an account on our platform. This information is required for verification and community safety purposes.</p>
                
                <h3>2. Purpose of Data Collection</h3>
                <p>Your data will be used for:</p>
                <ul>
                    <li>Verifying your identity</li>
                    <li>Creating and managing your account</li>
                    <li>Facilitating communication between users</li>
                    <li>Ensuring compliance with our platform policies</li>
                </ul>
                
                <h3>3. Data Protection</h3>
                <p>We take data security seriously. All personal information is stored securely and only accessible by authorized personnel. <span class="important-text">We do not sell, rent, or share your personal data with third parties without your consent.</span></p>
                
                <h3>4. User Rights</h3>
                <p>As a user, you have the right to:</p>
                <ul>
                    <li>Access the personal information we hold about you</li>
                    <li>Request correction of any inaccurate data</li>
                    <li>Request deletion of your account and associated data</li>
                </ul>
            </div>
            
            <div class="policy-box">
                <h2>Terms and Conditions</h2>
                
                <h3>1. User Responsibilities</h3>
                <p>By registering, you agree to provide accurate and truthful information. Submitting false documents or impersonating others is strictly prohibited and will result in account termination.</p>
                
                <h3>2. Account Usage</h3>
                <p>Your account is personal and should not be shared with others. You are responsible for maintaining the confidentiality of your login credentials.</p>
                
                <h3>3. Platform Usage</h3>
                <p>This platform is designed to connect verified individuals within the community. Misuse, harassment, or illegal activity will not be tolerated and may lead to legal consequences.</p>
                
                <h3>4. Document Requirements</h3>
                <p>All uploaded documents must be clear, authentic, and within the size and format requirements specified.</p>
                
                <h3>5. Acceptance</h3>
                <p>By submitting your registration, you acknowledge that you have read, understood, and agreed to be bound by these Terms and Conditions and our Data Privacy Policy.</p>
            </div>
        </div>
        
        <div class="agreement">
            <div class="checkbox-container">
                <label>
                    <input type="checkbox" id="agree-terms"> I have read and agree to the Terms and Conditions and Privacy Policy
                </label>
            </div>
            
            <a href="register_client.php" class="btn-proceed" id="proceed-btn">Proceed to Registration</a>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkbox = document.getElementById('agree-terms');
            const proceedBtn = document.getElementById('proceed-btn');
            
            // Initially disable the button
            proceedBtn.style.opacity = '0.5';
            proceedBtn.style.cursor = 'not-allowed';
            
            proceedBtn.addEventListener('click', function(e) {
                if (!checkbox.checked) {
                    e.preventDefault();
                    alert('You must agree to the Terms and Conditions and Privacy Policy to proceed.');
                }
            });
            
            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    proceedBtn.style.opacity = '1';
                    proceedBtn.style.cursor = 'pointer';
                } else {
                    proceedBtn.style.opacity = '0.5';
                    proceedBtn.style.cursor = 'not-allowed';
                }
            });
        });
    </script>
</body>
</html>