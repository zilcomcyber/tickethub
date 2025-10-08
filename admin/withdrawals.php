<?php
$page_title = "Manage Withdrawal Requests";
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$requests = [];
$filter_status = trim($_GET['status'] ?? 'all');
$search_term = trim($_GET['search_term'] ?? '');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15; // Requests per page
$offset = ($page - 1) * $limit;

$sql = "SELECT wr.*, u.email as user_email, u.id as user_id_for_search FROM withdrawal_requests wr JOIN users u ON wr.user_id = u.id";
$count_sql = "SELECT COUNT(wr.id) as total FROM withdrawal_requests wr JOIN users u ON wr.user_id = u.id";

$where_clauses = [];
$params = [];
$types = "";

if ($filter_status !== 'all' && in_array($filter_status, ['pending', 'approved', 'paid', 'rejected'])) {
    $where_clauses[] = "wr.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if (!empty($search_term)) {
    $where_clauses[] = "(u.email LIKE ? OR wr.mpesa_phone_number LIKE ? OR wr.id LIKE ?)";
    $search_like = "%" . $search_term . "%";
    $params[] = $search_like;
    $params[] = $search_like;
    $params[] = $search_like; // For request ID
    $types .= "sss";
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
    $count_sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY wr.request_date DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
    $stmt->close();
} else {
    $_SESSION['error_message'] = "Error fetching withdrawal requests: " . $conn->error;
}

// Get total requests for pagination
$total_requests = 0;
$stmt_count = $conn->prepare($count_sql);
if ($stmt_count) {
    // Re-bind params for count if filters exist
    $count_params = array_slice($params, 0, count($params) - 2); // Remove limit and offset
    $count_types = substr($types, 0, strlen($types) - 2);
    if (!empty($count_types)) {
         $stmt_count->bind_param($count_types, ...$count_params);
    }
    $stmt_count->execute();
    $result_count = $stmt_count->get_result()->fetch_assoc();
    $total_requests = $result_count['total'] ?? 0;
    $stmt_count->close();
}
$total_pages = ceil($total_requests / $limit);


