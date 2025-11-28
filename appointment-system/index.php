<?php
include 'includes/config.php';
include 'includes/functions.php';

// Handle category selection
$selected_category = isset($_GET['category']) ? $_GET['category'] : '';
?>
<?php include 'includes/header.php'; ?>

<div class="hero-section text-center py-5 bg-light rounded mb-4">
    <h1 class="display-4">Smart Appointment Booking System</h1>
    <p class="lead">Book your appointments online - Fast, Easy, and Convenient</p>
    <?php if (!isLoggedIn()): ?>
        <div class="mt-4">
            <a href="register.php" class="btn btn-primary btn-lg me-3">
                <i class="fas fa-user-plus me-2"></i>Get Started
            </a>
            <a href="login.php" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-sign-in-alt me-2"></i>Login
            </a>
        </div>
    <?php else: ?>
        <div class="mt-4">
            <a href="dashboard.php" class="btn btn-success btn-lg me-3">
                <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
            </a>
            <a href="index.php?category=medical" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-calendar-plus me-2"></i>Book Appointment
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Service Categories -->
<div class="row mb-5">
    <div class="col-md-4 mb-4">
        <a href="index.php?category=medical" class="card-link text-decoration-none">
            <div class="card h-100 service-card <?php echo $selected_category == 'medical' ? 'border-primary' : ''; ?>">
                <div class="card-body text-center">
                    <i class="fas fa-user-md fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">Medical Appointments</h5>
                    <p class="card-text">Book appointments with healthcare professionals</p>
                    <?php if ($selected_category == 'medical'): ?>
                        <span class="badge bg-primary">Selected</span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4 mb-4">
        <a href="index.php?category=salon" class="card-link text-decoration-none">
            <div class="card h-100 service-card <?php echo $selected_category == 'salon' ? 'border-success' : ''; ?>">
                <div class="card-body text-center">
                    <i class="fas fa-cut fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Salon Services</h5>
                    <p class="card-text">Schedule your beauty and grooming appointments</p>
                    <?php if ($selected_category == 'salon'): ?>
                        <span class="badge bg-success">Selected</span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
    </div>
    <div class="col-md-4 mb-4">
        <a href="index.php?category=service" class="card-link text-decoration-none">
            <div class="card h-100 service-card <?php echo $selected_category == 'service' ? 'border-warning' : ''; ?>">
                <div class="card-body text-center">
                    <i class="fas fa-tools fa-3x text-warning mb-3"></i>
                    <h5 class="card-title">Service Center</h5>
                    <p class="card-text">Book maintenance and repair services</p>
                    <?php if ($selected_category == 'service'): ?>
                        <span class="badge bg-warning">Selected</span>
                    <?php endif; ?>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Services List based on Selected Category -->
<?php if ($selected_category && isLoggedIn() && !isAdmin()): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>
                <i class="fas <?php 
                    echo $selected_category == 'medical' ? 'fa-user-md text-primary' : 
                           ($selected_category == 'salon' ? 'fa-cut text-success' : 'fa-tools text-warning'); 
                ?> me-2"></i>
                <?php 
                $category_names = [
                    'medical' => 'Medical Services',
                    'salon' => 'Salon Services', 
                    'service' => 'Service Center'
                ];
                echo $category_names[$selected_category];
                ?>
            </h3>
            <div>
                <a href="dashboard.php" class="btn btn-success me-2">
                    <i class="fas fa-tachometer-alt me-1"></i>View Dashboard
                </a>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-th me-1"></i>All Categories
                </a>
            </div>
        </div>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Tip:</strong> You can also book these services directly from your 
            <a href="dashboard.php" class="alert-link">Dashboard</a> where all services are available in one place.
        </div>
        
        <div class="row">
            <?php
            $stmt = $pdo->prepare("SELECT * FROM services WHERE category = ? AND status = 'active' ORDER BY name ASC");
            $stmt->execute([$selected_category]);
            $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($services)):
            ?>
                <div class="col-12">
                    <div class="alert alert-warning text-center">
                        <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                        <h5>No Services Available</h5>
                        <p class="mb-0">No services available in this category at the moment. Please check back later.</p>
                    </div>
                </div>
            <?php else: ?>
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
                <div class="col-md-6 mb-4">
                    <div class="card service-item h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h5>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <i class="fas <?php echo $badge_icon; ?> me-1"></i><?php echo $badge_text; ?>
                                </span>
                            </div>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($service['description']); ?></p>
                            <div class="service-details">
                                <div class="row">
                                    <div class="col-6">
                                        <small><i class="fas fa-clock text-primary me-1"></i> <strong>Duration:</strong> <?php echo $service['duration']; ?> min</small>
                                    </div>
                                    <div class="col-6">
                                        <small><i class="fas fa-dollar-sign text-success me-1"></i> <strong>Price:</strong> $<?php echo $service['price']; ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="button" class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#bookModal<?php echo $service['id']; ?>">
                                    <i class="fas fa-calendar-plus me-1"></i>Book Now
                                </button>
                                <a href="dashboard.php" class="btn btn-outline-primary">
                                    <i class="fas fa-tachometer-alt me-1"></i>Book in Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Booking Modal for each service -->
                <div class="modal fade" id="bookModal<?php echo $service['id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="dashboard.php">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title">
                                        <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                    <input type="hidden" name="category" value="<?php echo $selected_category; ?>">
                                    
                                    <div class="alert alert-info">
                                        <h6 class="alert-heading"><?php echo htmlspecialchars($service['name']); ?></h6>
                                        <p class="mb-2"><?php echo htmlspecialchars($service['description']); ?></p>
                                        <hr>
                                        <div class="row">
                                            <div class="col-6">
                                                <small><strong>Category:</strong> <?php echo ucfirst($service['category']); ?></small>
                                            </div>
                                            <div class="col-6">
                                                <small><strong>Duration:</strong> <?php echo $service['duration']; ?> min</small>
                                            </div>
                                            <div class="col-6">
                                                <small><strong>Price:</strong> $<?php echo $service['price']; ?></small>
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
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php elseif ($selected_category && !isLoggedIn()): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="alert alert-warning text-center py-5">
            <i class="fas fa-lock fa-3x mb-3"></i>
            <h4>Please Login to Book Appointments</h4>
            <p class="mb-4">You need to be logged in to view and book services in this category.</p>
            <div>
                <a href="login.php" class="btn btn-primary btn-lg me-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </a>
                <a href="register.php" class="btn btn-outline-primary btn-lg">
                    <i class="fas fa-user-plus me-2"></i>Register
                </a>
            </div>
        </div>
    </div>
