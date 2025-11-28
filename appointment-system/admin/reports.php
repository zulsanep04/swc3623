<?php
include '../includes/config.php';
include '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get report data
$total_users = $pdo->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'user'")->fetch()['count'];
$total_appointments = $pdo->query("SELECT COUNT(*) as count FROM appointments")->fetch()['count'];
$total_services = $pdo->query("SELECT COUNT(*) as count FROM services")->fetch()['count'];

// Appointment status counts
$status_counts = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM appointments 
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

// Monthly appointments
$monthly_appointments = $pdo->query("
    SELECT 
        DATE_FORMAT(appointment_date, '%Y-%m') as month,
        COUNT(*) as count
    FROM appointments 
    WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
")->fetchAll();

// Popular services
$popular_services = $pdo->query("
    SELECT s.name, COUNT(a.id) as appointment_count
    FROM services s 
    LEFT JOIN appointments a ON s.id = a.service_id 
    GROUP BY s.id, s.name 
    ORDER BY appointment_count DESC
    LIMIT 5
")->fetchAll();
?>
<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Reports & Analytics</h1>
</div>

<div class="row">
    <!-- Statistics Cards -->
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
    <div class="col-md-3 mb-4">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?php echo $status_counts['pending'] ?? 0; ?></h4>
                        <p>Pending Appointments</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- Appointment Status Chart -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Appointment Status Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="statusChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Popular Services -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Most Popular Services</h5>
            </div>
            <div class="card-body">
                <?php if (empty($popular_services)): ?>
                    <p class="text-muted">No appointment data available.</p>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($popular_services as $service): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo htmlspecialchars($service['name']); ?>
                            <span class="badge bg-primary rounded-pill"><?php echo $service['appointment_count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- Monthly Trends -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Monthly Appointments (Last 6 Months)</h5>
            </div>
            <div class="card-body">
                <canvas id="monthlyChart" width="400" height="100"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Status Distribution Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusChart = new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Confirmed', 'Completed', 'Cancelled'],
        datasets: [{
            data: [
                <?php echo $status_counts['pending'] ?? 0; ?>,
                <?php echo $status_counts['confirmed'] ?? 0; ?>,
                <?php echo $status_counts['completed'] ?? 0; ?>,
                <?php echo $status_counts['cancelled'] ?? 0; ?>
            ],
            backgroundColor: [
                '#ffc107',
                '#198754',
                '#0dcaf0',
                '#dc3545'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Monthly Trends Chart
const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
const monthlyChart = new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: [
            <?php 
            $labels = [];
            foreach (array_reverse($monthly_appointments) as $data) {
                $labels[] = "'" . date('M Y', strtotime($data['month'] . '-01')) . "'";
            }
            echo implode(', ', $labels);
            ?>
        ],
        datasets: [{
            label: 'Appointments',
            data: [
                <?php 
                $counts = [];
                foreach (array_reverse($monthly_appointments) as $data) {
                    $counts[] = $data['count'];
                }
                echo implode(', ', $counts);
                ?>
            ],
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});
</script>

<?php include 'footer.php'; ?>260124