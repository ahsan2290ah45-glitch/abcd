<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <nav class="backdrop-blur-xl bg-white/5 border-b border-white/10 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
            <div class="text-2xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-purple-500">
                <?= APP_NAME ?>
            </div>
            <div class="flex items-center gap-6">
                <a href="/blog" class="text-gray-300 hover:text-white transition">Blog</a>
                <a href="/leaderboard" class="text-gray-300 hover:text-white transition">Leaderboard</a>
                <a href="/chat" class="text-gray-300 hover:text-white transition">Chat</a>
                <?php if (isAuthenticated()): ?>
                    <div class="flex items-center gap-4">
                        <span class="text-sm text-gray-400">Welcome, <?= sanitize(currentUser()['username']) ?></span>
                        <a href="/logout" class="bg-red-500/20 text-red-300 px-4 py-2 rounded-lg hover:bg-red-500/30 transition">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="/login" class="bg-blue-500/20 text-blue-300 px-4 py-2 rounded-lg hover:bg-blue-500/30 transition">Login</a>
                    <a href="/register" class="bg-purple-500/20 text-purple-300 px-4 py-2 rounded-lg hover:bg-purple-500/30 transition">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 py-16">
        <div class="text-center mb-16">
            <h1 class="text-6xl font-bold text-white mb-4">Welcome to UltraWeb Infinity Core</h1>
            <p class="text-xl text-gray-400 mb-8">The ultimate blog and community platform powered by Core PHP 8.2+</p>
            <div class="flex justify-center gap-4">
                <a href="/blog" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white px-8 py-3 rounded-lg font-semibold hover:shadow-lg hover:shadow-blue-500/50 transition">Explore Blogs</a>
                <?php if (!isAuthenticated()): ?>
                    <a href="/register" class="border-2 border-purple-500 text-purple-300 px-8 py-3 rounded-lg font-semibold hover:bg-purple-500/10 transition">Get Started</a>
                <?php else: ?>
                    <a href="/blog/create" class="border-2 border-purple-500 text-purple-300 px-8 py-3 rounded-lg font-semibold hover:bg-purple-500/10 transition">Write Article</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16">
            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl p-8 hover:border-blue-500/50 transition">
                <div class="text-4xl mb-4">📝</div>
                <h3 class="text-xl font-bold text-white mb-2">Rich Blog Posts</h3>
                <p class="text-gray-400">Create, edit, and share compelling blog articles with our powerful editor</p>
            </div>
            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl p-8 hover:border-purple-500/50 transition">
                <div class="text-4xl mb-4">💬</div>
                <h3 class="text-xl font-bold text-white mb-2">Real-Time Chat</h3>
                <p class="text-gray-400">Connect with the community through our lightning-fast SSE-powered chat</p>
            </div>
            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl p-8 hover:border-pink-500/50 transition">
                <div class="text-4xl mb-4">🏆</div>
                <h3 class="text-xl font-bold text-white mb-2">Gamification</h3>
                <p class="text-gray-400">Earn XP, collect badges, and compete on our leaderboard</p>
            </div>
        </div>

        <section class="mb-16">
            <h2 class="text-3xl font-bold text-white mb-8">Latest Articles</h2>
            <?php
            $result = getPosts(1, 6);
            $posts = $result['posts'];
            ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <?php foreach ($posts as $post): ?>
                    <a href="/blog/view/<?= $post['id'] ?>" class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-xl overflow-hidden hover:border-blue-500/50 transition group">
                        <?php if ($post['featured_image_url']): ?>
                            <img src="<?= $post['featured_image_url'] ?>" alt="<?= sanitize($post['title']) ?>" class="w-full h-48 object-cover group-hover:scale-105 transition">
                        <?php else: ?>
                            <div class="w-full h-48 bg-gradient-to-br from-blue-500/20 to-purple-500/20 flex items-center justify-center">
                                <span class="text-2xl">📄</span>
                            </div>
                        <?php endif; ?>
                        <div class="p-6">
                            <div class="flex items-center gap-2 mb-2">
                                <span class="text-xs bg-blue-500/20 text-blue-300 px-3 py-1 rounded-full capitalize"><?= $post['access_level'] ?></span>
                            </div>
                            <h3 class="text-xl font-bold text-white group-hover:text-blue-400 transition mb-2"><?= sanitize($post['title']) ?></h3>
                            <p class="text-gray-400 text-sm mb-4"><?= truncate($post['excerpt'] ?: $post['content'], 100) ?></p>
                            <div class="flex items-center justify-between text-sm text-gray-500">
                                <span><?= sanitize($post['first_name'] . ' ' . $post['last_name']) ?></span>
                                <span><?= formatTimeAgo($post['published_at']) ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="text-center">
            <a href="/blog" class="text-blue-400 hover:text-blue-300 font-semibold transition">View all articles →</a>
        </div>
    </main>

    <footer class="border-t border-white/10 mt-16 py-8">
        <div class="max-w-7xl mx-auto px-4 text-center text-gray-500">
            <p>&copy; 2024 <?= APP_NAME ?>. Built with Core PHP 8.2+ and Vanilla JavaScript.</p>
        </div>
    </footer>

    <script src="/assets/js/script.js"></script>
</body>
</html>
