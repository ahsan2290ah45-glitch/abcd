/**
 * UltraWeb Infinity Core - Main JavaScript
 * Vanilla ES6+ module handling all AJAX, modals, and UI interactions
 */

class UltraWebApp {
    constructor() {
        this.initialized = false;
        this.user = null;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadUserData();
        this.setupThemeToggle();
        this.initialized = true;
    }

    setupEventListeners() {
        // Delegate events
        document.addEventListener('click', (e) => this.handleClick(e));
        document.addEventListener('submit', (e) => this.handleSubmit(e));
        window.addEventListener('scroll', () => this.handleScroll());
    }

    handleClick(e) {
        const target = e.target;

        // Handle modal close buttons
        if (target.matches('[data-modal-close]')) {
            this.closeModal(target.dataset.modalClose);
        }

        // Handle delete buttons with confirmation
        if (target.matches('[data-confirm-delete]')) {
            if (!confirm(target.dataset.confirmMessage || 'Are you sure?')) {
                e.preventDefault();
            }
        }

        // Handle theme toggle
        if (target.matches('[data-theme-toggle]')) {
            this.toggleTheme();
        }
    }

    handleSubmit(e) {
        // Form handling is done inline in views
    }

    handleScroll() {
        // Parallax effect
        const parallaxElements = document.querySelectorAll('[data-parallax]');
        parallaxElements.forEach((el) => {
            const scrollPos = window.scrollY;
            const speed = el.dataset.parallax || 0.5;
            el.style.backgroundPosition = `center ${scrollPos * speed}px`;
        });

        // Lazy loading
        const lazyElements = document.querySelectorAll('[data-lazy]');
        lazyElements.forEach((el) => {
            if (this.isElementInViewport(el)) {
                el.src = el.dataset.lazy;
                el.removeAttribute('data-lazy');
            }
        });
    }

    isElementInViewport(el) {
        const rect = el.getBoundingClientRect();
        return (
            rect.top <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.bottom >= 0
        );
    }

    loadUserData() {
        // Check if user data is available in meta tags
        const userMeta = document.querySelector('[data-user-id]');
        if (userMeta) {
            this.user = {
                id: userMeta.dataset.userId,
                username: userMeta.dataset.username
            };
        }
    }

    setupThemeToggle() {
        const savedTheme = localStorage.getItem('theme') || 'dark';
        this.applyTheme(savedTheme);
    }

    toggleTheme() {
        const currentTheme = localStorage.getItem('theme') || 'dark';
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        this.applyTheme(newTheme);
        localStorage.setItem('theme', newTheme);
    }

