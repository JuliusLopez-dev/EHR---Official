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

// Check database connection
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

$patient_id = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

if ($patient_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid patient ID']);
    exit();
}

// Get patient information
$patient_query = "SELECT id, fullname, billing_status FROM patients WHERE id = ?";
$patient_stmt = $conn->prepare($patient_query);
if (!$patient_stmt) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to prepare patient query: ' . $conn->error]);
    exit();
}

$patient_stmt->bind_param("i", $patient_id);
if (!$patient_stmt->execute()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to execute patient query: ' . $patient_stmt->error]);
    exit();
}

$patient_result = $patient_stmt->get_result();

if ($patient_result->num_rows === 0) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Patient not found']);
    exit();
}

$patient = $patient_result->fetch_assoc();

// Get existing billing items for the patient
$billing_query = "SELECT * FROM patient_billing WHERE patient_id = ? ORDER BY created_at DESC";
$billing_stmt = $conn->prepare($billing_query);
if (!$billing_stmt) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to prepare billing query: ' . $conn->error]);
    exit();
}

$billing_stmt->bind_param("i", $patient_id);
if (!$billing_stmt->execute()) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to execute billing query: ' . $billing_stmt->error]);
    exit();
}

$billing_result = $billing_stmt->get_result();

$billing_items = [];
while ($row = $billing_result->fetch_assoc()) {
    $billing_items[] = $row;
}

