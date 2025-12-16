<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950 min-h-screen flex items-center justify-center">
    <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl p-8 w-full max-w-md">
        <h1 class="text-3xl font-bold text-white text-center mb-2">Join Us</h1>
        <p class="text-gray-400 text-center mb-8">Create your <?= APP_NAME ?> account</p>

        <form id="register-form" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-semibold text-white mb-2">Username</label>
                <input type="text" id="username" name="username" placeholder="Choose a username" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none" required>
                <p class="text-xs text-gray-500 mt-1">3-50 characters, alphanumeric and underscores only</p>
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-white mb-2">Email</label>
                <input type="email" id="email" name="email" placeholder="Your email address" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none" required>
            </div>

            <div>
                <label for="first_name" class="block text-sm font-semibold text-white mb-2">First Name</label>
                <input type="text" id="first_name" name="first_name" placeholder="Your first name" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none">
            </div>

            <div>
                <label for="last_name" class="block text-sm font-semibold text-white mb-2">Last Name</label>
                <input type="text" id="last_name" name="last_name" placeholder="Your last name" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-white mb-2">Password</label>
                <input type="password" id="password" name="password" placeholder="Create a password" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none" required>
                <p class="text-xs text-gray-500 mt-1">At least 8 characters recommended</p>
            </div>

            <div>
                <label for="password_confirm" class="block text-sm font-semibold text-white mb-2">Confirm Password</label>
                <input type="password" id="password_confirm" name="password_confirm" placeholder="Confirm your password" class="w-full bg-white/10 border border-white/20 rounded-lg px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none" required>
            </div>

            <input type="hidden" name="csrf_token" value="<?= csrf() ?>">

            <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-purple-600 text-white py-3 rounded-lg font-semibold hover:shadow-lg hover:shadow-blue-500/50 transition">
                Create Account
            </button>
        </form>

        <p class="text-center text-gray-400 mt-6">
            Already have an account?
            <a href="/login" class="text-blue-400 hover:text-blue-300 font-semibold">Login here</a>
        </p>
    </div>

    <script>
        const form = document.getElementById('register-form');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;

            if (password !== passwordConfirm) {
                alert('Passwords do not match');
                return;
            }

            const formData = new FormData(form);
            const response = await fetch('/api/register', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                alert('Account created successfully! You can now login.');
                window.location.href = '/login';
            } else {
                alert('Error: ' + data.message);
            }
        });
    </script>

    <script src="/assets/js/script.js"></script>
</body>
</html>
