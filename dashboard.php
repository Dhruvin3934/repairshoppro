<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

$page_title = 'Dashboard';

// Get dashboard statistics
// Total jobs
$sql = "SELECT COUNT(*) as total FROM jobs";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);
$total_jobs = $row['total'];

// Pending jobs
$sql = "SELECT COUNT(*) as total FROM jobs WHERE status = 'pending'";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);
$pending_jobs = $row['total'];

// Monthly revenue
$current_month = date('Y-m');
$sql = "SELECT SUM(total_amount) as total FROM invoices 
        WHERE status = 'paid' AND DATE_FORMAT(created_at, '%Y-%m') = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $current_month);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
$monthly_revenue = $row['total'] ?? 0;

// Low inventory items
$sql = "SELECT COUNT(*) as total FROM inventory WHERE quantity <= threshold";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);
$low_inventory = $row['total'];

// Recent jobs
$sql = "SELECT j.id, j.status, j.created_at, c.name as customer_name, d.brand, d.model 
        FROM jobs j 
        JOIN customers c ON j.customer_id = c.id 
        JOIN devices d ON j.device_id = d.id 
        ORDER BY j.created_at DESC LIMIT 5";
$result = mysqli_query($conn, $sql);
$recent_jobs = [];

while ($row = mysqli_fetch_assoc($result)) {
    $recent_jobs[] = $row;
}

// Today's appointments
$today = date('Y-m-d');
$sql = "SELECT j.id, j.notes, c.name as customer_name, d.brand, d.model 
        FROM jobs j 
        JOIN customers c ON j.customer_id = c.id 
        JOIN devices d ON j.device_id = d.id 
        WHERE DATE(j.created_at) = ? AND j.status != 'completed'
        ORDER BY j.created_at ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $today);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$today_appointments = [];

while ($row = mysqli_fetch_assoc($result)) {
    $today_appointments[] = $row;
}

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3">Dashboard</h1>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card primary h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Jobs</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_jobs; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-tools fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card warning h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Repairs</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pending_jobs; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card success h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Monthly Revenue</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo format_currency($monthly_revenue); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stats-card danger h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Inventory Alerts</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $low_inventory; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="customers/add.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-user-plus me-2"></i> Add Customer
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="jobs/add.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-plus-circle me-2"></i> New Job
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="inventory/add.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-box me-2"></i> Add Inventory
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="cashbook/add.php" class="btn btn-outline-warning w-100">
                            <i class="fas fa-money-bill-wave me-2"></i> Add Transaction
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Jobs -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Jobs</h5>
                <a href="jobs/" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Device</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_jobs)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">No recent jobs found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_jobs as $job): ?>
                                    <tr>
                                        <td>#<?php echo $job['id']; ?></td>
                                        <td><?php echo $job['customer_name']; ?></td>
                                        <td><?php echo $job['brand'] . ' ' . $job['model']; ?></td>
                                        <td><span class="badge status-<?php echo $job['status']; ?>"><?php echo ucwords(str_replace('_', ' ', $job['status'])); ?></span></td>
                                        <td><?php echo format_date($job['created_at']); ?></td>
                                        <td>
                                            <a href="jobs/view.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Appointments -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Today's Appointments</h5>
            </div>
            <div class="card-body">
                <?php if (empty($today_appointments)): ?>
                    <p class="text-center text-muted">No appointments for today</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($today_appointments as $appointment): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo $appointment['customer_name']; ?></h6>
                                    <small><?php echo date('H:i', strtotime($appointment['created_at'])); ?></small>
                                </div>
                                <p class="mb-1"><?php echo $appointment['brand'] . ' ' . $appointment['model']; ?></p>
                                <?php if (!empty($appointment['notes'])): ?>
                                    <small class="text-muted"><?php echo substr($appointment['notes'], 0, 50) . '...'; ?></small>
                                <?php endif; ?>
                                <div class="mt-2">
                                    <a href="jobs/view.php?id=<?php echo $appointment['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>