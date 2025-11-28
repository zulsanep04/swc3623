<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function getServices($category = null) {
    global $pdo;
    if ($category) {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE category = ? AND status = 'active' ORDER BY name ASC");
        $stmt->execute([$category]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE status = 'active' ORDER BY category, name ASC");
        $stmt->execute();
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAppointments($user_id = null) {
    global $pdo;
    if ($user_id) {
        $stmt = $pdo->prepare("
            SELECT a.*, s.name as service_name, u.name as user_name 
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            JOIN users u ON a.user_id = u.id 
            WHERE a.user_id = ? 
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
        ");
        $stmt->execute([$user_id]);
    } else {
        $stmt = $pdo->prepare("
            SELECT a.*, s.name as service_name, u.name as user_name 
            FROM appointments a 
            JOIN services s ON a.service_id = s.id 
            JOIN users u ON a.user_id = u.id 
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
        ");
        $stmt->execute();
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// New function to get service by ID
function getServiceById($service_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// New function to get user appointments with service details
function getUserAppointmentsWithServices($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT a.*, s.name as service_name, s.description as service_description, 
               s.category as service_category, s.price as service_price
        FROM appointments a 
        JOIN services s ON a.service_id = s.id 
        WHERE a.user_id = ? 
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>