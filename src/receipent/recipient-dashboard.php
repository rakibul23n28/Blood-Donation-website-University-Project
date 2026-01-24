<?php
session_start();
include '../../db.php'; // Ensure this path correctly points to your PDO db.php

// --- 1. AUTHENTICATION CHECK ---
if (!isset($_SESSION['user_id'])) {
    // For development, we assume user ID 1. In production, redirect to login.
    $_SESSION['user_id'] = 1; 
}

$user_id = $_SESSION['user_id'];

try {
    // --- 2. FETCH RECIPIENT PROFILE ---
    $sql_user = "SELECT u.full_name, u.status as user_status, r.id as recipient_id, 
                 r.total_requests, r.active_requests, r.completed_requests 
                 FROM users u 
                 JOIN recipients r ON u.id = r.user_id 
                 WHERE u.id = :uid";
    $stmt = $pdo->prepare($sql_user);
    $stmt->execute(['uid' => $user_id]);
    $recipient_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$recipient_data) {
        die("Recipient profile not found. Please ensure you are registered as a recipient.");
    }

    $recipient_id = $recipient_data['recipient_id'];

    // --- 3. FETCH EMERGENCY REQUESTS ---
    $sql_emerg = "SELECT * FROM blood_requests 
                  WHERE recipient_id = :rid AND is_emergency = 1 
                  ORDER BY created_at DESC";
    $stmt_emerg = $pdo->prepare($sql_emerg);
    $stmt_emerg->execute(['rid' => $recipient_id]);
    $emergency_requests = $stmt_emerg->fetchAll(PDO::FETCH_ASSOC);

    // --- 4. FETCH ACTIVE NON-EMERGENCY REQUESTS ---
    $sql_active = "SELECT * FROM blood_requests 
                   WHERE recipient_id = :rid AND is_emergency = 0 
                   AND status IN ('pending', 'approved', 'matched')
                   ORDER BY created_at DESC";
    $stmt_active = $pdo->prepare($sql_active);
    $stmt_active->execute(['rid' => $recipient_id]);
    $active_requests = $stmt_active->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Helper for dynamic colors
