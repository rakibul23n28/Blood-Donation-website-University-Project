<?php
session_start();
require_once '../../db.php'; 

// --- 1. GET DONOR ID FROM URL ---
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid Donor ID.");
}

$donor_id = intval($_GET['id']);
$viewer_id = $_SESSION['user_id'] ?? null; 
$message = "";
$message_type = "";

// --- 2. HANDLE BLOOD REQUEST SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    if (!$viewer_id) {
        header("Location: ../../login.php");
        exit();
    }

    try {
        // A. Get Recipient ID associated with the current User ID
        $rec_stmt = $pdo->prepare("SELECT id FROM recipients WHERE user_id = ?");
        $rec_stmt->execute([$viewer_id]);
        $recipient_data = $rec_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$recipient_data) {
            throw new Exception("You must have a valid Recipient profile to request blood. Please complete your profile.");
        }
        $recipient_id = $recipient_data['id'];

        // B. Start Transaction
        $pdo->beginTransaction();

        // 1. Insert into blood_requests
        $req_sql = "INSERT INTO blood_requests 
                    (recipient_id, patient_name, blood_group, units_required, hospital_name, hospital_location, contact_phone, urgency_level, is_emergency, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $req_stmt = $pdo->prepare($req_sql);
        $is_emergency = isset($_POST['is_emergency']) ? 1 : 0;
        
        $req_stmt->execute([
            $recipient_id,
            $_POST['patient_name'],
            $_POST['blood_group'],
            $_POST['units_required'],
            $_POST['hospital_name'],
            $_POST['hospital_location'],
            $_POST['contact_phone'],
            $_POST['urgency_level'],
            $is_emergency
        ]);
        
        $blood_request_id = $pdo->lastInsertId();

        // 2. Insert into donation_requests (The specific match)
        $match_sql = "INSERT INTO donation_requests (blood_request_id, donor_id, status) VALUES (?, ?, 'sent')";
        $match_stmt = $pdo->prepare($match_sql);
        $match_stmt->execute([$blood_request_id, $donor_id]);

        $pdo->commit();
        $message = "Request sent successfully! The donor has been notified.";
        $message_type = "success";

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = "Error: " . $e->getMessage();
        $message_type = "error";
    }
}

// --- 3. FETCH SPECIFIC DONOR DATA ---
// Added u.created_at to the selection
$sql = "SELECT u.full_name, u.email, u.phone, u.created_at,
               d.id, d.blood_group, d.location, d.total_donations, 
               d.last_donation_date, d.is_active, d.age, d.weight
        FROM donors d 
        JOIN users u ON d.user_id = u.id 
        WHERE d.id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$donor_id]);
$donor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$donor) {
    die("Donor not found.");
}

// --- 4. CALCULATE ELIGIBILITY ---
$last_date = $donor['last_donation_date'];
$is_eligible = true;
$next_eligible_date = "Now";

if ($last_date) {
    $last_date_obj = new DateTime($last_date);
    $today = new DateTime();
    $eligibility_date = clone $last_date_obj;
    $eligibility_date->modify('+90 days'); 
    if ($today < $eligibility_date) {
        $is_eligible = false;
        $next_eligible_date = $eligibility_date->format('d M, Y');
    }
}

// --- 5. FETCH HISTORY ---
$hist_sql = "SELECT donation_date, hospital_name 
             FROM donation_history 
             WHERE donor_id = ? 
             ORDER BY donation_date DESC LIMIT 3";
