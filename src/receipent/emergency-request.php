<?php
session_start();
require_once '../../db.php'; // Path to your PDO connection file

// --- 1. SESSION CHECK ---
if (!isset($_SESSION['user_id'])) {
    // Redirect to login if session is missing
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// --- 2. HANDLE FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Find the recipient_id for the logged-in user
        $stmt_rec = $pdo->prepare("SELECT id FROM recipients WHERE user_id = :uid");
        $stmt_rec->execute(['uid' => $user_id]);
        $recipient = $stmt_rec->fetch(PDO::FETCH_ASSOC);

        if ($recipient) {
            $recipient_id = $recipient['id'];

            // Insert into blood_requests using your exact table columns
            $sql = "INSERT INTO blood_requests (
                        recipient_id, patient_name, blood_group, units_required, 
                        hospital_name, hospital_location, contact_phone, 
                        urgency_level, is_emergency, status
                    ) VALUES (
                        :rid, :pname, :bg, :units, :hname, :hloc, :phone, :urgency, 1, 'pending'
                    )";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'rid'     => $recipient_id,
                'pname'   => $_POST['patient_name'],
                'bg'      => $_POST['blood_group'],
                'units'   => $_POST['units_required'],
                'hname'   => $_POST['hospital_name'],
                'hloc'    => $_POST['hospital_location'],
                'phone'   => $_POST['contact_phone'],
                'urgency' => $_POST['urgency_level'] // ENUM: low, medium, high, critical
            ]);

            $success_msg = "Emergency request posted! Donors are being notified.";
        } else {
            $error_msg = "You must be registered as a recipient to post requests.";
        }
    } catch (PDOException $e) {
        $error_msg = "Database Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Post Emergency Request</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-slate-50 min-h-screen">

    <nav class="bg-white border-b px-6 py-4 flex justify-between items-center">
        <a href="recipient-dashboard.php" class="flex items-center gap-2 text-red-600 font-bold text-xl">
            <i data-lucide="droplet"></i> Orion
        </a>
        <a href="recipient-dashboard.php" class="text-gray-600 hover:text-gray-900 flex items-center gap-1">
            <i data-lucide="x" class="w-5 h-5"></i> Close
        </a>
    </nav>

    <div class="max-w-2xl mx-auto py-12 px-4">
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="bg-red-600 p-6 text-white text-center">
                <i data-lucide="alert-octagon" class="w-12 h-12 mx-auto mb-2"></i>
                <h1 class="text-2xl font-bold">Post Emergency Blood Request</h1>
                <p class="text-red-100 opacity-90">Fill this out only for immediate medical emergencies.</p>
            </div>

            <form method="POST" class="p-8 space-y-6">
                <?php if($success_msg): ?>
                    <div class="p-4 bg-green-50 text-green-700 rounded-lg border border-green-200"><?php echo $success_msg; ?></div>
                <?php endif; ?>
                <?php if($error_msg): ?>
                    <div class="p-4 bg-red-50 text-red-700 rounded-lg border border-red-200"><?php echo $error_msg; ?></div>
                <?php endif; ?>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Patient Name</label>
                        <input type="text" name="patient_name" required class="w-full border rounded-lg px-4 py-2 focus:ring-2 focus:ring-red-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Blood Group</label>
                        <select name="blood_group" required class="w-full border rounded-lg px-4 py-2 focus:ring-2 focus:ring-red-500 outline-none">
                            <option value="">Select</option>
                            <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
                            <option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Units Needed</label>
                        <input type="number" name="units_required" min="1" max="10" value="1" required class="w-full border rounded-lg px-4 py-2">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Urgency Level</label>
                        <select name="urgency_level" required class="w-full border rounded-lg px-4 py-2 focus:ring-2 focus:ring-red-500 outline-none">
                            <option value="high">High</option>
                            <option value="critical">Critical (Immediate)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Hospital Name</label>
                    <input type="text" name="hospital_name" required class="w-full border rounded-lg px-4 py-2 focus:ring-2 focus:ring-red-500 outline-none" placeholder="e.g. Apollo Hospital">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Hospital Location (Area/City)</label>
                    <input type="text" name="hospital_location" required class="w-full border rounded-lg px-4 py-2 focus:ring-2 focus:ring-red-500 outline-none" placeholder="e.g. Downtown, NY">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Contact Phone</label>
                    <input type="tel" name="contact_phone" required class="w-full border rounded-lg px-4 py-2 focus:ring-2 focus:ring-red-500 outline-none">
                </div>

                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-xl transition shadow-lg flex items-center justify-center gap-2">
                    <i data-lucide="send" class="w-5 h-5"></i> Broadcast Emergency
                </button>
            </form>
        </div>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>