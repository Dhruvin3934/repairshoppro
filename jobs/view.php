<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Job Details';

// Get job ID
$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($job_id <= 0) {
    toast('Invalid job ID', 'error');
    redirect('index.php');
}

// Get job details
$sql = "SELECT j.*, c.name as customer_name, c.mobile as customer_mobile, c.email as customer_email, 
               d.brand, d.model, d.imei, d.issue, u.name as technician_name 
        FROM jobs j 
        JOIN customers c ON j.customer_id = c.id 
        JOIN devices d ON j.device_id = d.id 
        LEFT JOIN users u ON j.assigned_to = u.id 
        WHERE j.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Job not found', 'error');
    redirect('index.php');
}

$job = mysqli_fetch_assoc($result);

// Get job parts
$sql = "SELECT jp.*, i.part_name, i.part_number FROM job_parts jp 
        JOIN inventory i ON jp.inventory_id = i.id 
        WHERE jp.job_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$job_parts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $job_parts[] = $row;
}

// Calculate parts total
$parts_total = 0;
foreach ($job_parts as $part) {
    $parts_total += ($part['quantity'] * $part['price']);
}

// Get job timeline
$sql = "SELECT * FROM job_timeline WHERE job_id = ? ORDER BY created_at ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$timeline = [];
while ($row = mysqli_fetch_assoc($result)) {
    $timeline[] = $row;
}

// Get invoice if exists
$sql = "SELECT * FROM invoices WHERE job_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$invoice = mysqli_fetch_assoc($result);

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Job Details</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Jobs
        </a>
        <a href="edit.php?id=<?php echo $job_id; ?>" class="btn btn-primary">
            <i class="fas fa-edit me-2"></i> Edit
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-8 mb-4">
        <!-- Job Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Job Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Job ID</h6>
                        <p>#<?php echo $job['id']; ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Status</h6>
                        <p><span class="badge status-<?php echo $job['status']; ?>"><?php echo ucwords(str_replace('_', ' ', $job['status'])); ?></span></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Created Date</h6>
                        <p><?php echo format_date($job['created_at']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Last Updated</h6>
                        <p><?php echo format_date($job['updated_at']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Assigned To</h6>
                        <p><?php echo $job['technician_name'] ?: 'Not assigned'; ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Lock Code/Pattern</h6>
                        <p><?php echo $job['lock_code'] ?: 'Not provided'; ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Estimated Cost</h6>
                        <p><?php echo format_currency($job['estimated_cost']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Actual Cost</h6>
                        <p><?php echo format_currency($job['actual_cost']); ?></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted">Advance Payment</h6>
                        <p><?php echo format_currency($job['advance_payment']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Balance</h6>
                        <p><?php echo format_currency($job['actual_cost'] - $job['advance_payment']); ?></p>
                    </div>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted">Notes</h6>
                    <p><?php echo $job['notes'] ?: 'No notes'; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Parts Used -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Parts Used</h5>
            </div>
            <div class="card-body">
                <?php if (empty($job_parts)): ?>
                    <p class="text-center text-muted">No parts used</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Part Name</th>
                                    <th>Part Number</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($job_parts as $part): ?>
                                    <tr>
                                        <td><?php echo $part['part_name']; ?></td>
                                        <td><?php echo $part['part_number']; ?></td>
                                        <td><?php echo $part['quantity']; ?></td>
                                        <td><?php echo format_currency($part['price']); ?></td>
                                        <td><?php echo format_currency($part['quantity'] * $part['price']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-end"><strong>Total:</strong></td>
                                    <td><strong><?php echo format_currency($parts_total); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Job Timeline -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Job Timeline</h5>
            </div>
            <div class="card-body">
                <?php if (empty($timeline)): ?>
                    <p class="text-center text-muted">No timeline entries</p>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($timeline as $entry): ?>
                            <div class="timeline-item">
                                <div class="timeline-marker"></div>
                                <div class="timeline-content">
                                    <h6><?php echo $entry['title']; ?></h6>
                                    <p class="text-muted small"><?php echo format_date($entry['created_at']) . ' at ' . date('H:i', strtotime($entry['created_at'])); ?></p>
                                    <p><?php echo $entry['description']; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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
                    <p><?php echo $job['customer_name']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Mobile</h6>
                    <p><?php echo $job['customer_mobile']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Email</h6>
                    <p><?php echo $job['customer_email'] ?: 'Not provided'; ?></p>
                </div>
                <div class="d-grid gap-2">
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $job['customer_mobile']); ?>" target="_blank" class="btn btn-success">
                        <i class="fab fa-whatsapp me-2"></i> Send WhatsApp Message
                    </a>
                    <a href="../customers/view.php?id=<?php echo $job['customer_id']; ?>" class="btn btn-outline-primary">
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
                    <p><?php echo $job['brand']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Model</h6>
                    <p><?php echo $job['model']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">IMEI/Sr No</h6>
                    <p><?php echo $job['imei'] ?: 'Not provided'; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Issue</h6>
                    <p><?php echo $job['issue']; ?></p>
                </div>
            </div>
        </div>
        
        <!-- Invoice Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Invoice</h5>
            </div>
            <div class="card-body">
                <?php if ($invoice): ?>
                    <div class="mb-3">
                        <h6 class="text-muted">Invoice Number</h6>
                        <p><?php echo $invoice['invoice_number']; ?></p>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-muted">Amount</h6>
                        <p><?php echo format_currency($invoice['total_amount']); ?></p>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-muted">Status</h6>
                        <p><span class="badge bg-<?php echo $invoice['status'] == 'paid' ? 'success' : ($invoice['status'] == 'unpaid' ? 'danger' : 'warning'); ?>"><?php echo ucfirst($invoice['status']); ?></span></p>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="../invoices/view.php?id=<?php echo $invoice['id']; ?>" class="btn btn-outline-primary">
                            <i class="fas fa-file-invoice me-2"></i> View Invoice
                        </a>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted mb-3">No invoice created yet</p>
                    <?php if ($job['status'] == 'completed'): ?>
                        <div class="d-grid gap-2">
                            <a href="../invoices/add.php?job_id=<?php echo $job_id; ?>" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i> Create Invoice
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if ($job['status'] != 'completed' && $job['status'] != 'cancelled'): ?>
                        <a href="edit.php?id=<?php echo $job_id; ?>" class="btn btn-primary">
                            <i class="fas fa-edit me-2"></i> Update Job
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($job['status'] == 'completed' && !$invoice): ?>
                        <a href="../invoices/add.php?job_id=<?php echo $job_id; ?>" class="btn btn-success">
                            <i class="fas fa-file-invoice me-2"></i> Create Invoice
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($job['status'] == 'completed' && !$invoice): ?>
                        <a href="../warranties/add.php?job_id=<?php echo $job_id; ?>" class="btn btn-info">
                            <i class="fas fa-certificate me-2"></i> Add Warranty
                        </a>
                    <?php endif; ?>
                    
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $job['customer_mobile']); ?>" target="_blank" class="btn btn-success">
                        <i class="fab fa-whatsapp me-2"></i> Send Status Update
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline:before {
    content: '';
    position: absolute;
    top: 0;
    left: 10px;
    height: 100%;
    width: 2px;
    background: #e9ecef;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -30px;
    top: 5px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #3498db;
    border: 3px solid #fff;
    box-shadow: 0 0 0 2px #3498db;
}

.timeline-content {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
}

.timeline-content h6 {
    margin-top: 0;
    margin-bottom: 5px;
}

.timeline-content p {
    margin-bottom: 0;
}
</style>

<?php include '../includes/footer.php'; ?>