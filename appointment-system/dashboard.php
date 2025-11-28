<?php
include 'includes/config.php';
include 'includes/functions.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('index.php');
}

// Handle appointment booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    // Validate required fields
    if (empty($_POST['service_id']) || empty($_POST['appointment_date']) || empty($_POST['appointment_time'])) {
        $_SESSION['error'] = "Please fill in all required fields.";
    } else {
        $service_id = $_POST['service_id'];
        $appointment_date = $_POST['appointment_date'];
        $appointment_time = $_POST['appointment_time'];
        $notes = $_POST['notes'] ?? '';
        
        try {
            // Verify service exists
            $check_stmt = $pdo->prepare("SELECT id FROM services WHERE id = ? AND status = 'active'");
            $check_stmt->execute([$service_id]);
            
            if (!$check_stmt->fetch()) {
                throw new Exception("Selected service is not available.");
            }
            
            // Insert appointment
            $stmt = $pdo->prepare("INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, notes) VALUES (?, ?, ?, ?, ?)");
            $success = $stmt->execute([$_SESSION['user_id'], $service_id, $appointment_date, $appointment_time, $notes]);
            
            if ($success) {
                $_SESSION['success'] = "Appointment booked successfully!";
                redirect('dashboard.php');
            } else {
                throw new Exception("Failed to save appointment.");
            }
            
        } catch (PDOException $e) {
            error_log("Database Error: " . $e->getMessage());
            $_SESSION['error'] = "Database error. Please try again.";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
    }
}

