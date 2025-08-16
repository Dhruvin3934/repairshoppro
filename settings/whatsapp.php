<?php
// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $template_name = sanitize_input($_POST['template_name']);
    $template_content = sanitize_input($_POST['template_content']);
    $category = sanitize_input($_POST['category']);
    
    // Validate input
    $errors = [];
    
    if (empty($template_name)) {
        $errors[] = 'Template name is required';
    }
    
    if (empty($template_content)) {
        $errors[] = 'Template content is required';
    }
    
    if (empty($category)) {
        $errors[] = 'Category is required';
    }
    
    if (empty($errors)) {
        // Insert template
        $sql = "INSERT INTO whatsapp_templates (template_name, template_content, category) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $template_name, $template_content, $category);
        
        if (mysqli_stmt_execute($stmt)) {
            toast('WhatsApp template added successfully', 'success');
        } else {
            toast('Error adding WhatsApp template: ' . mysqli_error($conn), 'error');
        }
    } else {
        foreach ($errors as $error) {
            toast($error, 'error');
        }
    }
}

// Get WhatsApp templates
$sql = "SELECT * FROM whatsapp_templates ORDER BY category, template_name ASC";
$result = mysqli_query($conn, $sql);
$templates = [];
while ($row = mysqli_fetch_assoc($result)) {
    $templates[] = $row;
}

// Group templates by category
$templates_by_category = [];
foreach ($templates as $template) {
    $templates_by_category[$template['category']][] = $template;
}
?>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Add WhatsApp Template</h5>
            </div>
            <div class="card-body">
                <form method="post" action="index.php#whatsapp">
                    <div class="mb-3">
                        <label for="template_name" class="form-label">Template Name</label>
                        <input type="text" class="form-control" id="template_name" name="template_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select" id="category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="notification">Notification</option>
                            <option value="promotional">Promotional</option>
                            <option value="reminder">Reminder</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="template_content" class="form-label">Template Content</label>
                        <textarea class="form-control" id="template_content" name="template_content" rows="5" required></textarea>
                        <div class="form-text">
                            Available placeholders: {customer_name}, {shop_name}, {job_id}, {device_brand}, {device_model}, {invoice_number}, {amount}, {expiry_date}
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label>Preview</label>
                        <div class="p-3 bg-light border rounded" id="templatePreview">
                            Enter template content to see preview
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Save Template</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-7 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">WhatsApp Templates</h5>
            </div>
            <div class="card-body">
                <?php if (empty($templates_by_category)): ?>
                    <p class="text-center text-muted">No WhatsApp templates found</p>
                <?php else: ?>
                    <ul class="nav nav-tabs" id="templateTabs" role="tablist">
                        <?php $first = true; ?>
                        <?php foreach ($templates_by_category as $category => $category_templates): ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?php echo $first ? 'active' : ''; ?>" id="<?php echo $category; ?>-tab" data-bs-toggle="tab" data-bs-target="#<?php echo $category; ?>" type="button" role="tab" aria-controls="<?php echo $category; ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>">
                                    <?php echo ucfirst($category); ?>
                                </button>
                            </li>
                            <?php $first = false; ?>
                        <?php endforeach; ?>
                    </ul>
                    
                    <div class="tab-content" id="templateTabsContent">
                        <?php $first = true; ?>
                        <?php foreach ($templates_by_category as $category => $category_templates): ?>
                            <div class="tab-pane fade <?php echo $first ? 'show active' : ''; ?>" id="<?php echo $category; ?>" role="tabpanel" aria-labelledby="<?php echo $category; ?>-tab">
                                <div class="table-responsive mt-3">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Template Name</th>
                                                <th>Content</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($category_templates as $template): ?>
                                                <tr>
                                                    <td><?php echo $template['template_name']; ?></td>
                                                    <td><?php echo substr($template['template_content'], 0, 50) . '...'; ?></td>
                                                    <td>
                                                        <div class="btn-group">
                                                            <a href="javascript:void(0)" onclick="viewTemplate(<?php echo $template['id']; ?>)" class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="javascript:void(0)" onclick="editTemplate(<?php echo $template['id']; ?>)" class="btn btn-sm btn-outline-secondary">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="javascript:void(0)" onclick="deleteTemplate(<?php echo $template['id']; ?>)" class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php $first = false; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Template View Modal -->
<div class="modal fade" id="viewTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Template Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <h6>Template Name</h6>
                    <p id="viewTemplateName"></p>
                </div>
                <div class="mb-3">
                    <h6>Category</h6>
                    <p id="viewTemplateCategory"></p>
                </div>
                <div class="mb-3">
                    <h6>Content</h6>
                    <p id="viewTemplateContent"></p>
                </div>
                <div class="mb-3">
                    <h6>Preview</h6>
                    <div class="p-3 bg-light border rounded" id="viewTemplatePreview"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this template? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteTemplateBtn" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Update template preview
    function updatePreview(content) {
        const preview = content
            .replace(/{customer_name}/g, 'John Doe')
            .replace(/{shop_name}/g, '<?php echo get_setting('shop_name'); ?>')
            .replace(/{job_id}/g, '12345')
            .replace(/{device_brand}/g, 'Samsung')
            .replace(/{device_model}/g, 'Galaxy S21')
            .replace(/{invoice_number}/g, 'INV-20230601-0001')
            .replace(/{amount}/g, '$100.00')
            .replace(/{expiry_date}/g, '2023-12-31');
        
        $('#templatePreview, #viewTemplatePreview').text(preview);
    }
    
    // Update preview when content changes
    $('#template_content').on('input', function() {
        updatePreview($(this).val());
    });
    
    // View template
    window.viewTemplate = function(id) {
        $.ajax({
            url: 'get_template.php',
            type: 'POST',
            data: { id: id },
            dataType: 'json',
            success: function(response) {
                $('#viewTemplateName').text(response.template_name);
                $('#viewTemplateCategory').text(response.category);
                $('#viewTemplateContent').text(response.template_content);
                updatePreview(response.template_content);
                
                var viewModal = new bootstrap.Modal(document.getElementById('viewTemplateModal'));
                viewModal.show();
            }
        });
    };
    
    // Edit template (placeholder function)
    window.editTemplate = function(id) {
        // In a real implementation, this would open an edit form
        alert('Edit functionality would be implemented here');
    };
    
    // Delete template
    window.deleteTemplate = function(id) {
        $('#confirmDeleteTemplateBtn').attr('href', 'delete_template.php?id=' + id);
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteTemplateModal'));
        deleteModal.show();
    };
});
</script>