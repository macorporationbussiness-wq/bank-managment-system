<?php
session_start();
include('../includes/config.php');

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location:index.php");
    exit();
}

// Safely get session variables with default values
$user_id = $_SESSION['user_id'] ?? '';
$user_name = $_SESSION['user_name'] ?? 'User';
$account_no = $_SESSION['account_no'] ?? 'Not Assigned';

// Get user data from database
$user_sql = "SELECT * FROM users WHERE id='$user_id'";
$user_result = $conn->query($user_sql);

if($user_result->num_rows > 0) {
    $user = $user_result->fetch_assoc();
    
    // Update session balances
    $_SESSION['main_balance'] = $user['main_balance'] ?? 0.00;
    $_SESSION['saving_balance'] = $user['saving_balance'] ?? 0.00;
    $_SESSION['account_no'] = $user['account_no'] ?? 'Not Assigned';
} else {
    // User not found, logout
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// Get recent transactions
$recent_transactions = $conn->query("SELECT * FROM transactions 
                                   WHERE user_id='$user_id' 
                                   ORDER BY created_at DESC 
                                   LIMIT 5");

// Get transaction counts
$total_transactions = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE user_id='$user_id'")->fetch_assoc()['total'] ?? 0;
$pending_transactions = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE user_id='$user_id' AND status='pending'")->fetch_assoc()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Moiz Bank</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #51cf66;
            --warning: #ffd43b;
            --danger: #ff6b6b;
            --dark: #2d3436;
        }

        body {
            background: #f5f6fa;
            min-height: 100vh;
        }

        .user-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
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

        .account-no {
            opacity: 0.8;
            font-size: 0.9rem;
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

        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.1);
            border-left-color: var(--warning);
        }

        .nav-icon {
            margin-right: 15px;
            font-size: 1.2rem;
            width: 20px;
            text-align: center;
        }

        /* Main Content Styles */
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
            color: var(--dark);
            font-weight: 700;
        }

        .logout-btn {
            background: var(--danger);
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

        /* Balance Cards */
        .balance-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .balance-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s ease;
            border-left: 5px solid var(--primary);
        }

        .balance-card:hover {
            transform: translateY(-5px);
        }

        .balance-card.main { border-left-color: var(--primary); }
        .balance-card.saving { border-left-color: var(--success); }
        .balance-card.total { border-left-color: var(--warning); }

        .balance-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .balance-label {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 10px;
        }

        .balance-amount {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .currency {
            color: #27ae60;
            font-weight: 600;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .action-btn {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-decoration: none;
            color: var(--dark);
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .action-btn:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
        }

        .action-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            display: block;
        }

        /* Recent Transactions */
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
        }

        .view-all {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: #f8f9fa;
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 1px solid #eee;
        }

        .table td {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
        }

        .status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status.pending { background: #fff3cd; color: #856404; }
        .status.approved { background: #d4edda; color: #155724; }
        .status.rejected { background: #f8d7da; color: #721c24; }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 20px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
        }

        @media (max-width: 768px) {
            .user-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
            }
            .balance-cards {
                grid-template-columns: 1fr;
            }
            .quick-actions {
                grid-template-columns: 1fr;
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
                <div class="user-name">Welcome, <?php echo htmlspecialchars($user_name); ?></div>
                <div class="account-no">Account: <?php echo htmlspecialchars($account_no); ?></div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-item active">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
                <a href="deposit.php" class="nav-item">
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
                <h1 class="page-title">User Dashboard</h1>
                <a href="logout.php" class="logout-btn">🚪 Logout</a>
            </div>

            <!-- Balance Cards -->
            <div class="balance-cards">
                <div class="balance-card main">
                    <div class="balance-icon">💰</div>
                    <div class="balance-label">Main Account Balance</div>
                    <div class="balance-amount">
                        <span class="currency">Rs.</span> <?php echo number_format($user['main_balance'], 2); ?>
                    </div>
                    <div style="color: #666; font-size: 0.9rem;">Available for transactions</div>
                </div>
                
                <div class="balance-card saving">
                    <div class="balance-icon">🏦</div>
                    <div class="balance-label">Saving Account Balance</div>
                    <div class="balance-amount">
                        <span class="currency">Rs.</span> <?php echo number_format($user['saving_balance'], 2); ?>
                    </div>
                    <div style="color: #666; font-size: 0.9rem;">Savings & investments</div>
                </div>
                
                <div class="balance-card total">
                    <div class="balance-icon">💎</div>
                    <div class="balance-label">Total Balance</div>
                    <div class="balance-amount">
                        <span class="currency">Rs.</span> <?php echo number_format($user['main_balance'] + $user['saving_balance'], 2); ?>
                    </div>
                    <div style="color: #666; font-size: 0.9rem;">Combined balance</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="deposit.php" class="action-btn">
                    <span class="action-icon">⬇️</span>
                    Make Deposit
                </a>
                <a href="withdrawal.php" class="action-btn">
                    <span class="action-icon">⬆️</span>
                    Request Withdrawal
                </a>
                <a href="history.php" class="action-btn">
                    <span class="action-icon">📜</span>
                    View History
                </a>
                <a href="announcements.php" class="action-btn">
                    <span class="action-icon">📢</span>
                    Announcements
                </a>
            </div>

            <!-- Recent Transactions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Recent Transactions</h2>
                    <a href="history.php" class="view-all">View All →</a>
                </div>
                <div class="card-body">
                    <?php if($recent_transactions->num_rows > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Account</th>
                                    <th>Amount (Rs.)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($transaction = $recent_transactions->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M j, Y', strtotime($transaction['created_at'])); ?></td>
                                    <td><?php echo ucfirst($transaction['type'] ?? 'N/A'); ?></td>
                                    <td><?php echo ucfirst($transaction['account_type'] ?? 'N/A'); ?></td>
                                    <td><strong>Rs. <?php echo number_format($transaction['amount'] ?? 0, 2); ?></strong></td>
                                    <td><span class="status <?php echo $transaction['status'] ?? 'pending'; ?>"><?php echo ucfirst($transaction['status'] ?? 'Pending'); ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="no-data">
                            <h3>No transactions yet</h3>
                            <p>Make your first deposit to get started</p>
                            <a href="deposit.php" class="view-all">Make Deposit</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Account Summary -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Account Summary</h2>
                </div>
                <div class="card-body">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $total_transactions; ?></div>
                            <div style="color: #666;">Total Transactions</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $pending_transactions; ?></div>
                            <div style="color: #666;">Pending Requests</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo ($user['main_balance'] ?? 0) > 0 ? 'Active' : 'Inactive'; ?></div>
                            <div style="color: #666;">Account Status</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add loading animation to cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.balance-card, .action-btn');
            cards.forEach((card, index) => {
                card.style.animation = `fadeInUp 0.6s ease ${index * 0.1}s both`;
            });
        });

        // Add CSS animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>