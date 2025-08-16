<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

$page_title = 'Invoice Details';

// Get invoice ID
$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($invoice_id <= 0) {
    toast('Invalid invoice ID', 'error');
    redirect('index.php');
}

// Get invoice details
$sql = "SELECT i.*, j.id as job_id, j.customer_id, j.device_id, j.advance_payment, 
               c.name as customer_name, c.mobile as customer_mobile, c.email as customer_email, c.address,
               d.brand, d.model, d.imei 
        FROM invoices i 
        JOIN jobs j ON i.job_id = j.id 
        JOIN customers c ON j.customer_id = c.id 
        JOIN devices d ON j.device_id = d.id 
        WHERE i.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $invoice_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    toast('Invoice not found', 'error');
    redirect('index.php');
}

$invoice = mysqli_fetch_assoc($result);

// Get job parts
$sql = "SELECT jp.*, i.part_name, i.part_number FROM job_parts jp 
        JOIN inventory i ON jp.inventory_id = i.id 
        WHERE jp.job_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $invoice['job_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$job_parts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $job_parts[] = $row;
}

// Get shop settings
$shop_name = get_setting('shop_name');
$shop_address = get_setting('shop_address');
$shop_phone = get_setting('shop_phone');
$shop_email = get_setting('shop_email');
$shop_logo = get_setting('shop_logo');
$gst_enabled = get_setting('gst_enabled') == '1';
$gst_rate = get_setting('gst_rate');

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3">Invoice Details</h1>
    </div>
    <div class="col-md-4 text-end">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Back to Invoices
        </a>
        <a href="generate_pdf.php?id=<?php echo $invoice_id; ?>" class="btn btn-danger" target="_blank">
            <i class="fas fa-file-pdf me-2"></i> Download PDF
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <!-- Invoice Header -->
        <div class="row mb-4">
            <div class="col-md-6">
                <?php if ($shop_logo): ?>
                    <img src="<?php echo $shop_logo; ?>" alt="<?php echo $shop_name; ?>" class="img-fluid mb-3" style="max-height: 80px;">
                <?php endif; ?>
                <h2><?php echo $shop_name; ?></h2>
                <p class="mb-1"><?php echo $shop_address; ?></p>
                <p class="mb-1">Phone: <?php echo $shop_phone; ?></p>
                <p class="mb-1">Email: <?php echo $shop_email; ?></p>
            </div>
            <div class="col-md-6 text-end">
                <h1>INVOICE</h1>
                <p class="mb-1"><strong>Invoice #:</strong> <?php echo $invoice['invoice_number']; ?></p>
                <p class="mb-1"><strong>Date:</strong> <?php echo format_date($invoice['created_at']); ?></p>
                <p class="mb-1"><strong>Status:</strong> <span class="badge bg-<?php echo $invoice['status'] == 'paid' ? 'success' : ($invoice['status'] == 'unpaid' ? 'danger' : 'warning'); ?>"><?php echo ucfirst($invoice['status']); ?></span></p>
            </div>
        </div>
        
        <!-- Customer Information -->
        <div class="row mb-4">
            <div class="col-md-6">
                <h5>Bill To:</h5>
                <p class="mb-1"><strong><?php echo $invoice['customer_name']; ?></strong></p>
                <p class="mb-1"><?php echo $invoice['address']; ?></p>
                <p class="mb-1">Phone: <?php echo $invoice['customer_mobile']; ?></p>
                <p class="mb-1">Email: <?php echo $invoice['customer_email']; ?></p>
            </div>
            <div class="col-md-6">
                <h5>Job Information:</h5>
                <p class="mb-1"><strong>Job ID:</strong> #<?php echo $invoice['job_id']; ?></p>
                <p class="mb-1"><strong>Device:</strong> <?php echo $invoice['brand'] . ' ' . $invoice['model']; ?></p>
                <p class="mb-1"><strong>IMEI:</strong> <?php echo $invoice['imei'] ?: 'N/A'; ?></p>
            </div>
        </div>
        
        <!-- Invoice Items -->
        <div class="table-responsive mb-4">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Description</th>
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
                            <td><?php echo $part['part_number'] ?: 'N/A'; ?></td>
                            <td><?php echo $part['quantity']; ?></td>
                            <td><?php echo format_currency($part['price']); ?></td>
                            <td><?php echo format_currency($part['quantity'] * $part['price']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <?php if ($invoice['amount'] > 0): ?>
                        <tr>
                            <td colspan="4" class="text-end"><strong>Service/Labor Charges</strong></td>
                            <td><strong><?php echo format_currency($invoice['amount']); ?></strong></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <?php if ($invoice['discount_value'] > 0): ?>
                        <tr>
                            <td colspan="4" class="text-end">Subtotal</td>
                            <td><?php echo format_currency($invoice['amount']); ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end">Discount (<?php echo $invoice['discount_type'] == 'percentage' ? $invoice['discount_value'] . '%' : format_currency($invoice['discount_value']); ?>)</td>
                            <td><?php 
                                $discount_amount = $invoice['discount_type'] == 'percentage' ? 
                                    ($invoice['amount'] * $invoice['discount_value'] / 100) : 
                                    $invoice['discount_value'];
                                echo '-' . format_currency($discount_amount); 
                            ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end">Amount After Discount</td>
                            <td><?php 
                                $subtotal = $invoice['amount'] - $discount_amount;
                                echo format_currency($subtotal); 
                            ?></td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php if ($gst_enabled && $invoice['gst_amount'] > 0): ?>
                        <tr>
                            <td colspan="4" class="text-end">GST (<?php echo $gst_rate; ?>%)</td>
                            <td><?php echo format_currency($invoice['gst_amount']); ?></td>
                        </tr>
                    <?php endif; ?>
                    
                    <tr>
                        <td colspan="4" class="text-end"><strong>Total</strong></td>
                        <td><strong><?php echo format_currency($invoice['total_amount']); ?></strong></td>
                    </tr>
                    
                    <?php if ($invoice['advance_payment'] > 0): ?>
                        <tr>
                            <td colspan="4" class="text-end">Advance Paid</td>
                            <td><?php echo '-' . format_currency($invoice['advance_payment']); ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end"><strong>Balance Due</strong></td>
                            <td><strong><?php echo format_currency($invoice['total_amount'] - $invoice['advance_payment']); ?></strong></td>
                        </tr>
                    <?php endif; ?>
                </tfoot>
            </table>
        </div>
        
        <!-- Payment Information -->
        <div class="row mb-4">
            <div class="col-md-6">
                <h5>Payment Information</h5>
                <p class="mb-1"><strong>Payment Method:</strong> Cash/Card/Online</p>
                <p class="mb-1"><strong>Payment Status:</strong> <span class="badge bg-<?php echo $invoice['status'] == 'paid' ? 'success' : ($invoice['status'] == 'unpaid' ? 'danger' : 'warning'); ?>"><?php echo ucfirst($invoice['status']); ?></span></p>
            </div>
            <div class="col-md-6">
                <h5>Terms & Conditions</h5>
                <p class="mb-1">1. Payment is due within 7 days.</p>
                <p class="mb-1">2. Warranty is applicable as per terms.</p>
                <p class="mb-1">3. Subject to <?php echo $shop_name; ?> jurisdiction.</p>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="d-flex justify-content-between">
            <div>
                <a href="../jobs/view.php?id=<?php echo $invoice['job_id']; ?>" class="btn btn-outline-primary">
                    <i class="fas fa-tools me-2"></i> View Job
                </a>
                <a href="../customers/view.php?id=<?php echo $invoice['customer_id']; ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-user me-2"></i> View Customer
                </a>
            </div>
            <div>
                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $invoice['customer_mobile']); ?>" target="_blank" class="btn btn-success">
                    <i class="fab fa-whatsapp me-2"></i> Send Invoice
                </a>
                <?php if ($invoice['status'] != 'paid'): ?>
                    <a href="mark_paid.php?id=<?php echo $invoice_id; ?>" class="btn btn-primary">
                        <i class="fas fa-check me-2"></i> Mark as Paid
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>