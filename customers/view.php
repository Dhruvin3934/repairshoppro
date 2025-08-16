<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Customer Details';

// Get customer ID
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($customer_id <= 0) {
    toast('Invalid customer ID', 'error');
    redirect('index.php');
}

// Get customer details
$sql = "SELECT * FROM customers WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Customer not found', 'error');
    redirect('index.php');
}

$customer = mysqli_fetch_assoc($result);

// Get customer statistics
$stats = get_customer_stats($customer_id);

// Get customer devices
$sql = "SELECT * FROM devices WHERE customer_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$devices_result = mysqli_stmt_get_result($stmt);

$devices = [];
while ($row = mysqli_fetch_assoc($devices_result)) {
    $devices[] = $row;
}

// Get customer jobs
$sql = "SELECT j.*, d.brand, d.model, u.name as technician_name 
        FROM jobs j 
        JOIN devices d ON j.device_id = d.id 
        LEFT JOIN users u ON j.assigned_to = u.id 
        WHERE j.customer_id = ? 
        ORDER BY j.created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$jobs_result = mysqli_stmt_get_result($stmt);

$jobs = [];
while ($row = mysqli_fetch_assoc($jobs_result)) {
    $jobs[] = $row;
}

// Get customer invoices
$sql = "SELECT i.*, j.id as job_id 
        FROM invoices i 
        JOIN jobs j ON i.job_id = j.id 
        WHERE j.customer_id = ? 
        ORDER BY i.created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$invoices_result = mysqli_stmt_get_result($stmt);

$invoices = [];
while ($row = mysqli_fetch_assoc($invoices_result)) {
    $invoices[] = $row;
}

// Get customer warranties
$sql = "SELECT w.*, d.brand, d.model 
        FROM warranties w 
        JOIN devices d ON w.device_id = d.id 
        WHERE w.customer_id = ? 
        ORDER BY w.created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $customer_id);
mysqli_stmt_execute($stmt);
$warranties_result = mysqli_stmt_get_result($stmt);

