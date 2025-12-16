<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Article - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/../components/navbar.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-white mb-8">Create New Article</h1>

        <form id="article-form" class="space-y-6">
            <div>
                <label for="title" class="block text-sm font-semibold text-white mb-2">Title</label>
                <input type="text" id="title" name="title" placeholder="Your article title..." class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none" required>
            </div>

            <div>
                <label for="excerpt" class="block text-sm font-semibold text-white mb-2">Excerpt</label>
                <textarea id="excerpt" name="excerpt" placeholder="Brief summary of your article..." class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none resize-none" rows="2"></textarea>
            </div>

            <div>
                <label for="content" class="block text-sm font-semibold text-white mb-2">Content</label>
                <textarea id="content" name="content" placeholder="Write your article content here..." class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none resize-none font-mono text-sm" rows="12" required></textarea>
                <p class="text-sm text-gray-500 mt-2">HTML and Markdown supported</p>
            </div>

            <div class="grid grid-cols-2 gap-6">
                <div>
                    <label for="access_level" class="block text-sm font-semibold text-white mb-2">Access Level</label>
                    <select id="access_level" name="access_level" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white focus:border-blue-500 focus:outline-none">
                        <option value="public">Public</option>
                        <option value="members_only">Members Only</option>
                        <option value="premium">Premium</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-white mb-2">Status</label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="is_published" name="is_published">
                        <span class="text-white">Publish immediately</span>
                    </label>
                </div>
            </div>

            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">

            <div class="flex gap-4">
                <button type="submit" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white px-8 py-3 rounded-lg font-semibold hover:shadow-lg transition">
                    Publish Article
                </button>
                <button type="button" onclick="saveDraft()" class="bg-white/10 border border-white/20 text-white px-8 py-3 rounded-lg font-semibold hover:bg-white/20 transition">
                    Save Draft
                </button>
                <a href="/blog" class="bg-white/10 border border-white/20 text-white px-8 py-3 rounded-lg font-semibold hover:bg-white/20 transition flex items-center">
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
            const response = await fetch('/api/posts/create', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                window.location.href = data.redirect;
            } else {
                alert('Error: ' + data.message);
            }
        });

        async function saveDraft() {
            const title = document.getElementById('title').value;
            const content = document.getElementById('content').value;
            const excerpt = document.getElementById('excerpt').value;

            localStorage.setItem('article_draft', JSON.stringify({
                title,
                content,
                excerpt,
                timestamp: new Date().toISOString()
            }));

            alert('Draft saved locally!');
        }

        window.addEventListener('load', () => {
            const draft = localStorage.getItem('article_draft');
            if (draft) {
                const parsed = JSON.parse(draft);
                document.getElementById('title').value = parsed.title || '';
                document.getElementById('content').value = parsed.content || '';
                document.getElementById('excerpt').value = parsed.excerpt || '';
            }
        });

        // Auto-save every 30 seconds
        setInterval(saveDraft, 30000);
    </script>

    <script src="/assets/js/script.js"></script>
</body>
</html>
