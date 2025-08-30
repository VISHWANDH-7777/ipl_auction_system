<?php
include 'connection.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed auction_room.php");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'bidder') {
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT * FROM teams WHERE team_id = ?");
$stmt->bind_param("i", $user['team_id']);
$stmt->execute();
$team = $stmt->get_result()->fetch_assoc();
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

$stmt = $conn->prepare("SELECT * FROM players WHERE status = 'ongoing' LIMIT 1");
$stmt->execute();
$ongoing = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auction Room</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .modal, .notification {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
        }
        .notification {
            top: auto;
            bottom: 20px;
            height: auto;
            padding: 1rem;
        }
        .modal-content, .notification-content {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            max-width: 500px;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">
    <div class="container mx-auto p-6">
        <header class="bg-gray-800 p-6 rounded-xl shadow-lg mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-semibold text-white">Auction Room - <?= htmlspecialchars($user['username']) ?></h1>
                    <h2 class="text-white">Team: <?= htmlspecialchars($team['name']) ?> | Budget: ₹<?= number_format($team['remaining_budget'], 2) ?></h2>
                </div>
                <a href="logout.php" class="text-red-400 hover:underline">Logout</a>
            </div>
        </header>
        <?php if ($error): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <nav class="flex space-x-4 mb-6">
            <a href="dashboard.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Dashboard</a>
            <a href="my_team.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">My Team</a>
        </nav>
        <div class="bg-white p-6 rounded-xl shadow-lg">
            <h2 class="text-xl font-semibold mb-4">Current Auction</h2>
            <?php if ($ongoing): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-lg font-medium"><a href="#" class="player-stats" data-id="<?= $ongoing['player_id'] ?>"><?= htmlspecialchars($ongoing['name']) ?></a></h3>
                        <p>Role: <?= htmlspecialchars($ongoing['role']) ?></p>
                        <p>Base Price: ₹<?= number_format($ongoing['base_price'], 2) ?></p>
                        <p>Current Bid: ₹<?= number_format($ongoing['current_bid'], 2) ?></p>
                        <p>Time Remaining: <span id="countdown">20</span> seconds</p>
                    </div>
                    <div>
                        <h3 class="text-lg font-medium">Place Bid</h3>
                        <form action="place_bid.php" method="post" id="bidForm" class="space-y-4">
                            <input type="hidden" name="player_id" value="<?= $ongoing['player_id'] ?>">
                            <div>
                                <label class="block text-sm">Your Bid (₹):</label>
                                <input type="number" name="bid_amount" id="bid_amount" 
                                    min="<?= $ongoing['current_bid'] + 50000 ?>" 
                                    value="<?= $ongoing['current_bid'] + 50000 ?>" 
                                    step="50000" max="<?= $team['remaining_budget'] ?>" 
                                    class="w-full p-2 border rounded" required>
                            </div>
                            <button type="submit" class="bg-red-600 text-white py-2 px-4 rounded hover:bg-red-700">Place Bid</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <p>No auction in progress.</p>
            <?php endif; ?>
        </div>
        <div class="modal" id="stats-modal">
            <div class="modal-content">
                <h3 class="text-xl font-semibold">Player Stats</h3>
                <p id="stats-content"></p>
                <button onclick="document.getElementById('stats-modal').style.display='none'" class="bg-red-600 text-white px-4 py-2 rounded">Close</button>
            </div>
        </div>
        <div class="notification" id="bid-notification">
            <div class="notification-content">
                <p id="notification-text"></p>
            </div>
        </div>
    </div>
    <script>
        if (document.getElementById('countdown')) {
            let timeLeft = 20;
            const countdown = document.getElementById('countdown');
            let timer = setInterval(() => {
                timeLeft--;
                countdown.textContent = timeLeft;
                if (timeLeft <= 0) {
                    clearInterval(timer);
                    fetch(`complete_auction.php?player_id=<?= $ongoing['player_id'] ?? '' ?>`)
                        .then(() => window.location.reload());
                }
            }, 1000);
            setInterval(async () => {
                const res = await fetch('get_time_remaining.php?player_id=<?= $ongoing['player_id'] ?? '' ?>');
                const data = await res.json();
                if (data.success) {
                    timeLeft = data.timeLeft;
                    countdown.textContent = timeLeft;
                }
            }, 5000);
        }
        document.getElementById('bidForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const button = e.target.querySelector('button');
            button.disabled = true;
            button.textContent = 'Processing...';
            const formData = new FormData(e.target);
            await fetch('place_bid.php', { method: 'POST', body: formData });
            button.disabled = false;
            button.textContent = 'Place Bid';
            window.location.reload();
        });
        setInterval(async () => {
            const res = await fetch('get_latest_bid.php?player_id=<?= $ongoing['player_id'] ?? '' ?>');
            const data = await res.json();
            if (data.success && data.bid) {
                const notification = document.getElementById('bid-notification');
                document.getElementById('notification-text').textContent = 
                    `New bid: ₹${data.bid.bid_amount.toLocaleString('en-IN')} by ${data.bid.team_name}`;
                notification.style.display = 'flex';
                setTimeout(() => notification.style.display = 'none', 3000);
            }
        }, 3000);
        document.querySelectorAll('.player-stats').forEach(link => {
            link.addEventListener('click', async (e) => {
                e.preventDefault();
                const playerId = link.dataset.id;
                const res = await fetch(`get_player_stats.php?player_id=${playerId}`);
                const data = await res.json();
                document.getElementById('stats-content').textContent = data.stats || 'No stats available';
                document.getElementById('stats-modal').style.display = 'flex';
            });
        });
        document.getElementById('bid_amount')?.addEventListener('input', function() {
            if (this.value > <?= $team['remaining_budget'] ?>) {
                this.setCustomValidity('Bid exceeds remaining budget');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>