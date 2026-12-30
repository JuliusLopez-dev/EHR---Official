<?php
// Start session and check authentication first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    if (isset($_GET['action'])) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Session expired. Please login again.']);
        exit();
    } else {
        header("Location: index.php");
        exit();
}

}

include "db.php";
include "audit_trail.php";

// Handle AJAX request for archived patient details BEFORE including header
if (isset($_GET['action']) && $_GET['action'] === 'get_archived_patient') {
    // Enable error reporting for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 0); // Don't display errors in output
    ini_set('log_errors', 1);
    ini_set('error_log', 'php_errors.log');

    try {
        // Check database connection
        if ($conn->connect_error) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
            exit();
        }

        $patient_id = intval($_GET['id'] ?? 0);

        if ($patient_id > 0) {
            $stmt = $conn->prepare("SELECT * FROM archived_patients WHERE id = ?");
            if ($stmt && $stmt->bind_param("i", $patient_id) && $stmt->execute()) {
                $result = $stmt->get_result();
                $patient = $result->fetch_assoc();
                $stmt->close();

                if ($patient) {
                    header('Content-Type: application/json');
                    echo json_encode($patient);
                    exit();
                } else {
                    header('Content-Type: application/json');
                    echo json_encode(['error' => 'No patient data found for ID: ' . $patient_id]);
                    exit();
                }
            } else {
                $error = $conn->error ?: 'Unknown database error';
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Database query failed: ' . $error]);
                exit();
            }
        } else {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Invalid patient ID: ' . $_GET['id']]);
            exit();
        }

        header('Content-Type: application/json');
        echo json_encode(['error' => 'Archived patient not found']);
        exit();
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Exception occurred: ' . $e->getMessage()]);
        exit();
    }
}

$page_title = "Archived Patients";
$msg = "";
$error = "";

