<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/../components/navbar.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-12">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-4xl font-bold text-white">Blog Articles</h1>
            <?php if (isAuthenticated() && checkPermission('create_posts')): ?>
                <a href="/blog/create" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-2 rounded-lg font-semibold hover:shadow-lg transition">New Article</a>
            <?php endif; ?>
        </div>

        <div class="space-y-6">
            <?php foreach ($posts as $post): ?>
                <a href="/blog/view/<?= $post['id'] ?>" class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-xl p-6 hover:border-blue-500/50 transition group block">
                    <div class="flex justify-between items-start mb-3">
                        <h2 class="text-2xl font-bold text-white group-hover:text-blue-400 transition"><?= sanitize($post['title']) ?></h2>
                        <span class="text-xs bg-blue-500/20 text-blue-300 px-3 py-1 rounded-full whitespace-nowrap ml-4 capitalize"><?= $post['access_level'] ?></span>
                    </div>
                    <p class="text-gray-400 mb-4 line-clamp-2"><?= truncate($post['excerpt'] ?: strip_tags($post['content']), 150) ?></p>
                    <div class="flex items-center justify-between text-sm text-gray-500">
                        <div class="flex items-center gap-4">
                            <span>By <?= sanitize($post['first_name'] . ' ' . $post['last_name']) ?></span>
                            <span>•</span>
                            <span><?= $post['view_count'] ?> views</span>
                            <span>•</span>
                            <span><?= $post['comment_count'] ?> comments</span>
                        </div>
                        <span><?= formatTimeAgo($post['published_at']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($pagination['pages'] > 1): ?>
            <div class="flex justify-center gap-2 mt-12">
                <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
                    <a href="/blog?page=<?= $i ?>" class="<?= $i === $pagination['page'] ? 'bg-blue-500 text-white' : 'bg-white/10 text-gray-300 hover:bg-white/20' ?> px-4 py-2 rounded-lg transition">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </main>

    <script src="/assets/js/script.js"></script>
</body>
</html>
