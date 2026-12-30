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

// Function to archive patients whose discharge time has passed
function archive_discharged_patients($conn) {
    $current_datetime = date('Y-m-d H:i:s');

    // Find patients with discharge plans where discharge date/time has passed
    $query = "
        SELECT p.*, dp.discharge_date, dp.discharge_time, dp.discharged_by
        FROM patients p
        INNER JOIN discharge_plans dp ON p.id = dp.patient_id
        WHERE STR_TO_DATE(CONCAT(dp.discharge_date, ' ', COALESCE(dp.discharge_time, '23:59:59')), '%Y-%m-%d %H:%i:%s') <= NOW()
        ORDER BY dp.discharge_date DESC, dp.discharge_time DESC
    ";

    $stmt = $conn->prepare($query);
    if ($stmt && $stmt->execute()) {
        $result = $stmt->get_result();
        $archived_count = 0;

        while ($patient = $result->fetch_assoc()) {
            // Insert into archived_patients
            $insert_stmt = $conn->prepare("
                INSERT INTO archived_patients (
                    original_patient_id, fullname, dob, age, gender, religion, marital_status,
                    occupation, primary_contact, secondary_contact, email_address,
                    street_address, city, state, zip_code, contact_name, contact_phone,
                    relationship, insurance_provider, policy_number, group_number,
                    pt_image, discharge_date, discharge_time, discharged_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if ($insert_stmt && $insert_stmt->bind_param(
                "sssssssssssssssssssssssss",
                $patient['id'], $patient['fullname'], $patient['dob'], $patient['age'],
                $patient['gender'], $patient['religion'], $patient['marital_status'],
                $patient['occupation'], $patient['primary_contact'], $patient['secondary_contact'],
                $patient['email_address'], $patient['street_address'], $patient['city'],
                $patient['state'], $patient['zip_code'], $patient['contact_name'],
                $patient['contact_phone'], $patient['relationship'], $patient['insurance_provider'],
                $patient['policy_number'], $patient['group_number'], $patient['pt_image'],
                $patient['discharge_date'], $patient['discharge_time'], $patient['discharged_by']
            ) && $insert_stmt->execute()) {

                // Delete from patients table
                $delete_stmt = $conn->prepare("DELETE FROM patients WHERE id = ?");
                if ($delete_stmt && $delete_stmt->bind_param("i", $patient['id']) && $delete_stmt->execute()) {
                    // Delete from discharge_plans table
                    $delete_dp_stmt = $conn->prepare("DELETE FROM discharge_plans WHERE patient_id = ?");
                    if ($delete_dp_stmt && $delete_dp_stmt->bind_param("i", $patient['id']) && $delete_dp_stmt->execute()) {
                        $archived_count++;
                        // Log audit trail
                        log_audit($conn, 'ARCHIVE', 'patients', $patient['id'], $patient['id'], json_encode($patient), null);
                    }
                    $delete_dp_stmt->close();
                }
                $delete_stmt->close();
            }
            $insert_stmt->close();
        }
        $stmt->close();
        return $archived_count;
    }
    return 0;
}

// Automatic archiving is handled separately

$page_title = "Discharge Plan";
$msg = "";
$error = "";

// Get patient ID from URL
$patient_id = intval($_GET['patient_id'] ?? 0);

// Handle discharge plan submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_discharge_plan'])) {
    $patient_id = intval($_POST['patient_id']);
    $discharge_summary = trim($_POST['discharge_summary'] ?? '');
    $medications = trim($_POST['medications'] ?? '');
    $follow_up_instructions = trim($_POST['follow_up_instructions'] ?? '');
    $discharge_date = trim($_POST['discharge_date'] ?? '');
    $discharge_time = trim($_POST['discharge_time'] ?? '');
    $discharged_by = trim($_POST['discharged_by'] ?? '');
    $special_instructions = trim($_POST['special_instructions'] ?? '');

    if (empty($patient_id) || empty($discharge_summary) || empty($discharge_date) || empty($discharged_by)) {
        $error = "Please fill in all required fields.";
    } else {
        // If discharge time is not provided, use current time
        if (empty($discharge_time)) {
            $discharge_time = date('H:i:s');
        }

        // Check if patient already has a discharge plan
        $check_stmt = $conn->prepare("SELECT id FROM discharge_plans WHERE patient_id = ?");
        if ($check_stmt && $check_stmt->bind_param("i", $patient_id) && $check_stmt->execute()) {
            $check_result = $check_stmt->get_result();
            if ($check_result->num_rows > 0) {
                $error = "There's an existing discharge plan for this patient. Multiple discharge plans are not allowed.";
            } else {
                $stmt = $conn->prepare("INSERT INTO discharge_plans (patient_id, discharge_summary, medications, follow_up_instructions, discharge_date, discharge_time, discharged_by, special_instructions) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt && $stmt->bind_param("isssssss", $patient_id, $discharge_summary, $medications, $follow_up_instructions, $discharge_date, $discharge_time, $discharged_by, $special_instructions) && $stmt->execute()) {
                    // Log audit trail
                    log_audit($conn, 'INSERT', 'discharge_plans', $stmt->insert_id, $patient_id, null, json_encode(['discharge_date' => $discharge_date, 'discharged_by' => $discharged_by]));
                    $stmt->close();
                    $msg = "Discharge plan created successfully!";
                } else {
                    $error = "Error creating discharge plan. Please try again.";
                }
            }
            $check_stmt->close();
        } else {
            $error = "Error checking existing discharge plans. Please try again.";
        }
    }
}

// Handle archive all request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive_all'])) {
    $archived_count = archive_discharged_patients($conn);
    if ($archived_count > 0) {
        $msg = "$archived_count patient(s) have been archived successfully.";
    } else {
        $msg = "No patients were eligible for archiving at this time.";
    }
}

