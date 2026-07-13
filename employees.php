<?php
require_once 'config.php';
requireLogin();

$restrictions = $_SESSION['restrictions'] ?? ['add' => false, 'edit' => false, 'view' => true];
$canView = isAdmin() || ($restrictions['view'] ?? false);
$canAdd = isAdmin() || ($restrictions['add'] ?? false);
$canEdit = isAdmin() || ($restrictions['edit'] ?? false);

if (!$canView) {
    header('Location: dashboard.php');
    exit();
}

$message = '';
$message_type = '';

function sanitizeText($value) {
    return trim(filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $conn = getDBConnection();

    switch ($action) {
        case 'add':
            if (!$canAdd) {
                $message = 'You do not have permission to add employees.';
                $message_type = 'error';
                break;
            }

            $first_name = sanitizeText($_POST['first_name'] ?? '');
            $last_name = sanitizeText($_POST['last_name'] ?? '');
            $position = sanitizeText($_POST['position'] ?? '');
            $email = sanitizeText($_POST['email'] ?? '');
            $phone = sanitizeText($_POST['phone'] ?? '');
            $status = sanitizeText($_POST['status'] ?? 'active');

            if (empty($first_name) || empty($last_name) || empty($position)) {
                $message = 'First name, last name, and position are required.';
                $message_type = 'error';
            } else {
                $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, position, email, phone, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssi", $first_name, $last_name, $position, $email, $phone, $status, $_SESSION['user_id']);
                if ($stmt->execute()) {
                    $message = 'Employee added successfully.';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to add employee. Please try again.';
                    $message_type = 'error';
                }
                $stmt->close();
            }
            break;

        case 'update':
            if (!$canEdit) {
                $message = 'You do not have permission to edit employees.';
                $message_type = 'error';
                break;
            }

            $id = intval($_POST['employee_id'] ?? 0);
            $first_name = sanitizeText($_POST['first_name'] ?? '');
            $last_name = sanitizeText($_POST['last_name'] ?? '');
            $position = sanitizeText($_POST['position'] ?? '');
            $email = sanitizeText($_POST['email'] ?? '');
            $phone = sanitizeText($_POST['phone'] ?? '');
            $status = sanitizeText($_POST['status'] ?? 'active');

            if (!$id || empty($first_name) || empty($last_name) || empty($position)) {
                $message = 'Missing required fields for update.';
                $message_type = 'error';
            } else {
                $stmt = $conn->prepare("UPDATE employees SET first_name = ?, last_name = ?, position = ?, email = ?, phone = ?, status = ?, updated_at = NOW(), updated_by = ? WHERE id = ?");
                $stmt->bind_param("ssssssii", $first_name, $last_name, $position, $email, $phone, $status, $_SESSION['user_id'], $id);
                if ($stmt->execute()) {
                    $message = 'Employee updated successfully.';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to update employee.';
                    $message_type = 'error';
                }
                $stmt->close();
            }
            break;

        case 'delete':
            if (!isAdmin()) {
                $message = 'Only admins can delete employee records.';
                $message_type = 'error';
                break;
            }
            $id = intval($_POST['employee_id'] ?? 0);
            if ($id) {
                $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    $message = 'Employee deleted successfully.';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to delete employee.';
                    $message_type = 'error';
                }
                $stmt->close();
            }
            break;
    }

    $conn->close();
}

