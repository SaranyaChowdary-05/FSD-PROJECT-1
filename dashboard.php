<?php
$page_title = 'Dashboard';
require_once 'includes/config.php';
require_once 'includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

// Get active subscription
$subscription = getActiveSubscription($user_id);

// Get subscription history
$history = getSubscriptionHistory($user_id, 5);

// Get all plans for upgrade options
$all_plans = getAllPlans();

include 'includes/header.php';
?>

<div class="container">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h1>
                <i class="fas fa-tachometer-alt"></i> 
                Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
            </h1>
            <p class="text-muted">Member since <?php echo formatDate($user['created_at']); ?></p>
        </div>
        <div class="col-md-4 text-end">
            <a href="profile.php" class="btn btn-outline-primary">
                <i class="fas fa-user-edit"></i> Edit Profile
            </a>
        </div>
    </div>
    
    <div class="row">
        <!-- Current Subscription Card -->
        <div class="col-md-6 mb-4">
            <div class="card h-100 shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-crown"></i> Current Subscription</h5>
                </div>
                <div class="card-body">
                    <?php if($subscription): ?>
                        <?php
                        $remaining_days = calculateRemainingDays($subscription['expiry_date']);
                        $progress_percentage = max(0, min(100, ($remaining_days / 30) * 100));
                        $status_color = $remaining_days <= 7 ? 'warning' : 'success';
                        $features = getPlanFeatures($subscription['plan_name']);
                        ?>
                        
                        <div class="text-center mb-4">
                            <span class="badge bg-<?php echo $status_color; ?> fs-6 p-2">
                                <i class="fas fa-crown me-1"></i>
                                <?php echo $subscription['display_name'] ?? $subscription['plan_name']; ?> Plan
                            </span>
                            
                            <?php if($subscription['payment_status'] == 'paid'): ?>
                                <span class="badge bg-success fs-6 p-2 ms-2">
                                    <i class="fas fa-check-circle"></i> Paid
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning fs-6 p-2 ms-2">
                                    <i class="fas fa-clock"></i> Pending
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-sm-6">
                                <label class="text-muted small">Subscription ID</label>
                                <p class="fw-bold"><?php echo $subscription['subscription_number']; ?></p>
                            </div>
                            <div class="col-sm-6">
                                <label class="text-muted small">Price</label>
                                <p class="fw-bold">₹<?php echo number_format($subscription['price'], 2); ?>/month</p>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-sm-6">
                                <label class="text-muted small">Start Date</label>
                                <p class="fw-bold"><?php echo formatDate($subscription['start_date']); ?></p>
                            </div>
                            <div class="col-sm-6">
                                <label class="text-muted small">Expiry Date</label>
                                <p class="fw-bold <?php echo $remaining_days <= 7 ? 'text-warning' : ''; ?>">
                                    <?php echo formatDate($subscription['expiry_date']); ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-1">
                                <label class="text-muted small">Time Remaining</label>
                                <span class="fw-bold text-<?php echo $status_color; ?>">
                                    <?php echo $remaining_days; ?> days
                                </span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-<?php echo $status_color; ?>" 
                                     role="progressbar" 
                                     style="width: <?php echo $progress_percentage; ?>%;"
                                     aria-valuenow="<?php echo $progress_percentage; ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <div class="btn-group" role="group">
                                <a href="subscription-manage.php" class="btn btn-outline-primary">
                                    <i class="fas fa-cog"></i> Manage
                                </a>
                                <a href="pricing.php" class="btn btn-primary">
                                    <i class="fas fa-sync-alt"></i> Change Plan
                                </a>
                            </div>
                            <?php if($subscription['auto_renew']): ?>
                                <div class="alert alert-info mb-0 small py-2">
                                    <i class="fas fa-redo-alt"></i> Auto-renewal is enabled
                                </div>
                            <?php endif; ?>
                        </div>
                        
                    <?php else: ?>
                        <div class="text-center py-5">
                            <div class="mb-4">
                                <i class="fas fa-exclamation-circle text-warning fa-4x"></i>
                            </div>
                            <h4>No Active Subscription</h4>
                            <p class="text-muted mb-4">You don't have any active subscription. Choose a plan to get started!</p>
                            <a href="pricing.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-crown"></i> View Plans
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Plan Features Card -->
        <div class="col-md-6 mb-4">
            <div class="card h-100 shadow">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-gift"></i> Your Plan Features</h5>
                </div>
                <div class="card-body">
                    <?php if($subscription): ?>
                        <?php 
                        $features = getPlanFeatures($subscription['plan_name']);
                        $feature_count = 0;
                        ?>
                        <div class="mb-3">
                            <h6 class="border-bottom pb-2">Included Features:</h6>
                            <div class="row">
                                <?php foreach($features as $feature): ?>
                                    <?php 
                                    if($feature['feature_name'] != 'Price' && $feature['feature_name'] != 'Duration'): 
                                        $feature_count++;
                                    ?>
                                        <div class="col-md-6 mb-2">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-check-circle text-success me-2"></i>
                                                <div>
                                                    <small class="text-muted d-block"><?php echo $feature['feature_name']; ?></small>
                                                    <span class="fw-bold"><?php echo $feature['feature_value']; ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                
                                <?php if($feature_count == 0): ?>
                                    <div class="col-12 text-center py-3">
                                        <p class="text-muted">Feature list not available</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if(count($all_plans) > 1): ?>
                            <div class="mt-3">
                                <h6 class="border-bottom pb-2">Other Plans:</h6>
                                <div class="list-group">
                                    <?php foreach($all_plans as $plan): ?>
                                        <?php if($plan['name'] != $subscription['plan_name']): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong><?php echo $plan['display_name']; ?></strong>
                                                    <br><small class="text-muted">₹<?php echo number_format($plan['price'], 2); ?>/month</small>
                                                </div>
                                                <a href="subscribe.php?plan=<?php echo urlencode($plan['name']); ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    Upgrade
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-lock fa-4x text-muted mb-3"></i>
                            <h5>Subscribe to view features</h5>
                            <p class="text-muted">Choose a plan to unlock all premium features</p>
                            <a href="pricing.php" class="btn btn-primary">View Plans</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <?php if($subscription): ?>
        <div class="col-md-6 mb-4">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-chart-line"></i> Quick Stats</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="stat-item">
                                <div class="h3 mb-0"><?php echo $remaining_days; ?></div>
                                <small class="text-muted">Days Left</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-item">
                                <div class="h3 mb-0">₹<?php echo number_format($subscription['price'], 0); ?></div>
                                <small class="text-muted">Monthly</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-item">
                                <div class="h3 mb-0">
                                    <?php 
                                    $payment_count = count(getSubscriptionPayments($subscription['id']));
                                    echo $payment_count;
                                    ?>
                                </div>
                                <small class="text-muted">Payments</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Recent Activity -->
        <?php if(!empty($history)): ?>
        <div class="col-md-6 mb-4">
            <div class="card shadow">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Recent Subscription History</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach($history as $sub): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo $sub['display_name'] ?? $sub['plan_name']; ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo formatDate($sub['start_date']); ?> - 
                                            <?php echo formatDate($sub['expiry_date']); ?>
                                        </small>
                                    </div>
                                    <div>
                                        <span class="badge bg-<?php 
                                            echo $sub['status'] == 'active' ? 'success' : 
                                                ($sub['status'] == 'cancelled' ? 'danger' : 'secondary'); 
                                        ?>">
                                            <?php echo ucfirst($sub['status']); ?>
                                        </span>
                                        <br>
                                        <small class="text-muted">₹<?php echo number_format($sub['price'], 2); ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-footer text-center">
                        <a href="subscription-history.php" class="btn btn-sm btn-outline-secondary">
                            View All History
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>