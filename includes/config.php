<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'membership_engine');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SITE_URL', 'http://localhost/membership_engine/');
define('SITE_NAME', 'Membership Engine');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    error_log("Database Connection Failed: " . $e->getMessage());
    die("Sorry, there was a problem connecting to the database. Please try again later.");
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: " . SITE_URL . $url);
    exit();
}

function getActiveSubscription($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT s.*, p.name as plan_name, p.display_name, p.price as plan_price
        FROM subscriptions s
        JOIN plans p ON s.plan_id = p.id
        WHERE s.user_id = ? AND s.status = 'active' 
        AND s.expiry_date >= CURDATE()
        ORDER BY s.id DESC LIMIT 1
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

/**
 * Get features for a specific plan by plan name
 * @param string $plan_name The name of the plan (Basic, Premium, Enterprise)
 * @return array Array of features with feature_name and feature_value
 */
function getPlanFeatures($plan_name) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT pf.feature_name, pf.feature_value, pf.feature_key, pf.feature_type
        FROM plan_features pf
        JOIN plans p ON pf.plan_id = p.id
        WHERE p.name = ?
        ORDER BY pf.sort_order ASC
    ");
    $stmt->execute([$plan_name]);
    return $stmt->fetchAll();
}

/**
 * Get all available plans with their basic info
 * @return array Array of plans
 */
function getAllPlans() {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT id, name, display_name, description, price, billing_cycle, is_popular
        FROM plans
        WHERE is_active = 1
        ORDER BY sort_order ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Get plan details by plan name
 * @param string $plan_name The name of the plan
 * @return array|false Plan details or false if not found
 */
function getPlanByName($plan_name) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT id, name, display_name, description, price, billing_cycle, is_popular
        FROM plans
        WHERE name = ? AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$plan_name]);
    return $stmt->fetch();
}

/**
 * Get plan details by plan ID
 * @param int $plan_id The ID of the plan
 * @return array|false Plan details or false if not found
 */
function getPlanById($plan_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT id, name, display_name, description, price, billing_cycle, is_popular
        FROM plans
        WHERE id = ? AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$plan_id]);
    return $stmt->fetch();
}

/**
 * Get subscription history for a user
 * @param int $user_id User ID
 * @param int $limit Number of records to return
 * @return array Subscription history
 */
function getSubscriptionHistory($user_id, $limit = 10) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT s.*, p.name as plan_name, p.display_name
        FROM subscriptions s
        JOIN plans p ON s.plan_id = p.id
        WHERE s.user_id = ?
        ORDER BY s.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

/**
 * Check if user has active subscription
 * @param int $user_id User ID
 * @return bool True if has active subscription
 */
function hasActiveSubscription($user_id) {
    $subscription = getActiveSubscription($user_id);
    return !empty($subscription);
}

/**
 * Format date nicely
 * @param string $date Date string
 * @return string Formatted date
 */
function formatDate($date) {
    if(empty($date)) return 'N/A';
    return date('F j, Y', strtotime($date));
}

/**
 * Calculate remaining days until expiry
 * @param string $expiry_date Expiry date
 * @return int Number of days remaining
 */
function calculateRemainingDays($expiry_date) {
    $now = new DateTime();
    $expiry = new DateTime($expiry_date);
    $interval = $now->diff($expiry);
    return $interval->days;
}

/**
 * Get plan price from features array
 * @param array $features Features array from getPlanFeatures()
 * @return string Price value
 */
function getPlanPriceFromFeatures($features) {
    foreach($features as $feature) {
        if(strtolower($feature['feature_name']) == 'price' || $feature['feature_key'] == 'price') {
            return $feature['feature_value'];
        }
    }
    return '0';
}

/**
 * Get user details by ID
 * @param int $user_id User ID
 * @return array|false User details
 */
function getUserById($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, name, email, phone, city, country, status, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch();
}

/**
 * Generate a unique subscription number
 * @return string Unique subscription number
 */
function generateSubscriptionNumber() {
    return 'SUB-' . date('Ymd') . '-' . strtoupper(uniqid());
}

/**
 * Generate a unique payment number
 * @return string Unique payment number
 */
function generatePaymentNumber() {
    return 'PAY-' . date('Ymd') . '-' . strtoupper(uniqid());
}

/**
 * Get payment history for a subscription
 * @param int $subscription_id Subscription ID
 * @return array Payment history
 */
function getSubscriptionPayments($subscription_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM payments 
        WHERE subscription_id = ? 
        ORDER BY payment_date DESC
    ");
    $stmt->execute([$subscription_id]);
    return $stmt->fetchAll();
}

/**
 * Check if email already exists
 * @param string $email Email to check
 * @param int $exclude_user_id User ID to exclude from check (for updates)
 * @return bool True if email exists
 */
function emailExists($email, $exclude_user_id = null) {
    global $pdo;
    if($exclude_user_id) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $exclude_user_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
    }
    return $stmt->rowCount() > 0;
}

/**
 * Log user activity
 * @param int $user_id User ID
 * @param string $action Action performed
 * @param string $details Additional details
 */
function logUserActivity($user_id, $action, $details = null) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO user_activity_logs (user_id, action, details, ip_address, user_agent, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $user_id, 
        $action, 
        $details, 
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}

// Note: If you don't have a user_activity_logs table, comment out or remove the logUserActivity function
?>