<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Inventory';

// Handle search
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$low_stock = isset($_GET['low_stock']) ? true : false;

// Get inventory items
if ($search) {
    $sql = "SELECT * FROM inventory WHERE part_name LIKE ? OR part_number LIKE ? OR supplier LIKE ? ORDER BY part_name ASC";
    $search_param = "%$search%";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sss", $search_param, $search_param, $search_param);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} elseif ($low_stock) {
    $sql = "SELECT * FROM inventory WHERE quantity <= threshold ORDER BY part_name ASC";
    $result = mysqli_query($conn, $sql);
} else {
    $sql = "SELECT * FROM inventory ORDER BY part_name ASC";
    $result = mysqli_query($conn, $sql);
}

$inventory_items = [];
while ($row = mysqli_fetch_assoc($result)) {
    $inventory_items[] = $row;
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Inventory</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Add Item
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <form method="get" class="d-flex">
                    <input type="text" class="form-control me-2" name="search" placeholder="Search inventory..." value="<?php echo $search; ?>">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
            <div class="col-md-6 text-end">
                <a href="index.php?low_stock=1" class="btn btn-outline-warning me-2">
                    <i class="fas fa-exclamation-triangle me-2"></i> Low Stock Items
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
        <h5 class="mb-0">Inventory List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="dataTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Part Name</th>
                        <th>Part Number</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Threshold</th>
                        <th>Supplier</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($inventory_items)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No inventory items found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($inventory_items as $item): ?>
                            <tr>
                                <td><?php echo $item['id']; ?></td>
                                <td><?php echo $item['part_name']; ?></td>
                                <td><?php echo $item['part_number'] ?: '-'; ?></td>
                                <td>
                                    <?php if ($item['quantity'] <= $item['threshold']): ?>
                                        <span class="badge bg-danger"><?php echo $item['quantity']; ?></span>
                                    <?php else: ?>
                                        <?php echo $item['quantity']; ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo format_currency($item['price']); ?></td>
                                <td><?php echo $item['threshold']; ?></td>
                                <td><?php echo $item['supplier'] ?: '-'; ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="edit.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="javascript:void(0)" onclick="confirmDelete(<?php echo $item['id']; ?>)" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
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

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this inventory item? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    document.getElementById('confirmDeleteBtn').href = 'delete.php?id=' + id;
    var deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    deleteModal.show();
}
</script>

<?php include '../includes/footer.php'; ?>