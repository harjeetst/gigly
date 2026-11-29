import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content;
const reverb = meta('reverb') ? JSON.parse(meta('reverb')) : null;

if (reverb?.key) {
    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: reverb.key,
        wsHost: reverb.host,
        wsPort: reverb.port,
        wssPort: reverb.port,
        forceTLS: reverb.scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });

    window.Echo.private(`user.${meta('user-id')}`).notification((notification) => {
        window.dispatchEvent(new CustomEvent('toast', { detail: { message: notification.title } }));
    });
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('chat', (conversationId) => ({
        online: 0,
        typing: '',
        channel: null,
        timer: null,
        lastWhisper: 0,
        init() {
            this.scrollDown();
            new MutationObserver(() => this.scrollDown()).observe(this.$refs.log, { childList: true });

            if (!window.Echo) return;

            this.channel = window.Echo.join(`conversation.${conversationId}`)
                .here((users) => (this.online = users.length))
                .joining(() => this.online++)
                .leaving(() => this.online--)
                .listen('.activity', () => this.$wire.$refresh())
                .listenForWhisper('typing', ({ name }) => {
                    this.typing = name;
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => (this.typing = ''), 2000);
                });
        },
        destroy() {
            window.Echo?.leave(`conversation.${conversationId}`);
        },
        whisper(name) {
            if (Date.now() - this.lastWhisper < 1000) return;
            this.lastWhisper = Date.now();
            this.channel?.whisper('typing', { name });
        },
        scrollDown() {
            this.$nextTick(() => (this.$refs.log.scrollTop = this.$refs.log.scrollHeight));
        },
    }));
});
