<?php
$db_path = __DIR__ . '/tickethub.db';

try {
    $pdo = new PDO('sqlite:' . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS live_chats (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_identifier VARCHAR(255) NOT NULL,
        is_guest INTEGER NOT NULL DEFAULT 1,
        guest_name VARCHAR(100) DEFAULT NULL,
        guest_email VARCHAR(100) DEFAULT NULL,
        admin_id INTEGER DEFAULT NULL,
        status TEXT NOT NULL DEFAULT 'waiting' CHECK(status IN ('waiting','active','closed_by_user','closed_by_admin','closed_by_timeout')),
        first_message_preview TEXT DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_user_activity DATETIME NULL DEFAULT NULL,
        last_admin_activity DATETIME NULL DEFAULT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS live_chat_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        chat_id INTEGER NOT NULL,
        sender_id VARCHAR(255) NOT NULL,
        sender_type TEXT NOT NULL CHECK(sender_type IN ('user','admin')),
        message_text TEXT NOT NULL,
        timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (chat_id) REFERENCES live_chats(id) ON DELETE CASCADE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name VARCHAR(255) DEFAULT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        phone_number VARCHAR(20) DEFAULT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role TEXT NOT NULL DEFAULT 'USER' CHECK(role IN ('USER','ADMIN')),
        referral_code VARCHAR(50) DEFAULT NULL UNIQUE,
        referred_by_user_id INTEGER DEFAULT NULL,
        commission_balance DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        commission_on_hold DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        coin_balance DECIMAL(10,0) NOT NULL DEFAULT 0,
        total_spent DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        mpesa_phone_number VARCHAR(15) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (referred_by_user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS ticket_levels (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name VARCHAR(100) NOT NULL UNIQUE,
        price DECIMAL(10,2) NOT NULL,
        daily_profit_percentage DECIMAL(5,4) DEFAULT 0.0200,
        description TEXT DEFAULT NULL,
        icon_class VARCHAR(50) DEFAULT NULL,
        category VARCHAR(50) DEFAULT 'Pro',
        features_json TEXT DEFAULT NULL,
        is_active INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS purchased_tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        ticket_level_id_ref INTEGER DEFAULT NULL,
        ticket_level_id VARCHAR(50) NOT NULL,
        ticket_level_name VARCHAR(100) NOT NULL,
        purchase_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        amount_paid DECIMAL(10,2) NOT NULL,
        daily_profit_percentage_at_purchase DECIMAL(5,4) DEFAULT 0.0200,
        mpesa_transaction_code VARCHAR(25) DEFAULT NULL UNIQUE,
        mpesa_phone_number VARCHAR(15) DEFAULT NULL,
        mpesa_transaction_id VARCHAR(100) DEFAULT NULL,
        status TEXT DEFAULT 'awaiting' CHECK(status IN ('awaiting','active','expired','cancelled','used')),
        is_active_for_coins INTEGER NOT NULL DEFAULT 0,
        coin_reward_start_date DATE DEFAULT NULL,
        coin_reward_end_date DATE DEFAULT NULL,
        days_coins_claimed INTEGER NOT NULL DEFAULT 0,
        total_coin_days INTEGER NOT NULL DEFAULT 20,
        admin_notes TEXT DEFAULT NULL,
        confirmed_by_admin_id INTEGER DEFAULT NULL,
        confirmed_at DATETIME DEFAULT NULL,
        last_claim_date DATE DEFAULT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (ticket_level_id_ref) REFERENCES ticket_levels(id) ON DELETE SET NULL
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        type TEXT DEFAULT NULL CHECK(type IN ('purchase_request','purchase_wallet_request','commission_earned','commission_released','coin_reward_claimed','withdrawal_request','withdrawal_paid','admin_reward_claimed')),
        amount DECIMAL(10,2) NOT NULL,
        date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        description VARCHAR(255) DEFAULT NULL,
        status TEXT DEFAULT NULL CHECK(status IN ('awaiting','received','pending','approved','paid','rejected','completed','failed','cancelled')),
        related_id INTEGER DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_rewards (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        reward_type VARCHAR(50) NOT NULL DEFAULT 'admin_bonus',
        amount DECIMAL(10,2) NOT NULL,
        description TEXT DEFAULT NULL,
        status TEXT NOT NULL DEFAULT 'unclaimed' CHECK(status IN ('unclaimed','claimed')),
        issued_by_admin_id INTEGER DEFAULT NULL,
        issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        claimed_at DATETIME NULL DEFAULT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (issued_by_admin_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS withdrawal_requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        amount_from_commission_wallet DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        amount_from_coin_wallet DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_amount DECIMAL(10,2) NOT NULL,
        mpesa_phone_number VARCHAR(15) NOT NULL,
        request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','approved','paid','rejected')),
        processed_by_admin_id INTEGER DEFAULT NULL,
        processed_at DATETIME NULL DEFAULT NULL,
        admin_notes TEXT DEFAULT NULL,
        mpesa_confirmation_code VARCHAR(50) DEFAULT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (processed_by_admin_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    
    $count = $pdo->query("SELECT COUNT(*) FROM ticket_levels")->fetchColumn();
    if ($count == 0) {
        $pdo->exec("INSERT INTO ticket_levels (id, name, price, daily_profit_percentage, description, icon_class, category, features_json, is_active) VALUES
        (1, 'Basic Miner Access', 300.00, 0.0700, 'Entry-level plan for new miners.', 'fa-plug', 'Starter', '[\"Low Hashrate\",\"Beginner Friendly\",\"20-Day Cycle\"]', 1),
        (2, 'Starter Miner Plus', 500.00, 0.0700, 'A step up for those starting out.', 'fa-bolt', 'Starter', '[\"Slightly Higher Hashrate\",\"Easy Setup\",\"20-Day Cycle\"]', 1),
        (3, 'Advanced Starter Rig', 700.00, 0.0700, 'Better returns for serious beginners.', 'fa-microchip', 'Starter', '[\"Moderate Hashrate\",\"Good Initial Returns\",\"20-Day Cycle\"]', 1),
        (4, 'Starter Pro Unit', 900.00, 0.0700, 'Top-tier starter plan with enhanced output.', 'fa-rocket', 'Starter', '[\"Enhanced Starter Hashrate\",\"Solid Performance\",\"20-Day Cycle\"]', 1),
        (5, 'Bronze Miner Access Pro', 1500.00, 0.0900, 'Reliable mining power for consistent returns.', 'fa-server', 'Pro', '[\"Standard Hashrate\",\"Proven Performer\",\"20-Day Cycle\",\"Community Access\"]', 1),
        (6, 'Silver Miner Pro', 3000.00, 0.0900, 'Increased hash power for better daily profits.', 'fa-cogs', 'Pro', '[\"Medium Hashrate\",\"Enhanced Output\",\"20-Day Cycle\",\"Priority Support\"]', 1),
        (7, 'Gold Miner Elite', 5000.00, 0.0900, 'High-performance mining for serious enthusiasts.', 'fa-star', 'Pro', '[\"High Hashrate\",\"Substantial Daily Profits\",\"20-Day Cycle\",\"Dedicated Support Channel\"]', 1),
        (8, 'Platinum Miner Max', 10000.00, 0.0900, 'Maximum hash power in the Pro category.', 'fa-gem', 'Pro', '[\"Very High Hashrate\",\"Top Pro Tier Profits\",\"20-Day Cycle\",\"Personal Account Advisor\"]', 1),
        (9, 'Elite Miner I', 25000.00, 0.1200, 'Elite mining power for significant returns.', 'fa-crown', 'Elite', '[\"Elite Hashrate Tier 1\",\"Premium Support\",\"20-Day Cycle\",\"Advanced Analytics\"]', 1),
        (10, 'Elite Miner II', 45000.00, 0.1200, 'Advanced elite plan with superior hash power.', 'fa-shield-alt', 'Elite', '[\"Elite Hashrate Tier 2\",\"VIP Support\",\"20-Day Cycle\",\"Customizable Reports\"]', 1),
        (11, 'Elite Miner III', 70000.00, 0.1200, 'Top-tier elite mining for maximum profitability.', 'fa-trophy', 'Elite', '[\"Elite Hashrate Tier 3\",\"Exclusive Access\",\"20-Day Cycle\",\"Personalized Strategy Calls\"]', 1),
        (12, 'Elite Miner IV', 100000.00, 0.1200, 'The ultimate elite mining experience.', 'fa-meteor', 'Elite', '[\"Peak Elite Hashrate\",\"Unparalleled Support\",\"20-Day Cycle\",\"Direct Line to Experts\"]', 1),
        (13, 'VIP Managed Mining Service', 250000.00, 0.1500, 'Fully managed high-yield mining service with dedicated admin oversight.', 'fa-user-tie', 'Managed', '[\"Custom High-End Hashrate\",\"Dedicated Admin Manager\",\"20-Day Cycle\",\"Full Service & Reporting\",\"One-on-One Guidance\"]', 1)");
    }
    
    echo "Database setup completed successfully!\n";
    echo "Database file: $db_path\n";
    
} catch (PDOException $e) {
    die("Database setup failed: " . $e->getMessage() . "\n");
}
