<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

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

// Create PDF
require_once('../vendor/tcpdf/tcpdf.php');

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor($shop_name);
$pdf->SetTitle('Invoice #' . $invoice['invoice_number']);
$pdf->SetSubject('Invoice');
$pdf->SetKeywords('Invoice, ' . $shop_name);

// Set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// Set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Add a page
$pdf->AddPage();

// Set content
$html = '
<style>
    h1 { color: #333; font-size: 24pt; }
    h2 { color: #333; font-size: 18pt; }
    h3 { color: #333; font-size: 14pt; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #ddd; padding: 8px; }
    th { background-color: #f2f2f2; text-align: left; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .mb-10 { margin-bottom: 10px; }
    .mb-20 { margin-bottom: 20px; }
</style>

<!-- Invoice Header -->
<table>
    <tr>
        <td width="50%">
            <h2>' . $shop_name . '</h2>
            <p>' . nl2br($shop_address) . '</p>
            <p>Phone: ' . $shop_phone . '</p>
            <p>Email: ' . $shop_email . '</p>
        </td>
        <td width="50%" class="text-right">
            <h1>INVOICE</h1>
            <p><strong>Invoice #:</strong> ' . $invoice['invoice_number'] . '</p>
            <p><strong>Date:</strong> ' . format_date($invoice['created_at']) . '</p>
            <p><strong>Status:</strong> ' . ucfirst($invoice['status']) . '</p>
        </td>
    </tr>
</table>

<div class="mb-20"></div>

<!-- Customer Information -->
<table>
    <tr>
        <td width="50%">
            <h3>Bill To:</h3>
            <p><strong>' . $invoice['customer_name'] . '</strong></p>
            <p>' . nl2br($invoice['address']) . '</p>
            <p>Phone: ' . $invoice['customer_mobile'] . '</p>
            <p>Email: ' . $invoice['customer_email'] . '</p>
        </td>
        <td width="50%">
            <h3>Job Information:</h3>
            <p><strong>Job ID:</strong> #' . $invoice['job_id'] . '</p>
            <p><strong>Device:</strong> ' . $invoice['brand'] . ' ' . $invoice['model'] . '</p>
            <p><strong>IMEI:</strong> ' . ($invoice['imei'] ?: 'N/A') . '</p>
        </td>
    </tr>
</table>

<div class="mb-20"></div>

<!-- Invoice Items -->
<table>
    <thead>
        <tr>
            <th width="40%">Description</th>
            <th width="15%">Part Number</th>
            <th width="15%">Quantity</th>
            <th width="15%">Price</th>
            <th width="15%" class="text-right">Total</th>
        </tr>
    </thead>
    <tbody>';

foreach ($job_parts as $part) {
    $html .= '
        <tr>
            <td>' . $part['part_name'] . '</td>
            <td>' . ($part['part_number'] ?: 'N/A') . '</td>
            <td>' . $part['quantity'] . '</td>
            <td>' . format_currency($part['price']) . '</td>
            <td class="text-right">' . format_currency($part['quantity'] * $part['price']) . '</td>
        </tr>';
}

if ($invoice['amount'] > 0) {
    $html .= '
        <tr>
            <td colspan="4" class="text-right"><strong>Service/Labor Charges</strong></td>
            <td class="text-right"><strong>' . format_currency($invoice['amount']) . '</strong></td>
        </tr>';
}

$html .= '
    </tbody>
    <tfoot>';

if ($invoice['discount_value'] > 0) {
    $discount_amount = $invoice['discount_type'] == 'percentage' ? 
        ($invoice['amount'] * $invoice['discount_value'] / 100) : 
        $invoice['discount_value'];
    $subtotal = $invoice['amount'] - $discount_amount;
    
    $html .= '
        <tr>
            <td colspan="4" class="text-right">Subtotal</td>
            <td class="text-right">' . format_currency($invoice['amount']) . '</td>
        </tr>
        <tr>
            <td colspan="4" class="text-right">Discount (' . ($invoice['discount_type'] == 'percentage' ? $invoice['discount_value'] . '%' : format_currency($invoice['discount_value'])) . ')</td>
            <td class="text-right">-' . format_currency($discount_amount) . '</td>
        </tr>
        <tr>
            <td colspan="4" class="text-right">Amount After Discount</td>
            <td class="text-right">' . format_currency($subtotal) . '</td>
        </tr>';
}

if ($gst_enabled && $invoice['gst_amount'] > 0) {
    $html .= '
        <tr>
            <td colspan="4" class="text-right">GST (' . $gst_rate . '%)</td>
            <td class="text-right">' . format_currency($invoice['gst_amount']) . '</td>
        </tr>';
}

$html .= '
        <tr>
            <td colspan="4" class="text-right"><strong>Total</strong></td>
            <td class="text-right"><strong>' . format_currency($invoice['total_amount']) . '</strong></td>
        </tr>';

if ($invoice['advance_payment'] > 0) {
    $html .= '
        <tr>
            <td colspan="4" class="text-right">Advance Paid</td>
            <td class="text-right">-' . format_currency($invoice['advance_payment']) . '</td>
        </tr>
        <tr>
            <td colspan="4" class="text-right"><strong>Balance Due</strong></td>
            <td class="text-right"><strong>' . format_currency($invoice['total_amount'] - $invoice['advance_payment']) . '</strong></td>
        </tr>';
}

$html .= '
    </tfoot>
</table>

<div class="mb-20"></div>

<!-- Payment Information -->
<table>
    <tr>
        <td width="50%">
            <h3>Payment Information</h3>
            <p><strong>Payment Method:</strong> Cash/Card/Online</p>
            <p><strong>Payment Status:</strong> ' . ucfirst($invoice['status']) . '</p>
        </td>
        <td width="50%">
            <h3>Terms & Conditions</h3>
            <p>1. Payment is due within 7 days.</p>
            <p>2. Warranty is applicable as per terms.</p>
            <p>3. Subject to ' . $shop_name . ' jurisdiction.</p>
        </td>
    </tr>
</table>
';

// Write HTML content
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF document
$pdf->Output('invoice_' . $invoice['invoice_number'] . '.pdf', 'D');
?>