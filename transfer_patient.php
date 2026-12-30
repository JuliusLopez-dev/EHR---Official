<?php
// Start session and check authentication first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit();
}

// Include required files AFTER session check
include "db.php";
include "audit_trail.php";

$page_title = "Transfer Patient";

// Get patient ID from URL
$patient_id = intval($_GET['patient_id'] ?? 0);
if ($patient_id <= 0) {
    header("Location: patients.php");
    exit();
}

// Handle transfer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['department'])) {
    $department = trim($_POST['department']);
    $identity_destination = trim($_POST['identity_destination'] ?? '');
    $reason_for_transfer = trim($_POST['reason_for_transfer'] ?? '');
    $transport_logistics = trim($_POST['transport_logistics'] ?? '');
    $safety_flags = trim($_POST['safety_flags'] ?? '');
    $notifications_communication = trim($_POST['notifications_communication'] ?? '');
    $pending_tasks_orders = trim($_POST['pending_tasks_orders'] ?? '');
    $equipment = trim($_POST['equipment'] ?? '');
    $belongings = trim($_POST['belongings'] ?? '');
    $transfer_timestamp = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("INSERT INTO patient_transfers (patient_id, department, identity_destination, reason_transfer, transport_logistics, safety_flags, notifications_communication, pending_tasks_orders, equipment, belongings, transfer_timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt && $stmt->bind_param("issssssssss", $patient_id, $department, $identity_destination, $reason_transfer, $transport_logistics, $safety_flags, $notifications_communication, $pending_tasks_orders, $equipment, $belongings, $transfer_timestamp) && $stmt->execute()) {
        // Log audit trail
        log_audit($conn, 'INSERT', 'patient_transfers', $stmt->insert_id, $patient_id, null, json_encode(['department' => $department, 'transfer_timestamp' => $transfer_timestamp]));
        $stmt->close();
        echo "<script>alert('Patient transferred to $department department successfully!'); window.location.href = 'patients.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error transferring patient. Please try again.');</script>";
    }
}

// Fetch patient details
$patient = null;
$stmt = $conn->prepare("SELECT * FROM patients WHERE id = ?");
if ($stmt && $stmt->bind_param("i", $patient_id) && $stmt->execute()) {
    $result = $stmt->get_result();
    $patient = $result->fetch_assoc();
    $stmt->close();
}

if (!$patient) {
    header("Location: patients.php");
    exit();
}

include "header.php";
?>

