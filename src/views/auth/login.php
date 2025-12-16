<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950 min-h-screen flex items-center justify-center">
    <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl p-8 w-full max-w-md">
        <h1 class="text-3xl font-bold text-white text-center mb-2">Welcome Back</h1>
        <p class="text-gray-400 text-center mb-8">Login to your <?= APP_NAME ?> account</p>

        <form id="login-form" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-semibold text-white mb-2">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none" required>
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-white mb-2">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none" required>
            </div>

            <input type="hidden" name="csrf_token" id="csrf_token" value="">

            <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-purple-600 text-white py-3 rounded-lg font-semibold hover:shadow-lg hover:shadow-blue-500/50 transition">
                Login
            </button>
        </form>

        <p class="text-center text-gray-400 mt-6">
            Don't have an account?
            <a href="/register" class="text-blue-400 hover:text-blue-300 font-semibold">Register here</a>
        </p>
    </div>

    <script>
        const form = document.getElementById('login-form');

        // Get CSRF token from endpoint
        async function loadCSRFToken() {
            try {
                const response = await fetch('/api/csrf-token', { method: 'POST' });
                const data = await response.json();
                if (data.token) {
                    document.getElementById('csrf_token').value = data.token;
                }
            } catch (e) {
                // If endpoint doesn't exist, we'll add it later
                document.getElementById('csrf_token').value = '<?= csrf() ?>';
            }
        }

        loadCSRFToken();

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(form);
            const response = await fetch('/login', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                window.location.href = data.redirect || '/';
            } else {
                alert('Error: ' + data.message);
            }
        });
    </script>

    <script src="/assets/js/script.js"></script>
</body>
</html>
