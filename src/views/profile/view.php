<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($profileUser['first_name'] . ' ' . $profileUser['last_name']) ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/../components/navbar.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-12">
        <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl p-8 mb-8">
            <div class="flex items-start gap-6">
                <?php if ($profileUser['avatar_url']): ?>
                    <img src="<?= $profileUser['avatar_url'] ?>" alt="" class="w-24 h-24 rounded-full">
                <?php else: ?>
                    <div class="w-24 h-24 rounded-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-3xl">👤</div>
                <?php endif; ?>
                <div class="flex-1">
                    <h1 class="text-3xl font-bold text-white mb-2"><?= sanitize($profileUser['first_name'] . ' ' . $profileUser['last_name']) ?></h1>
                    <p class="text-gray-400 mb-4">@<?= sanitize($profileUser['username']) ?></p>
                    <?php if ($profileUser['bio']): ?>
                        <p class="text-gray-300 mb-4"><?= sanitize($profileUser['bio']) ?></p>
                    <?php endif; ?>

                    <div class="flex gap-4">
                        <div>
                            <p class="text-2xl font-bold text-blue-400">⚡ <?= $profileUser['xp_points'] ?></p>
                            <p class="text-sm text-gray-500">Total XP</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-purple-400">💎 <?= $profileUser['webcoin_balance'] ?></p>
                            <p class="text-sm text-gray-500">WebCoins</p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($badges)): ?>
                <div class="mt-8 pt-8 border-t border-white/10">
                    <h2 class="text-lg font-semibold text-white mb-4">Badges</h2>
                    <div class="flex flex-wrap gap-4">
                        <?php foreach ($badges as $badge): ?>
                            <div class="bg-white/10 rounded-lg p-3 flex items-center gap-2 border border-white/20">
                                <img src="<?= $badge['icon_url'] ?>" alt="" class="w-6 h-6">
                                <span class="text-sm text-white"><?= sanitize($badge['name']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($userPosts['posts'])): ?>
            <div>
                <h2 class="text-2xl font-bold text-white mb-6">Recent Articles</h2>
                <div class="space-y-4">
                    <?php foreach ($userPosts['posts'] as $post): ?>
                        <a href="/blog/view/<?= $post['id'] ?>" class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-4 hover:border-blue-500/50 transition block">
                            <h3 class="text-lg font-semibold text-white hover:text-blue-400 transition mb-2"><?= sanitize($post['title']) ?></h3>
                            <p class="text-gray-400 text-sm"><?= formatTimeAgo($post['published_at']) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script src="/assets/js/script.js"></script>
</body>
</html>
