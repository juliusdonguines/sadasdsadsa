<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skilled Worker Registration Portal</title>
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
        
        .worker-icon {
            font-size: 3rem;
            margin-bottom: 10px;
            color: var(--primary-color);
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
            <h1>Skilled Worker Registration</h1>
            <p class="tagline">Join our community of trusted service providers</p>
        </div>
    </header>
    
    <div class="container">
        <div class="policy-container">
            <div class="policy-box">
                <h2>Data Privacy Policy</h2>
                
                <h3>1. Collection of Information</h3>
                <p>As part of the skilled worker registration process, we collect personal and professional information such as:</p>
                <ul>
                    <li>Full Name</li>
                    <li>Contact Number</li>
                    <li>Barangay and Residential Address</li>
                    <li>Skills and Service Fee</li>
                    <li>2x2 Profile Photo</li>
                    <li>Resume </li>
                    <li>Birth Certificate </li>
                    <li>NBI Clearance </li>
                    <li>Valid I.D </li>
                    <li>Barangay Clearance </li>
                    <li>Medical Test Clearance </li>
                    <li>Voters I.D </li>
                </ul>
                <p>This data is collected for verification, account creation, and to connect you with potential clients effectively.</p>
                
                <h3>2. Purpose of Data Usage</h3>
                <p>Your data will be used for:</p>
                <ul>
                    <li>Worker identity verification</li>
                    <li>Displaying your profile to potential clients</li>
                    <li>Communicating job offers and updates</li>
                    <li>Enhancing the credibility and trust within the platform</li>
                </ul>
                
                <h3>3. Protection and Privacy</h3>
                <p><span class="important-text">All data submitted is securely stored and only accessed by authorized administrators. We will never sell or distribute your personal data without your explicit permission.</span></p>
                
                <h3>4. User Control</h3>
                <p>You may:</p>
                <ul>
                    <li>Request to access, modify, or delete your information</li>
                    <li>Withdraw your application before approval</li>
                    <li>Contact our support for any privacy concerns</li>
                </ul>
            </div>
            
            <div class="policy-box">
                <h2>Terms and Conditions</h2>
                
                <h3>1. Account Registration</h3>
                <p>By registering as a skilled worker, you agree to provide truthful and accurate information. Any false or misleading details may result in disqualification or removal from the platform.</p>
                
                <h3>2. Account Approval</h3>
                <p>Your registration is subject to administrator review. Only upon approval will you be granted access to the system and potential job requests.</p>
                
                <h3>3. Use of Services</h3>
                <p>You agree to:</p>
                <ul>
                    <li>Offer services professionally and honestly</li>
                    <li>Maintain respectful communication with clients</li>
                    <li>Adhere to the rates and terms agreed upon</li>
                </ul>
                
                <h3>4. Profile Photo and Resume</h3>
                <p>Your profile photo is required and must clearly show your face. Uploading a resume is optional but encouraged to highlight your work experience and skills.</p>
                
                <h3>5. Modification and Removal</h3>
                <p>We reserve the right to modify or remove accounts that violate these terms, misuse the system, or receive multiple client complaints.</p>
                
                <h3>6. Agreement</h3>
                <p>By submitting your application, you confirm that you have read, understood, and agree to abide by the Data Privacy Policy and these Terms and Conditions.</p>
            </div>
        </div>
        
        <div class="agreement">
            <div class="worker-icon">👷</div>
            <h2>Ready to Showcase Your Skills?</h2>
            <p>Complete your registration to connect with clients looking for your expertise.</p>
            
            <div class="checkbox-container">
                <label>
                    <input type="checkbox" id="agree-terms"> I have read and agree to the Terms and Conditions and Privacy Policy
                </label>
            </div>
            
            <a href="register_worker.php" class="btn-proceed" id="proceed-btn">Proceed to Registration</a>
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