require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1 class="mb-4">Manage Withdrawal Requests</h1>
    <p class="text-muted mb-3">Review, approve, and mark withdrawal requests as paid. Ensure M-Pesa transactions are completed manually before marking as 'Paid'.</p>

    <?php display_session_message('error_message'); ?>
    <?php display_session_message('success_message'); ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Filter & Search Requests</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="" class="form-row align-items-end">
                <div class="form-group col-md-5">
                    <label for="search_term" class="sr-only">Search</label>
                    <input type="text" class="form-control form-control-sm" id="search_term" name="search_term" placeholder="Search by Email, Phone, Req ID..." value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
                <div class="form-group col-md-4">
                    <label for="status" class="sr-only">Filter by Status</label>
                    <select class="form-control form-control-sm" id="status" name="status">
                        <option value="all" <?php if ($filter_status == 'all') echo 'selected'; ?>>All Statuses</option>
                        <option value="pending" <?php if ($filter_status == 'pending') echo 'selected'; ?>>Pending</option>
                        <option value="approved" <?php if ($filter_status == 'approved') echo 'selected'; ?>>Approved</option>
                        <option value="paid" <?php if ($filter_status == 'paid') echo 'selected'; ?>>Paid</option>
                        <option value="rejected" <?php if ($filter_status == 'rejected') echo 'selected'; ?>>Rejected</option>
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fas fa-filter"></i> Filter</button>
                </div>
                 <div class="form-group col-md-1">
                    <?php if (!empty($search_term) || $filter_status !== 'all'): ?>
                    <a href="<?php echo BASE_URL; ?>admin/withdrawals.php" class="btn btn-sm btn-outline-secondary btn-block" title="Clear Filters"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>Req. ID</th>
                            <th>User</th>
                            <th class="text-right">Amount (Ksh)</th>
                            <th>Source</th>
                            <th>M-Pesa Phone</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                         <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    <?php if (!empty($search_term) || $filter_status !== 'all'): ?>
                                        No withdrawal requests match your criteria.
                                    <?php else: ?>
                                        No withdrawal requests found.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else:
                            foreach ($requests as $req):
                                $status_badge_class = '';
                                switch($req['status']) {
                                    case 'pending': $status_badge_class = 'badge-warning text-dark'; break;
                                    case 'approved': $status_badge_class = 'badge-info'; break;
                                    case 'paid': $status_badge_class = 'badge-success'; break;
                                    case 'rejected': $status_badge_class = 'badge-danger'; break;
                                    default: $status_badge_class = 'badge-secondary'; break;
                                }
                                // Determine source based on amounts requested from each wallet
                                $source_text = '';
                                $source_badge = '';
                                $comm_amount = (float)$req['amount_from_commission_wallet'];
                                $profit_amount = (float)$req['amount_from_coin_wallet']; // This column holds profit value

                                if ($comm_amount > 0 && $profit_amount > 0) {
                                    $source_text = '<span class="badge badge-pill badge-primary">Mixed</span>';
                                    $source_text .= '<br><small class="text-muted">Comm: ' . number_format($comm_amount, 2) . '</small>';
                                    $source_text .= '<br><small class="text-muted">Profit: ' . number_format($profit_amount, 2) . '</small>';
                                } elseif ($comm_amount > 0) {
                                    $source_text = '<span class="badge badge-pill badge-success">Commission</span>';
                                    $source_text .= '<br><small class="text-muted">Ksh ' . number_format($comm_amount, 2) . '</small>';
                                } elseif ($profit_amount > 0) {
                                     $source_text = '<span class="badge badge-pill badge-warning">Profit</span>'; // Changed label
                                     $source_text .= '<br><small class="text-muted">Ksh ' . number_format($profit_amount, 2) . '</small>';
                                } else {
                                    $source_text = '<span class="badge badge-pill badge-secondary">Unknown</span>';
                                }
                            ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($req['id']); ?></td>
                                <td>
                                    <div><?php echo htmlspecialchars($req['user_email']); ?></div>
                                    <small class="text-muted">User ID: <?php echo htmlspecialchars($req['user_id_for_search']); ?></small>
                                </td>
                                <td class="text-right">
                                    <strong><?php echo number_format($req['total_amount'], 2); ?></strong>
                                </td>
                                <td><?php echo $source_text; ?></td> <!-- Display source breakdown -->
                                <td><?php echo htmlspecialchars($req['mpesa_phone_number']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($req['request_date'])); ?></td>
                                <td><span class="badge <?php echo $status_badge_class; ?>"><?php echo ucfirst(htmlspecialchars($req['status'])); ?></span></td>
                                <td class="text-right">
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <button class="btn btn-sm btn-outline-success action-btn" data-action="approve" data-id="<?php echo $req['id']; ?>" data-user="<?php echo htmlspecialchars($req['user_email']); ?>" data-amount="<?php echo $req['total_amount']; ?>"><i class="fas fa-check-circle"></i> Approve</button>
                                        <button class="btn btn-sm btn-outline-danger action-btn ml-1" data-action="reject" data-id="<?php echo $req['id']; ?>" data-user="<?php echo htmlspecialchars($req['user_email']); ?>"><i class="fas fa-times-circle"></i> Reject</button>
                                    <?php elseif ($req['status'] === 'approved'): ?>
                                        <button class="btn btn-sm btn-success action-btn" data-action="mark_paid" data-id="<?php echo $req['id']; ?>" data-user="<?php echo htmlspecialchars($req['user_email']); ?>" data-phone="<?php echo htmlspecialchars($req['mpesa_phone_number']); ?>" data-amount="<?php echo $req['total_amount']; ?>"><i class="fas fa-paper-plane"></i> Mark Paid</button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-info ml-1 view-notes-btn" data-notes="<?php echo htmlspecialchars($req['admin_notes'] ?? 'No notes.'); ?>" data-id="<?php echo $req['id']; ?>"><i class="fas fa-file-alt"></i> Notes</button>
                                </td>
                            </tr>
                        <?php endforeach;
                        endif; ?>
                    </tbody>
                </table>
            </div>
             <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mt-3">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($filter_status); ?>&search_term=<?php echo urlencode($search_term); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
         <div class="card-footer text-muted small">
            <?php
            $start_req = ($page - 1) * $limit + 1;
            $end_req = min($page * $limit, $total_requests);
            if ($total_requests > 0) {
                echo "Showing $start_req - $end_req of $total_requests requests.";
            } else {
                echo "No requests to display.";
            }
            ?>
        </div>
    </div>
</div>

