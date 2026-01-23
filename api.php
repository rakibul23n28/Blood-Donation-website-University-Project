<?php
// api.php
require 'db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (isset($data['action']) && isset($data['id']) && isset($data['module'])) {
    
    $id = $data['id'];
    $action = $data['action'];
    $module = $data['module'];
    $response = ['success' => false, 'message' => 'Invalid action'];

    try {
        if ($module === 'donors') {
            if ($action === 'approve') {
                // Update User status AND Donor active status
                $stmt = $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = (SELECT user_id FROM donors WHERE id = ?)");
                $stmt->execute([$id]);
                $stmt = $pdo->prepare("UPDATE donors SET is_active = 1 WHERE id = ?");
                $stmt->execute([$id]);
                $response = ['success' => true, 'message' => 'Donor Approved'];
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = (SELECT user_id FROM donors WHERE id = ?)");
                $stmt->execute([$id]);
                $response = ['success' => true, 'message' => 'Donor Rejected'];
            }
        } 
        elseif ($module === 'recipients') {
            if ($action === 'approve') {
                $stmt = $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = (SELECT user_id FROM recipients WHERE id = ?)");
                $stmt->execute([$id]);
                $response = ['success' => true, 'message' => 'Recipient Verified'];
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = (SELECT user_id FROM recipients WHERE id = ?)");
                $stmt->execute([$id]);
                $response = ['success' => true, 'message' => 'Recipient Rejected'];
            }
        }
        elseif ($module === 'fake') {
            if ($action === 'block') {
                $stmt = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
                $stmt->execute([$id]);
                $stmt = $pdo->prepare("UPDATE suspicious_profiles SET status = 'blocked' WHERE user_id = ?");
                $stmt->execute([$id]);
                $response = ['success' => true, 'message' => 'User Blocked permanently'];
            } elseif ($action === 'safe') {
                $stmt = $pdo->prepare("UPDATE suspicious_profiles SET status = 'cleared' WHERE user_id = ?");
                $stmt->execute([$id]);
                $response = ['success' => true, 'message' => 'User marked as safe'];
            }
        }
    } catch (Exception $e) {
        $response = ['success' => false, 'message' => $e->getMessage()];
    }

    echo json_encode($response);
    exit;
}
?>