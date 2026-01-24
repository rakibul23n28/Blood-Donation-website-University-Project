<?php
require 'db.php';
header('Content-Type: application/json');

$blood = $_GET['blood'] ?? '';
$location = $_GET['location'] ?? '';

try {
    // Build Query
    $sql = "
        SELECT u.full_name as name, d.location, d.blood_group , d.id
        FROM donors d
        JOIN users u ON d.user_id = u.id
        WHERE d.is_active = 1
    ";
    
    $params = [];

    // Filter by Blood Group (Exact match)
    if (!empty($blood)) {
        $sql .= " AND d.blood_group = ?";
        $params[] = $blood;
    }

    // Filter by Location (Partial match)
    if (!empty($location)) {
        $sql .= " AND d.location LIKE ?";
        $params[] = "%$location%";
    }

    $sql .= " LIMIT 10"; // Limit results for performance

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($results);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>