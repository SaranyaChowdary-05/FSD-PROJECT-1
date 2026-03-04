<?php
$page_title = 'Membership Plans';
require_once 'includes/config.php';

// Get all plans from database
$plans = getAllPlans();

// Get features for each plan
$plan_features = [];
foreach($plans as $plan) {
    $plan_features[$plan['name']] = getPlanFeatures($plan['name']);
}

include 'includes/header.php';
?>

<div class="container">
    <div class="text-center mb-5">
        <h1 class="display-4">Choose Your Plan</h1>
        <p class="lead">Select the perfect plan for your needs. Upgrade or downgrade anytime.</p>
    </div>
    
    <div class="row">
        <?php foreach($plans as $index => $plan): 
            $plan_name = $plan['name'];
            $features = isset($plan_features[$plan_name]) ? $plan_features[$plan_name] : [];
            $is_popular = $plan['is_popular'] == 1;
            $price = $plan['price'];
            
            // Determine card styling
            $card_class = $is_popular ? 'border-primary' : '';
            $header_class = $is_popular ? 'bg-primary text-white' : 'bg-light';
            $button_class = $is_popular ? 'btn-primary' : 'btn-outline-primary';
        ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100 shadow-sm <?php echo $card_class; ?>">
                <?php if($is_popular): ?>
                    <div class="position-absolute top-0 start-50 translate-middle">
                        <span class="badge bg-warning text-dark">Most Popular</span>
                    </div>
                <?php endif; ?>
                
                <div class="card-header <?php echo $header_class; ?> text-center py-4">
                    <h3 class="mb-0"><?php echo $plan['display_name']; ?></h3>
                    <div class="display-4 my-3">
                        ₹<?php echo number_format($price, 2); ?>
                        <small class="<?php echo $is_popular ? 'text-white-50' : 'text-muted'; ?> fs-6">/month</small>
                    </div>
                    <?php if($plan['billing_cycle'] == 'yearly'): ?>
                        <small class="d-block">Billed annually</small>
                    <?php endif; ?>
                </div>
                
                <div class="card-body">
                    <p class="text-muted mb-4"><?php echo $plan['description']; ?></p>
                    <ul class="list-unstyled">
                        <?php 
                        $feature_count = 0;
                        foreach($features as $feature): 
                            if($feature['feature_name'] != 'Price' && $feature['feature_name'] != 'Duration' && $feature_count < 8): 
                                $feature_count++;
                        ?>
                            <li class="mb-3">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <strong><?php echo $feature['feature_name']; ?>:</strong> 
                                <?php echo $feature['feature_value']; ?>
                            </li>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                        <?php if(count($features) > 8): ?>
                            <li class="text-muted small mt-2">
                                <i class="fas fa-plus-circle me-1"></i> 
                                <?php echo (count($features) - 8); ?> more features...
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="card-footer bg-white border-0 pb-4">
                    <?php if(isLoggedIn()): ?>
                        <?php 
                        $active_sub = getActiveSubscription($_SESSION['user_id']);
                        $button_text = ($active_sub && $active_sub['plan_name'] == $plan_name) ? 'Current Plan' : 'Choose ' . $plan_name;
                        $button_disabled = ($active_sub && $active_sub['plan_name'] == $plan_name) ? 'disabled' : '';
                        ?>
                        <a href="subscribe.php?plan=<?php echo urlencode($plan_name); ?>" 
                           class="btn <?php echo $button_class; ?> w-100 <?php echo $button_disabled; ?>">
                            <?php echo $button_text; ?>
                        </a>
                    <?php else: ?>
                        <a href="register.php?plan=<?php echo urlencode($plan_name); ?>" 
                           class="btn <?php echo $button_class; ?> w-100">
                            Get Started with <?php echo $plan_name; ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Plan Comparison Table -->
    <div class="mt-5">
        <h2 class="text-center mb-4">Compare All Features</h2>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 30%;">Feature</th>
                        <?php foreach($plans as $plan): ?>
                            <th class="text-center">
                                <?php echo $plan['display_name']; ?>
                                <?php if($plan['is_popular']): ?>
                                    <br><small class="badge bg-warning text-dark">Most Popular</small>
                                <?php endif; ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Build comparison matrix
                    $all_features = [];
                    foreach($plans as $plan) {
                        $plan_name = $plan['name'];
                        if(isset($plan_features[$plan_name])) {
                            foreach($plan_features[$plan_name] as $feature) {
                                if($feature['feature_name'] != 'Price' && $feature['feature_name'] != 'Duration') {
                                    $key = $feature['feature_name'];
                                    if(!isset($all_features[$key])) {
                                        $all_features[$key] = [];
                                    }
                                    $all_features[$key][$plan_name] = $feature['feature_value'];
                                }
                            }
                        }
                    }
                    
                    // Display comparison rows
                    foreach($all_features as $feature_name => $values):
                    ?>
                    <tr>
                        <td><strong><?php echo $feature_name; ?></strong></td>
                        <?php foreach($plans as $plan): 
                            $plan_name = $plan['name'];
                            $value = isset($values[$plan_name]) ? $values[$plan_name] : '❌';
                            $icon = '';
                            if(strtolower($value) == 'yes' || $value == '1' || strtolower($value) == 'true') {
                                $icon = '<i class="fas fa-check-circle text-success"></i>';
                            } elseif(strtolower($value) == 'no' || $value == '0' || strtolower($value) == 'false') {
                                $icon = '<i class="fas fa-times-circle text-danger"></i>';
                            }
                        ?>
                        <td class="text-center">
                            <?php echo $icon ? $icon : $value; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                    
                    <!-- Price row -->
                    <tr class="table-primary">
                        <td><strong>Monthly Price</strong></td>
                        <?php foreach($plans as $plan): ?>
                            <td class="text-center">
                                <strong>₹<?php echo number_format($plan['price'], 2); ?></strong>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- FAQ Section -->
    <div class="row mt-5">
        <div class="col-12">
            <h2 class="text-center mb-4">Frequently Asked Questions</h2>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="fas fa-question-circle text-primary me-2"></i> Can I change my plan later?</h5>
                    <p class="text-muted">Yes, you can upgrade or downgrade your plan at any time. Changes will be reflected in your next billing cycle.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="fas fa-question-circle text-primary me-2"></i> Is there a cancellation fee?</h5>
                    <p class="text-muted">No, you can cancel your subscription anytime. You'll have access until the end of your billing period.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="fas fa-question-circle text-primary me-2"></i> What payment methods do you accept?</h5>
                    <p class="text-muted">We accept all major credit cards, debit cards, and PayPal. All payments are processed securely.</p>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="fas fa-question-circle text-primary me-2"></i> Is there a free trial?</h5>
                    <p class="text-muted">We don't offer free trials, but you can start with our Basic plan and upgrade as your needs grow.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>