// Function to generate billing items from medical records
function generateBillingItems($conn, $patient_id) {
    $auto_billing_items = [];

    // Define realistic Philippine prices for medical services
    $prices = [
        'medication' => 350.00,      // ₱200-₱500 average
        'diagnostic' => 1000.00,     // ₱500-₱2,000 average
        'surgery' => 30000.00,       // ₱10,000-₱100,000 average
        'treatment_plan' => 2500.00, // ₱1,000-₱5,000 average
        'lab_result' => 500.00,      // ₱200-₱2,000 average
        'vital' => 150.00,           // ₱100-₱300 average
        'physical_assessment' => 800.00, // ₱500-₱1,500 average
        'progress_notes' => 200.00   // ₱100-₱300 average for progress notes
    ];

    // Only generate billing items for record types that have actual records
    // Check and query medications
    $med_count = $conn->prepare("SELECT COUNT(*) as count FROM medications WHERE patient_id = ?");
    $med_count->bind_param("i", $patient_id);
    $med_count->execute();
    if ($med_count->get_result()->fetch_assoc()['count'] > 0) {
        $med_query = "SELECT id, medication, dose, start_date FROM medications WHERE patient_id = ?";
        $med_stmt = $conn->prepare($med_query);
        $med_stmt->bind_param("i", $patient_id);
        $med_stmt->execute();
        $med_result = $med_stmt->get_result();
        while ($row = $med_result->fetch_assoc()) {
            $auto_billing_items[] = [
                'id' => 'auto_med_' . $row['id'],
                'patient_id' => $patient_id,
                'record_type' => 'medication',
                'record_id' => $row['id'],
                'item_description' => $row['medication'] . ' (' . $row['dose'] . ')',
                'quantity' => 1,
                'unit_cost' => $prices['medication'],
                'total_cost' => $prices['medication'],
                'date_billed' => $row['start_date'] ?: date('Y-m-d'),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'is_auto_generated' => true
            ];
        }
    }

    // Check and query diagnostics
    $diag_count = $conn->prepare("SELECT COUNT(*) as count FROM diagnostics WHERE patient_id = ?");
    $diag_count->bind_param("i", $patient_id);
    $diag_count->execute();
    if ($diag_count->get_result()->fetch_assoc()['count'] > 0) {
        $diag_query = "SELECT id, study_type, body_part_region, date_diagnosed FROM diagnostics WHERE patient_id = ?";
        $diag_stmt = $conn->prepare($diag_query);
        $diag_stmt->bind_param("i", $patient_id);
        $diag_stmt->execute();
        $diag_result = $diag_stmt->get_result();
        while ($row = $diag_result->fetch_assoc()) {
            $auto_billing_items[] = [
                'id' => 'auto_diag_' . $row['id'],
                'patient_id' => $patient_id,
                'record_type' => 'diagnostic',
                'record_id' => $row['id'],
                'item_description' => $row['study_type'] . ' - ' . $row['body_part_region'],
                'quantity' => 1,
                'unit_cost' => $prices['diagnostic'],
                'total_cost' => $prices['diagnostic'],
                'date_billed' => $row['date_diagnosed'] ?: date('Y-m-d'),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'is_auto_generated' => true
            ];
        }
    }

    // Check and query surgeries
    $surg_count = $conn->prepare("SELECT COUNT(*) as count FROM surgeries WHERE patient_id = ?");
    $surg_count->bind_param("i", $patient_id);
    $surg_count->execute();
    if ($surg_count->get_result()->fetch_assoc()['count'] > 0) {
        $surg_query = "SELECT id, procedure_name, date_surgery FROM surgeries WHERE patient_id = ?";
        $surg_stmt = $conn->prepare($surg_query);
        $surg_stmt->bind_param("i", $patient_id);
        $surg_stmt->execute();
        $surg_result = $surg_stmt->get_result();
        while ($row = $surg_result->fetch_assoc()) {
            $auto_billing_items[] = [
                'id' => 'auto_surg_' . $row['id'],
                'patient_id' => $patient_id,
                'record_type' => 'surgery',
                'record_id' => $row['id'],
                'item_description' => $row['procedure_name'],
                'quantity' => 1,
                'unit_cost' => $prices['surgery'],
                'total_cost' => $prices['surgery'],
                'date_billed' => $row['date_surgery'] ?: date('Y-m-d'),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'is_auto_generated' => true
            ];
        }
    }

    // Check and query treatment plans
    $tp_count = $conn->prepare("SELECT COUNT(*) as count FROM treatment_plans WHERE patient_id = ?");
    $tp_count->bind_param("i", $patient_id);
    $tp_count->execute();
    if ($tp_count->get_result()->fetch_assoc()['count'] > 0) {
        $tp_query = "SELECT id, plan, date_started FROM treatment_plans WHERE patient_id = ?";
        $tp_stmt = $conn->prepare($tp_query);
        $tp_stmt->bind_param("i", $patient_id);
        $tp_stmt->execute();
        $tp_result = $tp_stmt->get_result();
        while ($row = $tp_result->fetch_assoc()) {
            $auto_billing_items[] = [
                'id' => 'auto_tp_' . $row['id'],
                'patient_id' => $patient_id,
                'record_type' => 'treatment_plan',
                'record_id' => $row['id'],
                'item_description' => substr($row['plan'], 0, 100) . (strlen($row['plan']) > 100 ? '...' : ''),
                'quantity' => 1,
                'unit_cost' => $prices['treatment_plan'],
                'total_cost' => $prices['treatment_plan'],
                'date_billed' => $row['date_started'] ?: date('Y-m-d'),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'is_auto_generated' => true
            ];
        }
    }

    // Check and query lab results
    $lab_count = $conn->prepare("SELECT COUNT(*) as count FROM lab_results WHERE patient_id = ?");
    $lab_count->bind_param("i", $patient_id);
    $lab_count->execute();
    if ($lab_count->get_result()->fetch_assoc()['count'] > 0) {
        $lab_query = "SELECT id, test_name, date_taken FROM lab_results WHERE patient_id = ?";
        $lab_stmt = $conn->prepare($lab_query);
        $lab_stmt->bind_param("i", $patient_id);
        $lab_stmt->execute();
        $lab_result = $lab_stmt->get_result();
        while ($row = $lab_result->fetch_assoc()) {
            $auto_billing_items[] = [
                'id' => 'auto_lab_' . $row['id'],
                'patient_id' => $patient_id,
                'record_type' => 'lab_result',
                'record_id' => $row['id'],
                'item_description' => $row['test_name'],
                'quantity' => 1,
                'unit_cost' => $prices['lab_result'],
                'total_cost' => $prices['lab_result'],
                'date_billed' => $row['date_taken'] ?: date('Y-m-d'),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'is_auto_generated' => true
            ];
        }
    }

    // Check and query progress notes
    $pn_count = $conn->prepare("SELECT COUNT(*) as count FROM progress_notes WHERE patient_id = ?");
    $pn_count->bind_param("i", $patient_id);
    $pn_count->execute();
    if ($pn_count->get_result()->fetch_assoc()['count'] > 0) {
        $pn_query = "SELECT id, focus, date_written FROM progress_notes WHERE patient_id = ?";
        $pn_stmt = $conn->prepare($pn_query);
        $pn_stmt->bind_param("i", $patient_id);
        $pn_stmt->execute();
        $pn_result = $pn_stmt->get_result();
        while ($row = $pn_result->fetch_assoc()) {
            $auto_billing_items[] = [
                'id' => 'auto_pn_' . $row['id'],
                'patient_id' => $patient_id,
                'record_type' => 'progress_notes',
                'record_id' => $row['id'],
                'item_description' => 'Progress Notes - ' . $row['focus'],
                'quantity' => 1,
                'unit_cost' => $prices['progress_notes'],
                'total_cost' => $prices['progress_notes'],
                'date_billed' => $row['date_written'] ?: date('Y-m-d'),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'is_auto_generated' => true
            ];
        }
    }

    // Check and query vitals
    $vit_count = $conn->prepare("SELECT COUNT(*) as count FROM vitals WHERE patient_id = ?");
    $vit_count->bind_param("i", $patient_id);
    $vit_count->execute();
    if ($vit_count->get_result()->fetch_assoc()['count'] > 0) {
        $vit_query = "SELECT id, date_taken FROM vitals WHERE patient_id = ?";
        $vit_stmt = $conn->prepare($vit_query);
        $vit_stmt->bind_param("i", $patient_id);
        $vit_stmt->execute();
        $vit_result = $vit_stmt->get_result();
        while ($row = $vit_result->fetch_assoc()) {
            $auto_billing_items[] = [
                'id' => 'auto_vit_' . $row['id'],
                'patient_id' => $patient_id,
                'record_type' => 'vital',
                'record_id' => $row['id'],
                'item_description' => 'Vital Signs Check',
                'quantity' => 1,
                'unit_cost' => $prices['vital'],
                'total_cost' => $prices['vital'],
                'date_billed' => $row['date_taken'] ?: date('Y-m-d'),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'is_auto_generated' => true
            ];
        }
    }

    // Check and query physical assessments
    $pa_count = $conn->prepare("SELECT COUNT(*) as count FROM physical_assessments WHERE patient_id = ?");
    $pa_count->bind_param("i", $patient_id);
    $pa_count->execute();
    if ($pa_count->get_result()->fetch_assoc()['count'] > 0) {
        $pa_query = "SELECT id, date_assessed FROM physical_assessments WHERE patient_id = ?";
        $pa_stmt = $conn->prepare($pa_query);
        $pa_stmt->bind_param("i", $patient_id);
        $pa_stmt->execute();
        $pa_result = $pa_stmt->get_result();
        while ($row = $pa_result->fetch_assoc()) {
            $auto_billing_items[] = [
                'id' => 'auto_pa_' . $row['id'],
                'patient_id' => $patient_id,
                'record_type' => 'physical_assessment',
                'record_id' => $row['id'],
                'item_description' => 'Physical Assessment',
                'quantity' => 1,
                'unit_cost' => $prices['physical_assessment'],
                'total_cost' => $prices['physical_assessment'],
                'date_billed' => $row['date_assessed'] ?: date('Y-m-d'),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
                'is_auto_generated' => true
            ];
        }
    }

    return $auto_billing_items;
}

// Generate auto billing items
$auto_billing_items = generateBillingItems($conn, $patient_id);

// Combine existing and auto-generated billing items
$all_billing_items = array_merge($billing_items, $auto_billing_items);

header('Content-Type: application/json');
echo json_encode([
    'patient' => $patient,
    'billing_items' => $all_billing_items
]);
?>