$hist_stmt = $pdo->prepare($hist_sql);
$hist_stmt->execute([$donor_id]);
$history = $hist_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Request Blood from <?php echo htmlspecialchars($donor['full_name']); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 min-h-screen font-sans text-slate-800 relative">

    <?php if($message): ?>
        <div class="max-w-4xl mx-auto mt-4 px-4">
            <div class="<?php echo $message_type == 'success' ? 'bg-green-100 text-green-700 border-green-200' : 'bg-red-100 text-red-700 border-red-200'; ?> border px-4 py-3 rounded-xl flex items-center gap-2">
                <i data-lucide="<?php echo $message_type == 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-5 h-5"></i>
                <?php echo $message; ?>
            </div>
        </div>
    <?php endif; ?>

    <nav class="bg-white shadow-sm border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 h-16 flex justify-between items-center">
            <a href="javascript:history.back()" class="flex items-center gap-2 font-bold text-xl hover:text-red-600 transition">
                <i data-lucide="arrow-left" class="w-5 h-5"></i> Back
            </a>
            <span class="text-slate-400 text-sm">Donor Profile #<?php echo $donor['id']; ?></span>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-4 py-8">
        
        <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden mb-6">
            <div class="h-32 bg-gradient-to-r from-slate-700 to-slate-900 relative">
                <div class="absolute top-4 right-4">
                    <?php if($donor['is_active'] && $is_eligible): ?>
                        <span class="bg-green-500 text-white px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide shadow-sm flex items-center gap-1">
                            <i data-lucide="check-circle" class="w-3 h-3"></i> Available
                        </span>
                    <?php elseif(!$is_eligible): ?>
                        <span class="bg-orange-500 text-white px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide shadow-sm flex items-center gap-1">
                            <i data-lucide="clock" class="w-3 h-3"></i> Recovering
                        </span>
                    <?php else: ?>
                        <span class="bg-gray-500 text-white px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide shadow-sm">Offline</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="px-6 pb-6 relative">
                <div class="flex justify-between items-end -mt-12 mb-6">
                    <div class="relative">
                        <div class="w-24 h-24 bg-white p-1 rounded-full shadow-lg">
                            <div class="w-full h-full bg-slate-100 rounded-full flex items-center justify-center text-slate-400 overflow-hidden">
                                <i data-lucide="user" class="w-12 h-12"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <div class="bg-red-50 text-red-600 border border-red-100 px-4 py-2 rounded-xl shadow-sm">
                            <span class="block text-xs uppercase font-bold text-red-400">Blood Group</span>
                            <span class="block text-3xl font-black"><?php echo htmlspecialchars($donor['blood_group']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row justify-between gap-6">
                    <div class="flex-1">
                        <h1 class="text-2xl font-bold text-slate-900 mb-1 flex items-center gap-2">
                            <?php echo htmlspecialchars($donor['full_name']); ?>
                            <i data-lucide="badge-check" class="w-5 h-5 text-blue-500 fill-current"></i>
                        </h1>
                        <div class="flex flex-wrap gap-4 text-sm text-slate-500 mb-4">
                            <span class="flex items-center gap-1"><i data-lucide="map-pin" class="w-4 h-4"></i> <?php echo htmlspecialchars($donor['location']); ?></span>
                            <span class="flex items-center gap-1"><i data-lucide="calendar-days" class="w-4 h-4"></i> Joined <?php echo date('M Y', strtotime($donor['created_at'])); ?></span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 min-w-[200px]">
                        <?php if($viewer_id): ?>
                            <button onclick="openModal()" class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                <i data-lucide="send" class="w-4 h-4"></i> Request Blood
                            </button>
                            <a href="tel:<?php echo htmlspecialchars($donor['phone']); ?>" class="bg-white border border-slate-300 text-slate-700 font-bold py-3 px-4 rounded-xl hover:bg-slate-50 transition flex items-center justify-center gap-2">
                                <i data-lucide="phone" class="w-4 h-4"></i> Call Donor
                            </a>
                        <?php else: ?>
                            <a href="../login.php" class="bg-slate-800 text-white font-bold py-3 px-4 rounded-xl shadow-md flex items-center justify-center gap-2 text-center text-sm">
                                <i data-lucide="lock" class="w-4 h-4"></i> Login to Contact
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid md:grid-cols-3 gap-6">
            <div class="md:col-span-1 space-y-4">
                
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Total Donations</h3>
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-red-100 text-red-600 rounded-lg">
                            <i data-lucide="droplet" class="w-5 h-5"></i>
                        </div>
                        <span class="text-2xl font-black text-slate-800"><?php echo $donor['total_donations']; ?></span>
                    </div>
                </div>
                
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Next Eligible</h3>
                    <div class="flex items-center gap-3">
                        <div class="p-2 <?php echo $is_eligible ? 'bg-green-100 text-green-600' : 'bg-orange-100 text-orange-600'; ?> rounded-lg">
                            <i data-lucide="calendar" class="w-5 h-5"></i>
                        </div>
                        <span class="text-lg font-bold text-slate-800"><?php echo $next_eligible_date; ?></span>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4 border-b border-slate-100 pb-2">About Donor</h3>
                    <ul class="space-y-3">
                        <li class="flex justify-between items-center text-sm">
                            <span class="text-slate-500 flex items-center gap-2"><i data-lucide="user" class="w-4 h-4"></i> Age</span>
                            <span class="font-bold text-slate-800"><?php echo $donor['age'] ? $donor['age'] . ' Years' : 'N/A'; ?></span>
                        </li>
                        <li class="flex justify-between items-center text-sm">
                            <span class="text-slate-500 flex items-center gap-2"><i data-lucide="scale" class="w-4 h-4"></i> Weight</span>
                            <span class="font-bold text-slate-800"><?php echo $donor['weight'] ? $donor['weight'] . ' Kg' : 'N/A'; ?></span>
                        </li>
                        <?php if($viewer_id): // Only show email if logged in ?>
                        <li class="flex justify-between items-center text-sm pt-2 border-t border-slate-100">
                            <span class="text-slate-500 flex items-center gap-2"><i data-lucide="mail" class="w-4 h-4"></i> Email</span>
                        </li>
                        <li class="text-sm font-medium text-slate-800 break-all">
                            <?php echo htmlspecialchars($donor['email']); ?>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <div class="md:col-span-2">
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden h-full">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                        <h3 class="font-bold text-slate-800">Recent Activity</h3>
                    </div>
                    <?php if(count($history) > 0): ?>
                        <div class="divide-y divide-slate-100">
                            <?php foreach($history as $record): ?>
                            <div class="px-6 py-4 flex items-center gap-4 hover:bg-slate-50 transition">
                                <div class="w-2 h-2 rounded-full bg-slate-300"></div>
                                <div>
                                    <p class="text-sm font-medium text-slate-900">Donated Blood</p>
                                    <p class="text-xs text-slate-500">at <?php echo htmlspecialchars($record['hospital_name']); ?></p>
                                </div>
                                <div class="ml-auto text-xs font-semibold text-slate-400"><?php echo date('M d, Y', strtotime($record['donation_date'])); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-8 text-center text-slate-400">
                            <i data-lucide="activity" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                            <p class="text-sm">No recent donation history available.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div id="requestModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="closeModal()"></div>
        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <div class="bg-red-50 px-4 py-3 sm:px-6 flex justify-between items-center border-b border-red-100">
                    <h3 class="text-lg font-bold text-red-800 flex items-center gap-2">
                        <i data-lucide="heart-pulse" class="w-5 h-5"></i> Request Blood
                    </h3>
                    <button type="button" onclick="closeModal()" class="text-red-400 hover:text-red-600">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>
                <form method="POST" action="" class="px-4 py-4 sm:p-6 space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Patient Name</label>
                            <input type="text" name="patient_name" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm focus:ring-red-500 focus:border-red-500" placeholder="Full Name">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Units</label>
                            <input type="number" name="units_required" required min="1" max="10" value="1" class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm focus:ring-red-500 focus:border-red-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Blood Group Required</label>
                        <select name="blood_group" class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm bg-slate-50" required>
                            <option value="<?php echo $donor['blood_group']; ?>" selected><?php echo $donor['blood_group']; ?> (Donor's Group)</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                        </select>
                        <p class="text-xs text-slate-400 mt-1">Defaulted to donor's group, change if compatible.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Hospital Name</label>
                        <input type="text" name="hospital_name" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm focus:ring-red-500 focus:border-red-500" placeholder="e.g. City General Hospital">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Hospital Location</label>
                        <input type="text" name="hospital_location" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm focus:ring-red-500 focus:border-red-500" placeholder="Area, City">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Contact Phone</label>
                            <input type="tel" name="contact_phone" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm focus:ring-red-500 focus:border-red-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Urgency</label>
                            <select name="urgency_level" required class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm focus:ring-red-500 focus:border-red-500">
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 pt-2">
                        <input type="checkbox" id="is_emergency" name="is_emergency" class="h-4 w-4 rounded border-gray-300 text-red-600 focus:ring-red-500">
                        <label for="is_emergency" class="text-sm text-slate-700 font-medium">This is an Emergency</label>
                    </div>
                    <div class="mt-5 sm:mt-6">
                        <button type="submit" name="submit_request" class="inline-flex w-full justify-center rounded-lg bg-red-600 px-3 py-3 text-sm font-bold text-white shadow-sm hover:bg-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                            Confirm Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
        const modal = document.getElementById('requestModal');
        function openModal() { modal.classList.remove('hidden'); }
        function closeModal() { modal.classList.add('hidden'); }
        document.addEventListener('keydown', function(event) {
            if (event.key === "Escape") { closeModal(); }
        });
    </script>
</body>
</html>