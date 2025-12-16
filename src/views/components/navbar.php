<nav class="backdrop-blur-xl bg-white/5 border-b border-white/10 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 py-4 flex justify-between items-center">
        <a href="/" class="text-2xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-purple-500">
            <?= APP_NAME ?>
        </a>
        <div class="flex items-center gap-6">
            <a href="/blog" class="text-gray-300 hover:text-white transition">Blog</a>
            <a href="/leaderboard" class="text-gray-300 hover:text-white transition">Leaderboard</a>
            <a href="/chat" class="text-gray-300 hover:text-white transition">Chat</a>
            <?php if (isAuthenticated()): ?>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-400">Welcome, <?= sanitize(currentUser()['username']) ?></span>
                    <?php if (checkRole('Super Admin')): ?>
                        <a href="/admin" class="text-orange-400 hover:text-orange-300 transition">Admin</a>
                    <?php endif; ?>
                    <a href="/logout" class="bg-red-500/20 text-red-300 px-4 py-2 rounded-lg hover:bg-red-500/30 transition">Logout</a>
                </div>
            <?php else: ?>
                <a href="/login" class="bg-blue-500/20 text-blue-300 px-4 py-2 rounded-lg hover:bg-blue-500/30 transition">Login</a>
                <a href="/register" class="bg-purple-500/20 text-purple-300 px-4 py-2 rounded-lg hover:bg-purple-500/30 transition">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