$services = getServices();
$user_appointments = getAppointments($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Smart Appointment System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .service-card {
            transition: all 0.3s ease;
            border-left: 4px solid #007bff;
            height: 100%;
        }
        
        .service-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .service-info {
            background: #f8f9fa;
            padding: 8px;
            border-radius: 4px;
            margin: 8px 0;
            font-size: 0.875rem;
        }
        
        /* FIX FOR FLICKERING */
        .modal {
            -webkit-overflow-scrolling: touch;
        }
        
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal.fade .modal-dialog {
            transition: transform 0.15s ease-out;
            transform: scale(0.8);
        }
        
        .modal.show .modal-dialog {
            transform: scale(1);
        }
        
        .btn {
            transition: all 0.2s ease;
        }
        
        /* Prevent any animations that might cause flicker */
        .modal-content {
            transform: translateZ(0);
        }
        
        .service-card {
            transform: translateZ(0);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-calendar-check"></i> Smart Appointment
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">My Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php">Browse Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Available Services Section -->
            <div class="col-md-12 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-concierge-bell me-2"></i>Available Services
                        </h5>
                        <span class="badge bg-light text-primary"><?php echo count($services); ?> services</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($services)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-concierge-bell fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No services available at the moment.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($services as $service): 
                                    $category_badge = [
                                        'medical' => ['bg-primary', 'Medical', 'fa-user-md'],
                                        'salon' => ['bg-success', 'Salon', 'fa-cut'],
                                        'service' => ['bg-warning', 'Service', 'fa-tools']
                                    ];
                                    $badge_class = $category_badge[$service['category']][0];
                                    $badge_text = $category_badge[$service['category']][1];
                                    $badge_icon = $category_badge[$service['category']][2];
                                ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card service-card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="card-title mb-0"><?php echo htmlspecialchars($service['name']); ?></h6>
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <i class="fas <?php echo $badge_icon; ?> me-1"></i><?php echo $badge_text; ?>
                                                </span>
                                            </div>
                                            <p class="card-text small text-muted mb-2"><?php echo htmlspecialchars($service['description']); ?></p>
                                            <div class="service-info">
                                                <div class="d-flex justify-content-between small">
                                                    <span><i class="fas fa-clock text-primary me-1"></i> <?php echo $service['duration']; ?> min</span>
                                                    <span><i class="fas fa-dollar-sign text-success me-1"></i> $<?php echo $service['price']; ?></span>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-primary btn-sm w-100 mt-2 book-service-btn" 
                                                    data-service-id="<?php echo $service['id']; ?>"
                                                    data-service-name="<?php echo htmlspecialchars($service['name']); ?>"
                                                    data-service-desc="<?php echo htmlspecialchars($service['description']); ?>"
                                                    data-service-duration="<?php echo $service['duration']; ?>"
                                                    data-service-price="<?php echo $service['price']; ?>">
                                                <i class="fas fa-calendar-plus me-1"></i>Book Now
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Quick Booking Section -->
            <div class="col-lg-4 col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-plus-circle me-2"></i>Quick Booking
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="quickBookingForm">
                            <div class="mb-3">
                                <label for="service_id" class="form-label">Select Service *</label>
                                <select class="form-select" id="service_id" name="service_id" required>
                                    <option value="">Choose a service...</option>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?php echo $service['id']; ?>">
                                            <?php echo htmlspecialchars($service['name']); ?> - $<?php echo $service['price']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="appointment_date" class="form-label">Date *</label>
                                <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="appointment_time" class="form-label">Time *</label>
                                <input type="time" class="form-control" id="appointment_time" name="appointment_time" required>
                            </div>
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes (Optional)</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Any special requirements..."></textarea>
                            </div>
                            <button type="submit" name="book_appointment" class="btn btn-success w-100">
                                <i class="fas fa-calendar-check me-1"></i>Book Appointment
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- My Appointments Section -->
            <div class="col-lg-8 col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history me-2"></i>My Appointments
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($user_appointments)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No appointments found.</p>
                                <p class="small text-muted">Book your first appointment using the quick booking form.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Service</th>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($user_appointments as $appointment): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($appointment['service_name']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></td>
                                            <td><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></td>
                                            <td>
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
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SINGLE BOOKING MODAL (instead of multiple modals) -->
    <div class="modal fade" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="bookingForm">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="bookingModalLabel">
                            <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="service_id" id="modal_service_id">
                        
                        <div class="alert alert-info" id="serviceInfo">
                            <h6 class="alert-heading" id="serviceName">Service Name</h6>
                            <p class="mb-2 small" id="serviceDescription">Service description will appear here.</p>
                            <hr>
                            <div class="row">
                                <div class="col-6">
                                    <small><strong>Duration:</strong> <span id="serviceDuration">0</span> min</small>
                                </div>
                                <div class="col-6">
                                    <small><strong>Price:</strong> $<span id="servicePrice">0</span></small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Appointment Date *</label>
                            <input type="date" class="form-control" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Appointment Time *</label>
                            <input type="time" class="form-control" name="appointment_time" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Additional Notes (Optional)</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Any special requirements or notes..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Cancel
                        </button>
                        <button type="submit" name="book_appointment" class="btn btn-primary">
                            <i class="fas fa-check me-1"></i>Confirm Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const bookingModal = new bootstrap.Modal(document.getElementById('bookingModal'));
        const bookServiceButtons = document.querySelectorAll('.book-service-btn');
        
        // Handle book service button clicks
        bookServiceButtons.forEach(button => {
            button.addEventListener('click', function() {
                const serviceId = this.getAttribute('data-service-id');
                const serviceName = this.getAttribute('data-service-name');
                const serviceDesc = this.getAttribute('data-service-desc');
                const serviceDuration = this.getAttribute('data-service-duration');
                const servicePrice = this.getAttribute('data-service-price');
                
                // Update modal content
                document.getElementById('modal_service_id').value = serviceId;
                document.getElementById('serviceName').textContent = serviceName;
                document.getElementById('serviceDescription').textContent = serviceDesc;
                document.getElementById('serviceDuration').textContent = serviceDuration;
                document.getElementById('servicePrice').textContent = servicePrice;
                document.getElementById('bookingModalLabel').innerHTML = '<i class="fas fa-calendar-plus me-2"></i>Book: ' + serviceName;
                
                // Show modal
                bookingModal.show();
            });
        });
        
        // Time validation for quick booking form
        const dateInput = document.getElementById('appointment_date');
        const timeInput = document.getElementById('appointment_time');
        
        if (dateInput && timeInput) {
            dateInput.addEventListener('change', function() {
                if (this.value === new Date().toISOString().split('T')[0]) {
                    const now = new Date();
                    timeInput.min = now.toTimeString().substring(0, 5);
                } else {
                    timeInput.removeAttribute('min');
                }
            });
        }
        
        // Time validation for modal form
        const modalDateInput = document.querySelector('#bookingModal input[name="appointment_date"]');
        const modalTimeInput = document.querySelector('#bookingModal input[name="appointment_time"]');
        
        if (modalDateInput && modalTimeInput) {
            modalDateInput.addEventListener('change', function() {
                if (this.value === new Date().toISOString().split('T')[0]) {
                    const now = new Date();
                    modalTimeInput.min = now.toTimeString().substring(0, 5);
                } else {
                    modalTimeInput.removeAttribute('min');
                }
            });
        }
    });
    </script>
</body>
</html>