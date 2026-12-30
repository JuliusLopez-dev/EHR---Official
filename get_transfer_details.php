<?php
// Start session and check authentication first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    header('Content-Type: text/html');
    echo '<div class="alert alert-danger">Unauthorized access</div>';
    exit();
}

// Include required files AFTER session check
include "db.php";

header('Content-Type: application/json');

// Get patient ID from request
$patient_id = intval($_GET['patient_id'] ?? 0);
if ($patient_id <= 0) {
    echo json_encode(['error' => 'Invalid patient ID']);
    exit();
}

// Fetch latest transfer details for the patient
$stmt = $conn->prepare("SELECT pt.*, p.fullname FROM patient_transfers pt LEFT JOIN patients p ON pt.patient_id = p.id WHERE pt.patient_id = ? ORDER BY pt.created_at DESC LIMIT 1");
if ($stmt && $stmt->bind_param("i", $patient_id) && $stmt->execute()) {
    $result = $stmt->get_result();
    $transfer = $result->fetch_assoc();
    $stmt->close();

    if ($transfer) {
        echo json_encode($transfer);
    } else {
        echo json_encode(['error' => 'No transfer details found for this patient']);
    }
} else {
    echo json_encode(['error' => 'Database error']);
}

$conn->close();
?>
