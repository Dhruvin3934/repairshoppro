<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Invoices';

// Handle filters
$status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

// Build query
$sql = "SELECT i.*, j.id as job_id, c.name as customer_name, c.mobile as customer_mobile 
        FROM invoices i 
        JOIN jobs j ON i.job_id = j.id 
        JOIN customers c ON j.customer_id = c.id 
        WHERE 1=1";
$params = [];
$types = "";

// Add status filter
if (!empty($status)) {
    $sql .= " AND i.status = ?";
    $params[] = $status;
    $types .= "s";
}

// Add search filter
if (!empty($search)) {
    $sql .= " AND (i.invoice_number LIKE ? OR c.name LIKE ? OR c.mobile LIKE ? OR j.id LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

$sql .= " ORDER BY i.created_at DESC";

// Prepare and execute query
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

$invoices = [];
while ($row = mysqli_fetch_assoc($result)) {
    $invoices[] = $row;
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Invoices</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> New Invoice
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
                    <option value="paid" <?php echo $status == 'paid' ? 'selected' : ''; ?>>Paid</option>
                    <option value="unpaid" <?php echo $status == 'unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                    <option value="partial" <?php echo $status == 'partial' ? 'selected' : ''; ?>>Partial</option>
                </select>
            </div>
            <div class="col-md-6">
                <label for="search" class="form-label">Search</label>
                <input type="text" class="form-control" id="search" name="search" placeholder="Invoice number, customer, job ID..." value="<?php echo $search; ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Invoice List</h5>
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
                        <th>Invoice #</th>
                        <th>Job ID</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No invoices found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $invoice): ?>
                            <tr>
                                <td><?php echo $invoice['invoice_number']; ?></td>
                                <td>#<?php echo $invoice['job_id']; ?></td>
                                <td>
                                    <div><?php echo $invoice['customer_name']; ?></div>
                                    <small class="text-muted"><?php echo $invoice['customer_mobile']; ?></small>
                                </td>
                                <td><?php echo format_currency($invoice['total_amount']); ?></td>
                                <td><span class="badge bg-<?php echo $invoice['status'] == 'paid' ? 'success' : ($invoice['status'] == 'unpaid' ? 'danger' : 'warning'); ?>"><?php echo ucfirst($invoice['status']); ?></span></td>
                                <td><?php echo format_date($invoice['created_at']); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="generate_pdf.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline-danger" target="_blank">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $invoice['customer_mobile']); ?>" target="_blank" class="btn btn-sm btn-outline-success">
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