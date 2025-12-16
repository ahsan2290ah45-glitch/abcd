<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/components/navbar.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-white mb-8">Weekly Leaderboard</h1>

        <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-white/10 border-b border-white/10">
                        <tr>
                            <th class="text-left px-6 py-4 font-semibold text-white">Rank</th>
                            <th class="text-left px-6 py-4 font-semibold text-white">User</th>
                            <th class="text-left px-6 py-4 font-semibold text-white">Weekly XP</th>
                            <th class="text-left px-6 py-4 font-semibold text-white">Total XP</th>
                            <th class="text-left px-6 py-4 font-semibold text-white">Articles</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <?php foreach ($leaderboard as $entry): ?>
                            <tr class="hover:bg-white/5 transition">
                                <td class="px-6 py-4">
                                    <span class="text-lg font-bold">
                                        <?php if ($entry['rank'] == 1): ?>
                                            🥇
                                        <?php elseif ($entry['rank'] == 2): ?>
                                            🥈
                                        <?php elseif ($entry['rank'] == 3): ?>
                                            🥉
                                        <?php else: ?>
                                            <?= $entry['rank'] ?>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="/profile/<?= $entry['user_id'] ?>" class="text-white hover:text-blue-400 transition">
                                        <span class="font-semibold"><?= sanitize($entry['first_name'] . ' ' . $entry['last_name']) ?></span>
                                        <span class="text-gray-500">@<?= sanitize($entry['username']) ?></span>
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xl">⚡ <?= $entry['weekly_xp'] ?></span>
                                </td>
                                <td class="px-6 py-4 text-gray-400">
                                    <?= $entry['xp_points'] ?? 0 ?>
                                </td>
                                <td class="px-6 py-4 text-gray-400">
                                    <?= $entry['post_count'] ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="/assets/js/script.js"></script>
</body>
</html>
