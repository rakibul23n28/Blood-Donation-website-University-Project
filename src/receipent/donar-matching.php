<?php
session_start();
// Adjust this path if your db.php is in a different folder
require_once '../../db.php'; 

// --- 1. AUTHENTICATION & PROFILE CHECK ---
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = "Guest";
$user_phone = ""; // To pre-fill the form
$recipient_id = null;
$success_msg = "";
$error_msg = "";

try {
    // Fetch User Details AND Recipient ID
    $stmt = $pdo->prepare("
        SELECT u.full_name, u.phone, r.id as recipient_id 
        FROM users u 
        LEFT JOIN recipients r ON u.id = r.user_id 
        WHERE u.id = :id
    ");
    $stmt->execute(['id' => $user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user_data) {
        $user_name = $user_data['full_name'];
        $user_phone = $user_data['phone']; // Capture phone for default value
        $recipient_id = $user_data['recipient_id'];
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
}

// --- 2. HANDLE REQUEST SUBMISSION (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_request') {
    
    // Validate Inputs
    $target_donor_id = $_POST['donor_id'] ?? null;
    $req_blood_type  = $_POST['req_blood_type'] ?? '';
    $req_units       = $_POST['req_units'] ?? 1;
    $req_location    = $_POST['req_location'] ?? '';
    $req_phone       = $_POST['req_phone'] ?? ''; // New Field
    $req_urgency     = $_POST['req_urgency'] ?? 'medium'; // Lowercase to match ENUM often
    $req_date        = $_POST['req_date'] ?? date('Y-m-d');
    
    if (!$recipient_id) {
        $error_msg = "Error: Recipient profile not found. Please complete your profile in settings.";
    } elseif (empty($target_donor_id) || empty($req_location) || empty($req_phone)) {
        $error_msg = "Please fill in all required fields (Location, Phone, Units).";
    } else {
        // --- TRANSACTION START ---
        $pdo->beginTransaction();
        try {
            // 1. Create the Master Blood Request
            // Added 'contact_phone' here
            $sql_br = "INSERT INTO blood_requests 
                       (recipient_id, patient_name, blood_group, units_required, hospital_name, hospital_location, contact_phone, urgency_level, status, created_at) 
                       VALUES (:rid, :pname, :bg, :units, :hosp, :loc, :phone, :urg, 'pending', NOW())";
            
            $stmt_br = $pdo->prepare($sql_br);
            $stmt_br->execute([
                'rid'   => $recipient_id,
                'pname' => $user_name, 
                'bg'    => $req_blood_type,
                'units' => $req_units,
                'hosp'  => $req_location, 
                'loc'   => $req_location,
                'phone' => $req_phone,
                'urg'   => strtolower($req_urgency) // Ensure lowercase for ENUM
            ]);
            
            $new_blood_request_id = $pdo->lastInsertId();

            // 2. Create the Donation Request Link
            // FIX: Removed 'created_at' (not in your schema)
            // FIX: Changed status 'pending' to 'sent' (to match your schema ENUM)
            $sql_dr = "INSERT INTO donation_requests 
                       (blood_request_id, donor_id, status, appointment_date, appointment_time) 
                       VALUES (:brid, :did, 'sent', :adate, '10:00:00')";
            
            $stmt_dr = $pdo->prepare($sql_dr);
            $stmt_dr->execute([
                'brid'  => $new_blood_request_id,
                'did'   => $target_donor_id,
                'adate' => $req_date
            ]);

            $pdo->commit();
            $success_msg = "Request Sent! The donor has been notified.";
            // --- TRANSACTION END ---

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_msg = "Database Error: " . $e->getMessage();
        }
    }
}

// --- 3. SEARCH & SCORING LOGIC ---
$search_blood = $_GET['blood_type'] ?? '';
$search_location = $_GET['location'] ?? '';
$search_units = $_GET['units'] ?? 1;

$matches = [];

if ($search_blood) {
    try {
        $sql = "SELECT d.id as donor_id, d.user_id, d.blood_group, d.location, d.total_donations, d.last_donation_date, 
                       u.full_name, u.email, u.phone 
                FROM donors d 
                JOIN users u ON d.user_id = u.id 
                WHERE d.is_active = 1 
                AND u.status = 'approved' 
                AND d.blood_group = :bg";

        $params = ['bg' => $search_blood];

        if (!empty($search_location)) {
            $sql .= " AND d.location LIKE :loc";
            $params['loc'] = "%$search_location%";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $raw_donors = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // --- AI SCORING ALGORITHM ---
        foreach ($raw_donors as $donor) {
            $score = 0;
            $reasons = [];

            // 1. Blood Type Match
            $score += 50; 
            $reasons[] = "Perfect blood type match";

            // 2. Location Analysis
            if (!empty($search_location) && stripos($donor['location'], $search_location) !== false) {
                $score += 30;
                $reasons[] = "Located in requested city";
            } elseif (!empty($donor['location'])) {
                $score += 10;
            }

            // 3. Reliability
            if ($donor['total_donations'] > 5) {
                $score += 15;
                $reasons[] = "Experienced donor";
            }

            // 4. Availability Check
            $is_available = true;
            if ($donor['last_donation_date']) {
                $days_since = (strtotime("now") - strtotime($donor['last_donation_date'])) / (60 * 60 * 24);
                if ($days_since < 56) { 
                    $score -= 40; 
                    $is_available = false;
                    $reasons[] = "Recovering from recent donation";
                } else {
                    $score += 5;
                }
            } else {
                $reasons[] = "Ready for first donation";
            }

            $score = min($score, 100);
            
            $donor['match_score'] = $score;
            $donor['match_reasons'] = $reasons;
            $donor['is_available'] = $is_available;
            
            if ($is_available && $score > 20) {
                $matches[] = $donor;
            }
        }

        usort($matches, function($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

    } catch (PDOException $e) {
        $error_msg = "Search Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>AI Donor Matching | Orion</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .modal { transition: opacity 0.25s ease; }
        body.modal-active { overflow-x: hidden; overflow-y: visible !important; }
    </style>
</head>

<body class="bg-gray-50 min-h-screen font-sans text-gray-800">
    
    <nav class="bg-white shadow-sm sticky top-0 z-40 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <a href="recipient-dashboard.php" class="flex items-center space-x-3">
                    <div class="bg-red-600 p-1.5 rounded-lg">
                        <i data-lucide="droplet" class="text-white w-5 h-5"></i>
                    </div>
                    <span class="text-xl text-gray-900 font-bold tracking-tight">Orion</span>
                </a>

                <div class="flex items-center space-x-4">
                    <a href="recipient-dashboard.php" class="hidden md:flex items-center space-x-2 px-4 py-2 text-gray-600 hover:text-gray-900 transition-colors">
                        <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                        <span>Dashboard</span>
                    </a>
                    <div class="flex items-center space-x-2 px-3 py-1.5 bg-gray-100 rounded-full">
                        <i data-lucide="user" class="w-4 h-4 text-gray-500"></i>
                        <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($user_name); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <?php if ($success_msg): ?>
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm flex items-center animate-pulse">
            <i data-lucide="check-circle-2" class="w-6 h-6 mr-3"></i>
            <div>
                <p class="font-bold">Success!</p>
                <p class="text-sm"><?php echo $success_msg; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm flex items-center">
            <i data-lucide="alert-triangle" class="w-6 h-6 mr-3"></i>
            <div>
                <p class="font-bold">Error</p>
                <p class="text-sm"><?php echo $error_msg; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="mb-8 text-center md:text-left">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Find a Donor</h1>
            <p class="text-gray-500">Use our AI-powered matching system to find the most suitable donor near you.</p>
        </div>

        <form method="GET" action="" class="bg-white rounded-xl shadow-sm p-6 mb-10 border border-gray-200">
            <div class="flex items-center space-x-2 mb-6 pb-4 border-b border-gray-100">
                <div class="bg-purple-100 p-2 rounded-lg text-purple-600">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </div>
                <h2 class="text-xl text-gray-900 font-bold">Search Criteria</h2>
            </div>

            <div class="grid md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Blood Type Required *</label>
                    <div class="relative">
                        <select name="blood_type" class="w-full pl-4 pr-10 py-3 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none appearance-none transition-all" required>
                            <option value="">Select Type</option>
                            <?php 
                            $types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                            foreach($types as $t) {
                                $selected = ($search_blood == $t) ? 'selected' : '';
                                echo "<option value='$t' $selected>$t</option>";
                            }
                            ?>
                        </select>
                        <i data-lucide="chevron-down" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"></i>
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Location (City/Area)</label>
                    <div class="relative">
                        <i data-lucide="map-pin" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                        <input type="text" name="location" value="<?php echo htmlspecialchars($search_location); ?>" class="w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none transition-all" placeholder="e.g. New York" />
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">Units Needed</label>
                    <div class="relative">
                         <i data-lucide="droplet" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                        <input type="number" name="units" min="1" max="10" value="<?php echo $search_units; ?>" class="w-full pl-10 pr-4 py-3 bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none transition-all" />
                    </div>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end">
                <button type="submit" class="bg-gray-900 text-white px-8 py-3 rounded-lg hover:bg-black font-bold shadow-lg shadow-gray-200 transition-all flex items-center gap-2 transform hover:-translate-y-0.5">
                    <i data-lucide="sparkles" class="w-4 h-4"></i> Match Donors
                </button>
            </div>
        </form>

        <?php if ($search_blood && empty($matches)): ?>
            <div class="bg-white rounded-xl shadow-sm p-12 text-center border border-dashed border-gray-300">
                <div class="inline-flex bg-gray-100 p-4 rounded-full mb-4">
                    <i data-lucide="search-x" class="w-8 h-8 text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">No matching donors found</h3>
                <p class="text-gray-500 mt-2 max-w-md mx-auto">We couldn't find any active donors matching your specific criteria. Try expanding your location search.</p>
            </div>
        <?php elseif (!empty($matches)): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-900">Top Recommendations (<?php echo count($matches); ?>)</h3>
                <span class="text-sm text-gray-500 bg-white px-3 py-1 rounded-full border border-gray-200">Sorted by compatibility</span>
            </div>

            <div class="space-y-4">
                <?php 
                $rank = 1;
                foreach ($matches as $donor): 
                    $scoreClass = $donor['match_score'] >= 80 ? 'text-green-600 bg-green-50 ring-green-100' : ($donor['match_score'] >= 50 ? 'text-yellow-600 bg-yellow-50 ring-yellow-100' : 'text-red-600 bg-red-50 ring-red-100');
                    $borderClass = $rank === 1 ? 'border-purple-200 ring-4 ring-purple-50' : 'border-gray-100';
                ?>
                <div class="bg-white rounded-xl shadow-sm p-6 border <?php echo $borderClass; ?> transition-all hover:shadow-md relative group">
                    <?php if($rank === 1): ?>
                        <div class="absolute -top-3 left-6 bg-purple-600 text-white text-xs font-bold px-3 py-1 rounded-full flex items-center shadow-sm">
                            <i data-lucide="crown" class="w-3 h-3 mr-1"></i> Best Match
                        </div>
                    <?php endif; ?>

                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                        <div class="flex items-center gap-5">
                            <div class="flex flex-col items-center">
                                <span class="text-2xl font-black text-gray-200 italic select-none">#<?php echo $rank++; ?></span>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                                    <?php echo htmlspecialchars($donor['full_name']); ?>
                                </h3>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <span class="px-2.5 py-0.5 rounded-md bg-red-100 text-red-700 text-xs font-bold border border-red-200">
                                        <?php echo htmlspecialchars($donor['blood_group']); ?>
                                    </span>
                                    <span class="text-gray-500 text-sm flex items-center">
                                        <i data-lucide="map-pin" class="w-3 h-3 mr-1"></i> 
                                        <?php echo htmlspecialchars($donor['location']); ?>
                                    </span>
                                </div>
                                <div class="mt-3 text-sm text-gray-600 flex flex-wrap gap-2">
                                    <?php foreach($donor['match_reasons'] as $reason): ?>
                                        <span class="inline-flex items-center px-2 py-1 bg-gray-50 text-gray-600 rounded text-xs border border-gray-200">
                                            <i data-lucide="check" class="w-3 h-3 mr-1 text-green-500"></i>
                                            <?php echo $reason; ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-6 w-full md:w-auto justify-between md:justify-end">
                            <div class="text-center">
                                <div class="text-2xl font-black <?php echo str_replace('bg-', 'text-', $scoreClass); ?>">
                                    <?php echo $donor['match_score']; ?>%
                                </div>
                                <div class="text-xs text-gray-400 uppercase font-bold tracking-wider">Match</div>
                            </div>
                            
                            <button onclick="openRequestModal('<?php echo $donor['donor_id']; ?>', '<?php echo addslashes($donor['full_name']); ?>', '<?php echo $search_blood; ?>')" 
                                class="bg-gray-900 hover:bg-black text-white px-6 py-3 rounded-lg font-bold transition-colors flex items-center gap-2 shadow-lg shadow-gray-200">
                                <span>Request</span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="requestModal" class="modal opacity-0 pointer-events-none fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="modal-overlay absolute inset-0 bg-gray-900/60 backdrop-blur-sm" onclick="closeRequestModal()"></div>
        
        <div class="modal-container bg-white w-full max-w-lg mx-auto rounded-2xl shadow-2xl z-50 overflow-y-auto transform scale-95 transition-transform duration-200">
            <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-900">Send Donation Request</h3>
                <div class="cursor-pointer p-1 hover:bg-gray-200 rounded-full transition-colors" onclick="closeRequestModal()">
                    <i data-lucide="x" class="w-5 h-5 text-gray-500"></i>
                </div>
            </div>

            <div class="p-6">
                <form method="POST" action="" class="space-y-5">
                    <input type="hidden" name="action" value="confirm_request">
                    <input type="hidden" id="modal_donor_id" name="donor_id">
                    
                    <div class="bg-blue-50 border border-blue-100 p-4 rounded-xl flex items-start gap-3">
                        <div class="bg-blue-100 p-2 rounded-lg text-blue-600">
                            <i data-lucide="user-check" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-sm text-blue-800 font-medium">Requesting donation from:</p>
                            <p class="text-lg font-bold text-blue-900" id="modal_donor_name">Donor Name</p>
                        </div>
                    </div>

                    <input type="hidden" id="modal_blood_type" name="req_blood_type">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Units Required</label>
                            <input type="number" name="req_units" value="<?php echo htmlspecialchars($search_units); ?>" min="1" max="5" class="w-full border-gray-300 border px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Date Needed</label>
                            <input type="date" name="req_date" value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>" class="w-full border-gray-300 border px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Contact Phone</label>
                        <input type="text" name="req_phone" value="<?php echo htmlspecialchars($user_phone); ?>" class="w-full border-gray-300 border px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="e.g. +1 234 567 890" required>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Hospital / Location</label>
                        <input type="text" name="req_location" value="<?php echo htmlspecialchars($search_location); ?>" class="w-full border-gray-300 border px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none" placeholder="e.g. City Hospital, Ward 3" required>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Urgency Level</label>
                        <select name="req_urgency" class="w-full border-gray-300 border px-3 py-2 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="low">Low (Planned procedure)</option>
                            <option value="medium" selected>Medium (Within 2-3 days)</option>
                            <option value="high">High (Within 24 hours)</option>
                            <option value="critical">Critical (Immediate)</option>
                        </select>
                    </div>

                    <div class="pt-4 flex gap-3">
                        <button type="button" onclick="closeRequestModal()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors">Cancel</button>
                        <button type="submit" class="flex-1 px-4 py-3 bg-red-600 text-white rounded-lg font-bold hover:bg-red-700 shadow-md transition-colors flex justify-center items-center gap-2">
                            <span>Confirm Request</span>
                            <i data-lucide="send" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Initialize Icons
        lucide.createIcons();

        // Modal Logic
        const modal = document.getElementById('requestModal');
        const modalContainer = modal.querySelector('.modal-container');

        function openRequestModal(donorId, donorName, bloodType) {
            document.getElementById('modal_donor_id').value = donorId;
            document.getElementById('modal_donor_name').innerText = donorName;
            document.getElementById('modal_blood_type').value = bloodType;
            
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modalContainer.classList.remove('scale-95');
            modalContainer.classList.add('scale-100');
            document.body.classList.add('modal-active');
        }

        function closeRequestModal() {
            modal.classList.add('opacity-0', 'pointer-events-none');
            modalContainer.classList.remove('scale-100');
            modalContainer.classList.add('scale-95');
            document.body.classList.remove('modal-active');
        }

        // Close on Escape key
        document.onkeydown = function(evt) {
            evt = evt || window.event;
            if (evt.keyCode == 27) {
                closeRequestModal();
            }
        };
    </script>
</body>
</html>