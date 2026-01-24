<?php
session_start();
require_once '../../db.php'; // Adjust path as needed

// --- 1. AUTHENTICATION ---
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$recipient_id = null;
$message = "";
$msg_type = ""; // 'success' or 'error'

// Get Recipient ID
try {
    $stmt = $pdo->prepare("SELECT id FROM recipients WHERE user_id = :uid");
    $stmt->execute(['uid' => $user_id]);
    $recipient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($recipient) {
        $recipient_id = $recipient['id'];
    } else {
        header("Location: recipient-profile-setup.php"); 
        exit();
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
}

// --- 2. HANDLE ACTIONS (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = $_POST['req_id'] ?? null;
    $action_type = $_POST['action_type'] ?? '';

    if ($request_id && $recipient_id) {
        try {
            $pdo->beginTransaction();

            if ($action_type === 'cancel') {
                // --- DELETE ACTION ---
                $del_stmt = $pdo->prepare("DELETE FROM blood_requests WHERE id = :id AND recipient_id = :rid");
                $del_stmt->execute(['id' => $request_id, 'rid' => $recipient_id]);

                $message = "Request deleted successfully.";
                $msg_type = "success";

            } elseif ($action_type === 'complete') {
                // --- COMPLETE ACTION ---
                
                // 1. Fetch details needed for History Log BEFORE updating status
                // We need to know who the donor was and what the blood details were
                $fetch_sql = "SELECT 
                                br.blood_group, 
                                br.units_required, 
                                br.hospital_name, 
                                dr.donor_id 
                              FROM blood_requests br
                              JOIN donation_requests dr ON br.id = dr.blood_request_id
                              WHERE br.id = :id AND br.recipient_id = :rid";
                              
                $stmt = $pdo->prepare($fetch_sql);
                $stmt->execute(['id' => $request_id, 'rid' => $recipient_id]);
                $request_details = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($request_details) {
                    // 2. Insert into donation_history
                    $history_sql = "INSERT INTO donation_history 
                                    (donor_id, recipient_id, blood_group, units, hospital_name, donation_date, status) 
                                    VALUES 
                                    (:did, :rid, :bg, :units, :hospital, CURDATE(), 'completed')";
                    
                    $hist_stmt = $pdo->prepare($history_sql);
                    $hist_stmt->execute([
                        'did'      => $request_details['donor_id'],
                        'rid'      => $recipient_id,
                        'bg'       => $request_details['blood_group'],
                        'units'    => $request_details['units_required'],
                        'hospital' => $request_details['hospital_name']
                    ]);

                    // 3. Mark blood request as completed
                    $stmt = $pdo->prepare("UPDATE blood_requests SET status = 'completed' WHERE id = :id AND recipient_id = :rid");
                    $stmt->execute(['id' => $request_id, 'rid' => $recipient_id]);

                    // 4. Mark donation request as completed
                    $stmt = $pdo->prepare("UPDATE donation_requests SET status = 'completed', completed_at = NOW() WHERE blood_request_id = :brid");
                    $stmt->execute(['brid' => $request_id]);

                    $message = "Donation completed and added to history! Thank you.";
                    $msg_type = "success";
                } else {
                    throw new Exception("Could not find request details to archive.");
                }
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error processing request: " . $e->getMessage();
            $msg_type = "error";
        }
    }
}

// --- 3. FETCH REQUESTS ---
$requests = [];
try {
    // Join blood_requests with donation_requests and donor user details
    $sql = "SELECT 
                br.id, br.blood_group, br.units_required, br.hospital_name, br.created_at, br.status as br_status,
                dr.status as dr_status, dr.appointment_date,
                u.full_name as donor_name, u.phone as donor_phone
            FROM blood_requests br
            LEFT JOIN donation_requests dr ON br.id = dr.blood_request_id
            LEFT JOIN donors d ON dr.donor_id = d.id
            LEFT JOIN users u ON d.user_id = u.id
            WHERE br.recipient_id = :rid
            ORDER BY br.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['rid' => $recipient_id]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
}

// Helper for status colors
function getStatusColor($status) {
    switch(strtolower($status)) {
        case 'pending': return 'bg-yellow-100 text-yellow-800 border-yellow-200';
        case 'sent': return 'bg-blue-50 text-blue-600 border-blue-100'; 
        case 'accepted': return 'bg-green-100 text-green-800 border-green-200';
        case 'completed': return 'bg-gray-100 text-gray-600 border-gray-200';
        case 'rejected': return 'bg-red-100 text-red-800 border-red-200';
        default: return 'bg-gray-100 text-gray-800';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>My Requests | Orion</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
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
                    <a href="donar-matching.php" class="text-sm font-medium text-purple-600 hover:text-purple-800 flex items-center gap-1">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i> New Request
                    </a>
                    <a href="recipient-dashboard.php" class="text-gray-500 hover:text-gray-900">
                        <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">My Donation Requests</h1>
            <p class="text-gray-500">Track status and manage your blood requirements.</p>
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg flex items-center <?php echo $msg_type === 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'; ?>">
                <i data-lucide="<?php echo $msg_type === 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-5 h-5 mr-2"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($requests)): ?>
            <div class="bg-white rounded-xl shadow-sm p-12 text-center border border-dashed border-gray-300">
                <div class="inline-flex bg-gray-100 p-4 rounded-full mb-4">
                    <i data-lucide="inbox" class="w-8 h-8 text-gray-400"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-900">No requests yet</h3>
                <p class="text-gray-500 mt-2 mb-6">You haven't made any blood donation requests yet.</p>
                <a href="donor-matching.php" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg font-bold hover:bg-red-700 transition-colors">
                    Find a Donor
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($requests as $req): 
                    // Determine display status
                    $display_status = $req['dr_status'] ? $req['dr_status'] : $req['br_status'];
                    $is_pending = in_array(strtolower($display_status), ['pending', 'sent']);
                    $is_accepted = strtolower($display_status) === 'accepted';
                    $is_completed = strtolower($display_status) === 'completed';
                ?>
                
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4">
                            <div>
                                <div class="flex items-center gap-3 mb-1">
                                    <span class="text-xs font-mono text-gray-400">#REQ-<?php echo $req['id']; ?></span>
                                    <span class="text-xs text-gray-500 flex items-center">
                                        <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
                                        <?php echo date('M d, Y', strtotime($req['created_at'])); ?>
                                    </span>
                                </div>
                                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                                    <span class="text-red-600"><?php echo htmlspecialchars($req['blood_group']); ?></span> Request
                                    <span class="text-gray-400 text-sm font-normal">for <?php echo $req['units_required']; ?> Unit(s)</span>
                                </h3>
                                <p class="text-gray-600 text-sm mt-1">
                                    <i data-lucide="map-pin" class="w-3 h-3 inline mr-1"></i>
                                    <?php echo htmlspecialchars($req['hospital_name']); ?>
                                </p>
                            </div>

                            <div class="px-3 py-1 rounded-full text-xs font-bold border uppercase tracking-wide <?php echo getStatusColor($display_status); ?>">
                                <?php echo htmlspecialchars($display_status); ?>
                            </div>
                        </div>

                        <div class="border-t border-gray-100 pt-4 flex flex-col md:flex-row justify-between items-center gap-4">
                            
                            <div class="flex items-center gap-3 w-full md:w-auto">
                                <div class="bg-blue-50 p-2 rounded-full text-blue-600">
                                    <i data-lucide="user" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase font-bold">Requested Donor</p>
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($req['donor_name']); ?></p>
                                    
                                    <?php if ($is_accepted): ?>
                                        <a href="tel:<?php echo htmlspecialchars($req['donor_phone']); ?>" class="text-sm text-green-600 hover:text-green-800 font-bold flex items-center gap-1 mt-1">
                                            <i data-lucide="phone" class="w-3 h-3"></i>
                                            <?php echo htmlspecialchars($req['donor_phone']); ?>
                                        </a>
                                    <?php elseif ($is_pending): ?>
                                        <span class="text-xs text-gray-400 italic">Contact details available after acceptance</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 w-full md:w-auto justify-end">
                                
                                <?php if ($is_pending): ?>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to DELETE this request? This cannot be undone.');">
                                        <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
                                        <input type="hidden" name="action_type" value="cancel">
                                        <button type="submit" class="px-4 py-2 bg-red-50 hover:bg-red-100 text-red-600 text-sm font-medium rounded-lg transition-colors flex items-center gap-2">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i> Delete Request
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($is_accepted): ?>
                                    <form method="POST" onsubmit="return confirm('Confirm that donation was received?');">
                                        <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
                                        <input type="hidden" name="action_type" value="complete">
                                        <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-bold rounded-lg shadow-sm flex items-center gap-2 transition-colors">
                                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                                            Mark Completed
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($is_completed): ?>
                                    <span class="flex items-center text-green-600 text-sm font-bold">
                                        <i data-lucide="check-check" class="w-4 h-4 mr-1"></i> Donation Received
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($req['appointment_date']): ?>
                    <div class="bg-gray-50 px-6 py-2 border-t border-gray-100 text-xs text-gray-500">
                         <span>Requested Date: <?php echo date('M d, Y', strtotime($req['appointment_date'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>