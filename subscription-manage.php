<?php
$page_title = 'Manage Subscription';
require_once 'includes/config.php';
require_once 'includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];

// Get active subscription
$subscription = getActiveSubscription($user_id);

if(!$subscription) {
    $_SESSION['error'] = "No active subscription found";
    redirect('pricing.php');
}

$error = '';
$success = '';

// Handle cancellation request
if(isset($_POST['cancel_subscription'])) {
    $reason = trim($_POST['cancellation_reason'] ?? '');
    $confirm = isset($_POST['confirm_cancel']) ? true : false;
    
    if(!$confirm) {
        $error = "Please confirm that you want to cancel your subscription";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Update subscription status
            $stmt = $pdo->prepare("
                UPDATE subscriptions 
                SET status = 'cancelled',
                    cancelled_at = NOW(),
                    cancellation_reason = ?
                WHERE id = ? AND user_id = ? AND status = 'active'
            ");
            
            $stmt->execute([$reason, $subscription['id'], $user_id]);
            
            // Record cancellation in a separate table (optional)
            $stmt = $pdo->prepare("
                INSERT INTO subscription_cancellations 
                (subscription_id, user_id, plan, reason, cancelled_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $subscription['id'],
                $user_id,
                $subscription['plan'],
                $reason
            ]);
            
            $pdo->commit();
            
            $_SESSION['success'] = "Your subscription has been cancelled. You will have access until " . 
                                   formatDate($subscription['expiry_date']);
            redirect('dashboard.php');
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = "Failed to cancel subscription. Please try again.";
            error_log("Cancellation error: " . $e->getMessage());
        }
    }
}

// Handle reactivation (if within grace period)
if(isset($_POST['reactivate_subscription'])) {
    // Check if subscription is within grace period (e.g., 7 days after expiry)
    $expiry = new DateTime($subscription['expiry_date']);
    $now = new DateTime();
    $interval = $now->diff($expiry);
    
    if($interval->days > 7) {
        $error = "Reactivation period has expired. Please subscribe to a new plan.";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE subscriptions 
                SET status = 'active' 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$subscription['id'], $user_id]);
            
            $_SESSION['success'] = "Your subscription has been reactivated!";
            redirect('dashboard.php');
            
        } catch(Exception $e) {
            $error = "Failed to reactivate subscription. Please try again.";
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-cog"></i> Manage Subscription</h4>
                </div>
                <div class="card-body">
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <!-- Current Subscription Details -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Current Subscription</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Plan:</strong> <?php echo $subscription['plan']; ?></p>
                                    <p><strong>Price:</strong> ₹<?php echo $subscription['price']; ?>/month</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Start Date:</strong> <?php echo formatDate($subscription['start_date']); ?></p>
                                    <p><strong>Expiry Date:</strong> <?php echo formatDate($subscription['expiry_date']); ?></p>
                                </div>
                            </div>
                            
                            <?php
                            $remaining_days = calculateRemainingDays($subscription['expiry_date']);
                            $status_color = $remaining_days <= 7 ? 'warning' : 'success';
                            ?>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between">
                                    <span>Time Remaining:</span>
                                    <span class="fw-bold text-<?php echo $status_color; ?>">
                                        <?php echo $remaining_days; ?> days
                                    </span>
                                </div>
                                <div class="progress mt-2">
                                    <div class="progress-bar bg-<?php echo $status_color; ?>" 
                                         style="width: <?php echo ($remaining_days / 30) * 100; ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cancellation Options -->
                    <div class="card border-danger mb-4">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Cancel Subscription</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle"></i>
                                <strong>Important:</strong> Cancelling your subscription will:
                                <ul class="mb-0 mt-2">
                                    <li>Stop future billing</li>
                                    <li>Keep your access until <?php echo formatDate($subscription['expiry_date']); ?></li>
                                    <li>You can reactivate within 7 days after expiry</li>
                                </ul>
                            </div>
                            
                            <form method="POST" onsubmit="return confirm('Are you sure you want to cancel your subscription?');">
                                <div class="mb-3">
                                    <label for="cancellation_reason" class="form-label">
                                        Reason for Cancellation (Optional)
                                    </label>
                                    <select class="form-select" id="cancellation_reason" name="cancellation_reason">
                                        <option value="">Select a reason</option>
                                        <option value="too_expensive">Too expensive</option>
                                        <option value="not_using">Not using the service</option>
                                        <option value="missing_features">Missing features</option>
                                        <option value="found_alternative">Found a better alternative</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="confirm_cancel" name="confirm_cancel">
                                    <label class="form-check-label" for="confirm_cancel">
                                        I understand that cancelling will stop my subscription and I'll lose access after expiry
                                    </label>
                                </div>
                                
                                <button type="submit" name="cancel_subscription" class="btn btn-danger">
                                    <i class="fas fa-ban"></i> Cancel Subscription
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Reactivation Option (if cancelled recently) -->
                    <?php if($subscription['status'] == 'cancelled'): ?>
                        <div class="card border-success">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-redo-alt"></i> Reactivate Subscription</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $expiry = new DateTime($subscription['expiry_date']);
                                $now = new DateTime();
                                $interval = $now->diff($expiry);
                                $days_passed = $interval->days;
                                
                                if($days_passed <= 7):
                                ?>
                                    <p>You can reactivate your subscription within 7 days of expiry.</p>
                                    <p class="text-muted">Days remaining to reactivate: <?php echo 7 - $days_passed; ?> days</p>
                                    
                                    <form method="POST">
                                        <button type="submit" name="reactivate_subscription" class="btn btn-success">
                                            <i class="fas fa-redo-alt"></i> Reactivate Subscription
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        Reactivation period has expired. Please subscribe to a new plan.
                                        <a href="pricing.php" class="btn btn-primary btn-sm ms-3">View Plans</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="text-center mt-4">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>