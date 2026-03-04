<?php
$page_title = 'Subscribe';
require_once 'includes/config.php';
require_once 'includes/auth.php';

requireLogin();

$plan_name = isset($_GET['plan']) ? $_GET['plan'] : '';

// Get plan details
$plan = getPlanByName($plan_name);

if(!$plan) {
    $_SESSION['error'] = "Invalid plan selected";
    redirect('pricing.php');
}

// Get plan features
$features = getPlanFeatures($plan['name']);
$price = $plan['price'];

// Check if user already has active subscription
$active_sub = getActiveSubscription($_SESSION['user_id']);

$error = '';

if(isset($_POST['subscribe'])) {
    
    if($active_sub && $active_sub['plan_name'] == $plan['name']) {
        $error = "You already have an active subscription to this plan";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Deactivate old subscription if exists
            if($active_sub) {
                $stmt = $pdo->prepare("
                    UPDATE subscriptions 
                    SET status = 'cancelled',
                        cancelled_at = NOW(),
                        cancellation_reason = 'Upgraded/Downgraded',
                        cancelled_by_user = TRUE
                    WHERE user_id = ? AND status = 'active'
                ");
                $stmt->execute([$_SESSION['user_id']]);
            }
            
            // Create new subscription
            $start_date = date('Y-m-d');
            $expiry_date = date('Y-m-d', strtotime('+30 days'));
            $subscription_number = generateSubscriptionNumber();
            
            $stmt = $pdo->prepare("
                INSERT INTO subscriptions 
                (user_id, plan_id, subscription_number, plan_name, price, billing_cycle, 
                 start_date, expiry_date, status, payment_status, auto_renew) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', TRUE)
            ");
            
            $stmt->execute([
                $_SESSION['user_id'],
                $plan['id'],
                $subscription_number,
                $plan['name'],
                $price,
                $plan['billing_cycle'],
                $start_date,
                $expiry_date
            ]);
            
            $subscription_id = $pdo->lastInsertId();
            
            $pdo->commit();
            
            // Store subscription details in session for payment gateway simulation
            $_SESSION['pending_subscription'] = [
                'id' => $subscription_id,
                'number' => $subscription_number,
                'plan' => $plan['name'],
                'plan_display' => $plan['display_name'],
                'price' => $price,
                'start_date' => $start_date,
                'expiry_date' => $expiry_date
            ];
            
            // Redirect to payment gateway simulation
            redirect('payment-gateway.php');
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Subscription failed. Please try again.";
            error_log("Subscription error: " . $e->getMessage());
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <!-- Progress Steps -->
            <div class="mb-4">
                <div class="d-flex justify-content-center">
                    <div class="step-item active me-4">
                        <div class="step-circle">1</div>
                        <div class="step-label">Choose Plan</div>
                    </div>
                    <div class="step-item active me-4">
                        <div class="step-circle">2</div>
                        <div class="step-label">Confirm</div>
                    </div>
                    <div class="step-item">
                        <div class="step-circle">3</div>
                        <div class="step-label">Payment</div>
                    </div>
                    <div class="step-item">
                        <div class="step-circle">4</div>
                        <div class="step-label">Complete</div>
                    </div>
                </div>
            </div>
            
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-crown"></i> Confirm Your Subscription</h4>
                </div>
                <div class="card-body">
                    
                    <!-- Selected Plan Summary -->
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card bg-light mb-4">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="mb-1"><?php echo $plan['display_name']; ?></h5>
                                            <p class="text-muted mb-0"><?php echo $plan['description']; ?></p>
                                        </div>
                                        <div class="text-end">
                                            <div class="h3 mb-0">₹<?php echo number_format($price, 2); ?></div>
                                            <small class="text-muted">/month</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Plan Features Preview -->
                            <div class="mb-4">
                                <h5>What's included:</h5>
                                <div class="row">
                                    <?php 
                                    $feature_count = 0;
                                    foreach($features as $feature): 
                                        if($feature['feature_name'] != 'Price' && $feature['feature_name'] != 'Duration' && $feature_count < 6): 
                                            $feature_count++;
                                    ?>
                                        <div class="col-md-6 mb-2">
                                            <i class="fas fa-check-circle text-success"></i>
                                            <strong><?php echo $feature['feature_name']; ?>:</strong> 
                                            <?php echo $feature['feature_value']; ?>
                                        </div>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                                <?php if(count($features) > 6): ?>
                                    <small class="text-muted">
                                        <i class="fas fa-plus-circle"></i> 
                                        And <?php echo count($features) - 6; ?> more features...
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Order Summary Sidebar -->
                        <div class="col-md-4">
                            <div class="card border-primary mb-4">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0">Order Summary</h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <td>Plan:</td>
                                            <td class="text-end"><strong><?php echo $plan['display_name']; ?></strong></td>
                                        </tr>
                                        <tr>
                                            <td>Billing Cycle:</td>
                                            <td class="text-end">Monthly</td>
                                        </tr>
                                        <tr>
                                            <td>Start Date:</td>
                                            <td class="text-end"><?php echo date('M j, Y'); ?></td>
                                        </tr>
                                        <tr>
                                            <td>First Payment:</td>
                                            <td class="text-end">₹<?php echo number_format($price, 2); ?></td>
                                        </tr>
                                        <tr class="border-top">
                                            <th>Total Today:</th>
                                            <th class="text-end text-primary">₹<?php echo number_format($price, 2); ?></th>
                                        </tr>
                                    </table>
                                    
                                    <div class="alert alert-info small py-2 mb-0">
                                        <i class="fas fa-info-circle"></i> 
                                        Next billing: <?php echo date('M j, Y', strtotime('+30 days')); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Demo Feature Notice -->
                    <div class="alert alert-warning">
                        <div class="d-flex">
                            <div class="me-3">
                                <i class="fas fa-flask fa-2x"></i>
                            </div>
                            <div>
                                <strong>Demo Mode:</strong> This is a demonstration of the subscription system. 
                                In a real implementation, you would be redirected to a secure payment gateway 
                                (like Razorpay, Stripe, or PayPal) to complete your payment.
                            </div>
                        </div>
                    </div>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($active_sub && $active_sub['plan_name'] != $plan['name']): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            You currently have an active <?php echo $active_sub['plan_name']; ?> plan. 
                            Subscribing to <?php echo $plan['name']; ?> will replace your current subscription.
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" id="subscriptionForm">
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" target="_blank">Terms of Service</a> and 
                                <a href="#" target="_blank">Subscription Terms</a>
                            </label>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="auto_renew" name="auto_renew" checked>
                            <label class="form-check-label" for="auto_renew">
                                Enable auto-renewal (recommended)
                            </label>
                            <small class="d-block text-muted">Your subscription will automatically renew each month.</small>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" name="subscribe" class="btn btn-primary btn-lg">
                                <i class="fas fa-arrow-right"></i> Proceed to Payment
                            </button>
                            <a href="pricing.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                        
                        <p class="text-center text-muted mt-3">
                            <small>
                                <i class="fas fa-lock"></i> 
                                Your information is secure and encrypted
                            </small>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.step-item {
    text-align: center;
    position: relative;
}
.step-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #e9ecef;
    color: #6c757d;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin: 0 auto 5px;
}
.step-item.active .step-circle {
    background: var(--primary-color);
    color: white;
}
.step-label {
    font-size: 12px;
    color: #6c757d;
}
.step-item.active .step-label {
    color: var(--primary-color);
    font-weight: 600;
}
</style>

<?php include 'includes/footer.php'; ?>