<?php
$page_title = 'Home';
require_once 'includes/config.php';

// Get featured plans
$plans = ['Basic', 'Premium', 'Enterprise'];
$featured_plans = [];

foreach($plans as $plan) {
    $features = getPlanFeatures($plan);
    $featured_plans[$plan] = $features;
}

include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 fade-in">
                <h1 class="display-4 fw-bold mb-4">Welcome to Membership Engine</h1>
                <p class="lead mb-4">Your all-in-one subscription management platform. Choose the perfect plan for your needs and unlock premium features.</p>
                <div class="d-grid gap-3 d-sm-flex">
                    <?php if(isLoggedIn()): ?>
                        <a href="dashboard.php" class="btn btn-light btn-lg px-4">
                            <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-light btn-lg px-4">
                            <i class="fas fa-user-plus"></i> Get Started
                        </a>
                        <a href="pricing.php" class="btn btn-outline-light btn-lg px-4">
                            <i class="fas fa-crown"></i> View Plans
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 text-center fade-in">
                <i class="fas fa-crown fa-10x opacity-50"></i>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Why Choose Us?</h2>
        <div class="row g-4">
            <div class="col-md-4 fade-in">
                <div class="card h-100 text-center p-4">
                    <div class="text-primary mb-3">
                        <i class="fas fa-bolt fa-3x"></i>
                    </div>
                    <h4>Lightning Fast</h4>
                    <p class="text-muted">Instant access to your subscriptions and features with our optimized platform.</p>
                </div>
            </div>
            <div class="col-md-4 fade-in">
                <div class="card h-100 text-center p-4">
                    <div class="text-primary mb-3">
                        <i class="fas fa-shield-alt fa-3x"></i>
                    </div>
                    <h4>Secure Payments</h4>
                    <p class="text-muted">Your payments and data are protected with enterprise-grade security.</p>
                </div>
            </div>
            <div class="col-md-4 fade-in">
                <div class="card h-100 text-center p-4">
                    <div class="text-primary mb-3">
                        <i class="fas fa-headset fa-3x"></i>
                    </div>
                    <h4>24/7 Support</h4>
                    <p class="text-muted">Round-the-clock customer support to help you with any issues.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Pricing Preview -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5">Simple, Transparent Pricing</h2>
        <div class="row">
            <?php foreach($featured_plans as $plan => $features): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 text-center shadow-sm fade-in">
                    <div class="card-header bg-<?php echo $plan == 'Premium' ? 'primary text-white' : 'light'; ?>">
                        <h3 class="mb-0"><?php echo $plan; ?></h3>
                    </div>
                    <div class="card-body">
                        <?php foreach($features as $feature): ?>
                            <?php if($feature['feature_name'] == 'price'): ?>
                                <div class="display-4 mb-3">₹<?php echo $feature['feature_value']; ?><small class="text-muted fs-6">/mo</small></div>
                            <?php elseif($feature['feature_name'] == 'projects_limit'): ?>
                                <p class="mb-2"><i class="fas fa-check text-success me-2"></i> <?php echo $feature['feature_value']; ?> Projects</p>
                            <?php elseif($feature['feature_name'] == 'team_members'): ?>
                                <p class="mb-2"><i class="fas fa-check text-success me-2"></i> <?php echo $feature['feature_value']; ?> Team Members</p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <p class="text-muted small mt-3">And more features...</p>
                    </div>
                    <div class="card-footer bg-white border-0 pb-4">
                        <a href="pricing.php?plan=<?php echo $plan; ?>" class="btn btn-<?php echo $plan == 'Premium' ? 'primary' : 'outline-primary'; ?> w-100">
                            Learn More
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">What Our Customers Say</h2>
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card h-100 fade-in">
                    <div class="card-body">
                        <div class="text-warning mb-3">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="fst-italic">"The best subscription management platform I've ever used. The tiered logic makes it easy to scale."</p>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-circle fa-2x me-3 text-primary"></i>
                            <div>
                                <h6 class="mb-0">John Doe</h6>
                                <small class="text-muted">Premium Member</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 fade-in">
                    <div class="card-body">
                        <div class="text-warning mb-3">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="fst-italic">"Excellent customer support and feature-rich plans. Highly recommended for businesses."</p>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-circle fa-2x me-3 text-success"></i>
                            <div>
                                <h6 class="mb-0">Jane Smith</h6>
                                <small class="text-muted">Enterprise Member</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 fade-in">
                    <div class="card-body">
                        <div class="text-warning mb-3">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <p class="fst-italic">"Great value for money. The Basic plan has everything I need to get started."</p>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-circle fa-2x me-3 text-info"></i>
                            <div>
                                <h6 class="mb-0">Mike Johnson</h6>
                                <small class="text-muted">Basic Member</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5 bg-primary text-white">
    <div class="container text-center">
        <h2 class="mb-4">Ready to Get Started?</h2>
        <p class="lead mb-4">Join thousands of satisfied customers today!</p>
        <div class="d-grid gap-3 d-sm-flex justify-content-sm-center">
            <?php if(isLoggedIn()): ?>
                <a href="pricing.php" class="btn btn-light btn-lg px-4">
                    <i class="fas fa-crown"></i> Upgrade Now
                </a>
            <?php else: ?>
                <a href="register.php" class="btn btn-light btn-lg px-4">
                    <i class="fas fa-user-plus"></i> Sign Up Free
                </a>
                <a href="pricing.php" class="btn btn-outline-light btn-lg px-4">
                    <i class="fas fa-search"></i> View Plans
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>