function getStatusColor($status) {
    switch(strtolower($status)) {
        case 'completed': return 'green';
        case 'approved': return 'green';
        case 'rejected': return 'red';
        case 'matched': return 'indigo';
        default: return 'yellow'; 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <title>Recipient Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
      body { font-family: Inter, system-ui, sans-serif; }
    </style>
  </head>

  <body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <nav class="bg-white/80 backdrop-blur shadow-sm sticky top-0 z-40">
      <div class="max-w-7xl mx-auto px-4 h-16 flex justify-between items-center">
        <div class="flex items-center gap-3">
          <div class="bg-gradient-to-r from-red-500 to-pink-600 p-2 rounded-xl shadow">
            <i data-lucide="droplet" class="w-6 h-6 text-white"></i>
          </div>
          <span class="text-2xl font-semibold text-gray-800">Orion</span>
        </div>

        <div class="hidden md:flex items-center gap-4">
          <span class="font-medium text-gray-700"><?php echo htmlspecialchars($recipient_data['full_name']); ?></span>

          <span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm">Recipient</span>

          <?php if($recipient_data['user_status'] == 'approved'): ?>
            <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm flex items-center gap-1">
              <i data-lucide="check-circle" class="w-3 h-3"></i> Verified
            </span>
          <?php else: ?>
            <span class="px-3 py-1 bg-yellow-100 text-yellow-700 rounded-full text-sm flex items-center gap-1">
              <i data-lucide="clock" class="w-3 h-3"></i> <?php echo ucfirst($recipient_data['user_status']); ?>
            </span>
          <?php endif; ?>

          <a href="../logout.php" class="flex items-center gap-2 px-4 py-2 rounded-lg hover:bg-gray-100 transition">
            <i data-lucide="log-out" class="w-4 h-4"></i> Logout
          </a>
        </div>

        <button id="menuBtn" class="md:hidden p-2 rounded-lg hover:bg-gray-100">
          <i data-lucide="menu" class="w-6 h-6"></i>
        </button>
      </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-10">
      <h1 class="text-3xl font-semibold mb-1">Welcome back, <?php echo htmlspecialchars(explode(' ', $recipient_data['full_name'])[0]); ?></h1>
      <p class="text-gray-600 mb-10">Manage your blood requests and find donors</p>

      <div class="grid sm:grid-cols-2 md:grid-cols-5 gap-6 mb-12">
        <a class="bg-gradient-to-br from-red-500 to-pink-600 text-white rounded-2xl p-6 hover:-translate-y-1 hover:shadow-xl transition" href="emergency-request.php">
          <i data-lucide="alert-circle" class="w-8 h-8 mb-3"></i>
          <h3 class="text-lg font-semibold mb-1">Post Emergency</h3>
          <p class="text-sm text-white/90">Create urgent request</p>
        </a>

        <a class="bg-white border rounded-2xl p-6 hover:shadow-lg transition" href="donar-matching.php">
          <i data-lucide="users" class="w-8 h-8 text-purple-600 mb-3"></i>
          <h3 class="text-lg font-semibold mb-1">Donor Matching</h3>
          <p class="text-sm text-gray-600">Smart suggestions</p>
        </a>
        <a class="bg-gradient-to-br from-green-500 to-emerald-600 text-white rounded-2xl p-6 hover:-translate-y-1 hover:shadow-xl transition" href="accepet-request.php">
          <i data-lucide="send" class="w-8 h-8 mb-3"></i>
          <h3 class="text-lg font-semibold mb-1">Accepted</h3>
          <p class="text-sm text-white/90">Track your donors</p>
        </a>
                <a class="bg-gradient-to-br from-teal-500 to-lime-600 text-white rounded-2xl p-6 hover:-translate-y-1 hover:shadow-xl transition" href="my-requests.php">
          <i data-lucide="send" class="w-8 h-8 mb-3"></i>
          <h3 class="text-lg font-semibold mb-1">My Requests</h3>
          <p class="text-sm text-white/90">Track your requests</p>
        </a>
        <a href="blog.php" class="bg-gradient-to-br from-indigo-500 to-purple-600 text-white rounded-2xl p-6 hover:-translate-y-1 hover:shadow-xl transition">
          <i data-lucide="edit-3" class="w-8 h-8 mb-3"></i>
          <h3 class="text-lg font-semibold mb-1">Write Update</h3>
          <p class="text-sm text-white/90">Share experience</p>
        </a>
      </div>

      <div class="bg-white rounded-2xl shadow-md p-8 mb-12">
        <div class="flex justify-between items-center mb-6">
          <h2 class="text-2xl font-semibold flex items-center gap-2">
            <i data-lucide="alert-circle" class="text-red-500"></i>
            Emergency Request Status
          </h2>
          <span class="px-4 py-1 bg-gray-100 rounded-full text-sm">
            <?php echo count($emergency_requests); ?> Total
          </span>
        </div>

        <?php if (count($emergency_requests) > 0): ?>
          <?php foreach ($emergency_requests as $request): 
            $color = getStatusColor($request['status']);
          ?>
            <div class="border border-<?php echo $color; ?>-200 bg-<?php echo $color; ?>-50 rounded-xl p-6 mb-6">
              <div class="flex justify-between mb-4">
                <div>
                  <div class="flex flex-wrap gap-2 mb-2">
                    <span class="px-4 py-1 bg-white border rounded-full font-bold"><?php echo htmlspecialchars($request['blood_group']); ?></span>
                    <span class="px-3 py-1 bg-red-500 text-white rounded-full text-sm">High Urgency</span>
                    <span class="text-sm"><?php echo htmlspecialchars($request['units_required']); ?> units</span>
                  </div>
                  <p class="font-medium"><?php echo htmlspecialchars($request['hospital_name']); ?></p>
                  <p class="text-sm text-gray-600"><?php echo htmlspecialchars($request['hospital_location']); ?></p>
                </div>
                <div class="bg-<?php echo $color; ?>-600 text-white px-4 py-2 rounded-lg h-fit capitalize">
                  <?php echo htmlspecialchars($request['status']); ?>
                </div>
              </div>

              <div class="grid md:grid-cols-3 gap-4 border-t border-<?php echo $color; ?>-200 pt-4 text-sm">
                <div><p class="text-gray-500">Submitted</p><p><?php echo date('d/m/Y', strtotime($request['created_at'])); ?></p></div>
                <div><p class="text-gray-500">Request ID</p><p class="font-mono">REQ-<?php echo $request['id']; ?></p></div>
                <div class="flex gap-2 items-end">
                    <?php if($request['status'] == 'approved'): ?>
                        <button onclick="openCompleteModal(<?php echo $request['id']; ?>)" class="bg-blue-600 text-white px-3 py-1 rounded-md text-xs">Mark Complete</button>
                    <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-gray-500 text-center py-4">No emergency requests found.</p>
        <?php endif; ?>
      </div>

      
    </div>

    <div id="completeModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50">
      <div class="bg-white rounded-2xl w-full max-w-md p-8 shadow-xl">
        <h2 class="text-xl font-semibold mb-4">Confirm Completion</h2>
        <p class="text-gray-600 mb-6">Are you sure you want to mark this request as completed?</p>
        <div class="flex gap-3">
          <button onclick="closeCompleteModal()" class="flex-1 bg-blue-600 text-white py-2 rounded-lg">Confirm</button>
          <button onclick="closeCompleteModal()" class="flex-1 border py-2 rounded-lg">Cancel</button>
        </div>
      </div>
    </div>

    <script>
      lucide.createIcons();
      const menuBtn = document.getElementById("menuBtn");
      const modal = document.getElementById("completeModal");
      
      function openCompleteModal(id) {
        modal.classList.remove("hidden");
      }
      function closeCompleteModal() {
        modal.classList.add("hidden");
      }
    </script>
  </body>
</html>