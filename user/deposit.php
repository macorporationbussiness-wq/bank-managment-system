<?php
session_start();
include('../includes/config.php');

if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = $success = '';

// Get user current balance
$user_sql = "SELECT * FROM users WHERE id='$user_id'";
$user_result = $conn->query($user_sql);
$user = $user_result->fetch_assoc();

if(isset($_POST['deposit'])) {
    $amount = floatval($_POST['amount']);
    $account_type = $_POST['account_type'];
    $description = $conn->real_escape_string($_POST['description']);
    
    if($amount <= 0) {
        $error = "Please enter a valid amount!";
    } else {
        // Handle file upload
        $proof_image = '';
        if(isset($_FILES['proof']) && $_FILES['proof']['error'] == 0) {
            $proof_dir = "../uploads/proofs/";
            if(!is_dir($proof_dir)) {
                mkdir($proof_dir, 0777, true);
            }
            
            // Generate unique filename
            $file_extension = pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION);
            $proof_name = time() . '_' . uniqid() . '.' . $file_extension;
            $proof_path = $proof_dir . $proof_name;
            
            // Check if file is an image
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
            if(in_array(strtolower($file_extension), $allowed_types)) {
                if(move_uploaded_file($_FILES['proof']['tmp_name'], $proof_path)) {
                    $proof_image = $proof_name; // Store only filename, not full path
                } else {
                    $error = "Error uploading file. Please try again.";
                }
            } else {
                $error = "Only JPG, PNG, GIF, and PDF files are allowed.";
            }
        } else {
            $error = "Please upload payment proof screenshot or receipt.";
        }
        
        if(empty($error)) {
            // Insert transaction with proof_image column (matching admin expectation)
            $sql = "INSERT INTO transactions (user_id, type, account_type, amount, description, proof_image, status, created_at) 
                    VALUES ('$user_id', 'deposit', '$account_type', '$amount', '$description', '$proof_image', 'pending', NOW())";
            
            if($conn->query($sql)) {
                $success = "Deposit request submitted successfully! Waiting for admin approval.";
            } else {
                $error = "Error submitting deposit request: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Deposit - Moiz Bank</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f5f6fa;
            min-height: 100vh;
        }

        .user-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0;
        }

        .logo-area {
            padding: 30px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            display: flex;
            align-items: center;
        }

        .logo::before {
            content: '🏦';
            margin-right: 10px;
            font-size: 2rem;
        }

        .user-info {
            padding: 20px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .user-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .nav-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #ffd43b;
        }

        .nav-item.active {
            background: rgba(255,255,255,0.1);
            border-left-color: #ffd43b;
        }

        .nav-icon {
            margin-right: 15px;
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
        }

        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 2rem;
            color: #2d3436;
            font-weight: 700;
        }

        .logout-btn {
            background: #ff6b6b;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #ff5252;
            transform: translateY(-2px);
        }

        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            padding: 30px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3436;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #667eea;
            outline: none;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .balance-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .balance-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .balance-card.main {
            border-left: 4px solid #667eea;
        }

        .balance-card.saving {
            border-left: 4px solid #51cf66;
        }

        .error {
            background: #ffeaea;
            color: #e74c3c;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #e74c3c;
        }

        .success {
            background: #eaffea;
            color: #27ae60;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #27ae60;
        }

        .file-preview {
            margin-top: 10px;
            display: none;
        }

        .file-preview img {
            max-width: 200px;
            max-height: 150px;
            border-radius: 8px;
            border: 2px solid #ddd;
        }

        @media (max-width: 768px) {
            .user-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="user-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo-area">
                <div class="logo">MOIZ BANK</div>
            </div>
            
            <div class="user-info">
                <div class="user-name">Welcome, <?php echo $_SESSION['user_name']; ?></div>
                <div class="account-no">Account: <?php echo $_SESSION['account_no']; ?></div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-item">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
                <a href="deposit.php" class="nav-item active">
                    <span class="nav-icon">💰</span> Deposit
                </a>
                <a href="withdrawal.php" class="nav-item">
                    <span class="nav-icon">💳</span> Withdrawal
                </a>
                <a href="history.php" class="nav-item">
                    <span class="nav-icon">📋</span> Transaction History
                </a>
                <a href="announcements.php" class="nav-item">
                    <span class="nav-icon">📢</span> Announcements
                </a>
                <a href="profile.php" class="nav-item">
                    <span class="nav-icon">⚙️</span> Profile
                </a>
                <a href="logout.php" class="nav-item">
                    <span class="nav-icon">🚪</span> Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1 class="page-title">Make Deposit</h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>

            <!-- Current Balances -->
            <div class="balance-info">
                <div class="balance-card main">
                    <div style="font-size: 0.9rem; color: #666;">Main Balance</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #2d3436;">
                        Rs. <?php echo number_format($user['main_balance'], 2); ?>
                    </div>
                </div>
                <div class="balance-card saving">
                    <div style="font-size: 0.9rem; color: #666;">Saving Balance</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #2d3436;">
                        Rs. <?php echo number_format($user['saving_balance'], 2); ?>
                    </div>
                </div>
            </div>

            <!-- Deposit Form -->
            <div class="card">
                <h2 style="margin-bottom: 20px; color: #2d3436;">Deposit Funds</h2>
                
                <?php if($error): ?>
                    <div class="error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="success"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="depositForm">
                    <div class="form-group">
                        <label for="account_type">Select Account</label>
                        <select id="account_type" name="account_type" required>
                            <option value="">Choose account type</option>
                            <option value="main">Main Account</option>
                            <option value="saving">Saving Account</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="amount">Amount (Rs.)</label>
                        <input type="number" id="amount" name="amount" step="0.01" min="1" required placeholder="Enter amount">
                    </div>

                    <div class="form-group">
                        <label for="description">Description (Optional)</label>
                        <textarea id="description" name="description" rows="3" placeholder="Transaction description"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="proof">Payment Proof (Screenshot/Receipt)</label>
                        <input type="file" id="proof" name="proof" accept="image/*,.pdf" required>
                        <small style="color: #666;">Upload screenshot or receipt of payment (JPG, PNG, GIF, PDF)</small>
                        
                        <div class="file-preview" id="filePreview">
                            <img id="previewImage" src="" alt="Preview">
                        </div>
                    </div>

                    <button type="submit" name="deposit" class="submit-btn">Submit Deposit Request</button>
                </form>
            </div>

            <div class="card">
                <h3 style="margin-bottom: 15px; color: #2d3436;">📋 Deposit Instructions</h3>
                <ul style="color: #666; line-height: 1.6;">
                    <li>Deposit requests require admin approval</li>
                    <li>Upload clear screenshot or receipt of payment</li>
                    <li>Funds will be added after verification</li>
                    <li>Contact support for any issues</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        // File preview functionality
        document.getElementById('proof').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('filePreview');
            const previewImage = document.getElementById('previewImage');
            
            if (file) {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImage.src = e.target.result;
                        preview.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                } else {
                    preview.style.display = 'none';
                }
            } else {
                preview.style.display = 'none';
            }
        });

        // Form validation
        document.getElementById('depositForm').addEventListener('submit', function(e) {
            const amount = document.getElementById('amount').value;
            const accountType = document.getElementById('account_type').value;
            const proofFile = document.getElementById('proof').files[0];
            
            if(!accountType) {
                alert('Please select account type');
                e.preventDefault();
                return;
            }
            
            if(amount <= 0) {
                alert('Please enter valid amount');
                e.preventDefault();
                return;
            }
            
            if(!proofFile) {
                alert('Please upload payment proof');
                e.preventDefault();
                return;
            }
            
            // Check file size (max 5MB)
            if(proofFile.size > 5 * 1024 * 1024) {
                alert('File size too large. Maximum size is 5MB.');
                e.preventDefault();
                return;
            }
        });
    </script>
</body>
</html>