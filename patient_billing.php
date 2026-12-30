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

$page_title = "Patient Billing";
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

    .billing-header {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        padding: 2.85rem 0;
        margin-top:1.25rem;
        margin-bottom: 2rem;
        border-radius: 12px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .billing-title {
        font-size: 2.25rem;
        font-weight: 800;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin: 0 0 0 4rem;
        letter-spacing: -0.025em;
    }

    .billing-subtitle {
        color: #6b7280;
        font-size: 1rem;
        margin: 0.5rem 0 0 4rem;
        font-weight: 500;
    }

    .patient-list-container {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        padding: 1.5rem;
        height: 80vh;
        overflow-y: auto;
    }

    .patient-card {
        background: rgba(249, 250, 251, 0.8);
        border: 1px solid rgba(229, 231, 235, 0.5);
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .patient-card:hover {
        background: rgba(255, 255, 255, 0.9);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        transform: translateY(-2px);
    }

    .patient-card.selected {
        background: rgba(16, 185, 129, 0.1);
        border-color: #10b981;
    }

    .patient-name {
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.25rem;
    }

    .patient-info {
        font-size: 0.875rem;
        color: #6b7280;
    }

    .billing-container {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        padding: 1.5rem;
        height: 80vh;
        overflow-y: auto;
    }

    .billing-header {
        border-bottom: 2px solid #10b981;
        padding-bottom: 1rem;
        margin-bottom: 1.5rem;
    }

    .billing-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #374151;
        margin: 0;
    }

    .billing-item {
        background: rgba(249, 250, 251, 0.8);
        border: 1px solid rgba(229, 231, 235, 0.5);
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 0.75rem;
    }

    .billing-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
    }

    .billing-item-title {
        font-weight: 600;
        color: #374151;
    }

    .billing-item-cost {
        font-weight: 700;
        color: #10b981;
    }

    .billing-item-details {
        font-size: 0.875rem;
        color: #6b7280;
    }

    .total-cost {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        padding: 1rem;
        border-radius: 8px;
        text-align: center;
        font-size: 1.25rem;
        font-weight: 700;
        margin-top: 1rem;
    }

    .no-patient-selected {
        text-align: center;
        color: #9ca3af;
        font-style: italic;
        padding: 3rem;
    }

    .add-billing-btn {
        background: #10b981;
        color: white;
        border: none;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        margin-bottom: 1rem;
    }

    .add-billing-btn:hover {
        background: #059669;
        transform: translateY(-1px);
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
</style>

<div class="container-fluid px-4 py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="billing-header">
                <h1 class="billing-title">Patient Billing</h1>
                <p class="billing-subtitle">Calculate and manage patient billing in Philippine Peso (PHP)</p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row">
        <!-- Patient List -->
        <div class="col-md-4">
            <div class="patient-list-container">
                <h5 class="mb-3" style="color: #374151; font-weight: 600;">Select Patient</h5>
                <div id="patientList">
                    <div class="loading">
                        <i class="bi bi-arrow-repeat fs-1 text-muted"></i>
                        <p>Loading patients...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Billing Calculator -->
        <div class="col-md-8">
            <div class="billing-container">
                <div id="billingContent">
                    <div class="no-patient-selected">
                        <i class="bi bi-person-plus fs-1 text-muted mb-3"></i>
                        <p>Select a patient from the list to view and calculate billing</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



<script>
document.addEventListener('DOMContentLoaded', function() {
    const patientList = document.getElementById('patientList');
    const billingContent = document.getElementById('billingContent');
    let selectedPatientId = null;

    // Load patients
    loadPatients();

    async function loadPatients() {
        try {
            const response = await fetch('get_patients_for_billing.php');
            const patients = await response.json();
            renderPatientList(patients);
        } catch (error) {
            console.error('Error loading patients:', error);
            patientList.innerHTML = '<div class="alert alert-danger">Error loading patient data. Please try again.</div>';
        }
    }

    function renderPatientList(patients) {
        if (patients.length === 0) {
            patientList.innerHTML = '<div class="text-muted">No patients found.</div>';
            return;
        }

        const html = patients.map(patient => `
            <div class="patient-card fade-in" data-patient-id="${patient.id}" onclick="selectPatient(${patient.id})">
                <div class="patient-name">${patient.fullname}</div>
                <div class="patient-info">
                    ID: ${patient.id} | Age: ${patient.age || 'N/A'} | Gender: ${patient.gender || 'N/A'}
                </div>
                <div class="patient-info">
                    Contact: ${patient.primary_contact || 'N/A'}
                </div>
            </div>
        `).join('');

        patientList.innerHTML = html;
    }

    window.selectPatient = function(patientId) {
        selectedPatientId = patientId;

        // Update UI
        document.querySelectorAll('.patient-card').forEach(card => {
            card.classList.remove('selected');
        });
        document.querySelector(`[data-patient-id="${patientId}"]`).classList.add('selected');

        // Load billing data
        loadPatientBilling(patientId);
    };

    async function loadPatientBilling(patientId) {
        billingContent.innerHTML = `
            <div class="loading">
                <i class="bi bi-arrow-repeat fs-1 text-muted"></i>
                <p>Loading billing data...</p>
            </div>
        `;

        try {
            const response = await fetch(`get_patient_billing.php?patient_id=${patientId}`);
            const data = await response.json();

            if (data.error) {
                billingContent.innerHTML = `
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        ${data.error}
                    </div>
                `;
                return;
            }

            renderBillingContent(data);
        } catch (error) {
            console.error('Error loading billing data:', error);
            billingContent.innerHTML = `
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Error loading billing data. Please try again.
                </div>
            `;
        }
    }

    function renderBillingContent(data) {
        const { patient, billing_items } = data;

        let html = `
            <div class="billing-header">
                <h5 class="billing-title">${patient.fullname} - Billing Summary</h5>
            </div>
        `;

        // Set initial status from database
        const initialStatus = patient.billing_status || 'pending';
        document.getElementById('statusText').textContent = initialStatus.charAt(0).toUpperCase() + initialStatus.slice(1);
        document.getElementById('statusSelect').value = initialStatus;

        // Define all medical record types
        const recordTypes = [
            { key: 'physical_assessment', title: 'Physical Assessments', icon: 'bi-journal-medical' },
            { key: 'medical_history', title: 'Medical History', icon: 'bi-journal-medical' },
            { key: 'medication', title: 'Medications', icon: 'bi-capsule' },
            { key: 'vital', title: 'Vital Signs', icon: 'bi-heart-pulse' },
            { key: 'diagnostic', title: 'Diagnostics / Imaging', icon: 'bi-search' },
            { key: 'treatment_plan', title: 'Treatment Plans', icon: 'bi-clipboard-check' },
            { key: 'lab_result', title: 'Lab Results', icon: 'bi-test-tube' },
            { key: 'progress_notes', title: 'Progress Notes', icon: 'bi-sticky' },
            { key: 'surgery', title: 'Surgeries', icon: 'bi-scissors' },
            { key: 'allergies', title: 'Allergies', icon: 'bi-shield-exclamation' }
        ];

        let totalCost = 0;
        html += '<div class="billing-items">';

        recordTypes.forEach(recordType => {
            const typeItems = billing_items.filter(item => item.record_type === recordType.key);

            html += `
                <div class="billing-item">
                    <div class="billing-item-header">
                        <div class="billing-item-title">
                            <i class="bi ${recordType.icon} me-2"></i>
                            ${recordType.title}
                        </div>
                    </div>
            `;

            if (typeItems.length === 0) {
                html += `
                    <div class="billing-item-details text-muted">
                        <em>No records - No billing items</em>
                    </div>
                `;
            } else {
                typeItems.forEach(item => {
                    totalCost += parseFloat(item.total_cost);
                    html += `
                        <div class="billing-item-details" style="margin-left: 1.5rem; margin-top: 0.5rem; padding: 0.5rem; background: rgba(16, 185, 129, 0.05); border-radius: 4px;">
                            <div class="billing-item-header" style="margin-bottom: 0.25rem;">
                                <div class="billing-item-title" style="font-size: 0.9rem;">${item.item_description}</div>
                                <div class="billing-item-cost" style="font-size: 0.9rem;">₱${parseFloat(item.total_cost).toFixed(2)}</div>
                            </div>
                            <div style="font-size: 0.8rem; color: #6b7280;">
                                Quantity: ${item.quantity} | Unit Cost: ₱${parseFloat(item.unit_cost).toFixed(2)} | Date: ${item.date_billed || 'N/A'} | Status: ${item.status}
                            </div>
                        </div>
                    `;
                });
            }

            html += '</div>';
        });

        html += '</div>';

        html += `
            <div class="billing-status" style="text-align: center; margin: 1rem 0; font-weight: 600; color: #374151;">
                Status: <span id="statusText">Pending</span>
                <div style="display: inline-block; margin-left: 1rem;">
                    <select id="statusSelect" style="margin-right: 0.5rem; padding: 0.25rem; border-radius: 4px; border: 1px solid #d1d5db;">
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="overdue">Overdue</option>
                    </select>
                    <button onclick="setStatus()" style="padding: 0.25rem 0.5rem; background: #10b981; color: white; border: none; border-radius: 4px; cursor: pointer;">Set Status</button>
                </div>
            </div>
            <div class="total-cost">
                Total Cost: ₱${totalCost.toFixed(2)}
            </div>
        `;

        billingContent.innerHTML = html;
    }

    window.setStatus = async function() {
        const statusSelect = document.getElementById('statusSelect');
        const statusText = document.getElementById('statusText');
        const selectedStatus = statusSelect.value;

        try {
            const response = await fetch('update_billing_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `patient_id=${selectedPatientId}&status=${selectedStatus}`
            });

            const result = await response.json();

            if (result.success) {
                statusText.textContent = selectedStatus.charAt(0).toUpperCase() + selectedStatus.slice(1);
                // Optional: Show success message
                console.log('Status updated successfully');
            } else {
                alert('Error updating status: ' + result.error);
            }
        } catch (error) {
            console.error('Error updating status:', error);
            alert('Error updating status. Please try again.');
        }
    };


});
</script>

<?php include "footer.php"; ?>