    applyTheme(theme) {
        if (theme === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
    }

    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
        }
    }

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
        }
    }

    // Utility methods
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 p-4 rounded-lg z-50 fade-in ${
            type === 'error' ? 'bg-red-500/20 text-red-300 border border-red-500/50' :
            type === 'success' ? 'bg-green-500/20 text-green-300 border border-green-500/50' :
            'bg-blue-500/20 text-blue-300 border border-blue-500/50'
        }`;
        notification.textContent = message;
        document.body.appendChild(notification);

        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    async fetchWithCSRF(url, options = {}) {
        const csrfToken = document.querySelector('[name="csrf_token"]')?.value;
        const formData = new FormData();

        if (options.body instanceof FormData) {
            options.body.forEach((value, key) => {
                formData.append(key, value);
            });
        } else if (options.body) {
            Object.entries(options.body).forEach(([key, value]) => {
                formData.append(key, value);
            });
        }

        if (csrfToken && !formData.has('csrf_token')) {
            formData.append('csrf_token', csrfToken);
        }

        return fetch(url, {
            ...options,
            body: formData
        });
    }

    debounce(func, wait) {
        let timeout;
        return (...args) => {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }

    throttle(func, limit) {
        let inThrottle;
        return (...args) => {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => (inThrottle = false), limit);
            }
        };
    }
}

// Initialize app on DOM ready
let app;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        app = new UltraWebApp();
    });
} else {
    app = new UltraWebApp();
}

// Utility functions exposed globally
function openModal(modalId) {
    app.openModal(modalId);
}

function closeModal(modalId) {
    app.closeModal(modalId);
}

function showNotification(message, type = 'info') {
    app.showNotification(message, type);
}

/**
 * API Request Helper
 */
class APIClient {
    static async post(endpoint, data = {}) {
        try {
            const formData = new FormData();
            Object.entries(data).forEach(([key, value]) => {
                formData.append(key, value);
            });

            const csrfToken = document.querySelector('[name="csrf_token"]')?.value;
            if (csrfToken) {
                formData.append('csrf_token', csrfToken);
            }

            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            return { ok: response.ok, data: result };
        } catch (error) {
            console.error('API Error:', error);
            return { ok: false, data: { error: error.message } };
        }
    }

    static async get(endpoint) {
        try {
            const response = await fetch(endpoint);
            const data = await response.json();
            return { ok: response.ok, data };
        } catch (error) {
            console.error('API Error:', error);
            return { ok: false, data: { error: error.message } };
        }
    }
}

/**
 * Chat Module for real-time messaging
 */
class ChatModule {
    constructor() {
        this.lastMessageId = 0;
        this.pollInterval = null;
    }

    async sendMessage(content) {
        const response = await APIClient.post('/api/chat/send', {
            message: content
        });

        if (response.ok) {
            return response.data;
        } else {
            throw new Error(response.data.message || 'Failed to send message');
        }
    }

    async getMessages(limit = 50) {
        const response = await APIClient.get(`/api/chat/messages?limit=${limit}`);

        if (response.ok) {
            return response.data.messages || [];
        }
        return [];
    }

    startPolling(interval = 2000) {
        this.pollInterval = setInterval(async () => {
            const messages = await this.getMessages();
            if (messages.length > 0) {
                this.onMessagesUpdate(messages);
            }
        }, interval);
    }

    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
        }
    }

    onMessagesUpdate(messages) {
        // Override in implementation
    }
}

/**
 * Blog Editor Module
 */
class BlogEditor {
    constructor(editorId) {
        this.editor = document.getElementById(editorId);
        this.autosaveInterval = null;
        this.setupEditor();
    }

    setupEditor() {
        if (!this.editor) return;

        // Auto-save every 30 seconds
        this.autosaveInterval = setInterval(() => {
            this.autosave();
        }, 30000);

        // Save on before unload if modified
        window.addEventListener('beforeunload', (e) => {
            if (this.isModified()) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }

    autosave() {
        const draft = {
            title: document.querySelector('[name="title"]')?.value || '',
            content: this.editor.value,
            excerpt: document.querySelector('[name="excerpt"]')?.value || '',
            timestamp: new Date().toISOString()
        };

        localStorage.setItem('article_draft', JSON.stringify(draft));
        console.log('Draft auto-saved');
    }

    isModified() {
        const saved = localStorage.getItem('article_draft');
        if (!saved) return false;

        const draft = JSON.parse(saved);
        return draft.content !== this.editor.value;
    }

    loadDraft() {
        const saved = localStorage.getItem('article_draft');
        if (saved) {
            const draft = JSON.parse(saved);
            if (document.querySelector('[name="title"]')) {
                document.querySelector('[name="title"]').value = draft.title || '';
            }
            if (document.querySelector('[name="excerpt"]')) {
                document.querySelector('[name="excerpt"]').value = draft.excerpt || '';
            }
            if (this.editor) {
                this.editor.value = draft.content || '';
            }
        }
    }

    clearDraft() {
        localStorage.removeItem('article_draft');
    }

    destroy() {
        if (this.autosaveInterval) {
            clearInterval(this.autosaveInterval);
        }
    }
}

/**
 * Image Upload Helper
 */
class ImageUploader {
    static async uploadImage(file, endpoint = '/api/upload/image') {
        const formData = new FormData();
        formData.append('image', file);

        const csrfToken = document.querySelector('[name="csrf_token"]')?.value;
        if (csrfToken) {
            formData.append('csrf_token', csrfToken);
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                return data.url;
            } else {
                throw new Error(data.message || 'Upload failed');
            }
        } catch (error) {
            console.error('Upload error:', error);
            throw error;
        }
    }

    static setupDragDrop(dropZone, onFileSelected) {
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('bg-blue-500/20');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('bg-blue-500/20');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('bg-blue-500/20');

            const files = e.dataTransfer.files;
            if (files.length > 0) {
                onFileSelected(files[0]);
            }
        });
    }
}

/**
 * Text-to-Speech Module
 */
class TextToSpeech {
    constructor() {
        this.synth = window.speechSynthesis;
        this.isPlaying = false;
        this.currentUtterance = null;
    }

    speak(text, options = {}) {
        if (!this.synth) {
            alert('Text-to-Speech not supported in this browser');
            return;
        }

        if (this.isPlaying) {
            this.stop();
            return;
        }

        const utterance = new SpeechSynthesisUtterance(text);
        utterance.rate = options.rate || 1;
        utterance.pitch = options.pitch || 1;
        utterance.volume = options.volume || 1;

        utterance.onstart = () => {
            this.isPlaying = true;
            if (options.onStart) options.onStart();
        };

        utterance.onend = () => {
            this.isPlaying = false;
            if (options.onEnd) options.onEnd();
        };

        this.currentUtterance = utterance;
        this.synth.speak(utterance);
    }

    stop() {
        if (this.synth && this.isPlaying) {
            this.synth.cancel();
            this.isPlaying = false;
        }
    }

    setRate(rate) {
        if (this.currentUtterance) {
            this.currentUtterance.rate = rate;
        }
    }
}

/**
 * XP and Gamification Module
 */
class GamificationModule {
    static showXPGain(amount, elementId) {
        const element = document.getElementById(elementId);
        if (!element) return;

        const notification = document.createElement('div');
        notification.className = 'fixed text-yellow-400 font-bold text-lg pointer-events-none';
        notification.textContent = `+${amount} XP`;

        const rect = element.getBoundingClientRect();
        notification.style.left = rect.left + 'px';
        notification.style.top = rect.top + 'px';

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.remove();
        }, 2000);
    }

    static updateLeaderboard() {
        const leaderboardContainer = document.getElementById('leaderboard');
        if (!leaderboardContainer) return;

        fetch('/api/leaderboard')
            .then((res) => res.json())
            .then((data) => {
                if (data.leaderboard) {
                    leaderboardContainer.innerHTML = data.leaderboard
                        .map((user, index) => `
                            <div class="flex items-center gap-4 p-4 hover:bg-white/5 rounded-lg transition">
                                <span class="font-bold text-lg">${index + 1}</span>
                                <span class="flex-1">${user.username}</span>
                                <span class="text-yellow-400">⚡ ${user.weekly_xp}</span>
                            </div>
                        `)
                        .join('');
                }
            });
    }
}

/**
 * Dark Mode Manager
 */
class DarkModeManager {
    static init() {
        const isDark = localStorage.getItem('darkMode') !== 'false';
        this.setDarkMode(isDark);
    }

    static setDarkMode(isDark) {
        if (isDark) {
            document.documentElement.classList.add('dark');
            localStorage.setItem('darkMode', 'true');
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('darkMode', 'false');
        }
    }

    static toggle() {
        const isDark = document.documentElement.classList.contains('dark');
        this.setDarkMode(!isDark);
    }
}

// Initialize dark mode on page load
DarkModeManager.init();
