<?php
$page_title = 'Payment Gateway';
require_once 'includes/config.php';
require_once 'includes/auth.php';

requireLogin();

// Check if there's a pending subscription
if(!isset($_SESSION['pending_subscription'])) {
    $_SESSION['error'] = "No pending subscription found";
    redirect('pricing.php');
}

$subscription = $_SESSION['pending_subscription'];

if(isset($_POST['payment_success'])) {
    try {
        $pdo->beginTransaction();
        
        // Update subscription payment status
        $stmt = $pdo->prepare("
            UPDATE subscriptions 
            SET payment_status = 'paid' 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$subscription['id'], $_SESSION['user_id']]);
        
        // Record payment (simulated)
        $stmt = $pdo->prepare("
            INSERT INTO payments 
            (user_id, subscription_id, amount, payment_method, transaction_id, status) 
            VALUES (?, ?, ?, ?, ?, 'success')
        ");
        
        $transaction_id = 'TXN' . time() . rand(1000, 9999);
        $stmt->execute([
            $_SESSION['user_id'],
            $subscription['id'],
            $subscription['price'],
            'simulated_gateway',
            $transaction_id
        ]);
        
        $pdo->commit();
        
        // Clear pending subscription
        unset($_SESSION['pending_subscription']);
        
        $_SESSION['success'] = "Payment successful! Welcome to the " . $subscription['plan'] . " plan.";
        redirect('dashboard.php');
        
    } catch(Exception $e) {
        $pdo->rollBack();
        $error = "Payment processing failed. Please try again.";
    }
}

if(isset($_POST['payment_failed'])) {
    // Cancel the pending subscription
    $stmt = $pdo->prepare("
        UPDATE subscriptions 
        SET status = 'cancelled' 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$subscription['id'], $_SESSION['user_id']]);
    
    unset($_SESSION['pending_subscription']);
    $_SESSION['error'] = "Payment was cancelled. Please try again.";
    redirect('pricing.php');
}

include 'includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-credit-card"></i> Payment Gateway Simulation</h4>
                </div>
                <div class="card-body text-center">
                    
                    <!-- Demo Notice -->
                    <div class="alert alert-warning mb-4">
                        <i class="fas fa-flask fa-2x mb-3"></i>
                        <h5>Demo Mode</h5>
                        <p class="mb-0">
                            This is a simulation of a payment gateway. In a production environment, 
                            you would be redirected to a real payment provider like:
                        </p>
                    </div>
                    
                    <!-- Payment Providers -->
                    <div class="row mb-4">
                        <div class="col-4">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <i class="fab fa-cc-razorpay fa-3x text-primary"></i>
                                    <p class="small mt-2">Razorpay</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <i class="fab fa-stripe fa-3x text-primary"></i>
                                    <p class="small mt-2">Stripe</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <i class="fab fa-paypal fa-3x text-primary"></i>
                                    <p class="small mt-2">PayPal</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Details -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <h5>Order Details</h5>
                            <p class="mb-1">Plan: <strong><?php echo $subscription['plan']; ?></strong></p>
                            <p class="mb-1">Amount: <strong>₹<?php echo $subscription['price']; ?></strong></p>
                            <p class="mb-0">Transaction ID: <strong class="text-muted"><?php echo 'TXN' . time(); ?></strong></p>
                        </div>
                    </div>
                    
                    <!-- Demo Payment Options -->
                    <div class="d-grid gap-3">
                        <form method="POST">
                            <button type="submit" name="payment_success" class="btn btn-success btn-lg w-100 mb-2">
                                <i class="fas fa-check-circle"></i> Simulate Successful Payment
                            </button>
                            <button type="submit" name="payment_failed" class="btn btn-danger btn-lg w-100">
                                <i class="fas fa-times-circle"></i> Simulate Failed Payment
                            </button>
                        </form>
                        
                        <a href="pricing.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Plans
                        </a>
                    </div>
                    
                    <p class="text-muted small mt-3">
                        <i class="fas fa-info-circle"></i>
                        In a real implementation, these buttons would redirect you to the actual payment gateway.
                        This simulation demonstrates both success and failure scenarios.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>