// Handle AJAX request for discharge plan details
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_discharge_plan') {
    $plan_id = intval($_GET['id'] ?? 0);

    if ($plan_id > 0) {
        $stmt = $conn->prepare("
            SELECT dp.*, p.fullname as patient_name, p.id as patient_id
            FROM discharge_plans dp
            JOIN patients p ON dp.patient_id = p.id
            WHERE dp.id = ?
        ");
        if ($stmt && $stmt->bind_param("i", $plan_id) && $stmt->execute()) {
            $result = $stmt->get_result();
            $plan = $result->fetch_assoc();
            $stmt->close();

            if ($plan) {
                header('Content-Type: application/json');
                echo json_encode($plan);
                exit();
            }
        }
    }

    header('Content-Type: application/json');
    echo json_encode(['error' => 'Discharge plan not found']);
    exit();
}

// Fetch patient details if patient_id is provided
$patient = null;
if ($patient_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM patients WHERE id = ?");
    if ($stmt && $stmt->bind_param("i", $patient_id) && $stmt->execute()) {
        $result = $stmt->get_result();
        $patient = $result->fetch_assoc();
        $stmt->close();
    }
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

    .form-label {
        font-weight: 600;
        color: #495057;
    }

    .form-control, .form-select {
        border-radius: 0.5rem;
        border: 1px solid #ced4da;
    }
    .form-control:focus, .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
</style>

<div class="container mt-4">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-clipboard-check me-2"></i>Discharge Plan Management</h5>
            <a href="patients.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-2"></i>Back to Patients
            </a>
        </div>
        <div class="card-body">
            <!-- Success/Error Messages -->
            <?php if ($msg): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($msg); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Patient Selection and Discharge Plan Form -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Create Discharge Plan</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="create_discharge_plan" value="1">
                        <div class="mb-3">
                            <label for="patient_id" class="form-label">Select Patient <span class="text-danger">*</span></label>
                            <select class="form-select" id="patient_id" name="patient_id" required>
                                <option value="">Choose a patient...</option>
                                <?php
                                $patients_result = $conn->query("SELECT id, fullname FROM patients ORDER BY fullname");
                                if ($patients_result && $patients_result->num_rows > 0) {
                                    while ($p = $patients_result->fetch_assoc()) {
                                        $selected = ($patient_id == $p['id']) ? 'selected' : '';
                                        echo "<option value='" . htmlspecialchars($p['id']) . "' $selected>" . htmlspecialchars($p['fullname']) . " (ID: " . htmlspecialchars($p['id']) . ")</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="discharge_date" class="form-label">Discharge Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="discharge_date" name="discharge_date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="discharge_time" class="form-label">Discharge Time</label>
                                <input type="time" class="form-control" id="discharge_time" name="discharge_time">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="discharged_by" class="form-label">Discharged By <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="discharged_by" name="discharged_by" placeholder="Enter name of healthcare professional" required>
                        </div>
                        <div class="mb-3">
                            <label for="discharge_summary" class="form-label">Discharge Summary <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="discharge_summary" name="discharge_summary" rows="4" placeholder="Enter a summary of the patient's condition, treatment received, and current status" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="medications" class="form-label">Medications</label>
                            <textarea class="form-control" id="medications" name="medications" rows="4" placeholder="List all medications to be continued at home, including dosages and instructions"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="follow_up_instructions" class="form-label">Follow-up Instructions</label>
                            <textarea class="form-control" id="follow_up_instructions" name="follow_up_instructions" rows="4" placeholder="Enter follow-up appointments, monitoring requirements, and any other instructions"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="special_instructions" class="form-label">Special Instructions</label>
                            <textarea class="form-control" id="special_instructions" name="special_instructions" rows="3" placeholder="Enter any special care instructions, dietary restrictions, activity limitations, etc."></textarea>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary" onclick="return confirmDischargePlan()">
                                <i class="bi bi-check-circle me-2"></i>Create Discharge Plan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Archive All Button -->
            <div class="d-flex justify-content-center mt-3">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="archive_all" value="1">
                    <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to archive all patients whose discharge time has passed? This action cannot be undone.')">
                        <i class="bi bi-archive me-2"></i>Archive All Eligible Patients
                    </button>
                </form>
            </div>

            <!-- Existing Discharge Plans -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-list-check me-2"></i>Existing Discharge Plans</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Discharge Date</th>
                                    <th>Discharged By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $discharge_result = $conn->query("
                                SELECT dp.*, p.fullname as patient_name
                                FROM discharge_plans dp
                                JOIN patients p ON dp.patient_id = p.id
                                ORDER BY dp.created_at DESC
                                LIMIT 10
                            ");
                            if ($discharge_result && $discharge_result->num_rows > 0):
                                while ($dp = $discharge_result->fetch_assoc()):
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($dp['id']); ?></td>
                                    <td><?php echo htmlspecialchars($dp['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($dp['discharge_date']); ?></td>
                                    <td><?php echo htmlspecialchars($dp['discharged_by']); ?></td>
                                    <td>
                                        <button class="btn btn-outline-info btn-sm" onclick="viewDischargePlan(<?php echo $dp['id']; ?>)">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No discharge plans found.</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Discharge Plan View Modal -->
<div class="modal fade" id="dischargePlanModal" tabindex="-1" aria-labelledby="dischargePlanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dischargePlanModalLabel">Discharge Plan Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="dischargePlanContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewDischargePlan(id) {
    // Show loading message
    document.getElementById('dischargePlanContent').innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Loading discharge plan details...</p></div>';

    // Show modal
    var modal = new bootstrap.Modal(document.getElementById('dischargePlanModal'));
    modal.show();

    // Make AJAX call to get discharge plan details
    fetch('discharge_plan.php?action=get_discharge_plan&id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                document.getElementById('dischargePlanContent').innerHTML = '<div class="alert alert-danger">' + data.error + '</div>';
            } else {
                // Format the discharge plan details
                let content = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-person-fill me-2"></i>Patient Information</h6>
                            <p><strong>Patient:</strong> ${data.patient_name} (ID: ${data.patient_id})</p>
                            <p><strong>Discharge Date:</strong> ${data.discharge_date}</p>
                            <p><strong>Discharge Time:</strong> ${data.discharge_time || 'Not specified'}</p>
                            <p><strong>Discharged By:</strong> ${data.discharged_by}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-calendar-event me-2"></i>Plan Details</h6>
                            <p><strong>Created:</strong> ${new Date(data.created_at).toLocaleString()}</p>
                            <p><strong>Last Updated:</strong> ${new Date(data.updated_at).toLocaleString()}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-primary"><i class="bi bi-file-text me-2"></i>Discharge Summary</h6>
                            <p>${data.discharge_summary.replace(/\n/g, '<br>')}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-capsule me-2"></i>Medications</h6>
                            <p>${data.medications ? data.medications.replace(/\n/g, '<br>') : 'No medications specified'}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-clipboard-check me-2"></i>Follow-up Instructions</h6>
                            <p>${data.follow_up_instructions ? data.follow_up_instructions.replace(/\n/g, '<br>') : 'No follow-up instructions specified'}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-primary"><i class="bi bi-exclamation-triangle me-2"></i>Special Instructions</h6>
                            <p>${data.special_instructions ? data.special_instructions.replace(/\n/g, '<br>') : 'No special instructions specified'}</p>
                        </div>
                    </div>
                `;
                document.getElementById('dischargePlanContent').innerHTML = content;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('dischargePlanContent').innerHTML = '<div class="alert alert-danger">Error loading discharge plan details. Please try again.</div>';
        });
}

// Confirmation function for discharge plan creation
function confirmDischargePlan() {
    return confirm('Are you sure you want to create this Discharge Plan? Once completed, this activity cannot be reversed.');
}

// Auto-dismiss alerts
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            const bsAlert = new bootstrap.Alert(alert);
            if (bsAlert) bsAlert.close();
        });
    }, 5000);
});
</script>

<?php include "footer.php"; ?>
