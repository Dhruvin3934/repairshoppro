<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Warranty Details';

// Get warranty ID
$warranty_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($warranty_id <= 0) {
    toast('Invalid warranty ID', 'error');
    redirect('index.php');
}

// Get warranty details
$sql = "SELECT w.*, c.name as customer_name, c.mobile as customer_mobile, c.email as customer_email, 
               d.brand, d.model, d.imei, j.id as job_id 
        FROM warranties w 
        JOIN customers c ON w.customer_id = c.id 
        JOIN devices d ON w.device_id = d.id 
        JOIN jobs j ON w.job_id = j.id 
        WHERE w.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $warranty_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Warranty not found', 'error');
    redirect('index.php');
}

$warranty = mysqli_fetch_assoc($result);

// Calculate remaining days
$today = new DateTime();
$expiry_date = new DateTime($warranty['expiry_date']);
$interval = $today->diff($expiry_date);
$remaining_days = $interval->invert ? -$interval->days : $interval->days;

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Warranty Details</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Warranties
        </a>
        <a href="edit.php?id=<?php echo $warranty_id; ?>" class="btn btn-primary">
            <i class="fas fa-edit me-2"></i> Edit
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8 mb-4">
        <!-- Warranty Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Warranty Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Warranty ID</h6>
                        <p>#<?php echo $warranty_id; ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Status</h6>
                        <p><span class="badge status-<?php echo $warranty['status']; ?>"><?php echo ucfirst($warranty['status']); ?></span></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Duration</h6>
                        <p><?php echo $warranty['duration']; ?> days</p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Expiry Date</h6>
                        <p><?php echo format_date($warranty['expiry_date']); ?></p>
                    </div>
                </div>
                
                <?php if ($warranty['status'] == 'active'): ?>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Remaining Days</h6>
                        <p>
                            <?php if ($remaining_days <= 30): ?>
                                <span class="badge bg-warning"><?php echo $remaining_days; ?> days</span>
                            <?php else: ?>
                                <span class="badge bg-success"><?php echo $remaining_days; ?> days</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="mb-3">
                    <h6 class="text-muted">Notes</h6>
                    <p><?php echo $warranty['notes'] ?: 'No notes'; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Job Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Job Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Job ID</h6>
                        <p>#<?php echo $warranty['job_id']; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 mb-4">
        <!-- Customer Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Customer Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted">Name</h6>
                    <p><?php echo $warranty['customer_name']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Mobile</h6>
                    <p><?php echo $warranty['customer_mobile']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Email</h6>
                    <p><?php echo $warranty['customer_email'] ?: 'Not provided'; ?></p>
                </div>
                <div class="d-grid gap-2">
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $warranty['customer_mobile']); ?>" target="_blank" class="btn btn-success">
                        <i class="fab fa-whatsapp me-2"></i> Send WhatsApp Message
                    </a>
                    <a href="../customers/view.php?id=<?php echo $warranty['customer_id']; ?>" class="btn btn-outline-primary">
                        <i class="fas fa-user me-2"></i> View Customer Profile
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Device Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Device Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted">Brand</h6>
                    <p><?php echo $warranty['brand']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Model</h6>
                    <p><?php echo $warranty['model']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">IMEI</h6>
                    <p><?php echo $warranty['imei'] ?: 'Not provided'; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if ($warranty['status'] == 'active'): ?>
                        <a href="../jobs/add.php?warranty_id=<?php echo $warranty_id; ?>" class="btn btn-warning">
                            <i class="fas fa-tools me-2"></i> Claim Warranty
                        </a>
                        <a href="edit.php?id=<?php echo $warranty_id; ?>" class="btn btn-primary">
                            <i class="fas fa-edit me-2"></i> Edit Warranty
                        </a>
                    <?php endif; ?>
                    
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $warranty['customer_mobile']); ?>" target="_blank" class="btn btn-success">
                        <i class="fab fa-whatsapp me-2"></i> Send Notification
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>