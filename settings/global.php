<?php
// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $shop_name = sanitize_input($_POST['shop_name']);
    $shop_address = sanitize_input($_POST['shop_address']);
    $shop_phone = sanitize_input($_POST['shop_phone']);
    $shop_email = sanitize_input($_POST['shop_email']);
    $currency = sanitize_input($_POST['currency']);
    $date_format = sanitize_input($_POST['date_format']);
    $time_format = sanitize_input($_POST['time_format']);
    $invoice_prefix = sanitize_input($_POST['invoice_prefix']);
    
    // Handle logo upload
    $shop_logo = get_setting('shop_logo');
    if (isset($_FILES['shop_logo']) && $_FILES['shop_logo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['shop_logo']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($ext), $allowed)) {
            $new_filename = 'logo_' . time() . '.' . $ext;
            $upload_path = '../assets/images/' . $new_filename;
            
            if (move_uploaded_file($_FILES['shop_logo']['tmp_name'], $upload_path)) {
                $shop_logo = 'assets/images/' . $new_filename;
            }
        }
    }
    
    // Update settings
    update_setting('shop_name', $shop_name);
    update_setting('shop_address', $shop_address);
    update_setting('shop_phone', $shop_phone);
    update_setting('shop_email', $shop_email);
    update_setting('shop_logo', $shop_logo);
    update_setting('currency', $currency);
    update_setting('date_format', $date_format);
    update_setting('time_format', $time_format);
    update_setting('invoice_prefix', $invoice_prefix);
    
    toast('Global settings updated successfully', 'success');
}

// Get current settings
$shop_name = get_setting('shop_name');
$shop_address = get_setting('shop_address');
$shop_phone = get_setting('shop_phone');
$shop_email = get_setting('shop_email');
$shop_logo = get_setting('shop_logo');
$currency = get_setting('currency');
$date_format = get_setting('date_format');
$time_format = get_setting('time_format');
$invoice_prefix = get_setting('invoice_prefix');
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Global Settings</h5>
    </div>
    <div class="card-body">
        <form method="post" action="index.php#global" enctype="multipart/form-data">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="shop_name" class="form-label">Shop Name</label>
                    <input type="text" class="form-control" id="shop_name" name="shop_name" value="<?php echo $shop_name; ?>">
                </div>
                <div class="col-md-6">
                    <label for="shop_phone" class="form-label">Shop Phone</label>
                    <input type="text" class="form-control" id="shop_phone" name="shop_phone" value="<?php echo $shop_phone; ?>">
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="shop_email" class="form-label">Shop Email</label>
                    <input type="email" class="form-control" id="shop_email" name="shop_email" value="<?php echo $shop_email; ?>">
                </div>
                <div class="col-md-6">
                    <label for="currency" class="form-label">Currency Symbol</label>
                    <input type="text" class="form-control" id="currency" name="currency" value="<?php echo $currency; ?>">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="shop_address" class="form-label">Shop Address</label>
                <textarea class="form-control" id="shop_address" name="shop_address" rows="2"><?php echo $shop_address; ?></textarea>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="date_format" class="form-label">Date Format</label>
                    <select class="form-select" id="date_format" name="date_format">
                        <option value="Y-m-d" <?php echo $date_format == 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                        <option value="d-m-Y" <?php echo $date_format == 'd-m-Y' ? 'selected' : ''; ?>>DD-MM-YYYY</option>
                        <option value="m/d/Y" <?php echo $date_format == 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/YYYY</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="time_format" class="form-label">Time Format</label>
                    <select class="form-select" id="time_format" name="time_format">
                        <option value="H:i" <?php echo $time_format == 'H:i' ? 'selected' : ''; ?>>24 Hour (HH:MM)</option>
                        <option value="h:i A" <?php echo $time_format == 'h:i A' ? 'selected' : ''; ?>>12 Hour (HH:MM AM/PM)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="invoice_prefix" class="form-label">Invoice Prefix</label>
                    <input type="text" class="form-control" id="invoice_prefix" name="invoice_prefix" value="<?php echo $invoice_prefix; ?>">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="shop_logo" class="form-label">Shop Logo</label>
                <input type="file" class="form-control" id="shop_logo" name="shop_logo" accept="image/*">
                <?php if ($shop_logo): ?>
                    <div class="mt-2">
                        <img src="<?php echo $shop_logo; ?>" alt="Shop Logo" style="max-height: 100px;">
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
        </form>
    </div>
</div>