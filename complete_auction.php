<?php
include 'connection.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed complete_auction.php");

$player_id = (int)$_GET['player_id'];
$stmt = $conn->prepare("SELECT * FROM players WHERE player_id = ?");
$stmt->bind_param("i", $player_id);
$stmt->execute();
$player = $stmt->get_result()->fetch_assoc();

$last_bid_time = strtotime($player['last_bid_time']);
$current_time = time();

if ($current_time - $last_bid_time >= 20) {
    $stmt = $conn->prepare("UPDATE players SET status = 'sold' WHERE player_id = ?");
    $stmt->bind_param("i", $player_id);
    $stmt->execute();
    if ($player['team_id']) {
        $stmt = $conn->prepare("UPDATE teams SET remaining_budget = remaining_budget - ? WHERE team_id = ?");
        $stmt->bind_param("di", $player['current_bid'], $player['team_id']);
        $stmt->execute();
    }
}

header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>