<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Chat - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="bg-gradient-to-br from-slate-950 via-purple-950 to-slate-950">
    <?php require __DIR__ . '/../components/navbar.php'; ?>

    <main class="max-w-4xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-bold text-white mb-8">Community Chat</h1>

        <div class="backdrop-blur-xl bg-white/5 border border-white/10 rounded-2xl overflow-hidden flex flex-col h-[600px]">
            <div id="messages-container" class="flex-1 overflow-y-auto p-6 space-y-4">
                <div class="text-center text-gray-500 py-8">Loading messages...</div>
            </div>

            <?php if (isAuthenticated()): ?>
                <div class="border-t border-white/10 p-4">
                    <form id="chat-form" onsubmit="sendMessage(event)" class="flex gap-2">
                        <input type="text" id="message-input" name="message" placeholder="Type a message..." class="flex-1 bg-white/10 border border-white/20 rounded-lg px-4 py-2 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none">
                        <input type="hidden" name="csrf_token" value="<?= csrf() ?>">
                        <button type="submit" class="bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-2 rounded-lg font-semibold hover:shadow-lg transition">Send</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="border-t border-white/10 p-4 bg-white/5">
                    <p class="text-gray-400 text-center"><a href="/login" class="text-blue-400 hover:text-blue-300">Login</a> to participate in the chat</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        let lastTimestamp = new Date().toISOString();

        async function loadMessages() {
            try {
                const response = await fetch(`/api/chat/messages?since=${lastTimestamp}&limit=50`);
                const data = await response.json();

                if (data.success) {
                    const container = document.getElementById('messages-container');

                    if (data.messages.length > 0) {
                        container.innerHTML = '';
                        data.messages.forEach(msg => {
                            const msgEl = document.createElement('div');
                            msgEl.className = 'flex gap-3';
                            msgEl.innerHTML = `
                                <img src="${msg.avatar_url || '/assets/images/avatar-default.png'}" alt="" class="w-10 h-10 rounded-full">
                                <div class="flex-1">
                                    <div class="font-semibold text-white">${msg.first_name || msg.username}</div>
                                    <div class="text-gray-300 break-words">${msg.message_content}</div>
                                    <div class="text-xs text-gray-600 mt-1">${new Date(msg.created_at).toLocaleTimeString()}</div>
                                </div>
                            `;
                            container.appendChild(msgEl);
                        });
                        lastTimestamp = data.messages[data.messages.length - 1].created_at;
                        container.scrollTop = container.scrollHeight;
                    }
                }
            } catch (error) {
                console.error('Error loading messages:', error);
            }
        }

        async function sendMessage(e) {
            e.preventDefault();

            const input = document.getElementById('message-input');
            const message = input.value.trim();
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;

            if (!message) return;

            const formData = new FormData();
            formData.append('message', message);
            formData.append('csrf_token', csrfToken);

            try {
                const response = await fetch('/api/chat/send', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    input.value = '';
                    loadMessages();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error sending message:', error);
            }
        }

        // Load messages on page load
        loadMessages();

        // Poll for new messages every 2 seconds
        setInterval(loadMessages, 2000);

        // Reload messages when window regains focus
        window.addEventListener('focus', loadMessages);
    </script>

    <script src="/assets/js/script.js"></script>
</body>
</html>
