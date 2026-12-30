<?php
// Check if session is not already started before starting it
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit();
}

require_once 'db.php';

$user_id = $_SESSION['admin_id'];
$username = $_SESSION['admin'];

// Fetch current admin data
$stmt = $conn->prepare("SELECT username, password, department, last_department_change FROM admin WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
$stmt->close();

// Handle department update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_department'])) {
    $new_department = trim($_POST['department']);

    // Check if 1 day has passed since last change
    if ($admin['last_department_change']) {
        $last_change = new DateTime($admin['last_department_change']);
        $now = new DateTime();
        $interval = $last_change->diff($now);

        if ($interval->days < 1) {
            $error = "You can only change your department once every 24 hours.";
        } else {
            // Update department and timestamp
            $update_stmt = $conn->prepare("UPDATE admin SET department = ?, last_department_change = NOW() WHERE id = ?");
            $update_stmt->bind_param("si", $new_department, $user_id);
            $update_stmt->execute();
            $update_stmt->close();

            $success = "Department updated successfully!";
            // Refresh admin data
            $stmt = $conn->prepare("SELECT username, password, department, last_department_change FROM admin WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();
            $stmt->close();
        }
    } else {
        // First time changing department
        $update_stmt = $conn->prepare("UPDATE admin SET department = ?, last_department_change = NOW() WHERE id = ?");
        $update_stmt->bind_param("si", $new_department, $user_id);
        $update_stmt->execute();
        $update_stmt->close();

        $success = "Department updated successfully!";
        // Refresh admin data
        $stmt = $conn->prepare("SELECT username, password, department, last_department_change FROM admin WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        $stmt->close();
    }
}

// Calculate next change time
$next_change_time = null;
if ($admin['last_department_change']) {
    $last_change = new DateTime($admin['last_department_change']);
    $last_change->add(new DateInterval('P1D')); // Add 1 day
    $next_change_time = $last_change->format('Y-m-d H:i:s');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - EHR System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .profile-card {
            max-width: 600px;
            margin: 2rem auto;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
        }
        .profile-header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px 10px 0 0;
        }
        .profile-body {
            padding: 2rem;
        }
        .form-control {
            border-radius: 5px;
        }
        .btn-primary {
            background-color: #10b981;
            border-color: #10b981;
        }
        .btn-primary:hover {
            background-color: #059669;
            border-color: #059669;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="profile-card card">
            <div class="profile-header text-center">
                <h2><i class="bi bi-person-circle me-2"></i>Admin Profile</h2>
                <p>Manage your account information</p>
            </div>
            <div class="profile-body card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label for="username" class="form-label"><strong>Username:</strong></label>
                    <input type="text" class="form-control" id="username" value="<?php echo htmlspecialchars($admin['username']); ?>" readonly>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label"><strong>Password:</strong></label>
                    <input type="password" class="form-control" id="password" value="********" readonly>
                </div>

                <form method="post">
                    <div class="mb-3">
                        <label for="department" class="form-label"><strong>Department:</strong></label>
                        <select class="form-control" id="department" name="department" required>
                            <option value="">Select Department</option>
                            <option value="Emergency" <?php echo ($admin['department'] == 'Emergency') ? 'selected' : ''; ?>>Emergency</option>
                            <option value="Surgery" <?php echo ($admin['department'] == 'Surgery') ? 'selected' : ''; ?>>Surgery</option>
                            <option value="Pediatrics" <?php echo ($admin['department'] == 'Pediatrics') ? 'selected' : ''; ?>>Pediatrics</option>
                            <option value="Internal Medicine" <?php echo ($admin['department'] == 'Internal Medicine') ? 'selected' : ''; ?>>Internal Medicine</option>
                            <option value="Gynecology" <?php echo ($admin['department'] == 'Gynecology') ? 'selected' : ''; ?>>Gynecology</option>
                            <option value="Cardiology" <?php echo ($admin['department'] == 'Cardiology') ? 'selected' : ''; ?>>Cardiology</option>
                            <option value="Neurology" <?php echo ($admin['department'] == 'Neurology') ? 'selected' : ''; ?>>Neurology</option>
                            <option value="Orthopedics" <?php echo ($admin['department'] == 'Orthopedics') ? 'selected' : ''; ?>>Orthopedics</option>
                        </select>
                    </div>

                    <?php if ($next_change_time): ?>
                        <div class="mb-3">
                            <small class="text-muted">
                                Next department change available: <?php echo date('M d, Y H:i', strtotime($next_change_time)); ?>
                            </small>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid">
                        <button type="submit" name="update_department" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Update Department
                        </button>
                    </div>
                </form>

                <div class="mt-4 text-center">
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
