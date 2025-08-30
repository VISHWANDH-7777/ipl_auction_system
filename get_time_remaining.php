<?php
include 'connection.php';
header('Content-Type: application/json');

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed get_time_remaining.php");

try {
    if (!isset($_GET['player_id']) || !is_numeric($_GET['player_id'])) {
        throw new Exception('Invalid player ID');
    }

    $player_id = (int)$_GET['player_id'];
    $stmt = $conn->prepare("SELECT last_bid_time FROM players WHERE player_id = ? AND status = 'ongoing'");
    $stmt->bind_param("i", $player_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception('Player not found or auction not ongoing');
    }

    $player = $result->fetch_assoc();
    $last_bid_time = strtotime($player['last_bid_time']);
    $current_time = time();
    $time_elapsed = $current_time - $last_bid_time;
    $time_left = max(20 - $time_elapsed, 0);

    echo json_encode([
        'success' => true,
        'timeLeft' => $time_left,
        'lastBidTime' => $player['last_bid_time']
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