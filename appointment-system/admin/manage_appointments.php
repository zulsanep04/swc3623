<?php
include '../includes/config.php';
include '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Handle appointment actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $id = $_POST['id'];
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        
        $_SESSION['success'] = "Appointment status updated successfully!";
    } elseif (isset($_POST['delete_appointment'])) {
        $id = $_POST['id'];
        
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Appointment deleted successfully!";
    } elseif (isset($_POST['update_appointment'])) {
        $id = $_POST['id'];
        $appointment_date = $_POST['appointment_date'];
        $appointment_time = $_POST['appointment_time'];
        $notes = $_POST['notes'];
        
        $stmt = $pdo->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, notes = ? WHERE id = ?");
        $stmt->execute([$appointment_date, $appointment_time, $notes, $id]);
        
        $_SESSION['success'] = "Appointment updated successfully!";
    }
    redirect('manage_appointments.php');
}

// Get all appointments
$appointments = $pdo->query("
    SELECT a.*, u.name as user_name, u.email as user_email, s.name as service_name 
    FROM appointments a 
    JOIN users u ON a.user_id = u.id 
    JOIN services s ON a.service_id = s.id 
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
")->fetchAll();
?>
<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Appointments</h1>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Service</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>User Notes</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($appointments as $appointment): ?>
            <tr>
                <td><?php echo $appointment['id']; ?></td>
                <td>
                    <strong><?php echo htmlspecialchars($appointment['user_name']); ?></strong><br>
                    <small class="text-muted"><?php echo htmlspecialchars($appointment['user_email']); ?></small>
                </td>
                <td><?php echo htmlspecialchars($appointment['service_name']); ?></td>
                <td><?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></td>
                <td><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></td>
                <td>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="id" value="<?php echo $appointment['id']; ?>">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="pending" <?php echo $appointment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $appointment['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        <input type="hidden" name="update_status">
                    </form>
                </td>
                <td>
                    <?php if (!empty($appointment['notes'])): ?>
                        <button type="button" class="btn btn-sm btn-info" 
                                data-bs-toggle="modal" 
                                data-bs-target="#notesModal<?php echo $appointment['id']; ?>">
                            <i class="fas fa-eye me-1"></i>View Notes
                        </button>
                        
                        <!-- Notes View Modal -->
                        <div class="modal fade" id="notesModal<?php echo $appointment['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header bg-info text-white">
                                        <h5 class="modal-title">
                                            <i class="fas fa-sticky-note me-2"></i>User Notes
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label"><strong>User:</strong></label>
                                            <p class="form-control-plaintext"><?php echo htmlspecialchars($appointment['user_name']); ?></p>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label"><strong>Service:</strong></label>
                                            <p class="form-control-plaintext"><?php echo htmlspecialchars($appointment['service_name']); ?></p>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label"><strong>User Notes:</strong></label>
                                            <div class="border rounded p-3 bg-light">
                                                <?php echo nl2br(htmlspecialchars($appointment['notes'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <span class="text-muted small">No notes</span>
                    <?php endif; ?>
                </td>
                <td><?php echo date('M j, Y', strtotime($appointment['created_at'])); ?></td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editAppointmentModal<?php echo $appointment['id']; ?>">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAppointmentModal<?php echo $appointment['id']; ?>">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>

            <!-- Edit Appointment Modal -->
            <div class="modal fade" id="editAppointmentModal<?php echo $appointment['id']; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Appointment</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="id" value="<?php echo $appointment['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label">User</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($appointment['user_name']); ?>" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Service</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($appointment['service_name']); ?>" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date</label>
                                    <input type="date" class="form-control" name="appointment_date" value="<?php echo $appointment['appointment_date']; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Time</label>
                                    <input type="time" class="form-control" name="appointment_time" value="<?php echo $appointment['appointment_time']; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">User Notes</label>
                                    <textarea class="form-control" name="notes" rows="4" placeholder="User notes..."><?php echo htmlspecialchars($appointment['notes']); ?></textarea>
                                    <div class="form-text">These notes were provided by the user when booking the appointment.</div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="update_appointment" class="btn btn-primary">Update Appointment</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Delete Appointment Modal -->
            <div class="modal fade" id="deleteAppointmentModal<?php echo $appointment['id']; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST">
                            <div class="modal-header">
                                <h5 class="modal-title">Delete Appointment</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="id" value="<?php echo $appointment['id']; ?>">
                                <p>Are you sure you want to delete this appointment?</p>
                                <div class="alert alert-warning">
                                    <strong>User:</strong> <?php echo htmlspecialchars($appointment['user_name']); ?><br>
                                    <strong>Service:</strong> <?php echo htmlspecialchars($appointment['service_name']); ?><br>
                                    <strong>Date:</strong> <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?><br>
                                    <strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                    <?php if (!empty($appointment['notes'])): ?>
                                        <br><strong>User Notes:</strong> <?php echo substr(htmlspecialchars($appointment['notes']), 0, 50); ?>...
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="delete_appointment" class="btn btn-danger">Delete Appointment</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if (empty($appointments)): ?>
    <div class="text-center py-5">
        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
        <h5 class="text-muted">No Appointments Found</h5>
        <p class="text-muted">There are no appointments in the system yet.</p>
    </div>
<?php endif; ?>

<script>
// Initialize any tooltips or popovers if needed
document.addEventListener('DOMContentLoaded', function() {
    // Tooltips can be initialized here if needed
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php include 'footer.php'; ?>