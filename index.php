<?php
include 'connection.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed index.php");

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPL Auction System</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .modal {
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
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            max-width: 500px;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">
    <div class="container mx-auto p-6">
        <header class="bg-red-600 text-white p-6 rounded-xl shadow-lg mb-6 text-center">
            <h1 class="text-3xl font-bold">IPL Auction System</h1>
        </header>
        <main>
            <div class="bg-white p-6 rounded-xl shadow-lg mb-6 text-center">
                <h2 class="text-2xl font-semibold mb-4">Build Your Dream IPL Team</h2>
                <p class="mb-4">Dive into the excitement of IPL auctions. Bid strategically, manage your team, and compete for glory.</p>
                <div class="flex justify-center space-x-4">
                    <a href="register.php" class="bg-red-600 text-white px-6 py-3 rounded hover:bg-red-700">Get Started</a>
                    <a href="login.php" class="bg-blue-600 text-white px-6 py-3 rounded hover:bg-blue-700">Sign In</a>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-lg">
                <h2 class="text-xl font-semibold mb-4">Recent Bids</h2>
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
                                                JOIN teams t ON b.team_id = t.team_id ORDER BY b.bid_time DESC LIMIT 5");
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
        </main>
        <div class="modal" id="stats-modal">
            <div class="modal-content">
                <h3 class="text-xl font-semibold">Player Stats</h3>
                <p id="stats-content"></p>
                <button onclick="document.getElementById('stats-modal').style.display='none'" class="bg-red-600 text-white px-4 py-2 rounded">Close</button>
            </div>
        </div>
        <footer class="text-center py-4 text-gray-600">
            <p>&copy; <?php echo date('Y'); ?> IPL Auction System. All rights reserved.</p>
        </footer>
    </div>
    <script>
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
    </script>
</body>
</html>