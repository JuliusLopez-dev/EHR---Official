<?php
session_start();
include "db.php";

if (!isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit();
}

// Check if department is already set
$user_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT department FROM admin WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!empty($user['department'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
$departments = ['Emergency', 'Surgery', 'Pediatrics', 'Internal Medicine', 'Gynecology', 'Cardiology', 'Neurology', 'Orthopedics'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $selected_department = trim($_POST['department']);
    if (in_array($selected_department, $departments)) {
        $update_stmt = $conn->prepare("UPDATE admin SET department = ? WHERE id = ?");
        $update_stmt->bind_param("si", $selected_department, $user_id);
        if ($update_stmt->execute()) {
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Failed to update department.";
        }
        $update_stmt->close();
    } else {
        $error = "Invalid department selected.";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="IMAGES/aurora.png" type="image/png">
  <title>Select Department - AURORA EHR</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: url("IMAGES/aurora_bg.png") center/cover no-repeat;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      justify-content: center;
      align-items: center;
      padding: 2rem;
    }
    .container {
      background: rgba(0,0,0,0.8);
      border-radius: 24px;
      padding: 2.5rem;
      box-shadow: 0 20px 60px rgba(16, 185, 129, 0.2);
      max-width: 500px;
      width: 100%;
      text-align: center;
      color: white;
    }
    .logo {
      height: 100px;
      margin-bottom: 1.5rem;
    }
    h2 {
      margin-bottom: 1rem;
      color: #10b981;
    }
    .form-group {
      margin-bottom: 1.5rem;
    }
    label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 600;
    }
    select {
      width: 100%;
      padding: 0.9rem;
      border: 2px solid #e5e7eb;
      border-radius: 14px;
      background: #f9fafb;
      font-size: 0.95rem;
    }
    .btn {
      width: 100%;
      padding: 1rem;
      font-size: 1rem;
      font-weight: 700;
      color: white;
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      border: none;
      border-radius: 14px;
      cursor: pointer;
      transition: all 0.3s ease;
      margin-top: 1rem;
    }
    .btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 32px rgba(16, 185, 129, 0.5);
    }
    .alert {
      background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
      color: #991b1b;
      padding: 0.9rem;
      border-radius: 14px;
      margin-bottom: 1rem;
    }
  </style>
  <script>
    function confirmSelection() {
      const department = document.getElementById('department').value;
      if (!department) {
        alert('Please select a department.');
        return false;
      }
      return confirm(`Are you sure you want to select "${department}" as your department? This cannot be changed later.`);
    }
  </script>
</head>
<body>
  <div class="container">
    <img src="IMAGES/aurora.png" alt="Aurora Logo" class="logo">
    <h2>Select Your Department</h2>
    <p>Please choose your department. This selection is final and will determine your access within the system.</p>

    <?php if ($error): ?>
      <div class="alert"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" onsubmit="return confirmSelection();">
      <div class="form-group">
        <label for="department">Department</label>
        <select id="department" name="department" required>
          <option value="">Select Department</option>
          <?php foreach ($departments as $dept): ?>
            <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn">Confirm Selection</button>
    </form>
  </div>
</body>
</html>
