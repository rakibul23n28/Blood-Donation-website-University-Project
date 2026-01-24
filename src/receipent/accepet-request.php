<?php
include '../../db.php'; // This defines $pdo
session_start();

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recipient') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // 2. Fetch Recipient ID
    $stmt = $pdo->prepare("SELECT id FROM recipients WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $recipient = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$recipient) {
        die("Recipient profile not found.");
    }
    $recipient_id = $recipient['id'];

    // 3. Fetch Stats
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(dr.id) as total_matches,
            SUM(CASE WHEN dr.status = 'accepted' THEN 1 ELSE 0 END) as upcoming,
            SUM(CASE WHEN dr.status = 'completed' THEN 1 ELSE 0 END) as successful
        FROM donation_requests dr
        JOIN blood_requests br ON dr.blood_request_id = br.id
        WHERE br.recipient_id = ?
    ");
    $stats_stmt->execute([$recipient_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

    // 4. Fetch the Matches List
    $list_stmt = $pdo->prepare("
        SELECT 
            dr.id as match_id,
            dr.status as match_status,
            dr.appointment_date,
            dr.appointment_time,
            dr.completed_at,
            br.patient_name,
            br.blood_group,
            br.hospital_name,
            u_donor.full_name as donor_name,
            u_donor.phone as donor_phone,
            d.blood_group as donor_blood_type
        FROM donation_requests dr
        JOIN blood_requests br ON dr.blood_request_id = br.id
        JOIN donors d ON dr.donor_id = d.id
        JOIN users u_donor ON d.user_id = u_donor.id
        WHERE br.recipient_id = ? AND dr.status IN ('accepted', 'completed')
        ORDER BY dr.status ASC, dr.appointment_date ASC
    ");
    $list_stmt->execute([$recipient_id]);
    $matches = $list_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donor Matches | Orion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide/dist/umd/lucide.js"></script>
</head>
<body class="bg-gray-50 text-gray-800">

    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 h-16 flex justify-between items-center">
            <div class="flex items-center space-x-2 text-red-600">
                <i data-lucide="droplet" class="fill-current"></i>
                <span class="text-xl font-bold tracking-tight text-gray-900">ORION</span>
            </div>
            <a href="recipient-dashboard.php" class="text-sm font-medium text-gray-600 hover:text-red-600 flex items-center">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i> Dashboard
            </a>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 py-10">
        <header class="mb-10">
            <h1 class="text-3xl font-extrabold text-gray-900">Accepted by Donors</h1>
            <p class="text-gray-500">Track donors who have committed to your requests.</p>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs font-bold text-gray-400 uppercase">Total Donors Matched</p>
                <p class="text-3xl font-black"><?php echo $stats['total_matches'] ?? 0; ?></p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs font-bold text-gray-400 uppercase text-blue-500">Scheduled</p>
                <p class="text-3xl font-black text-blue-600"><?php echo $stats['upcoming'] ?? 0; ?></p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs font-bold text-gray-400 uppercase text-green-500">Completed</p>
                <p class="text-3xl font-black text-green-600"><?php echo $stats['successful'] ?? 0; ?></p>
            </div>
        </div>

        <div class="space-y-6">
            <?php if (count($matches) > 0): ?>
                <?php foreach($matches as $row): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-6 md:p-8">
                            <div class="flex flex-col md:flex-row justify-between gap-4 mb-6">
                                <div class="flex items-center space-x-4">
                                    <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center text-blue-600">
                                        <i data-lucide="user"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-lg font-bold"><?php echo htmlspecialchars($row['donor_name']); ?></h3>
                                        <p class="text-sm text-gray-500">Donor Blood Group: <span class="font-bold text-red-600"><?php echo $row['donor_blood_type']; ?></span></p>
                                    </div>
                                </div>
                                <div>
                                    <span class="px-3 py-1 <?php echo $row['match_status'] == 'completed' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700'; ?> text-xs font-bold rounded-full uppercase">
                                        <?php echo $row['match_status']; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 bg-gray-50 p-6 rounded-xl">
                                <div>
                                    <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">Patient / Request</h4>
                                    <p class="text-sm font-semibold"><?php echo htmlspecialchars($row['patient_name']); ?></p>
                                    <p class="text-sm text-gray-600"><?php echo $row['blood_group']; ?> Needed</p>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">Hospital</h4>
                                    <p class="text-sm font-semibold"><?php echo htmlspecialchars($row['hospital_name']); ?></p>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">Contact Donor</h4>
                                    <p class="text-sm font-semibold flex items-center">
                                        <i data-lucide="phone" class="w-3 h-3 mr-1"></i>
                                        <?php echo htmlspecialchars($row['donor_phone']); ?>
                                    </p>
                                </div>
                            </div>

                            <div class="mt-6 flex items-center justify-between">
                                <div class="flex items-center text-sm text-gray-500">
                                    <i data-lucide="calendar" class="w-4 h-4 mr-2"></i>
                                    Appointment: <?php echo date('M d, Y', strtotime($row['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($row['appointment_time'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-20 bg-white rounded-3xl border border-dashed border-gray-300">
                    <i data-lucide="users" class="mx-auto text-gray-300 w-12 h-12 mb-4"></i>
                    <p class="text-gray-500">No donors have accepted your requests yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>lucide.replace();</script>
</body>
</html>