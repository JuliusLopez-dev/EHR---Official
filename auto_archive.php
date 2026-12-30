<?php
// Auto-archive script for discharged patients
// This script can be called by cron job to automatically archive patients

include "db.php";
include "audit_trail.php";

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
        WHERE CONCAT(dp.discharge_date, ' ', COALESCE(dp.discharge_time, '23:59:59')) <= ?
        ORDER BY dp.discharge_date DESC, dp.discharge_time DESC
    ";

    $stmt = $conn->prepare($query);
    if ($stmt && $stmt->bind_param("s", $current_datetime) && $stmt->execute()) {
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
                "ississssssssssssssssssssss",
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
                        log_audit($conn, 'AUTO_ARCHIVE', 'patients', $patient['id'], $patient['id'], json_encode($patient), null);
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

// Run the archiving process
$archived_count = archive_discharged_patients($conn);

// Log the result
if ($archived_count > 0) {
    error_log("Auto-archive completed: $archived_count patient(s) archived at " . date('Y-m-d H:i:s'));
} else {
    error_log("Auto-archive completed: No patients to archive at " . date('Y-m-d H:i:s'));
}

// Close database connection
$conn->close();
?>
