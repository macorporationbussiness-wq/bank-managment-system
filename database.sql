-- =============================================
-- MOIZ BANK - COMPLETE DATABASE WITH SAMPLE DATA
-- =============================================

CREATE DATABASE IF NOT EXISTS moiz_bank;
USE moiz_bank;

-- ==================== ADMINS TABLE ====================
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==================== USERS TABLE ====================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_no VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    main_balance DECIMAL(15,2) DEFAULT 0.00,
    saving_balance DECIMAL(15,2) DEFAULT 0.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

-- ==================== TRANSACTIONS TABLE ====================
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('deposit', 'withdrawal') NOT NULL,
    account_type ENUM('main', 'saving') NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    proof_image VARCHAR(255),
    bank_details TEXT,
    remarks TEXT,
    approved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES admins(id)
);

-- ==================== ANNOUNCEMENTS TABLE ====================
CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    created_by INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id)
);

-- ==================== SAMPLE ADMIN DATA ====================
INSERT INTO admins (username, password, full_name) VALUES 
('admin', 'admin123', 'Super Administrator');

-- ==================== SAMPLE USERS DATA ====================
INSERT INTO users (account_no, full_name, username, password, main_balance, saving_balance, created_by) VALUES 
('MB20240001', 'Ali Ahmed', 'aliahmed', 'password123', 15000.00, 5000.00, 1),
('MB20240002', 'Sara Khan', 'sarakhan', 'password123', 25000.00, 10000.00, 1),
('MB20240003', 'Mohammad Bilal', 'mbilal', 'password123', 5000.00, 2000.00, 1);

-- ==================== SAMPLE TRANSACTIONS DATA ====================
INSERT INTO transactions (user_id, type, account_type, amount, status, remarks, approved_by) VALUES 
(1, 'deposit', 'main', 5000.00, 'approved', 'Initial deposit', 1),
(1, 'deposit', 'saving', 3000.00, 'approved', 'Saving deposit', 1),
(1, 'withdrawal', 'main', 2000.00, 'approved', 'Cash withdrawal', 1),
(2, 'deposit', 'main', 10000.00, 'approved', 'Business deposit', 1),
(2, 'deposit', 'saving', 5000.00, 'approved', 'Saving account', 1),
(3, 'deposit', 'main', 3000.00, 'pending', 'Pending approval', NULL),
(3, 'withdrawal', 'main', 1000.00, 'rejected', 'Insufficient documents', 1);

-- ==================== SAMPLE ANNOUNCEMENTS DATA ====================
INSERT INTO announcements (title, message, created_by) VALUES 
('Welcome to Moiz Bank', 'We are pleased to announce the launch of Moiz Bank - your trusted banking partner.', 1),
('Holiday Schedule', 'Bank will remain closed on Friday for weekly holiday.', 1),
('New Services Available', 'Now avail online transaction services through our web portal.', 1);

-- ==================== INDEXES FOR PERFORMANCE ====================
CREATE INDEX idx_users_account ON users(account_no);
CREATE INDEX idx_transactions_user ON transactions(user_id);
CREATE INDEX idx_transactions_status ON transactions(status);
CREATE INDEX idx_transactions_date ON transactions(created_at);

-- ==================== FINAL MESSAGE ====================
SELECT '✅ Moiz Bank Database Setup Completed Successfully!' AS message;
SELECT '📊 Database Summary:' AS summary;
SELECT 
    (SELECT COUNT(*) FROM admins) AS 'Admins',
    (SELECT COUNT(*) FROM users) AS 'Users', 
    (SELECT COUNT(*) FROM transactions) AS 'Transactions',
    (SELECT COUNT(*) FROM announcements) AS 'Announcements';