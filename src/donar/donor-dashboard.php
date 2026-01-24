<?php
session_start();
require_once '../../db.php'; 

// --- 1. AUTHENTICATION CHECK ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php"); 
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";
$msg_type = "";

// --- 2. HANDLE PROFILE UPDATES (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_phone = trim($_POST['phone']);
    $new_age = intval($_POST['age']);
    $new_weight = intval($_POST['weight']);
    $new_location = trim($_POST['location']);

    try {
        $pdo->beginTransaction();

        // Update Users Table (Phone)
        $stmt_u = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
        $stmt_u->execute([$new_phone, $user_id]);

        // Update Donors Table (Age, Weight, Location)
        $stmt_d = $pdo->prepare("UPDATE donors SET age = ?, weight = ?, location = ? WHERE user_id = ?");
        $stmt_d->execute([$new_age, $new_weight, $new_location, $user_id]);

        $pdo->commit();
        $msg = "Profile updated successfully!";
        $msg_type = "success";
    } catch (Exception $e) {
        $pdo->rollBack();
        $msg = "Error updating profile: " . $e->getMessage();
        $msg_type = "error";
    }
}

// --- 3. FETCH DONOR DATA ---
$sql = "SELECT u.full_name, u.email, u.phone, 
               d.id as donor_id, d.blood_group, d.is_active, d.total_donations, 
               d.location, d.age, d.weight, d.last_donation_date 
        FROM users u 
        JOIN donors d ON u.id = d.user_id 
        WHERE u.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$donor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$donor) {
    die("Donor profile not found. Please contact support.");
}

$donor_id = $donor['donor_id'];

// --- 4. CALCULATE ELIGIBILITY ---
$last_donation_date = $donor['last_donation_date'];
$is_eligible = true;
$days_remaining = 0;
$next_eligible_date = "Today";

if ($last_donation_date) {
    $last_date_obj = new DateTime($last_donation_date);
    $today = new DateTime();
    $eligibility_date = clone $last_date_obj;
    $eligibility_date->modify('+90 days');

    if ($today < $eligibility_date) {
        $is_eligible = false;
        $interval = $today->diff($eligibility_date);
        $days_remaining = $interval->days;
        $next_eligible_date = $eligibility_date->format('d M, Y');
    }
}

// --- 5. FETCH VERIFICATION STATUS ---
$v_sql = "SELECT status FROM donor_verifications WHERE donor_id = ? ORDER BY id DESC LIMIT 1";
$v_stmt = $pdo->prepare($v_sql);
$v_stmt->execute([$donor_id]);
$verification = $v_stmt->fetch(PDO::FETCH_ASSOC);
$is_verified = ($verification && $verification['status'] === 'approved');

// --- 6. HANDLE REQUEST ACTIONS (Accept/Reject) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    $request_id = intval($_POST['request_id']);
    $action = $_POST['action_type']; 

    if (in_array($action, ['accepted', 'rejected'])) {
        $update_sql = "UPDATE donation_requests SET status = ?, accepted_at = NOW() WHERE blood_request_id = ? AND donor_id = ?";
        // Note: Logic adjusted to match schema keys, ensuring we target the specific donation_request
        // Ideally we should target by 'id' of donation_requests, but assuming we have blood_request_id passed:
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$action, $request_id, $donor_id]);
        
        // Refresh to show changes
        header("Location: donor-dashboard.php");
        exit();
    }
}

// --- 7. FETCH STATS & REQUESTS ---
$lives_saved = $donor['total_donations'] * 3;

// Urgent Needs Count
$urgent_sql = "SELECT count(*) as count FROM blood_requests 
               WHERE blood_group = ? AND (urgency_level = 'high' OR urgency_level = 'critical') 
               AND status = 'pending'";
