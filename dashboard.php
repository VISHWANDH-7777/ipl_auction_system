<?php
include 'connection.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed dashboard.php");

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$isAdmin = ($user['role'] == 'admin');
$isBidder = ($user['role'] == 'bidder');

$team = null;
if ($isBidder) {
    $stmt = $conn->prepare("SELECT * FROM teams WHERE team_id = ?");
    $stmt->bind_param("i", $user['team_id']);
    $stmt->execute();
    $team = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPL Auction Dashboard</title>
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
        <header class="bg-red-600 text-white p-6 rounded-xl shadow-lg mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-semibold">Welcome, <?= htmlspecialchars($user['username']) ?> (<?= ucfirst($user['role']) ?>)</h1>
                    <?php if ($isBidder): ?>
                        <h2>Team: <?= htmlspecialchars($team['name']) ?> | Budget: ₹<?= number_format($team['remaining_budget'], 2) ?></h2>
                    <?php endif; ?>
                </div>
                <a href="logout.php" class="text-white hover:underline">Logout</a>
            </div>
        </header>
        <nav class="flex space-x-4 mb-6">
            <?php if ($isAdmin): ?>
                <a href="manage_auction.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Manage Auction</a>
                <a href="view_results.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">View Results</a>
                <a href="manage_teams.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Manage Teams</a>
                <a href="manage_players.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Manage Players</a>
            <?php endif; ?>
            <?php if ($isBidder): ?>
                <a href="auction_room.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Auction Room</a>
                <a href="my_team.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">My Team</a>
            <?php endif; ?>
        </nav>
        <div class="bg-white p-6 rounded-xl shadow-lg mb-6">
            <h2 class="text-xl font-semibold mb-4">Current Auction</h2>
            <?php
            $stmt = $conn->prepare("SELECT * FROM players WHERE status = 'ongoing' LIMIT 1");
            $stmt->execute();
            $ongoing = $stmt->get_result()->fetch_assoc();
            if ($ongoing):
            ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="p-4 rounded-lg bg-gray-100">
                        <h3 class="text-lg font-medium"><a href="#" class="player-stats" data-id="<?= $ongoing['player_id'] ?>"><?= htmlspecialchars($ongoing['name']) ?></a></h3>
                        <p>Role: <?= htmlspecialchars($ongoing['role']) ?></p>
                        <p>Base Price: ₹<?= number_format($ongoing['base_price'], 2) ?></p>
                        <p>Current Bid: ₹<?= number_format($ongoing['current_bid'], 2) ?></p>
                        <p>Time Remaining: <span id="countdown">20</span> seconds</p>
                    </div>
                    <?php if ($isBidder): ?>
                        <div class="p-4 rounded-lg bg-gray-100">
                            <h3 class="text-lg font-medium">Place Bid</h3>
                            <form action="place_bid.php" method="post" id="bidForm">
                                <input type="hidden" name="player_id" value="<?= $ongoing['player_id'] ?>">
                                <input type="number" name="bid_amount" id="bid_amount" min="<?= $ongoing['current_bid'] + 50000 ?>" 
                                    value="<?= $ongoing['current_bid'] + 50000 ?>" step="50000" max="<?= $team['remaining_budget'] ?>" 
                                    class="w-full p-2 border rounded mb-2" required>
                                <button type="submit" class="bg-red-600 text-white py-2 px-4 rounded hover:bg-red-700">Place Bid</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p>No auction in progress.</p>
                <?php if ($isAdmin): ?>
                    <a href="start_auction.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Start Auction</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="bg-white p-6 rounded-xl shadow-lg">
            <h2 class="text-xl font-semibold mb-4">Auction History</h2>
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="p-2 text-left">Player</th>
                        <th class="p-2 text-left">Team</th>
                        <th class="p-2 text-left">Bid Amount</th>
                        <th class="p-2 text-left">Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $conn->prepare("SELECT b.*, p.name as player_name, t.name as team_name FROM bids b 
                                            JOIN players p ON b.player_id = p.player_id 
                                            JOIN teams t ON b.team_id = t.team_id ORDER BY b.bid_time DESC");
                    $stmt->execute();
                    $bids = $stmt->get_result();
                    while ($bid = $bids->fetch_assoc()):
                    ?>
                        <tr>
                            <td class="p-2"><a href="#" class="player-stats" data-id="<?= $bid['player_id'] ?>"><?= htmlspecialchars($bid['player_name']) ?></a></td>
                            <td class="p-2"><?= htmlspecialchars($bid['team_name']) ?></td>
                            <td class="p-2">₹<?= number_format($bid['bid_amount'], 2) ?></td>
                            <td class="p-2"><?= $bid['bid_time'] ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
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
            const timer = setInterval(() => {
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
            if (this.value > <?= $team['remaining_budget'] ?? 0 ?>) {
                this.setCustomValidity('Bid exceeds remaining budget');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>