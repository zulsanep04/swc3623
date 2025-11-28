<?php
include '../includes/config.php';
include '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users WHERE user_type = 'user'");
$total_users = $stmt->fetch()['total_users'];

$stmt = $pdo->query("SELECT COUNT(*) as total_appointments FROM appointments");
$total_appointments = $stmt->fetch()['total_appointments'];

$stmt = $pdo->query("SELECT COUNT(*) as pending_appointments FROM appointments WHERE status = 'pending'");
$pending_appointments = $stmt->fetch()['pending_appointments'];

$stmt = $pdo->query("SELECT COUNT(*) as total_services FROM services");
$total_services = $stmt->fetch()['total_services'];
?>
<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Admin Dashboard</h1>
</div>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $total_users; ?></h4>
                        <p>Total Users</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-success">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $total_appointments; ?></h4>
                        <p>Total Appointments</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-calendar-check fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $pending_appointments; ?></h4>
                        <p>Pending Appointments</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-info">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $total_services; ?></h4>
                        <p>Total Services</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-concierge-bell fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="manage_appointments.php" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-calendar-check me-2"></i>Manage Appointments
                    </a>
                    <a href="manage_services.php" class="btn btn-outline-success btn-lg">
                        <i class="fas fa-concierge-bell me-2"></i>Manage Services
                    </a>
                    <a href="manage_users.php" class="btn btn-outline-info btn-lg">
                        <i class="fas fa-users me-2"></i>Manage Users
                    </a>
                    <a href="reports.php" class="btn btn-outline-warning btn-lg">
                        <i class="fas fa-chart-bar me-2"></i>View Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Recent Appointments</h5>
            </div>
            <div class="card-body">
                <?php
                $recent_appointments = getAppointments();
                $recent_appointments = array_slice($recent_appointments, 0, 5);
                ?>
                <?php if (empty($recent_appointments)): ?>
                    <p class="text-muted">No recent appointments.</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($recent_appointments as $appointment): ?>
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><?php echo htmlspecialchars($appointment['service_name']); ?></h6>
                                <small><?php echo date('M j', strtotime($appointment['appointment_date'])); ?></small>
                            </div>
                            <p class="mb-1">Client: <?php echo htmlspecialchars($appointment['user_name']); ?></p>
                            <small class="text-muted">Status: 
                                <span class="badge bg-<?php 
                                    switch($appointment['status']) {
                                        case 'confirmed': echo 'success'; break;
                                        case 'pending': echo 'warning'; break;
                                        case 'completed': echo 'info'; break;
                                        case 'cancelled': echo 'danger'; break;
                                        default: echo 'secondary';
                                    }
                                ?>">
                                    <?php echo ucfirst($appointment['status']); ?>
                                </span>
                            </small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>