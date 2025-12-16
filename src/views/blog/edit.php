<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit - <?= sanitize($post['title']) ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/../components/navbar.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-white mb-8">Edit Article</h1>

        <form id="article-form" class="space-y-6">
            <div>
                <label for="title" class="block text-sm font-semibold text-white mb-2">Title</label>
                <input type="text" id="title" name="title" value="<?= sanitize($post['title']) ?>" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white focus:border-blue-500 focus:outline-none" required>
            </div>

            <div>
                <label for="excerpt" class="block text-sm font-semibold text-white mb-2">Excerpt</label>
                <textarea id="excerpt" name="excerpt" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white focus:border-blue-500 focus:outline-none resize-none" rows="2"><?= sanitize($post['excerpt']) ?></textarea>
            </div>

            <div>
                <label for="content" class="block text-sm font-semibold text-white mb-2">Content</label>
                <textarea id="content" name="content" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white focus:border-blue-500 focus:outline-none resize-none font-mono text-sm" rows="12" required><?= sanitize($post['content']) ?></textarea>
            </div>

            <div class="grid grid-cols-2 gap-6">
                <div>
                    <label for="access_level" class="block text-sm font-semibold text-white mb-2">Access Level</label>
                    <select id="access_level" name="access_level" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white focus:border-blue-500 focus:outline-none">
                        <option value="public" <?= $post['access_level'] === 'public' ? 'selected' : '' ?>>Public</option>
                        <option value="members_only" <?= $post['access_level'] === 'members_only' ? 'selected' : '' ?>>Members Only</option>
                        <option value="premium" <?= $post['access_level'] === 'premium' ? 'selected' : '' ?>>Premium</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-white mb-2">Status</label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="is_published" name="is_published" <?= $post['is_published'] ? 'checked' : '' ?>>
                        <span class="text-white">Published</span>
                    </label>
                </div>
            </div>

            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">

            <div class="flex gap-4">
                <button type="submit" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white px-8 py-3 rounded-lg font-semibold hover:shadow-lg transition">
                    Save Changes
                </button>
                <button type="button" onclick="deleteArticle(<?= $post['id'] ?>)" class="bg-red-500/20 border border-red-500/50 text-red-300 px-8 py-3 rounded-lg font-semibold hover:bg-red-500/30 transition">
                    Delete
                </button>
                <a href="/blog/view/<?= $post['id'] ?>" class="bg-white/10 border border-white/20 text-white px-8 py-3 rounded-lg font-semibold hover:bg-white/20 transition flex items-center">
                    Cancel
                </a>
            </div>
        </form>
    </main>

    <script>
        const form = document.getElementById('article-form');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(form);
            const response = await fetch('/api/posts/<?= $post['id'] ?>/update', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                alert('Article updated successfully!');
                window.location.href = '/blog/view/<?= $post['id'] ?>';
            } else {
                alert('Error: ' + data.message);
            }
        });

        async function deleteArticle(postId) {
            if (!confirm('Are you sure you want to delete this article? This cannot be undone.')) {
                return;
            }

            const formData = new FormData();
            formData.append('csrf_token', '<?= csrf() ?>');

            const response = await fetch(`/api/posts/${postId}/delete`, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                alert('Article deleted successfully!');
                window.location.href = '/blog';
            } else {
                alert('Error: ' + data.message);
            }
        }
    </script>

    <script src="/assets/js/script.js"></script>
</body>
</html>
