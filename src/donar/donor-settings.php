<?php
session_start();
require_once '../../db.php'; // Ensure this path matches your file structure

// --- 1. AUTHENTICATION CHECK ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$msg_type = ""; // success or danger

// --- 2. HANDLE FORM SUBMISSIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // A. Toggle Availability
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
        $new_status = intval($_POST['status']); // 1 for Active, 0 for Inactive
        
        $sql = "UPDATE donors SET is_active = ? WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$new_status, $user_id])) {
            $message = "Availability status updated successfully!";
            $msg_type = "success";
        } else {
            $message = "Failed to update status.";
            $msg_type = "danger";
        }
    }

    // B. Update Location (Direct Update - No Approval Needed)
    if (isset($_POST['action']) && $_POST['action'] === 'update_location') {
        $new_location = trim($_POST['location']);

        if (!empty($new_location)) {
            // Update location directly in the donors table
            $sql = "UPDATE donors SET location = ? WHERE user_id = ?";
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute([$new_location, $user_id])) {
                $message = "Location updated successfully!";
                $msg_type = "success";
            } else {
                $message = "Failed to update location.";
                $msg_type = "danger";
            }
        } else {
            $message = "Please enter a valid location.";
            $msg_type = "danger";
        }
    }
}

// --- 3. FETCH CURRENT DATA ---
$sql = "SELECT blood_group, location, is_active, last_donation_date FROM donors WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$donor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$donor) {
    die("Donor profile not found.");
}

// Format Date
$last_donation = $donor['last_donation_date'] ? date('d M Y', strtotime($donor['last_donation_date'])) : 'Never';
$is_active = $donor['is_active'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Donor Settings | Orion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body { background-color: #f9fafb; }
    .icon-box {
      width: 48px; height: 48px;
      display: flex; align-items: center; justify-content: center;
      border-radius: 50%;
    }
    .card-custom { border-radius: 16px; border: 1px solid #e5e7eb; }
    .status-btn { min-width: 110px; }
  </style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
  <div class="container">
    <a class="navbar-brand text-danger fw-bold d-flex align-items-center gap-2" href="../../index.html">
      <i class="bi bi-droplet-fill"></i> Orion
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navSet">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navSet">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="donor-dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link active fw-bold" href="donor-settings.php">Settings</a></li>
      </ul>
      <div class="d-flex">
        <a href="donor-dashboard.php" class="btn btn-light border"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
      </div>
    </div>
  </div>
</nav>

<div class="container py-5" style="max-width: 900px;">

  <?php if (!empty($message)): ?>
  <div class="alert alert-<?php echo $msg_type; ?> d-flex align-items-center gap-2 alert-dismissible fade show" role="alert">
    <?php if($msg_type == 'success'): ?>
        <i class="bi bi-check-circle-fill"></i>
    <?php else: ?>
        <i class="bi bi-exclamation-triangle-fill"></i>
    <?php endif; ?>
    <span><?php echo htmlspecialchars($message); ?></span>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
  <?php endif; ?>

  <div class="mb-4">
    <div class="d-flex align-items-center gap-3 mb-2">
      <i class="bi bi-gear-fill fs-2 text-primary"></i>
      <h1 class="h3 mb-0">Donor Settings</h1>
    </div>
    <p class="text-muted">Manage your availability and location preferences</p>
  </div>

  <div class="card card-custom shadow-sm mb-4 bg-white">
    <div class="card-body p-4">
      <h3 class="h4 mb-3">Availability Status</h3>
      <p class="text-muted mb-4">Control whether you want to receive donation requests.</p>

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center bg-light p-4 rounded border">
        
        <div class="d-flex align-items-center gap-3 mb-3 mb-md-0">
          <?php if ($is_active): ?>
            <div class="icon-box bg-success bg-opacity-25">
                <i class="bi bi-check-circle-fill text-success fs-3"></i>
            </div>
            <div>
                <h5 class="mb-1 text-success">You are Active</h5>
                <p class="text-muted mb-0">Recipients can send you donation requests</p>
            </div>
          <?php else: ?>
            <div class="icon-box bg-secondary bg-opacity-25">
                <i class="bi bi-slash-circle-fill text-secondary fs-3"></i>
            </div>
            <div>
                <h5 class="mb-1 text-secondary">You are Inactive</h5>
                <p class="text-muted mb-0">You are hidden from search results</p>
            </div>
          <?php endif; ?>
        </div>

        <form method="POST" class="d-flex gap-2">
            <input type="hidden" name="action" value="toggle_status">
            
            <?php if ($is_active): ?>
                <button type="button" class="btn btn-success status-btn" disabled>Active</button>
                <button type="submit" name="status" value="0" class="btn btn-outline-danger status-btn">Set Inactive</button>
            <?php else: ?>
                <button type="submit" name="status" value="1" class="btn btn-outline-success status-btn">Set Active</button>
                <button type="button" class="btn btn-danger status-btn" disabled>Inactive</button>
            <?php endif; ?>
        </form>

      </div>

      <div class="alert alert-primary mt-4 mb-0 border-0 bg-primary bg-opacity-10 text-primary">
        💡 <strong>Tip:</strong> Mark yourself inactive if you’re busy or recently donated to stop receiving calls.
      </div>
    </div>
  </div>

  <div class="card card-custom shadow-sm mb-4 bg-white">
    <div class="card-body p-4">
      <h3 class="h4 mb-4">Current Information</h3>

      <div class="row">
        <div class="col-md-4 mb-3">
            <div class="bg-light rounded p-3 h-100 d-flex align-items-center gap-3 border">
                <i class="bi bi-geo-alt text-secondary fs-4"></i>
                <div>
                <small class="text-muted d-block">Current Location</small>
                <div class="fw-bold"><?php echo htmlspecialchars($donor['location']); ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="bg-light rounded p-3 h-100 d-flex align-items-center gap-3 border">
                <i class="bi bi-droplet-fill text-danger fs-4"></i>
                <div>
                <small class="text-muted d-block">Blood Group</small>
                <div class="fw-bold"><?php echo htmlspecialchars($donor['blood_group']); ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="bg-light rounded p-3 h-100 d-flex align-items-center gap-3 border">
                <i class="bi bi-calendar-event text-primary fs-4"></i>
                <div>
                <small class="text-muted d-block">Last Donation Date</small>
                <div class="fw-bold"><?php echo $last_donation; ?></div>
                </div>
            </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card card-custom shadow-sm bg-white">
    <div class="card-body p-4">

      <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
          <h3 class="h4 mb-1">Update Location</h3>
          <p class="text-muted mb-0">Update your current location to get relevant requests.</p>
        </div>
        <div class="bg-primary bg-opacity-10 p-2 rounded">
          <i class="bi bi-pencil-square text-primary fs-4"></i>
        </div>
      </div>

      <form method="POST">
        <input type="hidden" name="action" value="update_location">

        <div class="mb-3">
          <label class="form-label fw-medium">New Location</label>
          <div class="input-group">
            <span class="input-group-text bg-white">
              <i class="bi bi-geo-alt"></i>
            </span>
            <input type="text" name="location" class="form-control" 
                   value="<?php echo htmlspecialchars($donor['location']); ?>" 
                   placeholder="Enter new city or area" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
          Save Location
        </button>
      </form>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>