$warranties = [];
while ($row = mysqli_fetch_assoc($warranties_result)) {
    $warranties[] = $row;
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Customer Details</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Customers
        </a>
        <a href="edit.php?id=<?php echo $customer_id; ?>" class="btn btn-primary">
            <i class="fas fa-edit me-2"></i> Edit
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Customer Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted">Name</h6>
                    <p><?php echo $customer['name']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Mobile</h6>
                    <p><?php echo $customer['mobile']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Email</h6>
                    <p><?php echo $customer['email'] ?: 'Not provided'; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Address</h6>
                    <p><?php echo $customer['address'] ?: 'Not provided'; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Member Since</h6>
                    <p><?php echo format_date($customer['created_at']); ?></p>
                </div>
                <div class="d-grid gap-2">
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $customer['mobile']); ?>" target="_blank" class="btn btn-success">
                        <i class="fab fa-whatsapp me-2"></i> Send WhatsApp Message
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Statistics</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted">Total Jobs</h6>
                    <p><?php echo $stats['total_jobs']; ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Total Spent</h6>
                    <p><?php echo format_currency($stats['total_spent']); ?></p>
                </div>
                <div class="mb-3">
                    <h6 class="text-muted">Last Visit</h6>
                    <p><?php echo $stats['last_visit'] ? format_date($stats['last_visit']) : 'No visits yet'; ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8 mb-4">
        <!-- Tabs -->
        <ul class="nav nav-tabs" id="customerTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="devices-tab" data-bs-toggle="tab" data-bs-target="#devices" type="button" role="tab" aria-controls="devices" aria-selected="true">Devices</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="jobs-tab" data-bs-toggle="tab" data-bs-target="#jobs" type="button" role="tab" aria-controls="jobs" aria-selected="false">Jobs</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="invoices-tab" data-bs-toggle="tab" data-bs-target="#invoices" type="button" role="tab" aria-controls="invoices" aria-selected="false">Invoices</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="warranties-tab" data-bs-toggle="tab" data-bs-target="#warranties" type="button" role="tab" aria-controls="warranties" aria-selected="false">Warranties</button>
            </li>
        </ul>
        
        <div class="tab-content" id="customerTabsContent">
            <!-- Devices Tab -->
            <div class="tab-pane fade show active" id="devices" role="tabpanel" aria-labelledby="devices-tab">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Devices</h5>
                        <a href="../jobs/add.php?customer_id=<?php echo $customer_id; ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus me-2"></i> New Job
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($devices)): ?>
                            <p class="text-center text-muted">No devices found</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Brand</th>
                                            <th>Model</th>
                                            <th>IMEI</th>
                                            <th>Issue</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($devices as $device): ?>
                                            <tr>
                                                <td><?php echo $device['brand']; ?></td>
                                                <td><?php echo $device['model']; ?></td>
                                                <td><?php echo $device['imei'] ?: '-'; ?></td>
                                                <td><?php echo $device['issue'] ? substr($device['issue'], 0, 50) . '...' : '-'; ?></td>
                                                <td>
                                                    <a href="../jobs/add.php?device_id=<?php echo $device['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-plus"></i> New Job
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Jobs Tab -->
            <div class="tab-pane fade" id="jobs" role="tabpanel" aria-labelledby="jobs-tab">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Jobs</h5>
                        <a href="../jobs/add.php?customer_id=<?php echo $customer_id; ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus me-2"></i> New Job
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($jobs)): ?>
                            <p class="text-center text-muted">No jobs found</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Device</th>
                                            <th>Status</th>
                                            <th>Technician</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($jobs as $job): ?>
                                            <tr>
                                                <td>#<?php echo $job['id']; ?></td>
                                                <td><?php echo $job['brand'] . ' ' . $job['model']; ?></td>
                                                <td><span class="badge status-<?php echo $job['status']; ?>"><?php echo ucwords(str_replace('_', ' ', $job['status'])); ?></span></td>
                                                <td><?php echo $job['technician_name'] ?: 'Not assigned'; ?></td>
                                                <td><?php echo format_date($job['created_at']); ?></td>
                                                <td>
                                                    <a href="../jobs/view.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Invoices Tab -->
            <div class="tab-pane fade" id="invoices" role="tabpanel" aria-labelledby="invoices-tab">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Invoices</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($invoices)): ?>
                            <p class="text-center text-muted">No invoices found</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Invoice #</th>
                                            <th>Job ID</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($invoices as $invoice): ?>
                                            <tr>
                                                <td><?php echo $invoice['invoice_number']; ?></td>
                                                <td>#<?php echo $invoice['job_id']; ?></td>
                                                <td><?php echo format_currency($invoice['total_amount']); ?></td>
                                                <td><span class="badge bg-<?php echo $invoice['status'] == 'paid' ? 'success' : ($invoice['status'] == 'unpaid' ? 'danger' : 'warning'); ?>"><?php echo ucfirst($invoice['status']); ?></span></td>
                                                <td><?php echo format_date($invoice['created_at']); ?></td>
                                                <td>
                                                    <a href="../invoices/view.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Warranties Tab -->
            <div class="tab-pane fade" id="warranties" role="tabpanel" aria-labelledby="warranties-tab">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Warranties</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($warranties)): ?>
                            <p class="text-center text-muted">No warranties found</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Device</th>
                                            <th>Duration</th>
                                            <th>Expiry Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($warranties as $warranty): ?>
                                            <tr>
                                                <td><?php echo $warranty['brand'] . ' ' . $warranty['model']; ?></td>
                                                <td><?php echo $warranty['duration']; ?> days</td>
                                                <td><?php echo format_date($warranty['expiry_date']); ?></td>
                                                <td><span class="badge status-<?php echo $warranty['status']; ?>"><?php echo ucfirst($warranty['status']); ?></span></td>
                                                <td>
                                                    <a href="../warranties/view.php?id=<?php echo $warranty['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <?php if ($warranty['status'] == 'active'): ?>
                                                        <a href="../jobs/add.php?warranty_id=<?php echo $warranty['id']; ?>" class="btn btn-sm btn-outline-warning">
                                                            <i class="fas fa-tools"></i> Claim
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>