</div>

<?php elseif ($selected_category && isAdmin()): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-user-cog fa-3x mb-3"></i>
            <h4>Admin Account Detected</h4>
            <p class="mb-4">You are logged in as an administrator. Please use a regular user account to book appointments.</p>
            <div>
                <a href="admin/index.php" class="btn btn-primary btn-lg me-3">
                    <i class="fas fa-cog me-2"></i>Go to Admin Panel
                </a>
                <a href="logout.php" class="btn btn-outline-primary btn-lg">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Show all services if no category selected and user is logged in -->
<?php if (!$selected_category && isLoggedIn() && !isAdmin()): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="alert alert-info">
            <h5><i class="fas fa-info-circle me-2"></i>Browse All Services</h5>
            <p class="mb-0">You can view and book all available services directly from your <a href="dashboard.php" class="alert-link">Dashboard</a>.</p>
        </div>
        <h3>All Available Services</h3>
        <div class="row">
            <?php
            $services = getServices();
            foreach ($services as $service):
                $category_badge = [
                    'medical' => ['bg-primary', 'Medical', 'fa-user-md'],
                    'salon' => ['bg-success', 'Salon', 'fa-cut'],
                    'service' => ['bg-warning', 'Service', 'fa-tools']
                ];
                $badge_class = $category_badge[$service['category']][0];
                $badge_text = $category_badge[$service['category']][1];
                $badge_icon = $category_badge[$service['category']][2];
            ?>
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h5>
                            <span class="badge <?php echo $badge_class; ?>">
                                <i class="fas <?php echo $badge_icon; ?> me-1"></i><?php echo $badge_text; ?>
                            </span>
                        </div>
                        <p class="card-text"><?php echo htmlspecialchars($service['description']); ?></p>
                        <div class="service-info">
                            <div class="row">
                                <div class="col-6">
                                    <small><i class="fas fa-clock text-primary me-1"></i> <strong>Duration:</strong> <?php echo $service['duration']; ?> min</small>
                                </div>
                                <div class="col-6">
                                    <small><i class="fas fa-dollar-sign text-success me-1"></i> <strong>Price:</strong> $<?php echo $service['price']; ?></small>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-tachometer-alt me-1"></i>Book in Dashboard
                            </a>
                            <a href="index.php?category=<?php echo $service['category']; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-folder me-1"></i>View Category
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Welcome message for non-logged in users -->
<?php if (!$selected_category && !isLoggedIn()): ?>
<div class="row mt-5">
    <div class="col-12">
        <div class="card bg-light">
            <div class="card-body text-center py-5">
                <i class="fas fa-calendar-check fa-4x text-primary mb-4"></i>
                <h3>Ready to Get Started?</h3>
                <p class="lead mb-4">Join thousands of satisfied customers who book their appointments online with us.</p>
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="text-center">
                                    <i class="fas fa-bolt fa-2x text-warning mb-2"></i>
                                    <h5>Fast Booking</h5>
                                    <p class="small text-muted">Book appointments in just a few clicks</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="text-center">
                                    <i class="fas fa-clock fa-2x text-success mb-2"></i>
                                    <h5>24/7 Availability</h5>
                                    <p class="small text-muted">Book anytime, anywhere</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="text-center">
                                    <i class="fas fa-bell fa-2x text-info mb-2"></i>
                                    <h5>Reminders</h5>
                                    <p class="small text-muted">Get notified before your appointment</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="register.php" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </a>
                    <a href="login.php" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Initialize popovers if any
var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
    return new bootstrap.Popover(popoverTriggerEl)
});

// Add smooth scrolling for category links
document.addEventListener('DOMContentLoaded', function() {
    const categoryLinks = document.querySelectorAll('.card-link');
    categoryLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Let the default navigation happen
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>