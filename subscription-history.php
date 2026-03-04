<?php
$page_title = 'Subscription History';
require_once 'includes/config.php';
require_once 'includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total records
$stmt = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Get subscriptions with payment details
$stmt = $pdo->prepare("
    SELECT s.*, p.payment_method, p.transaction_id, p.payment_date, p.amount as payment_amount
    FROM subscriptions s
    LEFT JOIN payments p ON s.id = p.subscription_id
    WHERE s.user_id = ?
    ORDER BY s.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$user_id, $limit, $offset]);
$subscriptions = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1><i class="fas fa-history"></i> Subscription History</h1>
        </div>
        <div class="col-md-4 text-end">
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
    
    <div class="card shadow">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Start Date</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Payment Method</th>
                            <th>Transaction ID</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($subscriptions)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No subscription history found</p>
                                    <a href="pricing.php" class="btn btn-primary">Subscribe Now</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($subscriptions as $sub): ?>
                                <tr>
                                    <td>
                                        <span class="fw-bold"><?php echo $sub['plan']; ?></span>
                                    </td>
                                    <td>₹<?php echo number_format($sub['price'], 2); ?></td>
                                    <td><?php echo formatDate($sub['start_date']); ?></td>
                                    <td><?php echo formatDate($sub['expiry_date']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $sub['status'] == 'active' ? 'success' : 
                                                ($sub['status'] == 'cancelled' ? 'warning' : 'secondary'); 
                                        ?>">
                                            <?php echo ucfirst($sub['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($sub['payment_method']): ?>
                                            <span class="badge bg-info">
                                                <?php echo ucfirst(str_replace('_', ' ', $sub['payment_method'])); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($sub['transaction_id']): ?>
                                            <small class="text-muted"><?php echo $sub['transaction_id']; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($sub['payment_date']): ?>
                                            <?php echo date('M j, Y', strtotime($sub['payment_date'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <nav aria-label="Subscription history pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>" tabindex="-1">Previous</a>
                        </li>
                        
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>