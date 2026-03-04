<?php
require_once 'config.php';

function requireLogin() {
    if(!isLoggedIn()) {
        $_SESSION['error'] = "Please login to access this page.";
        redirect('login.php');
    }
}

function requireActiveSubscription() {
    global $pdo;
    $subscription = getActiveSubscription($_SESSION['user_id']);
    
    if(!$subscription) {
        $_SESSION['error'] = "You need an active subscription to access this feature.";
        redirect('pricing.php');
    }
    return $subscription;
}

function checkSubscriptionAccess($required_plan = null) {
    $subscription = getActiveSubscription($_SESSION['user_id']);
    
    if(!$subscription) {
        return false;
    }
    
    if($required_plan && $subscription['plan'] !== $required_plan) {
        return false;
    }
    
    return true;
}
?>