$conn = getDBConnection();
$employees = [];
$result = $conn->query("SELECT e.*, u.username AS created_by_user, uu.username AS updated_by_user FROM employees e LEFT JOIN users u ON e.created_by = u.id LEFT JOIN users uu ON e.updated_by = uu.id ORDER BY e.created_at DESC");
if ($result) {
    $employees = $result->fetch_all(MYSQLI_ASSOC);
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Scoped tweaks for employees page only */
        .actions-cell {
            white-space: nowrap;
        }
        .edit-modal .form-grid {
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }
        .edit-modal input,
        .edit-modal select {
            width: 100%;
        }
        .badge {
            text-transform: capitalize;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1>Employees</h1>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-content">
            <?php if ($canAdd): ?>
                <div class="card">
                    <h2>Add Employee</h2>
                    <form method="POST" class="form-grid">
                        <input type="hidden" name="action" value="add">
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input type="text" id="first_name" name="first_name" required>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input type="text" id="last_name" name="last_name" required>
                        </div>
                        <div class="form-group">
                            <label for="position">Position</label>
                            <input type="text" id="position" name="position" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone">
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div style="grid-column: 1 / -1; display: flex; gap: 12px; justify-content: flex-end;">
                            <button type="reset" class="btn btn-secondary btn-sm" style="width: auto;">Clear</button>
                            <button type="submit" class="btn btn-primary" style="width: auto; min-width: 160px;">Add Employee</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="card">
                <h2>Employee List</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th>Updated By</th>
                                <?php if ($canEdit || isAdmin()): ?>
                                    <th>Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($employees)): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center;">No employees found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($employees as $employee): ?>
                                    <tr>
                                        <td><?php echo $employee['id']; ?></td>
                                        <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($employee['position']); ?></td>
                                        <td><?php echo htmlspecialchars($employee['email']); ?></td>
                                        <td><?php echo htmlspecialchars($employee['phone']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $employee['status'] === 'active' ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($employee['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($employee['created_by_user'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($employee['updated_by_user'] ?? '—'); ?></td>
                                        <?php if ($canEdit || isAdmin()): ?>
                                            <td class="actions-cell">
                                                <?php if ($canEdit): ?>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-primary"
                                                        onclick="openEditModal(this)"
                                                        data-id="<?php echo $employee['id']; ?>"
                                                        data-first-name="<?php echo htmlspecialchars($employee['first_name'], ENT_QUOTES); ?>"
                                                        data-last-name="<?php echo htmlspecialchars($employee['last_name'], ENT_QUOTES); ?>"
                                                        data-position="<?php echo htmlspecialchars($employee['position'], ENT_QUOTES); ?>"
                                                        data-email="<?php echo htmlspecialchars($employee['email'], ENT_QUOTES); ?>"
                                                        data-phone="<?php echo htmlspecialchars($employee['phone'], ENT_QUOTES); ?>"
                                                        data-status="<?php echo htmlspecialchars($employee['status'], ENT_QUOTES); ?>"
                                                    >Edit</button>
                                                <?php endif; ?>
                                                <?php if (isAdmin()): ?>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="employee_id" value="<?php echo $employee['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this employee?')">Delete</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php if ($canEdit): ?>
    <!-- Edit Employee Modal -->
    <div id="editModal" class="modal edit-modal" style="display:none;">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2>Edit Employee</h2>
            <form method="POST" class="form-grid" id="editEmployeeForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="employee_id" id="edit_employee_id">
                <div class="form-group">
                    <label for="edit_first_name">First Name</label>
                    <input type="text" id="edit_first_name" name="first_name" required>
                </div>
                <div class="form-group">
                    <label for="edit_last_name">Last Name</label>
                    <input type="text" id="edit_last_name" name="last_name" required>
                </div>
                <div class="form-group">
                    <label for="edit_position">Position</label>
                    <input type="text" id="edit_position" name="position" required>
                </div>
                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" id="edit_email" name="email" placeholder="name@example.com">
                </div>
                <div class="form-group">
                    <label for="edit_phone">Phone</label>
                    <input type="text" id="edit_phone" name="phone" placeholder="09xxxxxxxxx">
                </div>
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select id="edit_status" name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div style="grid-column: 1 / -1; display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function openEditModal(btn) {
            const modal = document.getElementById('editModal');
            document.getElementById('edit_employee_id').value = btn.dataset.id;
            document.getElementById('edit_first_name').value = btn.dataset.firstName || '';
            document.getElementById('edit_last_name').value = btn.dataset.lastName || '';
            document.getElementById('edit_position').value = btn.dataset.position || '';
            document.getElementById('edit_email').value = btn.dataset.email || '';
            document.getElementById('edit_phone').value = btn.dataset.phone || '';
            document.getElementById('edit_status').value = btn.dataset.status || 'active';
            modal.style.display = 'block';
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            if (modal) modal.style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>


