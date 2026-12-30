<?php
echo '<link rel="icon" href="IMAGES/aurora.png" type="image/png">';
?>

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

$page_title = "Medical Summary";
$msg = "";

// CSRF token for security
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include "header.php";
?>

<style>
    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #e2e8f0 100%);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        padding-top: 5rem;
        color: #374151;
        min-height: 100vh;
    }

    .summary-header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        padding: 2.85rem 0;
        margin-top:1.25rem;
        margin-bottom: 2rem;
        border-radius: 12px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .summary-title {
        font-size: 2.25rem;
        font-weight: 800;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin: 0 0 0 4rem;
        letter-spacing: -0.025em;
    }

    .summary-subtitle {
        color: #6b7280;
        font-size: 1rem;
        margin: 0.5rem 0 0 4rem;
        font-weight: 500;
    }

    .patient-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }

    .patient-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
        border-color: rgba(16, 185, 129, 0.3);
    }

    .patient-header {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        padding: 1.5rem;
        position: relative;
        overflow: hidden;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .patient-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transition: left 0.5s;
    }

    .patient-card:hover .patient-header::before {
        left: 100%;
    }

    .patient-name {
        font-size: 1.25rem;
        font-weight: 700;
        margin: 0;
        position: relative;
        z-index: 1;
    }

    .patient-id {
        font-size: 0.875rem;
        opacity: 0.9;
        margin: 0.25rem 0 0 0;
        position: relative;
        z-index: 1;
    }

    .patient-body {
        padding: 1.5rem;
    }

    .patient-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .info-item {
        background: rgba(16, 185, 129, 0.05);
        padding: 0.75rem;
        border-radius: 8px;
        border-left: 3px solid #10b981;
    }

    .info-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.25rem;
    }

    .info-value {
        font-weight: 500;
        color: #374151;
        margin: 0;
    }

    .records-section {
        margin-top: 1.5rem;
    }

    .records-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
    }

    .records-title {
        font-size: 1rem;
        font-weight: 600;
        color:rgb(80, 79, 79);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .record-count {
        background: #10b981;
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .records-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
    }

    .record-card {
        background: rgba(249, 250, 251, 0.8);
        border: 1px solid rgba(229, 231, 235, 0.5);
        border-radius: 8px;
        padding: 1rem;
        transition: all 0.2s ease;
    }

    .record-card:hover {
        background: rgba(255, 255, 255, 0.9);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .record-type {
        font-size: 0.875rem;
        font-weight: 600;
        color: #10b981;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .record-details {
        font-size: 0.875rem;
        color:rgb(40, 42, 48);
        line-height: 0.4;
    }

    .record-detail {
        margin-bottom: 1.75rem;
    }

    .record-detail div {
        max-width: 300px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .patient-card.records-expanded .record-detail div {
        max-width: none;
        white-space: normal;
        overflow: visible;
        text-overflow: clip;
    }

    .record-detail:nth-child(n+4) {
        display: none;
    }

    .patient-card.records-expanded .record-detail:nth-child(n+4) {
        display: block;
    }

    .no-records {
        text-align: center;
        color: #9ca3af;
        font-style: italic;
        padding: 2rem;
        background: rgba(249, 250, 251, 0.5);
        border-radius: 8px;
        margin: 1rem 0;
    }

    .expand-btn {
        background: none;
        border: 1px solid #10b981;
        color: #10b981;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .expand-btn:hover {
        background: #10b981;
        color: white;
    }

    .print-btn {
        background: none;
        border: 1px solid #10b981;
        color: #10b981;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-right: 0.5rem;
    }

    .print-btn:hover {
        background: #10b981;
        color: white;
    }

    .table-select {
        border: 1px solid #10b981;
        color: #10b981;
        padding: 0.5rem;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 500;
        margin-right: 0.5rem;
        background: white;
        cursor: pointer;
    }

    .table-select:focus {
        outline: none;
        border-color: #059669;
    }

    .header-actions {
        display: flex;
        align-items: center;
    }

    .records-expanded .records-grid {
        grid-template-columns: 1fr;
    }

    .records-expanded .record-card {
        max-height: none;
    }

    .search-container {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        padding: 1.5rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .search-input {
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        padding: 0.75rem 1rem;
        font-size: 1rem;
        transition: all 0.3s ease;
        width: 100%;
        max-width: 400px;
    }

    .search-input:focus {
        outline: none;
        border-color: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    .stats-overview {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .stat-item {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        padding: 1rem;
        border-radius: 12px;
        text-align: center;
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .stat-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: #10b981;
        margin-bottom: 0.25rem;
    }

    .stat-label {
        font-size: 0.875rem;
        color: #6b7280;
        font-weight: 500;
        margin: 0;
    }

    @media (max-width: 768px) {
        .summary-title {
            font-size: 1.875rem;
        }

        .patient-info {
            grid-template-columns: 1fr;
        }

        .records-grid {
            grid-template-columns: 1fr;
        }

        .stats-overview {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    .fade-in {
        animation: fadeIn 0.6s ease-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .loading {
        text-align: center;
        padding: 2rem;
        color: #6b7280;
    }

    /* Blood Pressure Category Styles */
    .bp-critical-low { color: #dc3545; font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .bp-low-bp { color: #fd7e14; font-weight: bold; background: rgba(253, 126, 20, 0.1); padding: 2px 4px; border-radius: 4px; }
    .bp-normal { color: #28a745; font-weight: bold; background: rgba(40, 167, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .bp-elevated { color: #ffc107; font-weight: bold; background: rgba(255, 193, 7, 0.1); padding: 2px 4px; border-radius: 4px; }
    .bp-high-stage-1 { color: #e83e8c; font-weight: bold; background: rgba(232, 62, 140, 0.1); padding: 2px 4px; border-radius: 4px; }
    .bp-high-stage-2 { color:rgb(194, 67, 80); font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .bp-critical-high-crisis { color: #dc3545; font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }

    /* Department Color Styles */
    .dept-emergency { color: #007bff; font-weight: bold; }
    .dept-cardiology { color: #dc3545; font-weight: bold; }
    .dept-neurology { color: #0dcaf0; font-weight: bold; }
    .dept-pediatrics { color: #198754; font-weight: bold; }
    .dept-orthopedics { color: #ffc107; font-weight: bold; }
    .dept-gynecology { color: #6c757d; font-weight: bold; }
    .dept-surgery { color: #212529; font-weight: bold; }
    .dept-icu { color: #007bff; font-weight: bold; }
    .dept-radiology { color: #0dcaf0; font-weight: bold; }
    .dept-oncology { color: #198754; font-weight: bold; }
    .dept-psychiatry { color: #dc3545; font-weight: bold; }
    .dept-dermatology { color: #ffc107; font-weight: bold; }

    /* Respiratory Rate Category Styles */
    .rr-critical { color: #dc3545; font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .rr-low { color: #fd7e14; font-weight: bold; background: rgba(253, 126, 20, 0.1); padding: 2px 4px; border-radius: 4px; }
    .rr-normal { color: #28a745; font-weight: bold; background: rgba(40, 167, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .rr-high { color: #ffc107; font-weight: bold; background: rgba(255, 193, 7, 0.1); padding: 2px 4px; border-radius: 4px; }

    /* Heart Rate Category Styles */
    .hr-critical { color: #dc3545; font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .hr-low { color: #fd7e14; font-weight: bold; background: rgba(253, 126, 20, 0.1); padding: 2px 4px; border-radius: 4px; }
    .hr-normal { color: #28a745; font-weight: bold; background: rgba(40, 167, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .hr-high { color: #ffc107; font-weight: bold; background: rgba(255, 193, 7, 0.1); padding: 2px 4px; border-radius: 4px; }

    /* Oxygen Saturation Category Styles */
    .os-critical { color: #dc3545; font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .os-low-mild { color: #fd7e14; font-weight: bold; background: rgba(253, 126, 20, 0.1); padding: 2px 4px; border-radius: 4px; }
    .os-low-moderate { color: #ffc107; font-weight: bold; background: rgba(255, 193, 7, 0.1); padding: 2px 4px; border-radius: 4px; }
    .os-normal { color: #28a745; font-weight: bold; background: rgba(40, 167, 69, 0.1); padding: 2px 4px; border-radius: 4px; }

    /* Temperature Category Styles */
    .temp-hypothermia { color: #dc3545; font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .temp-below-normal { color: #fd7e14; font-weight: bold; background: rgba(253, 126, 20, 0.1); padding: 2px 4px; border-radius: 4px; }
    .temp-normal { color: #28a745; font-weight: bold; background: rgba(40, 167, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .temp-low-grade-fever { color: #ffc107; font-weight: bold; background: rgba(255, 193, 7, 0.1); padding: 2px 4px; border-radius: 4px; }
    .temp-fever { color: #e83e8c; font-weight: bold; background: rgba(232, 62, 140, 0.1); padding: 2px 4px; border-radius: 4px; }
    .temp-high-fever { color: #dc3545; font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }
    .temp-critical { color: #dc3545; font-weight: bold; background: rgba(220, 53, 69, 0.1); padding: 2px 4px; border-radius: 4px; }

    .temp-scale {
        display: inline-block;
        width: 60px;
        height: 6px;
        background: #e5e7eb;
        border-radius: 3px;
        margin-left: 8px;
        vertical-align: middle;
    }

    .temp-scale-fill {
        height: 100%;
        background: linear-gradient(to right, #dc3545 0%, #ffc107 50%, #28a745 100%);
        border-radius: 3px;
    }
</style>

<div class="container-fluid px-4 py-4">
    <!-- Header -->
    <div class="row mb-4 sum-header">
        <div class="col-12">
            <div class="summary-header">
                <h1 class="summary-title">Medical Summary</h1>
                <p class="summary-subtitle">Comprehensive overview of all patient medical records</p>
            </div>
        </div>
    </div>

    <!-- Search and Stats -->
    <div class="search-container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <input type="text" id="patientSearch" class="search-input" placeholder="Search patients by name or ID...">
            </div>
            <div class="col-md-4">
                <div class="stats-overview">
                    <?php
                    $total_patients = $conn->query("SELECT COUNT(*) as count FROM patients")->fetch_assoc()['count'];
                    $total_records = 0;
                    $tables = ['medical_history', 'medications', 'vitals', 'diagnostics', 'treatment_plans', 'lab_results', 'progress_notes'];
                    foreach ($tables as $table) {
                        $count = $conn->query("SELECT COUNT(*) as count FROM `$table`")->fetch_assoc()['count'];
                        $total_records += $count;
                    }
                    ?>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $total_patients; ?></div>
                        <p class="stat-label">Total Patients</p>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $total_records; ?></div>
                        <p class="stat-label">Medical Records</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Patients List -->
    <div id="patientsContainer">
        <div class="loading">
            <i class="bi bi-arrow-repeat fs-1 text-muted"></i>
            <p>Loading patient summaries...</p>
        </div>
    </div>
</div>

<!-- Transfer Details Modal -->
<div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="transferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="transferModalLabel">
                    <i class="bi bi-arrow-right-circle me-2"></i>Transfer Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="transferModalBody">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p>Loading transfer details...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('patientSearch');
    const patientsContainer = document.getElementById('patientsContainer');

    // Load patients data
    loadPatients();

    async function loadPatients() {
        try {
            const response = await fetch('get_patient_summaries.php');
            const patients = await response.json();
            renderPatients(patients);
        } catch (error) {
            console.error('Error loading patients:', error);
            patientsContainer.innerHTML = '<div class="alert alert-danger">Error loading patient data. Please try again.</div>';
        }
    }

    function getBPCategory(bpString) {
        if (!bpString) return '';
        // Extract numbers from the string, handling formats like "120/80" or "120/80 mmHg"
        const numbers = bpString.match(/\d+/g);
        if (!numbers || numbers.length < 2) return '';
        const systolic = parseInt(numbers[0]);
        const diastolic = parseInt(numbers[1]);
        if (isNaN(systolic) || isNaN(diastolic)) return '';
        if (systolic >= 180 && diastolic >= 120) return 'Critical High (Crisis)';
        if (systolic >= 140 && diastolic >= 90) return 'High Stage 2';
        if (systolic >= 130 && systolic <= 139 && diastolic >= 80 && diastolic <= 89) return 'High Stage 1';
        if (systolic >= 120 && systolic <= 129 && diastolic < 80) return 'Elevated';
        if (systolic >= 90 && systolic <= 120 && diastolic >= 60 && diastolic <= 80) return 'Normal';
        if (systolic < 90 || diastolic < 60) return 'Low BP';
        if (systolic < 80 || diastolic < 50) return 'Critical Low';
        return '';
    }

    function getRRCategory(rrString) {
        if (!rrString) return '';
        const rr = parseInt(rrString);
        if (isNaN(rr)) return '';
        if (rr < 8 || rr > 30) return 'Critical';
        if (rr < 12) return 'Low';
        if (rr > 20) return 'High';
        if (rr >= 12 && rr <= 20) return 'Normal';
        return '';
    }

    function getHRCategory(hrString) {
        if (!hrString) return '';
        const hr = parseInt(hrString);
        if (isNaN(hr)) return '';
        if (hr < 40 || hr > 130) return 'Critical';
        if (hr < 60) return 'Low';
        if (hr > 100) return 'High';
        if (hr >= 60 && hr <= 100) return 'Normal';
        return '';
    }

    function getO2SatCategory(o2String) {
        if (!o2String) return '';
        const o2 = parseInt(o2String);
        if (isNaN(o2)) return '';
        if (o2 <= 85) return 'Critical';
        if (o2 >= 86 && o2 <= 90) return 'Low (Moderate)';
        if (o2 >= 91 && o2 <= 94) return 'Low (Mild)';
        if (o2 >= 95 && o2 <= 100) return 'Normal';
        return '';
    }

    function getTempCategory(tempString) {
        if (!tempString) return '';
        const temp = parseFloat(tempString);
        if (isNaN(temp)) return '';
        if (temp < 35.0) return 'Hypothermia';
        if (temp >= 35.0 && temp <= 35.9) return 'Below Normal';
        if (temp >= 36.0 && temp <= 37.2) return 'Normal';
        if (temp >= 37.3 && temp <= 38.0) return 'Low-Grade Fever';
        if (temp >= 38.1 && temp <= 39.0) return 'Fever';
        if (temp >= 39.1 && temp <= 40.0) return 'High Fever';
        if (temp > 40.0) return 'Critical';
        return '';
    }

    function renderPatients(patients) {
        if (patients.length === 0) {
            patientsContainer.innerHTML = '<div class="no-records">No patients found.</div>';
            return;
        }

        const html = patients.map(patient => `
            <div class="patient-card fade-in" data-patient-id="${patient.id}" data-patient-name="${patient.fullname.toLowerCase()}">
                <div class="patient-header">
                    <div>
                    <h3 class="patient-name">${patient.fullname}${patient.latest_transfer ? ` (transferred to: <span class="dept-${patient.latest_transfer.department.toLowerCase()}">${patient.latest_transfer.department}</span>) <button class="btn btn-sm btn-outline-info ms-2" onclick="showTransferDetails(${patient.id})"><i class="bi bi-info-circle"></i> Current Transfer Details</button>` : ''}</h3>
                        <p class="patient-id">Patient ID: ${patient.id}</p>
                    </div>
                    <div class="header-actions">
                        <select class="table-select" id="tableSelect-${patient.id}">
                            <option value="all">All</option>
                            <option value="Physical Assessments">Physical Assessments</option>
                            <option value="Medical History">Medical History</option>
                            <option value="Medications">Medications</option>
                            <option value="Vital Signs">Vital Signs</option>
                            <option value="Diagnostics / Imaging">Diagnostics / Imaging</option>
                            <option value="Treatment Plans">Treatment Plans</option>
                            <option value="Lab Results">Lab Results</option>
                            <option value="Progress Notes">Progress Notes</option>
                            <option value="Surgeries">Surgeries</option>
                            <option value="Allergies">Allergies</option>
                        </select>
                        <button class="print-btn" onclick="printPatientSummary(${patient.id}, document.getElementById('tableSelect-${patient.id}').value)">
                            <i class="bi bi-printer"></i>
                            <span>Print Summary</span>
                        </button>
                    </div>
                </div>
                <div class="patient-body">
                    <div class="patient-info">
                        <div class="info-item">
                            <div class="info-label">Date of Birth</div>
                            <p class="info-value">${patient.dob || 'N/A'}</p>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Age</div>
                            <p class="info-value">${patient.age || 'N/A'}</p>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Gender</div>
                            <p class="info-value">${patient.gender || 'N/A'}</p>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Contact</div>
                            <p class="info-value">${patient.primary_contact || 'N/A'}</p>
                        </div>
                    </div>

                    <div class="records-section">
                        <div class="records-header">
                            <h4 class="records-title">
                                <i class="bi bi-clipboard-data"></i>
                                Medical Records
                            </h4>
                            <button class="expand-btn" onclick="toggleRecords(this)">
                                <i class="bi bi-chevron-down"></i>
                                <span>Expand</span>
                            </button>
                        </div>
                        <div class="records-grid">
                            ${renderMedicalRecords(patient.medical_records)}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        patientsContainer.innerHTML = html; 
    }

    function renderMedicalRecords(records) {
        const recordTypes = [
            { key: 'physical_assessments', title: 'Physical Assessments', icon: 'bi-journal-medical', fields: ['assessed_by', 'head_and_neck', 'cardiovascular', 'respiratory', 'Abdominal', 'neurological', 'musculoskeletal', 'skin', 'psychiatric', 'date_assessed'] },
            { key: 'medical_history', title: 'Medical History', icon: 'bi-journal-medical', fields: ['condition_name', 'status', 'date_recorded'] },
            { key: 'medications', title: 'Medications', icon: 'bi-capsule', fields: ['prescriber','medication','dose','start_date','notes','route','indication','status','patient_instructions','pharmacy_instructions', 'iv_date', 'iv_time', 'iv_fluid', 'flow_rate', 'time_ended'] },
            { key: 'vitals', title: 'Vital Signs', icon: 'bi-heart-pulse', fields: ['recorded_by', 'bp', 'respiratory_rate', 'hr', 'temp', 'height', 'weight', 'oxygen_saturation', 'pain_scale', 'date_taken', 'time_taken', 'general_appearance', 'BMI'] },
            { key: 'diagnostics', title: 'Diagnostics / Imaging', icon: 'bi-search', fields: ['study_type', 'body_part_region', 'study_description', 'clinical_indication', 'image_quality', 'order_by', 'performed_by', 'interpreted_by', 'imaging_facility', 'radiology_findings', 'impression_conclusion', 'recommendations', 'date_diagnosed'] },
            { key: 'treatment_plans', title: 'Treatment Plans', icon: 'bi-clipboard-check', fields: ['plan', 'intervention', 'problems', 'frequency', 'duration', 'order_by', 'assigned_to', 'date_started', 'date_ended', 'special_instructions', 'patient_education_provided'] },
            { key: 'lab_results', title: 'Lab Results', icon: 'bi-test-tube', fields: ['test_name', 'test_result', 'test_category', 'test_code', 'result_status', 'units', 'reference_range', 'order_by', 'collected_by', 'laboratory_facility', 'clinical_interpretation', 'date_taken'] },
            { key: 'progress_notes', title: 'Progress Notes', icon: 'bi-sticky', fields: ['focus', 'author', 'note', 'date_written', 'time_written'] },
            { key: 'surgeries', title: 'Surgeries', icon: 'bi-sticky', fields: ['procedure_name', 'hospital', 'surgeon', 'complications'] },
            { key: 'lifestyle_info', title: 'Lifestyle', icon: 'bi-sticky', fields: ['smoking_status', 'smoking_details', 'alcohol_use', 'alcohol_details', 'exercise', 'diet', 'recreational_drug_use'] }
            
        ];  

        return recordTypes.map(type => {
        const typeRecords = records[type.key] || [];

        return `
            <div class="record-card">
                <div class="record-type">   
                    <i class="bi ${type.icon} me-1"></i>
                    ${type.title}
                    <span class="record-count">${typeRecords.length}</span>
                </div>
                <div class="record-details">
                    ${      
                        typeRecords.length > 0
                            ? typeRecords.slice(0, 2).map(record =>
                                type.fields.map(field => {
                                    if (!record[field]) return '';

                                    // Sanitize and fix formatting for all line endings
                                    const safeText = record[field]
                                        .replace(/&/g, "&amp;")
                                        .replace(/</g, "&lt;")
                                        .replace(/>/g, "&gt;")
                                        .replace(/\\r\\n|\\r|\\n/g, "<br>") // fix for literal \r\n in text
                                        .replace(/\n/g, "<br>") // fallback for actual newlines
                                        .replace(/\t/g, "&emsp;")
                                        .replace(/•/g, "•")
                                        .replace(/\\•/g, "•"); // handle escaped bullets

                                    let displayText = safeText;
                                    if (field === 'bp') {
                                        const category = getBPCategory(record[field]);
                                        if (category) {
                                            const className = 'bp-' + category.toLowerCase().replace(/[^a-z]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                                            displayText = `<span class="${className}">${safeText} (${category})</span>`;
                                        }
                                    }
                                    if (field === 'respiratory_rate') {
                                        const category = getRRCategory(record[field]);
                                        if (category) {
                                            const className = 'rr-' + category.toLowerCase();
                                            displayText += ` <span class="${className}">(${category})</span>`;
                                        }
                                    }
                                    if (field === 'hr') {
                                        const category = getHRCategory(record[field]);
                                        if (category) {
                                            const className = 'hr-' + category.toLowerCase();
                                            displayText += ` <span class="${className}">(${category})</span>`;
                                        }
                                    }
                                    if (field === 'oxygen_saturation') {
                                        const category = getO2SatCategory(record[field]);
                                        if (category) {
                                            const className = 'os-' + category.toLowerCase().replace(/[^a-z]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                                            displayText += ` <span class="${className}">(${category})</span>`;
                                        }
                                    }
                                    if (field === 'temp') {
                                        const category = getTempCategory(record[field]);
                                        if (category) {
                                            const className = 'temp-' + category.toLowerCase().replace(/[^a-z]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                                            displayText += ` <span class="${className}">(${category})</span>`;
                                        }
                                        const tempValue = parseFloat(record[field]);
                                        if (!isNaN(tempValue)) {
                                            const percentage = Math.max(0, Math.min(100, ((tempValue - 35) / (42 - 35)) * 100));
                                            displayText += `<div class="temp-scale"><div class="temp-scale-fill" style="width: ${percentage}%"></div></div>`;
                                        }
                                    }

                                    return `
                                        <div class="record-detail">
                                            <strong>${field.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}:</strong>
                                            <div style="
                                                white-space: pre-wrap;
                                                line-height: 1.3;
                                                font-family: 'Segoe UI', Arial, sans-serif;
                                                font-size: 0.95rem;
                                                margin-top: 0.3rem;
                                                margin-right:3rem;
                                            ">
                                                ${displayText}
                                            </div>
                                        </div>
                                    `;
                                }).join('')
                            ).join('<hr style="margin: 0.5rem 0; border-color: #e5e7eb;">')
                            : '<em class="text-muted">No records</em>'
                    }
                    ${
                        typeRecords.length > 2
                            ? `<small class="text-muted">... and ${typeRecords.length - 2} more</small>`
                            : ''
                    }
                </div>
            </div>
        `;
    }).join('');
}


    // Search functionality
    searchInput.addEventListener('input', function() {
        const filter = this.value.toLowerCase();
        const cards = document.querySelectorAll('.patient-card');

        cards.forEach(card => {
            const name = card.dataset.patientName;
            const id = card.dataset.patientId;
            const show = name.includes(filter) || id.includes(filter);
            card.style.display = show ? '' : 'none';
        });
    });
});

function toggleRecords(btn) {
    const card = btn.closest('.patient-card');
    const icon = btn.querySelector('i');
    const span = btn.querySelector('span');

    card.classList.toggle('records-expanded');

    if (card.classList.contains('records-expanded')) {
        icon.className = 'bi bi-chevron-up';
        span.textContent = 'Collapse';
    } else {
        icon.className = 'bi bi-chevron-down';
        span.textContent = 'Expand';
    }
}

function printPatientSummary(patientId, selectedTable = 'all') {
    // Find the patient card
    const patientCard = document.querySelector(`.patient-card[data-patient-id="${patientId}"]`);
    if (!patientCard) return;

    // Extract patient info
    const patientName = patientCard.querySelector('.patient-name').textContent;
    const patientIdText = patientCard.querySelector('.patient-id').textContent;
    const infoItems = patientCard.querySelectorAll('.info-item');
    const recordsSection = patientCard.querySelector('.records-section');

    // Filter record cards based on selected table
    const allRecordCards = Array.from(recordsSection.querySelectorAll('.record-card'));
    const filteredRecordCards = selectedTable === 'all' ? allRecordCards : allRecordCards.filter(card => {
        const recordTypeText = card.querySelector('.record-type').textContent.trim();
        // Remove trailing count number for matching
        const cleanText = recordTypeText.replace(/\d+$/, '').trim();
        return cleanText === selectedTable;
    });

    // Create printable HTML
    const printWindow = window.open('', '_blank');
    const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Medical Summary - ${patientName}</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 20px;
                    color: #333;
                    margin: 0 10rem 0 10rem;
                }
                .header {
                    text-align: center;
                    border-bottom: 2px solid #10b981;
                    padding-bottom: 10px;
                    margin-bottom: 20px;
                }
                .buttons {
                    text-align: center;
                    margin-bottom: 20px;
                }
                .btn {
                    padding: 10px 20px;
                    margin: 0 10px;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    font-size: 16px;
                }
                .btn-print {
                    background-color: #10b981;
                    color: white;
                }
                .btn-cancel {
                    background-color: #dc3545;
                    color: white;
                }
                .patient-info {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    gap: 10px;
                    margin-bottom: 20px;
                }
                .info-item {
                    padding: 8px;
                    border: 1px solid #ddd;
                    border-radius: 4px;
                }
                .info-label {
                    font-weight: bold;
                    font-size: 0.9em;
                    color: #666;
                }
                .info-value {
                    margin-top: 4px;
                }
                .records-section {
                    margin-top: 20px;
                }
                .record-card {
                    margin-bottom: 15px;
                    padding: 10px;
                    border: 1px solid #eee;
                    border-radius: 4px;
                }
                .record-type {
                    font-weight: bold;
                    color: #10b981;
                    margin-bottom: 8px;
                }
                .record-detail {
                    margin-bottom: 8px;
                }
                .record-detail strong {
                    display: block;
                    margin-bottom: 4px;
                }
                @media print {
                    body { margin: 0.25in; font-size: 12px; }
                    .buttons { display: none; }
                    .record-card { page-break-inside: avoid; }
                    .patient-info { page-break-inside: avoid; grid-template-columns: 1fr; }
                    h1 { font-size: 18px; }
                    h2 { font-size: 16px; }
                    h3 { font-size: 14px; }
                    .record-detail strong { font-size: 11px; }
                    .record-detail div { font-size: 10px; }
                }
            </style>
        </head>
        <body>
            <div class="buttons">
                <button class="btn btn-print" onclick="window.print()">Print</button>
                <button class="btn btn-cancel" onclick="window.close()">Cancel</button>
            </div>
            <div class="header">
                <h1>Medical Summary</h1>
                <h2>${patientName}</h2>
                <p>${patientIdText}</p>
            </div>

            <div class="patient-info">
                ${Array.from(infoItems).map(item => `
                    <div class="info-item">
                        <div class="info-label">${item.querySelector('.info-label').textContent}</div>
                        <div class="info-value">${item.querySelector('.info-value').textContent}</div>
                    </div>
                `).join('')}
            </div>

            <div class="records-section">
                <h3>Medical Records</h3>
                ${filteredRecordCards.map(card => `
                    <div class="record-card">
                        <div class="record-type">${card.querySelector('.record-type').textContent}</div>
                        <div class="record-details">
                            ${Array.from(card.querySelectorAll('.record-detail')).map(detail => `
                                <div class="record-detail">${detail.innerHTML}</div>
                            `).join('')}
                        </div>
                    </div>
                `).join('')}
            </div>
        </body>
        </html>
    `;

    printWindow.document.write(printContent);
    printWindow.document.close();
}

async function showTransferDetails(patientId) {
    const modal = new bootstrap.Modal(document.getElementById('transferModal'));
    const modalBody = document.getElementById('transferModalBody');

    // Show loading state
    modalBody.innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p>Loading transfer details...</p>
        </div>
    `;

    modal.show();

    try {
        const response = await fetch(`get_transfer_details.php?patient_id=${patientId}`);
        const data = await response.json();

        if (data.error) {
            modalBody.innerHTML = `
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    ${data.error}
                </div>
            `;
            return;
        }

        // Format the transfer details
        const formattedDate = new Date(data.transfer_timestamp).toLocaleString();
        const createdDate = new Date(data.created_at).toLocaleString();

        modalBody.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <strong>Department:</strong><br>
                        <span class="badge bg-primary">${data.department}</span>
                    </div>
                    <div class="mb-3">
                        <strong>Identity & Destination:</strong><br>
                        ${data.identity_destination || 'N/A'}
                    </div>
                    <div class="mb-3">
                        <strong>Reason for Transfer:</strong><br>
                        ${data.reason_transfer || 'N/A'}
                    </div>
                    <div class="mb-3">
                        <strong>Transport Logistics:</strong><br>
                        ${data.transport_logistics || 'N/A'}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <strong>Safety Flags:</strong><br>
                        ${data.safety_flags || 'N/A'}
                    </div>
                    <div class="mb-3">
                        <strong>Notifications & Communication:</strong><br>
                        ${data.notifications_communication || 'N/A'}
                    </div>
                    <div class="mb-3">
                        <strong>Pending Tasks/Orders:</strong><br>
                        ${data.pending_tasks_orders || 'N/A'}
                    </div>
                    <div class="mb-3">
                        <strong>Equipment:</strong><br>
                        ${data.equipment || 'N/A'}
                    </div>
                    <div class="mb-3">
                        <strong>Belongings:</strong><br>
                        ${data.belongings || 'N/A'}
                    </div>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <small class="text-muted">
                        <strong>Transfer Date:</strong> ${formattedDate}
                    </small>
                </div>
                <div class="col-md-6 text-end">
                    <small class="text-muted">
                        <strong>Created:</strong> ${createdDate}
                    </small>
                </div>
            </div>
        `;
    } catch (error) {
        console.error('Error fetching transfer details:', error);
        modalBody.innerHTML = `
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Error loading transfer details. Please try again.
            </div>
        `;
    }
}
</script>


<?php include "footer.php"; ?>
