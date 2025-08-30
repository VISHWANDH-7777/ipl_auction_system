<?php
include 'connection.php';
header('Content-Type: application/json');

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed get_player_stats.php");

try {
    $player_id = (int)$_GET['player_id'];
    $stmt = $conn->prepare("SELECT stats FROM players WHERE player_id = ?");
    $stmt->bind_param("i", $player_id);
    $stmt->execute();
    $player = $stmt->get_result()->fetch_assoc();

    echo json_encode([
        'success' => true,
        'stats' => $player['stats']
    ]);
} catch (Exception $e) {
    error_log("Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
$conn->close();
?>