<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/components/navbar.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-white mb-2">Search Results</h1>
        <p class="text-gray-400 mb-8">Results for "<?= sanitize($query) ?>"</p>

        <?php if (empty($posts)): ?>
            <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-12 text-center">
                <p class="text-gray-400 text-lg mb-4">No articles found matching your search</p>
                <a href="/blog" class="text-blue-400 hover:text-blue-300">Browse all articles →</a>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($posts as $post): ?>
                    <a href="/blog/view/<?= $post['id'] ?>" class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-lg p-6 hover:border-blue-500/50 transition group block">
                        <h2 class="text-2xl font-bold text-white group-hover:text-blue-400 transition mb-2"><?= sanitize($post['title']) ?></h2>
                        <p class="text-gray-400 mb-4 line-clamp-2"><?= truncate(strip_tags($post['content']), 150) ?></p>
                        <div class="flex items-center justify-between text-sm text-gray-500">
                            <span>By <?= sanitize($post['first_name'] . ' ' . $post['last_name']) ?></span>
                            <span><?= formatTimeAgo($post['created_at']) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script src="/assets/js/script.js"></script>
</body>
</html>
