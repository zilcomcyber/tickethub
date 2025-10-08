<?php
$page_title = "Manage Mining Plans"; // Changed Title
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$all_plans_by_category = []; // Initialize for grouping
// Fetching from 'ticket_levels' table
$stmt = $conn->prepare("SELECT id, name, price, daily_profit_percentage, description, features_json, is_active, icon_class, category FROM ticket_levels ORDER BY FIELD(category, 'Starter', 'Pro', 'Elite', 'Managed'), price ASC");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        // Populate the $all_plans_by_category array
        $category = $row['category'] ?? 'Uncategorized'; // Fallback for safety
        if (!isset($all_plans_by_category[$category])) {
            $all_plans_by_category[$category] = [];
        }
        $all_plans_by_category[$category][] = $row;
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Error fetching mining plans: " . $conn->error;
}

$category_titles = [
    'Starter' => 'Starter Plans - Begin Your Mining Journey',
    'Pro' => 'Pro Plans - For Experienced Miners',
    'Elite' => 'Elite Plans - Maximize Your Mining Potential',
    'Managed' => 'VIP Managed Mining - Exclusive High-Tier Service',
    'Uncategorized' => 'Uncategorized Plans'
];

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Manage Mining Plans</h1>
        <button class="btn btn-primary" data-toggle="modal" data-target="#planModal" data-action="add">
            <i class="fas fa-plus-circle mr-2"></i>Add New Mining Plan
        </button>
    </div>

    <?php display_session_message('error_message', true); ?>
    <?php display_session_message('success_message', true); ?>

    <?php if (empty($all_plans_by_category)): ?>
        <div class="col-12">
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i><br>
                No mining plans configured yet. Add one to get started!
            </div>
        </div>
    <?php else: ?>
        <?php foreach (['Starter', 'Pro', 'Elite', 'Managed', 'Uncategorized'] as $category_key): // Added Uncategorized for safety ?>
            <?php if (isset($all_plans_by_category[$category_key]) && !empty($all_plans_by_category[$category_key])):
                $category_plans = $all_plans_by_category[$category_key];
                $category_display_title = $category_titles[$category_key] ?? ucfirst($category_key) . ' Plans';
            ?>
            <div class="mb-5 plan-category-section">
                <h2 class="text-center mb-4 section-title-alt"><?php echo htmlspecialchars($category_display_title); ?></h2>
                <div class="row ticket-cards justify-content-center <?php echo $category_key === 'Managed' ? 'managed-plan-row' : ''; ?>">
                    <?php foreach ($category_plans as $plan):
                        $features = json_decode($plan['features_json'] ?? '[]', true);
                        if (!is_array($features)) $features = [];
                        
                        $plan_name_lower = strtolower($plan['name']);
                        $header_extra_class = 'plan-default'; // Default
                         if ($category_key === 'Pro') {
                            if (strpos($plan_name_lower, 'gold') !== false) { $header_extra_class = 'plan-gold'; }
                            elseif (strpos($plan_name_lower, 'silver') !== false) { $header_extra_class = 'plan-silver'; }
                            elseif (strpos($plan_name_lower, 'bronze') !== false) { $header_extra_class = 'plan-bronze'; }
                            elseif (strpos($plan_name_lower, 'platinum') !== false) { $header_extra_class = 'plan-platinum'; }
                         } elseif ($category_key === 'Starter') { $header_extra_class = 'plan-starter'; }
                         elseif ($category_key === 'Elite') { $header_extra_class = 'plan-elite'; }
                         elseif ($category_key === 'Managed') { $header_extra_class = 'plan-managed'; }
                         $tag_text = strtoupper($plan['category'] ?? 'PLAN');

                         $col_class = 'col-xl-3 col-lg-4 col-md-6 col-sm-12'; // Default for most
                        if ($category_key === 'Managed') {
                             $col_class = 'col-lg-6 col-md-8 col-sm-12'; 
                        }
                    ?>
                    <div class="<?php echo $col_class; ?> mb-4 d-flex">
                         <div class="card h-100 shadow-sm w-100 ticket-card-page <?php echo $header_extra_class; ?>-card <?php echo $plan['is_active'] ? '' : 'border-secondary opacity-70'; ?>">
                            <div class="ticket-card-header <?php echo $header_extra_class; ?> <?php echo $plan['is_active'] ? '' : 'bg-light text-dark'; ?>">
                                 <div class="ticket-name-tag-group">
                                    <h5 class="card-title mb-0 ticket-title">
                                        <i class="fas <?php echo htmlspecialchars($plan['icon_class'] ?? 'fa-server'); ?> mr-2"></i><?php echo htmlspecialchars($plan['name']); ?>
                                    </h5>
                                     <span class="ticket-tag"><?php echo htmlspecialchars($tag_text); ?></span>
                                </div>
                                <?php if (!$plan['is_active']) echo '<span class="badge badge-secondary mt-1">Inactive</span>'; ?>
                                 <p class="ticket-description-preview small mt-1"><?php echo htmlspecialchars(substr($plan['description'] ?? '', 0, 60) . (strlen($plan['description'] ?? '') > 60 ? '...' : '')); ?></p>
                            </div>
                            <div class="ticket-card-content">
                                <div class="ticket-price-display">
                                    <span class="h4 font-weight-bold">Ksh <?php echo number_format($plan['price']); ?></span>
                                </div>
                                <p class="text-center text-muted small mb-2">Daily Profit: <?php echo number_format((float)($plan['daily_profit_percentage'] ?? 0) * 100, 1); ?>% for <?php echo RENTAL_DURATION_DAYS; ?> days</p>
                                
                                <strong>Features:</strong>
                                <ul class="list-unstyled small mt-2 ticket-features">
                                    <?php foreach ($features as $feature): ?>
                                        <li>
                                             <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="check-icon"><path d="M20 6 9 17l-5-5"></path></svg>
                                            <span><?php echo htmlspecialchars($feature); ?></span>
                                        </li>
                                    <?php endforeach;
                                        if(empty($features)) echo '<li><small class="text-muted">No features listed.</small></li>';
                                    ?>
                                </ul>
                            </div>
                            <div class="card-footer bg-transparent d-flex justify-content-between">
                                <button class="btn btn-sm btn-outline-primary edit-plan-btn"
                                        data-toggle="modal" data-target="#planModal" data-action="edit"
                                        data-id="<?php echo $plan['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                        data-price="<?php echo $plan['price']; ?>"
                                        data-description="<?php echo htmlspecialchars($plan['description'] ?? ''); ?>"
                                        data-features="<?php echo htmlspecialchars(implode(',', $features)); ?>"
                                        data-icon_class="<?php echo htmlspecialchars($plan['icon_class'] ?? 'fa-server'); ?>"
                                        data-is_active="<?php echo $plan['is_active']; ?>"
                                        data-category="<?php echo htmlspecialchars($plan['category'] ?? ''); ?>"
                                        data-daily_profit_percentage="<?php echo htmlspecialchars( (float)($plan['daily_profit_percentage'] ?? '0.00')); ?>">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form action="<?php echo BASE_URL; ?>actions/admin_ticket_action.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this mining plan? This cannot be easily undone and might affect existing rentals if not handled carefully.');">
                                    <?php generate_csrf_token_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="ticket_level_id" value="<?php echo $plan['id']; ?>"> 
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt"></i> Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Mining Plan Modal (Add/Edit) -->
<div class="modal fade" id="planModal" tabindex="-1" role="dialog" aria-labelledby="planModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form id="planForm" action="<?php echo BASE_URL; ?>actions/admin_ticket_action.php" method="POST">
        <?php generate_csrf_token_field(); ?>
        <div class="modal-header">
          <h5 class="modal-title" id="planModalLabel">Add New Mining Plan</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="ticket_level_id" id="formPlanId" value=""> 

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="name">Plan Name</label> 
                    <input type="text" class="form-control" id="name" name="name" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="category">Category</label>
                    <select class="form-control" id="category" name="category" required>
                        <option value="Starter">Starter</option>
                        <option value="Pro" selected>Pro</option>
                        <option value="Elite">Elite</option>
                        <option value="Managed">Managed</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="price">Fee (Ksh)</label> 
                    <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                </div>
                <div class="form-group col-md-4">
                    <label for="daily_profit_percentage">Daily Profit Percentage (e.g., 0.07 for 7%)</label>
                    <input type="number" class="form-control" id="daily_profit_percentage" name="daily_profit_percentage" step="0.0001" min="0" max="1" required placeholder="e.g. 0.07">
                </div>
                <div class="form-group col-md-4">
                     <label for="icon_class">Font Awesome Icon Class</label>
                    <input type="text" class="form-control" id="icon_class" name="icon_class" placeholder="e.g., fa-server, fa-tachometer-alt">
                    <small class="form-text text-muted">From <a href="https://fontawesome.com/v5/search?m=free" target="_blank">Font Awesome 5 Free</a>. Example: <code>fa-server</code>.</small>
                </div>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3" placeholder="Brief description of the mining plan"></textarea>
            </div>
            <div class="form-group">
                <label for="features">Features (comma-separated)</label>
                <textarea class="form-control" id="features" name="features" rows="3" placeholder="e.g., Hashrate: 50 TH/s, Duration: 30 Days, Power Consumption: Low"></textarea>
            </div>
             <div class="form-group form-check">
                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" checked>
                <label class="form-check-label" for="is_active">Active (available for users)</label> 
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="savePlanBtn">Save Mining Plan</button> 
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    $('#planModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var action = button.data('action');
        var modal = $(this);
        var form = $('#planForm');

        form.trigger('reset'); // Reset form fields
        modal.find('#formAction').val(action);
        modal.find('#is_active').prop('checked', true); // Default to active for add
        modal.find('#category').val('Pro'); // Default category
        modal.find('#icon_class').val('fa-server'); // Default icon
        modal.find('#daily_profit_percentage').val('0.00'); // Default profit percentage for new plans

        if (action === 'edit') {
            modal.find('.modal-title').text('Edit Mining Plan');
            modal.find('#savePlanBtn').text('Update Mining Plan');

            modal.find('#formPlanId').val(button.data('id'));
            modal.find('#name').val(button.data('name'));
            modal.find('#price').val(button.data('price'));
            modal.find('#daily_profit_percentage').val(button.data('daily_profit_percentage'));
            modal.find('#icon_class').val(button.data('icon_class') || 'fa-server');
            modal.find('#description').val(button.data('description'));
            modal.find('#features').val(button.data('features'));
            modal.find('#category').val(button.data('category') || 'Pro');
            modal.find('#is_active').prop('checked', button.data('is_active') == 1);

        } else { // add
            modal.find('.modal-title').text('Add New Mining Plan');
            modal.find('#savePlanBtn').text('Save Mining Plan');
            modal.find('#formPlanId').val('');
            // Defaults are already set above
        }
    });
});
</script>
<?php
require_once __DIR__ . '/../includes/footer.php';
?>