<style>
    body {
        background-color: #ffffff;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        padding-top: 5rem;
    }

    .btn-primary {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }
    .btn-primary:hover {
        background-color: var(--accent-color);
        border-color: var(--accent-color);
    }

    .card {
        border-radius: 0.75rem;
    }

    .department-btn {
        height: 120px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        font-size: 1.1rem;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    .department-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
</style>

<div class="container mt-4">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-arrow-right-circle me-2"></i>Transfer Patient</h5>
            <a href="patients.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-2"></i>Back to Patients
            </a>
        </div>
        <div class="card-body">
            <!-- Patient Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-person-fill me-2"></i>Patient Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>ID:</strong> <?php echo htmlspecialchars($patient['id']); ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Name:</strong> <?php echo htmlspecialchars($patient['fullname']); ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Age:</strong> <?php echo htmlspecialchars($patient['age'] ?: 'N/A'); ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Gender:</strong> <?php echo htmlspecialchars($patient['gender'] ?: 'N/A'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Department Selection -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-building me-2"></i>Select Department</h6>
                </div>
                <div class="card-body">
                    <form id="departmentForm" method="POST" style="display:none;">
                        <input type="hidden" name="department" id="departmentInput">
                        <input type="hidden" name="identity_destination" id="hidden_identity_destination">
                        <input type="hidden" name="reason_transfer" id="hidden_reason_transfer">
                        <input type="hidden" name="transport_logistics" id="hidden_transport_logistics">
                        <input type="hidden" name="safety_flags" id="hidden_safety_flags">
                        <input type="hidden" name="notifications_communication" id="hidden_notifications_communication">
                        <input type="hidden" name="pending_tasks_orders" id="hidden_pending_tasks_orders">
                        <input type="hidden" name="equipment" id="hidden_equipment">
                        <input type="hidden" name="belongings" id="hidden_belongings">
                    </form>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <button class="btn btn-outline-primary department-btn w-100" onclick="transferToDepartment('Emergency')">
                                <i class="bi bi-exclamation-triangle-fill fs-2 mb-2"></i>
                                Emergency
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-danger department-btn w-100" onclick="transferToDepartment('Cardiology')">
                                <i class="bi bi-heart-fill fs-2 mb-2"></i>
                                Cardiology
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-info department-btn w-100" onclick="transferToDepartment('Neurology')">
                                <i class="bi bi-brain fs-2 mb-2"></i>
                                Neurology
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-success department-btn w-100" onclick="transferToDepartment('Pediatrics')">
                                <i class="bi bi-person-standing fs-2 mb-2"></i>
                                Pediatrics
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-warning department-btn w-100" onclick="transferToDepartment('Orthopedics')">
                                <i class="bi bi-bone fs-2 mb-2"></i>
                                Orthopedics
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-secondary department-btn w-100" onclick="transferToDepartment('Gynecology')">
                                <i class="bi bi-gender-female fs-2 mb-2"></i>
                                Gynecology
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-dark department-btn w-100" onclick="transferToDepartment('Surgery')">
                                <i class="bi bi-scissors fs-2 mb-2"></i>
                                Surgery
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-primary department-btn w-100" onclick="transferToDepartment('ICU')">
                                <i class="bi bi-hospital fs-2 mb-2"></i>
                                ICU
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-info department-btn w-100" onclick="transferToDepartment('Radiology')">
                                <i class="bi bi-x-ray fs-2 mb-2"></i>
                                Radiology
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-success department-btn w-100" onclick="transferToDepartment('Oncology')">
                                <i class="bi bi-shield-plus fs-2 mb-2"></i>
                                Oncology
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-danger department-btn w-100" onclick="transferToDepartment('Psychiatry')">
                                <i class="bi bi-person-heart fs-2 mb-2"></i>
                                Psychiatry
                            </button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-outline-warning department-btn w-100" onclick="transferToDepartment('Dermatology')">
                                <i class="bi bi-hand-index-thumb fs-2 mb-2"></i>
                                Dermatology
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Transfer Form Modal -->
<div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="transferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="transferModalLabel">
                    <i class="bi bi-arrow-right-circle me-2"></i>Transfer Patient to <span id="selectedDepartment"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="transferForm">
                    <div class="mb-3">
                        <label for="identity_destination" class="form-label">
                            <strong>Identity & Destination:</strong> Where is the patient going and who is being transferred?
                        </label>
                        <textarea class="form-control" id="identity_destination" name="identity_destination" rows="2" placeholder="Enter patient destination and identity details"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="reason_transfer" class="form-label">
                            <strong>Reason for Transfer:</strong> Why is the patient being transferred?
                        </label>
                        <textarea class="form-control" id="reason_transfer" name="reason_transfer" rows="2" placeholder="Enter reason for transfer"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="transport_logistics" class="form-label">
                            <strong>Transport Logistics:</strong> How will the patient be transported?
                        </label>
                        <textarea class="form-control" id="transport_logistics" name="transport_logistics" rows="2" placeholder="Enter transport details"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="safety_flags" class="form-label">
                            <strong>Safety Flags:</strong> Are there any risks or safety concerns?
                        </label>
                        <textarea class="form-control" id="safety_flags" name="safety_flags" rows="2" placeholder="Enter any safety concerns"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="notifications_communication" class="form-label">
                            <strong>Notifications & Communication:</strong> Who has been informed about the transfer?
                        </label>
                        <textarea class="form-control" id="notifications_communication" name="notifications_communication" rows="2" placeholder="Enter notification details"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="pending_tasks_orders" class="form-label">
                            <strong>Pending Tasks or Orders:</strong> What tasks or orders still need completion?
                        </label>
                        <textarea class="form-control" id="pending_tasks_orders" name="pending_tasks_orders" rows="2" placeholder="Enter pending tasks or orders"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="equipment" class="form-label">
                            <strong>Equipment:</strong> What equipment is needed or transferred with the patient?
                        </label>
                        <textarea class="form-control" id="equipment" name="equipment" rows="2" placeholder="Enter equipment details"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="belongings" class="form-label">
                            <strong>Belongings:</strong> What personal belongings are being transferred?
                        </label>
                        <textarea class="form-control" id="belongings" name="belongings" rows="2" placeholder="Enter personal belongings"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitTransfer()">Transfer Patient</button>
            </div>
        </div>
    </div>
</div>

<script>
function transferToDepartment(department) {
    document.getElementById('selectedDepartment').textContent = department;
    document.getElementById('departmentInput').value = department;
    var modal = new bootstrap.Modal(document.getElementById('transferModal'));
    modal.show();
}

function submitTransfer() {
    // Collect form data
    document.getElementById('hidden_identity_destination').value = document.getElementById('identity_destination').value;
    document.getElementById('hidden_reason_transfer').value = document.getElementById('reason_transfer').value;
    document.getElementById('hidden_transport_logistics').value = document.getElementById('transport_logistics').value;
    document.getElementById('hidden_safety_flags').value = document.getElementById('safety_flags').value;
    document.getElementById('hidden_notifications_communication').value = document.getElementById('notifications_communication').value;
    document.getElementById('hidden_pending_tasks_orders').value = document.getElementById('pending_tasks_orders').value;
    document.getElementById('hidden_equipment').value = document.getElementById('equipment').value;
    document.getElementById('hidden_belongings').value = document.getElementById('belongings').value;

    // Submit the form
    document.getElementById('departmentForm').submit();
}
</script>

<?php include "footer.php"; ?>