<!-- Action Modal for Approve/Reject/Mark Paid -->
<div class="modal fade" id="actionModal" tabindex="-1" role="dialog" aria-labelledby="actionModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
     <!-- Pass current filters in action URL to return correctly -->
    <form id="actionForm" action="<?php echo BASE_URL; ?>actions/admin_withdrawal_action.php?status=<?php echo urlencode($filter_status); ?>&search_term=<?php echo urlencode($search_term); ?>&page=<?php echo $page; ?>" method="POST">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="actionModalLabel">Confirm Action</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <p id="actionModalMessage"></p>
          <input type="hidden" name="request_id" id="actionRequestId">
          <input type="hidden" name="action_type" id="actionType">
          <div class="form-group" id="adminNotesGroup" style="display:none;">
             <!-- Clarified note requirement -->
            <label for="admin_notes">Admin Notes (Required for Reject, optional otherwise)</label>
            <textarea class="form-control" id="admin_notes" name="admin_notes" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="confirmActionButton">Confirm</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- View Notes Modal -->
<div class="modal fade" id="viewNotesModal" tabindex="-1" role="dialog" aria-labelledby="viewNotesModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewNotesModalLabel">Admin Notes for Request #<span id="notesRequestId"></span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <pre id="notesContent" style="white-space: pre-wrap; word-wrap: break-word;"></pre>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.action-btn').forEach(button => {
        button.addEventListener('click', function() {
            const action = this.dataset.action;
            const id = this.dataset.id;
            const user = this.dataset.user;
            const amount = this.dataset.amount;
            const phone = this.dataset.phone;

            const modal = $('#actionModal');
            const form = $('#actionForm');
            const notesGroup = $('#adminNotesGroup');
            const notesTextarea = $('#admin_notes');

            form.trigger('reset');
            notesTextarea.removeClass('is-invalid');
            modal.find('#actionRequestId').val(id);
            modal.find('#actionType').val(action);

            let message = '';
            let confirmText = 'Confirm';

            if (action === 'approve') {
                message = `Are you sure you want to APPROVE withdrawal request #${id} for ${user} of Ksh ${parseFloat(amount).toFixed(2)}?`;
                confirmText = 'Approve';
                notesGroup.show();
                notesTextarea.prop('required', false); // Not required for approve
            } else if (action === 'reject') {
                message = `Are you sure you want to REJECT withdrawal request #${id} for ${user}? <strong class="text-danger">Please provide a reason in the notes.</strong>`;
                confirmText = 'Reject Request';
                notesGroup.show();
                notesTextarea.prop('required', true); // Required for reject
            } else if (action === 'mark_paid') {
                 message = `Confirm M-Pesa payment of Ksh ${parseFloat(amount).toFixed(2)} to ${user} (${phone}) for request #${id} has been SENT? <strong class="text-danger">This will deduct funds from the user's balance and cannot be undone easily.</strong>`;
                confirmText = 'Confirm Payment Sent';
                notesGroup.show(); // Show notes for mark paid as well (optional)
                notesTextarea.prop('required', false); // Optional for mark paid
            }

            modal.find('#actionModalMessage').html(message); // Use .html() for potential strong tags
            modal.find('#confirmActionButton').text(confirmText).removeClass('btn-danger btn-success btn-info btn-primary').addClass(action === 'reject' ? 'btn-danger' : (action === 'mark_paid' ? 'btn-success' : 'btn-primary' ) );
            modal.modal('show');
        });
    });

    $('#actionForm').on('submit', function(e){
        const actionType = $('#actionType').val();
        const notesTextarea = $('#admin_notes');
        // Enforce required notes only for 'reject' action
        if(actionType === 'reject' && notesTextarea.val().trim() === ''){
            notesTextarea.addClass('is-invalid');
            notesTextarea.focus();
            e.preventDefault(); // Prevent form submission
            // Use custom alert for better user experience if available
            if (typeof showCustomAlert === 'function') {
                 showCustomAlert('Admin notes are required for rejecting a request.', 3000);
            } else {
                 alert('Admin notes are required for rejecting a request.');
            }
            return false;
        }
        notesTextarea.removeClass('is-invalid');
    });

    document.querySelectorAll('.view-notes-btn').forEach(button => {
        button.addEventListener('click', function() {
            const notes = this.dataset.notes;
            const id = this.dataset.id;
            const modal = $('#viewNotesModal');
            modal.find('#notesRequestId').text(id);
            modal.find('#notesContent').text(notes || 'No admin notes provided for this request.');
            modal.modal('show');
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
$conn->close();
?>