// Function to archive patients whose discharge time has passed
function archive_discharged_patients($conn) {
    $current_datetime = date('Y-m-d H:i:s');
    $current_date = date('Y-m-d');
    $current_time = date('H:i:s');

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
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if ($insert_stmt && $insert_stmt->bind_param(
                "ssssssssssssssssssssssss",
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

// Run archiving process automatically on page load
$archived_count = archive_discharged_patients($conn);
if ($archived_count > 0) {
    $msg = "$archived_count patient(s) have been automatically archived.";
}

// Manual trigger still available
if (isset($_GET['run_archive'])) {
    $additional_count = archive_discharged_patients($conn);
    if ($additional_count > 0) {
        $msg = "$additional_count additional patient(s) have been archived.";
    } else {
        $msg = "No additional patients to archive at this time.";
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

    .table-responsive {
        border-radius: 0.5rem;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
</style>

<div class="container mt-4">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-archive me-2"></i>Archived Patients</h5>
            <a href="patients.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-2"></i>Back to Active Patients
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

            <!-- Archived Patients List -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-list-check me-2"></i>Archived Patients</h6>
                </div>
                <div class="card-body">
                    <!-- Search bar -->
                    <div class="mb-3">
                        <div class="input-group rounded" style="max-width: 400px;">
                            <input type="search" id="archivedPatientSearch" class="form-control rounded" placeholder="search archived patient name or ID" aria-label="Search" aria-describedby="search-addon" />
                            <span class="input-group-text border-0" id="search-addon" style="background: transparent;">
                                <i class="bi bi-search"></i>
                            </span>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="archivedPatientsTable">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Original ID</th>
                                    <th>Name</th>
                                    <th>DOB</th>
                                    <th>Age</th>
                                    <th>Gender</th>
                                    <th>Contact</th>
                                    <th>Discharge Date</th>
                                    <th>Discharge Time</th>
                                    <th>Archived Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $res = $conn->query("SELECT * FROM archived_patients ORDER BY archived_date DESC");
                            if ($res && $res->num_rows > 0):
                                while ($r = $res->fetch_assoc()):
                            ?>
                                <tr>
                                    <td class="archived-id"><?php echo htmlspecialchars($r['id']); ?></td>
                                    <td><?php echo htmlspecialchars($r['original_patient_id']); ?></td>
                                    <td class="archived-name"><?php echo htmlspecialchars($r['fullname']); ?></td>
                                    <td><?php echo htmlspecialchars($r['dob'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($r['age'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($r['gender'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($r['primary_contact'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($r['discharge_date'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($r['discharge_time'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($r['archived_date']); ?></td>
                                    <td>
                                        <button class="btn btn-outline-info btn-sm" onclick="viewArchivedPatient(<?php echo $r['id']; ?>)">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="11" class="text-center text-muted">No archived patients found.</td>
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

<!-- Archived Patient View Modal -->
<div class="modal fade" id="archivedPatientModal" tabindex="-1" aria-labelledby="archivedPatientModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="archivedPatientModalLabel">Archived Patient Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="archivedPatientContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewArchivedPatient(id) {
    // Show loading message
    document.getElementById('archivedPatientContent').innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Loading archived patient details...</p></div>';

    // Show modal
    var modal = new bootstrap.Modal(document.getElementById('archivedPatientModal'));
    modal.show();

    // Make AJAX call to get archived patient details
    fetch('archived_patients.php?action=get_archived_patient&id=' + id, { credentials: 'include' })
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                document.getElementById('archivedPatientContent').innerHTML = '<div class="alert alert-danger">' + data.error + '</div>';
            } else {
                // Format the archived patient details
                let content = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-person-fill me-2"></i>Patient Information</h6>
                            <p><strong>Archived ID:</strong> ${data.id}</p>
                            <p><strong>Original Patient ID:</strong> ${data.original_patient_id}</p>
                            <p><strong>Full Name:</strong> ${data.fullname || 'N/A'}</p>
                            <p><strong>Date of Birth:</strong> ${data.dob || 'N/A'}</p>
                            <p><strong>Age:</strong> ${data.age != null ? data.age : 'N/A'}</p>
                            <p><strong>Gender:</strong> ${data.gender || 'N/A'}</p>
                            <p><strong>Religion:</strong> ${data.religion || 'N/A'}</p>
                            <p><strong>Marital Status:</strong> ${data.marital_status || 'N/A'}</p>
                            <p><strong>Occupation:</strong> ${data.occupation || 'N/A'}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-calendar-event me-2"></i>Discharge & Archive Info</h6>
                            <p><strong>Discharge Date:</strong> ${data.discharge_date || 'N/A'}</p>
                            <p><strong>Discharge Time:</strong> ${data.discharge_time || 'N/A'}</p>
                            <p><strong>Discharged By:</strong> ${data.discharged_by || 'N/A'}</p>
                            <p><strong>Archived Date:</strong> ${data.archived_date ? new Date(data.archived_date).toLocaleString() : 'N/A'}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-telephone me-2"></i>Contact Information</h6>
                            <p><strong>Primary Contact:</strong> ${data.primary_contact || 'N/A'}</p>
                            <p><strong>Secondary Contact:</strong> ${data.secondary_contact || 'N/A'}</p>
                            <p><strong>Email:</strong> ${data.email_address || 'N/A'}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-geo-alt me-2"></i>Address</h6>
                            <p><strong>Street:</strong> ${data.street_address || 'N/A'}</p>
                            <p><strong>City:</strong> ${data.city || 'N/A'}</p>
                            <p><strong>State:</strong> ${data.state || 'N/A'}</p>
                            <p><strong>Zip Code:</strong> ${data.zip_code || 'N/A'}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-person-plus me-2"></i>Emergency Contact</h6>
                            <p><strong>Name:</strong> ${data.contact_name || 'N/A'}</p>
                            <p><strong>Phone:</strong> ${data.contact_phone || 'N/A'}</p>
                            <p><strong>Relationship:</strong> ${data.relationship || 'N/A'}</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary"><i class="bi bi-shield-check me-2"></i>Insurance</h6>
                            <p><strong>Provider:</strong> ${data.insurance_provider || 'N/A'}</p>
                            <p><strong>Policy Number:</strong> ${data.policy_number || 'N/A'}</p>
                            <p><strong>Group Number:</strong> ${data.group_number || 'N/A'}</p>
                        </div>
                    </div>
                `;
                document.getElementById('archivedPatientContent').innerHTML = content;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('archivedPatientContent').innerHTML = '<div class="alert alert-danger">Error loading archived patient details. Please try again.</div>';
        });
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

    // Live search filter for archived patients
    const searchInput = document.getElementById('archivedPatientSearch');
    const table = document.getElementById('archivedPatientsTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

    searchInput.addEventListener('input', function() {
        const filter = this.value.toLowerCase();

        Array.from(rows).forEach(row => {
            const nameCell = row.querySelector('.archived-name');
            const idCell = row.querySelector('.archived-id');
            let showRow = false;

            if (nameCell) {
                const nameText = nameCell.textContent.toLowerCase();
                if (nameText.indexOf(filter) > -1) {
                    showRow = true;
                }
            }

            if (idCell) {
                const idText = idCell.textContent.toLowerCase();
                if (idText.indexOf(filter) > -1) {
                    showRow = true;
                }
            }

            row.style.display = showRow ? '' : 'none';
        });
    });
});
</script>

<?php include "footer.php"; ?>
