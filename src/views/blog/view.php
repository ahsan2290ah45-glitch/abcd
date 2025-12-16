<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($post['title']) ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/../components/navbar.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-12">
        <article class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
            <?php if ($post['featured_image_url']): ?>
                <img src="<?= $post['featured_image_url'] ?>" alt="<?= sanitize($post['title']) ?>" class="w-full h-96 object-cover">
            <?php endif; ?>

            <div class="p-8">
                <div class="flex items-center gap-4 mb-4">
                    <span class="bg-blue-500/20 text-blue-300 px-3 py-1 rounded-full text-sm capitalize"><?= $post['access_level'] ?></span>
                    <span class="text-gray-500"><?= formatTimeAgo($post['published_at']) ?></span>
                </div>

                <h1 class="text-4xl font-bold text-white mb-4"><?= sanitize($post['title']) ?></h1>

                <div class="flex items-center gap-4 mb-8 pb-8 border-b border-white/10">
                    <div>
                        <p class="font-semibold text-white"><?= sanitize($post['first_name'] . ' ' . $post['last_name']) ?></p>
                        <p class="text-sm text-gray-500">@<?= sanitize($post['username']) ?></p>
                    </div>
                </div>

                <div class="prose prose-invert max-w-none mb-8">
                    <?= $post['content'] ?>
                </div>

                <div class="flex items-center gap-6 mb-8 pb-8 border-b border-white/10">
                    <button onclick="addClap(<?= $post['id'] ?>)" class="flex items-center gap-2 text-gray-400 hover:text-pink-400 transition">
                        <span class="text-2xl">👏</span>
                        <span id="clap-count"><?= $post['clap_count'] ?></span>
                    </button>
                    <div class="text-gray-500">
                        <span><?= $post['view_count'] ?> views</span>
                    </div>
                </div>

                <div class="mb-12">
                    <h2 class="text-2xl font-bold text-white mb-6">Comments (<?= count($comments) ?>)</h2>

                    <?php if (isAuthenticated()): ?>
                        <form id="comment-form" onsubmit="submitComment(event, <?= $post['id'] ?>)" class="mb-8">
                            <textarea name="content" placeholder="Share your thoughts..." class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none resize-none" rows="3"></textarea>
                            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                            <button type="submit" class="mt-3 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-2 rounded-lg font-semibold hover:shadow-lg transition">Post Comment</button>
                        </form>
                    <?php else: ?>
                        <p class="text-gray-400 mb-8"><a href="/login" class="text-blue-400 hover:text-blue-300">Login</a> to leave a comment</p>
                    <?php endif; ?>

                    <div id="comments-list" class="space-y-6">
                        <?php foreach ($comments as $comment): ?>
                            <div class="bg-white/5 border border-white/10 rounded-lg p-4">
                                <div class="flex items-center gap-3 mb-3">
                                    <p class="font-semibold text-white"><?= sanitize($comment['first_name'] . ' ' . $comment['last_name']) ?></p>
                                    <span class="text-gray-500 text-sm">@<?= sanitize($comment['username']) ?></span>
                                    <span class="text-gray-600 text-sm"><?= formatTimeAgo($comment['created_at']) ?></span>
                                </div>
                                <p class="text-gray-300 mb-3"><?= sanitize($comment['content']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </article>
    </main>

    <script>
        function addClap(postId) {
            const data = new FormData();
            data.append('count', 1);
            data.append('csrf_token', '<?= csrf() ?>');

            fetch(`/api/posts/${postId}/clap`, {
                method: 'POST',
                body: data
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('clap-count').textContent = data.clap_count;
                }
            });
        }

        function submitComment(e, postId) {
            e.preventDefault();
            const form = e.target;
            const content = form.querySelector('textarea[name="content"]').value;
            const csrfToken = form.querySelector('input[name="csrf_token"]').value;

            const data = new FormData();
            data.append('post_id', postId);
            data.append('content', content);
            data.append('csrf_token', csrfToken);

            fetch('/api/comments/create', {
                method: 'POST',
                body: data
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    form.reset();
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        }
    </script>

    <script src="/assets/js/script.js"></script>
</body>
</html>
