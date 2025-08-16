<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Warranties';

// Handle filters
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$expiring_soon = isset($_GET['expiring_soon']) ? true : false;

// Build query
$sql = "SELECT w.*, c.name as customer_name, c.mobile as customer_mobile, d.brand, d.model, j.id as job_id 
        FROM warranties w 
        JOIN customers c ON w.customer_id = c.id 
        JOIN devices d ON w.device_id = d.id 
        JOIN jobs j ON w.job_id = j.id 
        WHERE 1=1";
$params = [];
$types = "";

// Add status filter
if (!empty($status)) {
    $sql .= " AND w.status = ?";
    $params[] = $status;
    $types .= "s";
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

// Add expiring soon filter
if ($expiring_soon) {
    $expiry_date = date('Y-m-d', strtotime('+30 days'));
    $sql .= " AND w.status = 'active' AND w.expiry_date <= ?";
    $params[] = $expiry_date;
    $types .= "s";
}

$sql .= " ORDER BY w.expiry_date ASC";

// Prepare and execute query
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

$warranties = [];
while ($row = mysqli_fetch_assoc($result)) {
    $warranties[] = $row;
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Warranties</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Add Warranty
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <form method="get" class="d-flex">
                    <input type="text" class="form-control me-2" name="search" placeholder="Search warranties..." value="<?php echo $search; ?>">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
            <div class="col-md-3">
                <form method="get">
                    <select class="form-select" name="status" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="expired" <?php echo $status == 'expired' ? 'selected' : ''; ?>>Expired</option>
                        <option value="claimed" <?php echo $status == 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                    </select>
                    <input type="hidden" name="search" value="<?php echo $search; ?>">
                </form>
            </div>
            <div class="col-md-6 text-end">
                <a href="index.php?expiring_soon=1" class="btn btn-outline-warning me-2">
                    <i class="fas fa-clock me-2"></i> Expiring Soon
                </a>
                <a href="export.php" class="btn btn-outline-success">
                    <i class="fas fa-file-export me-2"></i> Export CSV
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Warranty List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="dataTable">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Device</th>
                        <th>Job ID</th>
                        <th>Duration</th>
                        <th>Expiry Date</th>
                        <th>Remaining Days</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($warranties)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No warranties found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($warranties as $warranty): ?>
                            <?php
                            $today = new DateTime();
                            $expiry_date = new DateTime($warranty['expiry_date']);
                            $interval = $today->diff($expiry_date);
                            $remaining_days = $interval->invert ? -$interval->days : $interval->days;
                            ?>
                            <tr>
                                <td>
                                    <div><?php echo $warranty['customer_name']; ?></div>
                                    <small class="text-muted"><?php echo $warranty['customer_mobile']; ?></small>
                                </td>
                                <td><?php echo $warranty['brand'] . ' ' . $warranty['model']; ?></td>
                                <td>#<?php echo $warranty['job_id']; ?></td>
                                <td><?php echo $warranty['duration']; ?> days</td>
                                <td><?php echo format_date($warranty['expiry_date']); ?></td>
                                <td>
                                    <?php if ($warranty['status'] == 'active'): ?>
                                        <?php if ($remaining_days <= 30): ?>
                                            <span class="badge bg-warning"><?php echo $remaining_days; ?> days</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?php echo $remaining_days; ?> days</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge status-<?php echo $warranty['status']; ?>"><?php echo ucfirst($warranty['status']); ?></span></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view.php?id=<?php echo $warranty['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $warranty['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($warranty['status'] == 'active'): ?>
                                            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $warranty['customer_mobile']); ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                                <i class="fab fa-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>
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