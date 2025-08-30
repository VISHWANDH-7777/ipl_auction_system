<?php
include 'connection.php';
header('Content-Type: application/json');

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed get_latest_bid.php");

try {
    $player_id = (int)$_GET['player_id'];
    $stmt = $conn->prepare("SELECT b.*, t.name as team_name FROM bids b JOIN teams t ON b.team_id = t.team_id 
                            WHERE b.player_id = ? ORDER BY b.bid_time DESC LIMIT 1");
    $stmt->bind_param("i", $player_id);
    $stmt->execute();
    $bid = $stmt->get_result()->fetch_assoc();

    echo json_encode([
        'success' => true,
        'bid' => $bid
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