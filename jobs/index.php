<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Jobs';

// Handle filters
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$technician = isset($_GET['technician']) ? (int)$_GET['technician'] : 0;
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

// Build query
$sql = "SELECT j.*, c.name as customer_name, c.mobile as customer_mobile, d.brand, d.model, u.name as technician_name 
        FROM jobs j 
        JOIN customers c ON j.customer_id = c.id 
        JOIN devices d ON j.device_id = d.id 
        LEFT JOIN users u ON j.assigned_to = u.id 
        WHERE 1=1";
$params = [];
$types = "";

// Add status filter
if (!empty($status)) {
    $sql .= " AND j.status = ?";
    $params[] = $status;
    $types .= "s";
}

// Add technician filter
if ($technician > 0) {
    $sql .= " AND j.assigned_to = ?";
    $params[] = $technician;
    $types .= "i";
}

// Add search filter
if (!empty($search)) {
    $sql .= " AND (c.name LIKE ? OR c.mobile LIKE ? OR d.brand LIKE ? OR d.model LIKE ? OR j.id LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sssss";
}

$sql .= " ORDER BY j.created_at DESC";

// Prepare and execute query
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

$jobs = [];
while ($row = mysqli_fetch_assoc($result)) {
    $jobs[] = $row;
}

// Get technicians for filter
$sql = "SELECT id, name FROM users WHERE role = 'technician' ORDER BY name ASC";
$result = mysqli_query($conn, $sql);
$technicians = [];
while ($row = mysqli_fetch_assoc($result)) {
    $technicians[] = $row;
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Jobs</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> New Job
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="in_progress" <?php echo $status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="ready" <?php echo $status == 'ready' ? 'selected' : ''; ?>>Ready</option>
                    <option value="completed" <?php echo $status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="technician" class="form-label">Technician</label>
                <select class="form-select" id="technician" name="technician">
                    <option value="0">All Technicians</option>
                    <?php foreach ($technicians as $tech): ?>
                        <option value="<?php echo $tech['id']; ?>" <?php echo $technician == $tech['id'] ? 'selected' : ''; ?>>
                            <?php echo $tech['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="search" class="form-label">Search</label>
                <input type="text" class="form-control" id="search" name="search" placeholder="Customer, device, job ID..." value="<?php echo $search; ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Job List</h5>
        <div>
            <a href="export.php" class="btn btn-sm btn-outline-success">
                <i class="fas fa-file-export me-2"></i> Export CSV
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="dataTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Device</th>
                        <th>Status</th>
                        <th>Technician</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($jobs)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No jobs found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($jobs as $job): ?>
                            <tr>
                                <td>#<?php echo $job['id']; ?></td>
                                <td>
                                    <div><?php echo $job['customer_name']; ?></div>
                                    <small class="text-muted"><?php echo $job['customer_mobile']; ?></small>
                                </td>
                                <td><?php echo $job['brand'] . ' ' . $job['model']; ?></td>
                                <td><span class="badge status-<?php echo $job['status']; ?>"><?php echo ucwords(str_replace('_', ' ', $job['status'])); ?></span></td>
                                <td><?php echo $job['technician_name'] ?: 'Not assigned'; ?></td>
                                <td><?php echo format_date($job['created_at']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $job['customer_mobile']); ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                            <i class="fab fa-whatsapp"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>