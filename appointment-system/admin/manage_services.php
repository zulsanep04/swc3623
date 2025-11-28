<?php
include '../includes/config.php';
include '../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_service'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $category = $_POST['category'];
        $duration = $_POST['duration'];
        $price = $_POST['price'];
        
        $stmt = $pdo->prepare("INSERT INTO services (name, description, category, duration, price) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $category, $duration, $price]);
        
        $_SESSION['success'] = "Service added successfully!";
    } elseif (isset($_POST['update_service'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $category = $_POST['category'];
        $duration = $_POST['duration'];
        $price = $_POST['price'];
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE services SET name = ?, description = ?, category = ?, duration = ?, price = ?, status = ? WHERE id = ?");
        $stmt->execute([$name, $description, $category, $duration, $price, $status, $id]);
        
        $_SESSION['success'] = "Service updated successfully!";
    } elseif (isset($_POST['delete_service'])) {
        $id = $_POST['id'];
        
        $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Service deleted successfully!";
    }
    redirect('manage_services.php');
}

$services = $pdo->query("SELECT * FROM services ORDER BY id DESC")->fetchAll();
?>
<?php include 'header.php'; ?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Manage Services</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addServiceModal">
        <i class="fas fa-plus"></i> Add New Service
    </button>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Category</th>
                <th>Duration</th>
                <th>Price</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($services as $service): ?>
            <tr>
                <td><?php echo $service['id']; ?></td>
                <td><?php echo htmlspecialchars($service['name']); ?></td>
                <td><?php echo htmlspecialchars($service['description']); ?></td>
                <td>
                    <span class="badge bg-<?php 
                        switch($service['category']) {
                            case 'medical': echo 'primary'; break;
                            case 'salon': echo 'success'; break;
                            case 'service': echo 'warning'; break;
                            default: echo 'secondary';
                        }
                    ?>">
                        <?php echo ucfirst($service['category']); ?>
                    </span>
                </td>
                <td><?php echo $service['duration']; ?> min</td>
                <td>$<?php echo $service['price']; ?></td>
                <td>
                    <span class="badge bg-<?php echo $service['status'] == 'active' ? 'success' : 'secondary'; ?>">
                        <?php echo ucfirst($service['status']); ?>
                    </span>
                </td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editServiceModal<?php echo $service['id']; ?>">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteServiceModal<?php echo $service['id']; ?>">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>

            <!-- Edit Service Modal -->
            <div class="modal fade" id="editServiceModal<?php echo $service['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Service</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="id" value="<?php echo $service['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label">Service Name</label>
                                    <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($service['name']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($service['description']); ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Category</label>
                                    <select class="form-select" name="category" required>
                                        <option value="medical" <?php echo $service['category'] == 'medical' ? 'selected' : ''; ?>>Medical</option>
                                        <option value="salon" <?php echo $service['category'] == 'salon' ? 'selected' : ''; ?>>Salon</option>
                                        <option value="service" <?php echo $service['category'] == 'service' ? 'selected' : ''; ?>>Service Center</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Duration (minutes)</label>
                                    <input type="number" class="form-control" name="duration" value="<?php echo $service['duration']; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Price</label>
                                    <input type="number" step="0.01" class="form-control" name="price" value="<?php echo $service['price']; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" name="status" required>
                                        <option value="active" <?php echo $service['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo $service['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="update_service" class="btn btn-primary">Update Service</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Delete Service Modal -->
            <div class="modal fade" id="deleteServiceModal<?php echo $service['id']; ?>" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST">
                            <div class="modal-header">
                                <h5 class="modal-title">Delete Service</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="id" value="<?php echo $service['id']; ?>">
                                <p>Are you sure you want to delete the service "<?php echo htmlspecialchars($service['name']); ?>"?</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="delete_service" class="btn btn-danger">Delete Service</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Service Modal -->
<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Service</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Service Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select class="form-select" name="category" required>
                            <option value="medical">Medical</option>
                            <option value="salon">Salon</option>
                            <option value="service">Service Center</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Duration (minutes)</label>
                        <input type="number" class="form-control" name="duration" value="30" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" name="price" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_service" class="btn btn-primary">Add Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>