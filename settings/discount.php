<?php
// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $discount_enabled = isset($_POST['discount_enabled']) ? '1' : '0';
    $default_discount_type = sanitize_input($_POST['default_discount_type']);
    $max_discount_percentage = (float)$_POST['max_discount_percentage'];
    $max_discount_flat = (float)$_POST['max_discount_flat'];
    
    // Validate input
    $errors = [];
    
    if ($discount_enabled && !in_array($default_discount_type, ['percentage', 'flat'])) {
        $errors[] = 'Invalid discount type';
    }
    
    if ($discount_enabled && ($max_discount_percentage < 0 || $max_discount_percentage > 100)) {
        $errors[] = 'Maximum discount percentage must be between 0 and 100';
    }
    
    if ($discount_enabled && $max_discount_flat < 0) {
        $errors[] = 'Maximum flat discount must be greater than or equal to 0';
    }
    
    if (empty($errors)) {
        // Update settings
        update_setting('discount_enabled', $discount_enabled);
        update_setting('default_discount_type', $default_discount_type);
        update_setting('max_discount_percentage', $max_discount_percentage);
        update_setting('max_discount_flat', $max_discount_flat);
        
        toast('Discount settings updated successfully', 'success');
    } else {
        foreach ($errors as $error) {
            toast($error, 'error');
        }
    }
}

// Get current settings
$discount_enabled = get_setting('discount_enabled') == '1';
$default_discount_type = get_setting('default_discount_type');
$max_discount_percentage = get_setting('max_discount_percentage');
$max_discount_flat = get_setting('max_discount_flat');
$currency = get_setting('currency');
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Discount Settings</h5>
    </div>
    <div class="card-body">
        <form method="post" action="index.php#discount">
            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="discount_enabled" name="discount_enabled" <?php echo $discount_enabled ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="discount_enabled">
                        Enable Discounts
                    </label>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="default_discount_type" class="form-label">Default Discount Type</label>
                <select class="form-select" id="default_discount_type" name="default_discount_type" <?php echo !$discount_enabled ? 'disabled' : ''; ?>>
                    <option value="percentage" <?php echo $default_discount_type == 'percentage' ? 'selected' : ''; ?>>Percentage</option>
                    <option value="flat" <?php echo $default_discount_type == 'flat' ? 'selected' : ''; ?>>Flat Amount</option>
                </select>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="max_discount_percentage" class="form-label">Maximum Discount Percentage</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="max_discount_percentage" name="max_discount_percentage" step="0.01" min="0" max="100" value="<?php echo $max_discount_percentage; ?>" <?php echo !$discount_enabled ? 'disabled' : ''; ?>>
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="max_discount_flat" class="form-label">Maximum Flat Discount</label>
                    <div class="input-group">
                        <span class="input-group-text"><?php echo $currency; ?></span>
                        <input type="number" class="form-control" id="max_discount_flat" name="max_discount_flat" step="0.01" min="0" value="<?php echo $max_discount_flat; ?>" <?php echo !$discount_enabled ? 'disabled' : ''; ?>>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#discount_enabled').on('change', function() {
        const enabled = $(this).is(':checked');
        $('#default_discount_type, #max_discount_percentage, #max_discount_flat').prop('disabled', !enabled);
    });
});
</script>