$urgent_stmt = $pdo->prepare($urgent_sql);
$urgent_stmt->execute([$donor['blood_group']]);
$urgent_count = $urgent_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Incoming Request
$req_sql = "SELECT br.id as request_id, br.patient_name, br.blood_group, br.hospital_name, br.hospital_location, br.contact_phone, br.urgency_level 
            FROM donation_requests dr 
            JOIN blood_requests br ON dr.blood_request_id = br.id 
            WHERE dr.donor_id = ? AND dr.status = 'sent' 
            LIMIT 1";
$req_stmt = $pdo->prepare($req_sql);
$req_stmt->execute([$donor_id]);
$pending_request = $req_stmt->fetch(PDO::FETCH_ASSOC);

// --- 8. FETCH DONATION HISTORY (Recent 5) ---
$hist_sql = "SELECT recipient_id, blood_group, units, hospital_name, donation_date, status 
             FROM donation_history 
             WHERE donor_id = ? 
             ORDER BY donation_date DESC LIMIT 5";
$hist_stmt = $pdo->prepare($hist_sql);
$hist_stmt->execute([$donor_id]);
$history = $hist_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <title>Donor Dashboard - Orion</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
    </style>
  </head>

  <body class="bg-slate-50 min-h-screen font-sans text-slate-800">
    
    <nav class="bg-white shadow-sm sticky top-0 z-40 border-b border-slate-200">
      <div class="max-w-7xl mx-auto px-4 h-16 flex justify-between items-center">
        <a href="../../index.html" class="flex items-center gap-3 group">
          <div class="bg-red-600 p-2 rounded-lg group-hover:bg-red-700 transition">
            <i data-lucide="droplet" class="text-white w-5 h-5"></i>
          </div>
          <span class="text-xl font-bold text-gray-800 tracking-tight">Orion</span>
        </a>
        <div class="flex items-center gap-4">

           <a href="../logout.php" class="text-gray-600 hover:text-red-600 font-medium text-sm flex items-center gap-2">
            <i data-lucide="log-out" class="w-4 h-4"></i> <span class="hidden sm:inline">Logout</span>
          </a>
        </div>
      </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-8">
      
      <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900">Dashboard</h1>
            <p class="text-slate-500">Welcome back, <?php echo htmlspecialchars($donor['full_name']); ?>.</p>
        </div>
        <div class="flex items-center gap-3">
            <?php if ($is_verified): ?>
                <span class="bg-green-100 text-green-700 px-4 py-2 rounded-full text-sm font-semibold flex items-center gap-2 border border-green-200">
                    <i data-lucide="shield-check" class="w-4 h-4"></i> Verified Donor
                </span>
            <?php else: ?>
                <span class="bg-yellow-100 text-yellow-700 px-4 py-2 rounded-full text-sm font-semibold flex items-center gap-2 border border-yellow-200">
                    <i data-lucide="clock" class="w-4 h-4"></i> Verification Pending
                </span>
            <?php endif; ?>
        </div>
      </div>

      <?php if ($msg): ?>
        <div class="mb-6 p-4 rounded-lg flex items-center gap-3 <?php echo $msg_type == 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
            <i data-lucide="<?php echo $msg_type == 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-5 h-5"></i>
            <?php echo $msg; ?>
        </div>
      <?php endif; ?>

      <div class="grid lg:grid-cols-3 gap-8">
        
        <div class="lg:col-span-1 space-y-6">
            
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden relative group">
                <div class="h-28 bg-gradient-to-br from-slate-800 to-slate-900 relative overflow-hidden">
                    <div class="absolute inset-0 bg-white/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    <div class="absolute bottom-3 left-4">
                         <span class="text-white/60 text-xs font-mono uppercase tracking-widest border border-white/20 px-2 py-0.5 rounded">ID Card</span>
                    </div>
                </div>
                <div class="px-6 pb-6 relative">
                    <div class="flex justify-between items-end -mt-10 mb-4">
                         <div class="w-20 h-20 bg-white p-1 rounded-full shadow-lg flex items-center justify-center">
                            <div class="w-full h-full bg-slate-100 rounded-full flex items-center justify-center text-slate-400">
                                 <i data-lucide="user" class="w-10 h-10"></i>
                            </div>
                        </div>
                        <div class="mb-1 text-right">
                             <span class="text-3xl font-black text-red-600 block leading-none"><?php echo $donor['blood_group']; ?></span>
                             <span class="text-[10px] text-gray-400 uppercase font-bold tracking-wider">Blood Group</span>
                        </div>
                    </div>
                    
                    <div>
                        <h2 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($donor['full_name']); ?></h2>
                        <p class="text-sm text-gray-500 mb-5"><?php echo htmlspecialchars($donor['email']); ?></p>

                        <div class="space-y-3 pt-4 border-t border-dashed border-gray-200">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500 flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4"></i> Phone</span>
                                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($donor['phone'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500 flex items-center gap-2"><i data-lucide="map-pin" class="w-4 h-4"></i> Location</span>
                                <span class="font-medium text-gray-900 truncate max-w-[150px]"><?php echo htmlspecialchars($donor['location'] ?? 'N/A'); ?></span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500 flex items-center gap-2"><i data-lucide="calendar" class="w-4 h-4"></i> Age</span>
                                <span class="font-medium text-gray-900"><?php echo $donor['age'] ? $donor['age'] . ' Yrs' : 'N/A'; ?></span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500 flex items-center gap-2"><i data-lucide="scale" class="w-4 h-4"></i> Weight</span>
                                <span class="font-medium text-gray-900"><?php echo $donor['weight'] ? $donor['weight'] . ' Kg' : 'N/A'; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-6 pt-4 border-t border-gray-100">
                        <button onclick="document.getElementById('editModal').classList.remove('hidden')" class="w-full flex items-center justify-center gap-2 py-2 border border-slate-300 rounded-lg text-slate-600 hover:bg-slate-50 hover:text-slate-900 text-sm font-medium transition">
                            <i data-lucide="edit-3" class="w-4 h-4"></i> Edit Details
                        </button>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-900">Availability</h3>
                    <div class="<?php echo $donor['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'; ?> p-1.5 rounded-full">
                        <i data-lucide="power" class="w-4 h-4"></i>
                    </div>
                </div>
                <form action="toggle-status.php" method="POST">
                    <button type="submit" class="w-full py-2.5 rounded-lg text-sm font-bold transition flex items-center justify-center gap-2 <?php echo $donor['is_active'] ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-emerald-600 text-white hover:bg-emerald-700'; ?>">
                        <?php echo $donor['is_active'] ? 'Go Offline (Hide)' : 'Go Online (Visible)'; ?>
                    </button>
                </form>
                <p class="text-xs text-center text-gray-400 mt-2">
                    <?php echo $donor['is_active'] ? 'You are visible to recipients nearby.' : 'You will not appear in search results.'; ?>
                </p>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">

            <?php if ($is_eligible): ?>
            <div class="bg-gradient-to-r from-emerald-500 to-teal-600 rounded-2xl p-6 text-white shadow-lg relative overflow-hidden">
                <div class="absolute right-0 top-0 h-full w-1/3 bg-white/10 skew-x-12"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-6 h-6"></i> You are eligible to donate!
                        </h3>
                        <p class="text-emerald-50 mt-1 text-sm">Your body has recovered. You can make a difference today.</p>
                    </div>
      
                </div>
            </div>
            <?php else: ?>
            <div class="bg-white border border-orange-200 rounded-2xl p-6 shadow-sm">
                <div class="flex items-start gap-4">
                    <div class="bg-orange-100 p-3 rounded-full text-orange-600 shrink-0">
                        <i data-lucide="hourglass" class="w-6 h-6"></i>
                    </div>
                    <div class="w-full">
                        <h3 class="text-lg font-bold text-gray-900">Recovery Period</h3>
                        <p class="text-gray-600 text-sm mt-1">
                            Thank you for your donation on <strong><?php echo date('d M Y', strtotime($last_donation_date)); ?></strong>.
                        </p>
                        <div class="mt-4">
                            <div class="flex justify-between text-xs font-semibold text-gray-500 mb-1">
                                <span>Recovery Progress</span>
                                <span><?php echo $days_remaining; ?> days left</span>
                            </div>
                            <?php $percent = min(100, max(0, (90 - $days_remaining) / 90 * 100)); ?>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                <div class="bg-orange-500 h-2 rounded-full transition-all duration-1000" style="width: <?php echo $percent; ?>%"></div>
                            </div>
                            <p class="text-right text-xs text-orange-600 font-bold mt-2">Eligible: <?php echo $next_eligible_date; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 bg-red-100 rounded text-red-600"><i data-lucide="droplet" class="w-4 h-4"></i></div>
                        <p class="text-xs text-slate-500 uppercase font-bold tracking-wider">Donations</p>
                    </div>
                    <p class="text-2xl font-black text-slate-800"><?php echo $donor['total_donations']; ?></p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                     <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 bg-blue-100 rounded text-blue-600"><i data-lucide="heart" class="w-4 h-4"></i></div>
                        <p class="text-xs text-slate-500 uppercase font-bold tracking-wider">Saved</p>
                    </div>
                    <p class="text-2xl font-black text-slate-800"><?php echo $lives_saved; ?> <span class="text-xs text-gray-400 font-normal">Lives</span></p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                     <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 bg-purple-100 rounded text-purple-600"><i data-lucide="award" class="w-4 h-4"></i></div>
                        <p class="text-xs text-slate-500 uppercase font-bold tracking-wider">Impact</p>
                    </div>
                    <p class="text-lg font-bold text-slate-800">High</p>
                </div>
                <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                     <div class="flex items-center gap-2 mb-2">
                        <div class="p-1.5 bg-orange-100 rounded text-orange-600"><i data-lucide="calendar-clock" class="w-4 h-4"></i></div>
                        <p class="text-xs text-slate-500 uppercase font-bold tracking-wider">Last</p>
                    </div>
                    <p class="text-sm font-bold text-slate-800 truncate">
                        <?php echo $last_donation_date ? date('d M Y', strtotime($last_donation_date)) : 'N/A'; ?>
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="w-2 h-2 bg-red-500 rounded-full animate-pulse"></span> Incoming Request
                </h3>
            
                <?php if ($pending_request && $is_verified): ?>
                <div class="border-l-4 border-red-500 bg-red-50/50 p-5 rounded-r-lg">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="bg-red-100 text-red-700 text-[10px] font-bold px-2 py-0.5 rounded uppercase">Urgency: <?php echo htmlspecialchars($pending_request['urgency_level']); ?></span>
                                <span class="text-gray-400 text-xs">#<?php echo $pending_request['request_id']; ?></span>
                            </div>
                            <h2 class="text-lg font-bold text-gray-900">
                                Patient: <?php echo htmlspecialchars($pending_request['patient_name']); ?>
                            </h2>
                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($pending_request['hospital_name']); ?></p>
                        </div>
                        <div class="text-right">
                             <span class="inline-block bg-white border border-red-100 text-red-600 font-black text-xl px-3 py-1 rounded-lg shadow-sm">
                                <?php echo htmlspecialchars($pending_request['blood_group']); ?>
                             </span>
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-3 my-4 text-sm">
                        <div class="flex items-center gap-2 text-gray-600 bg-white p-2 rounded border border-red-100">
                            <i data-lucide="map-pin" class="w-4 h-4 text-red-400"></i>
                            <span class="truncate"><?php echo htmlspecialchars($pending_request['hospital_location']); ?></span>
                        </div>
                         <div class="flex items-center gap-2 text-gray-600 bg-white p-2 rounded border border-red-100">
                            <i data-lucide="phone" class="w-4 h-4 text-red-400"></i>
                            <span><?php echo htmlspecialchars($pending_request['contact_phone']); ?></span>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <?php if($is_eligible): ?>
                        <form method="POST" class="flex-1">
                            <input type="hidden" name="request_id" value="<?php echo $pending_request['request_id']; ?>">
                            <button type="submit" name="action_type" value="accepted" class="w-full bg-red-600 text-white py-2 rounded-lg hover:bg-red-700 font-bold shadow-sm transition text-sm flex items-center justify-center gap-2">
                                <i data-lucide="check" class="w-4 h-4"></i> Accept & Donate
                            </button>
                        </form>
                        <?php else: ?>
                        <div class="flex-1 bg-gray-200 text-gray-500 py-2 rounded-lg text-center font-bold cursor-not-allowed text-sm">
                            In Recovery
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="w-auto">
                            <input type="hidden" name="request_id" value="<?php echo $pending_request['request_id']; ?>">
                            <button type="submit" name="action_type" value="rejected" class="px-4 py-2 bg-white border border-gray-300 text-gray-600 rounded-lg hover:bg-gray-50 font-medium transition text-sm">
                                Decline
                            </button>
                        </form>
                    </div>
                </div>
                <?php elseif(!$is_verified && $pending_request): ?>
                    <div class="text-center py-8 bg-yellow-50 rounded-lg border border-yellow-100">
                         <i data-lucide="lock" class="w-8 h-8 text-yellow-400 mx-auto mb-2"></i>
                         <p class="text-yellow-700 font-medium">Verify account to see details</p>
                    </div>
                <?php else: ?>
                    <div class="text-center py-10 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                        <i data-lucide="inbox" class="w-10 h-10 text-gray-300 mx-auto mb-2"></i>
                        <p class="text-gray-500 font-medium">No pending requests</p>
                        <p class="text-gray-400 text-sm">We'll notify you when help is needed.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-bold text-gray-900">Recent History</h3>
                    <a href="#" class="text-xs font-semibold text-blue-600 hover:underline">View All</a>
                </div>
                
                <?php if (count($history) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Date</th>
                                <th class="px-6 py-3">Hospital</th>
                                <th class="px-6 py-3">Units</th>
                                <th class="px-6 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach($history as $record): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-3 font-medium text-gray-900">
                                    <?php echo date('M d, Y', strtotime($record['donation_date'])); ?>
                                </td>
                                <td class="px-6 py-3"><?php echo htmlspecialchars($record['hospital_name']); ?></td>
                                <td class="px-6 py-3"><?php echo $record['units']; ?> Unit(s)</td>
                                <td class="px-6 py-3 text-right">
                                    <span class="bg-green-100 text-green-700 py-1 px-2 rounded text-xs font-bold">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="p-8 text-center text-gray-500 text-sm">
                    No donation history records found.
                </div>
                <?php endif; ?>
            </div>

        </div>
      </div>
    </div>

    <div id="editModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="document.getElementById('editModal').classList.add('hidden')"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
                <form method="POST">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i data-lucide="edit-3" class="h-6 w-6 text-blue-600"></i>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">Edit Profile Details</h3>
                                <div class="mt-4 space-y-4">
                                    <div>
                                        <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                                        <input type="text" name="phone" id="phone" required value="<?php echo htmlspecialchars($donor['phone']); ?>" 
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 border p-2 text-sm">
                                    </div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label for="age" class="block text-sm font-medium text-gray-700">Age</label>
                                            <input type="number" name="age" id="age" required value="<?php echo $donor['age']; ?>" 
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 border p-2 text-sm">
                                        </div>
                                        <div>
                                            <label for="weight" class="block text-sm font-medium text-gray-700">Weight (Kg)</label>
                                            <input type="number" name="weight" id="weight" required value="<?php echo $donor['weight']; ?>" 
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 border p-2 text-sm">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="location" class="block text-sm font-medium text-gray-700">City / Location</label>
                                        <input type="text" name="location" id="location" required value="<?php echo htmlspecialchars($donor['location']); ?>" 
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 border p-2 text-sm">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" name="update_profile" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                            Save Changes
                        </button>
                        <button type="button" onclick="document.getElementById('editModal').classList.add('hidden')" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
      lucide.createIcons();
    </script>
  </body>
</html>