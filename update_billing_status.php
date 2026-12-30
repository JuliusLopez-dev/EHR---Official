<?php
// Start session and check authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

include "db.php";
include "audit_trail.php";

// Check database connection
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

$patient_id = isset($_POST['patient_id']) ? (int)$_POST['patient_id'] : 0;
$status = isset($_POST['status']) ? $_POST['status'] : '';

if ($patient_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid patient ID']);
    exit();
}

$valid_statuses = ['pending', 'paid', 'cancelled', 'overdue'];
if (!in_array($status, $valid_statuses)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid status']);
    exit();
}

// Update billing status in patients table
$update_query = "UPDATE patients SET billing_status = ? WHERE id = ?";
$update_stmt = $conn->prepare($update_query);
if (!$update_stmt) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to prepare update query: ' . $conn->error]);
    exit();
}

$update_stmt->bind_param("si", $status, $patient_id);
if (!$update_stmt->execute()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to update billing status: ' . $update_stmt->error]);
    exit();
}

// Log the action in audit trail
log_action($_SESSION['admin'], 'UPDATE', 'patients', $patient_id, null, ['billing_status' => $status]);

header('Content-Type: application/json');
echo json_encode(['success' => true, 'message' => 'Billing status updated successfully']);
?>
