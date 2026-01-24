<?php
// admin/api.php
header('Content-Type: application/json');
require '../../db.php'; 

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'No data received']);
    exit;
}

$module = $input['module'];
$id = $input['id'];
$action = $input['action'];

try {
    $pdo->beginTransaction();

    if ($module === 'donors' || $module === 'recipients') {
        $table = ($module === 'donors') ? 'donors' : 'recipients';
        $stmt = $pdo->prepare("SELECT user_id FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row) {
            $userId = $row['user_id'];

            if ($action === 'approve') {
                $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = ?")->execute([$userId]);
                $message = "Approved successfully.";
            } 
            elseif ($action === 'reject') {
                // FIX FOR ERROR 1451: Delete dependencies manually if ON DELETE CASCADE is missing
                if ($module === 'donors') {
                    $pdo->prepare("DELETE FROM donor_verifications WHERE donor_id = ?")->execute([$id]);
                    $pdo->prepare("DELETE FROM donation_requests WHERE donor_id = ?")->execute([$id]);
                } else {
                    $pdo->prepare("DELETE FROM recipient_medical_verifications WHERE recipient_id = ?")->execute([$id]);
                    $pdo->prepare("DELETE FROM blood_requests WHERE recipient_id = ?")->execute([$id]);
                }
                
                // Now it is safe to delete the user
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
                $message = "Profile and all related records deleted.";
            }
        }
    } 
    elseif ($module === 'fake') {
        if ($action === 'block') {
            $stmt = $pdo->prepare("SELECT user_id FROM suspicious_profiles WHERE id = ?");
            $stmt->execute([$id]);
            $s = $stmt->fetch();
            $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?")->execute([$s['user_id']]);
            $pdo->prepare("UPDATE suspicious_profiles SET status = 'blocked' WHERE id = ?")->execute([$id]);
            $message = "User blocked.";
        } 
        elseif ($action === 'safe') {
            $pdo->prepare("UPDATE suspicious_profiles SET status = 'cleared' WHERE id = ?")->execute([$id]);
            $message = "Flag cleared.";
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}