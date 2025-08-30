<?php
include 'connection.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed place_bid.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'bidder') {
    $_SESSION['error'] = "Unauthorized access.";
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (!isset($_POST['player_id']) || !isset($_POST['bid_amount'])) {
            throw new Exception('Missing required fields');
        }

        $player_id = (int)$_POST['player_id'];
        $bid_amount = (float)$_POST['bid_amount'];
        $team_id = (int)$_SESSION['user']['team_id'];

        $stmt = $conn->prepare("SELECT * FROM players WHERE player_id = ? AND status = 'ongoing'");
        $stmt->bind_param("i", $player_id);
        $stmt->execute();
        $player = $stmt->get_result()->fetch_assoc();

        $stmt = $conn->prepare("SELECT remaining_budget FROM teams WHERE team_id = ?");
        $stmt->bind_param("i", $team_id);
        $stmt->execute();
        $team = $stmt->get_result()->fetch_assoc();

        if (!$player) {
            throw new Exception("Player not found or auction closed.");
        }
        if ($bid_amount <= $player['current_bid']) {
            throw new Exception("Bid must be higher than current bid!");
        }
        if ($bid_amount > $team['remaining_budget']) {
            throw new Exception("Bid exceeds remaining budget!");
        }

        $stmt = $conn->prepare("INSERT INTO bids (player_id, team_id, bid_amount) VALUES (?, ?, ?)");
        $stmt->bind_param("iid", $player_id, $team_id, $bid_amount);
        $stmt->execute();

        $stmt = $conn->prepare("UPDATE players SET current_bid = ?, team_id = ?, last_bid_time = NOW() WHERE player_id = ?");
        $stmt->bind_param("dii", $bid_amount, $team_id, $player_id);
        $stmt->execute();

        $_SESSION['success'] = "Bid placed successfully! Timer reset.";
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
        error_log("Bid error: " . $e->getMessage());
    } finally {
        header("Location: auction_room.php");
        exit();
    }
}
?>