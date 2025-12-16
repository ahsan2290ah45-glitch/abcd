<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/../components/navbar.php'; ?>

    <main class="max-w-7xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-white mb-8">Admin Dashboard</h1>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <?php
            $totalUsers = db()->count('users');
            $totalPosts = db()->count('posts', 'is_published = TRUE');
            $totalComments = db()->count('comments', 'is_deleted = FALSE');
            $onlineUsers = db()->count('chat_messages', 'created_at > ?', [date('Y-m-d H:i:s', time() - 300)]);
            ?>

            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-6">
                <div class="text-3xl mb-2">👥</div>
                <p class="text-gray-400 text-sm mb-1">Total Users</p>
                <p class="text-2xl font-bold text-white"><?= $totalUsers ?></p>
            </div>

            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-6">
                <div class="text-3xl mb-2">📝</div>
                <p class="text-gray-400 text-sm mb-1">Published Posts</p>
                <p class="text-2xl font-bold text-white"><?= $totalPosts ?></p>
            </div>

            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-6">
                <div class="text-3xl mb-2">💬</div>
                <p class="text-gray-400 text-sm mb-1">Comments</p>
                <p class="text-2xl font-bold text-white"><?= $totalComments ?></p>
            </div>

            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-6">
                <div class="text-3xl mb-2">🟢</div>
                <p class="text-gray-400 text-sm mb-1">Online Users</p>
                <p class="text-2xl font-bold text-white"><?= $onlineUsers ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-6">
                <h2 class="text-xl font-bold text-white mb-6">Recent Users</h2>
                <?php
                $recentUsers = db()->fetchAll(
                    'SELECT id, username, email, created_at FROM users ORDER BY created_at DESC LIMIT 5',
                    []
                );
                ?>
                <div class="space-y-3">
                    <?php foreach ($recentUsers as $user): ?>
                        <div class="flex items-center justify-between pb-3 border-b border-white/10">
                            <div>
                                <p class="font-semibold text-white"><?= sanitize($user['username']) ?></p>
                                <p class="text-xs text-gray-500"><?= sanitize($user['email']) ?></p>
                            </div>
                            <span class="text-xs text-gray-600"><?= formatTimeAgo($user['created_at']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-6">
                <h2 class="text-xl font-bold text-white mb-6">Recent Posts</h2>
                <?php
                $recentPosts = db()->fetchAll(
                    'SELECT id, title, published_at FROM posts WHERE is_published = TRUE ORDER BY published_at DESC LIMIT 5',
                    []
                );
                ?>
                <div class="space-y-3">
                    <?php foreach ($recentPosts as $post): ?>
                        <div class="flex items-center justify-between pb-3 border-b border-white/10">
                            <p class="font-semibold text-white truncate"><?= sanitize($post['title']) ?></p>
                            <span class="text-xs text-gray-600 whitespace-nowrap ml-2"><?= formatTimeAgo($post['published_at']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="mt-8 backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-6">
            <h2 class="text-xl font-bold text-white mb-6">Audit Logs</h2>
            <?php
            $auditLogs = db()->fetchAll(
                'SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 10',
                []
            );
            ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-white/10">
                        <tr>
                            <th class="text-left px-4 py-2 font-semibold text-white">Action</th>
                            <th class="text-left px-4 py-2 font-semibold text-white">User</th>
                            <th class="text-left px-4 py-2 font-semibold text-white">Entity</th>
                            <th class="text-left px-4 py-2 font-semibold text-white">IP</th>
                            <th class="text-left px-4 py-2 font-semibold text-white">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <?php foreach ($auditLogs as $log): ?>
                            <tr class="hover:bg-white/5">
                                <td class="px-4 py-2 text-white"><?= sanitize($log['action']) ?></td>
                                <td class="px-4 py-2 text-gray-400"><?= sanitize($log['username'] ?? 'System') ?></td>
                                <td class="px-4 py-2 text-gray-400"><?= sanitize($log['entity_type'] ?? '-') ?></td>
                                <td class="px-4 py-2 text-gray-400 font-mono text-xs"><?= sanitize($log['ip_address'] ?? '-') ?></td>
                                <td class="px-4 py-2 text-gray-500"><?= formatTimeAgo($log['created_at']) ?></td>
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
