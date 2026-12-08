<div
    x-data="adrinAdminPwaPush()"
    x-init="init()"
    class="relative flex items-center gap-2 mr-1"
>
    {{-- Install App Button (shown when browser fires beforeinstallprompt) --}}
    <button
        x-show="canInstall"
        x-cloak
        type="button"
        @click="installApp()"
        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-2.5 py-1.5 text-xs font-semibold text-zinc-700 dark:text-zinc-200 hover:bg-zinc-50 dark:hover:bg-zinc-800 transition"
        title="Installer ADRIN Admin sur cet appareil"
    >
        <svg class="w-3.5 h-3.5 text-[#B34D30]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
        </svg>
        <span class="hidden sm:inline">Installer App</span>
    </button>

    {{-- Web Push Toggle / Menu Button --}}
    <button
        type="button"
        @click="subscribed ? (menuOpen = !menuOpen) : enablePush()"
        :disabled="busy"
        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition cursor-pointer"
        :class="subscribed
            ? 'border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100'
            : 'border-[#B34D30]/30 bg-[#B34D30]/10 text-[#B34D30] dark:text-[#e07a5f] hover:bg-[#B34D30]/20'"
        :title="subscribed ? 'Notifications Push actives (cliquer pour options)' : 'Activer les notifications Push de commandes'"
    >
        <span class="relative flex h-2 w-2">
            <span x-show="subscribed" class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2 w-2" :class="subscribed ? 'bg-emerald-500' : 'bg-[#B34D30]'"></span>
        </span>
        <span x-text="busy ? '...' : (subscribed ? 'Push Actif' : 'Activer Push')"></span>
    </button>

    {{-- Dropdown Menu when Push is Active --}}
    <div
        x-show="menuOpen"
        x-cloak
        @click.outside="menuOpen = false"
        class="absolute right-0 top-full mt-2 w-64 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 shadow-lg p-3 z-50 text-xs"
    >
        <div class="font-semibold text-zinc-900 dark:text-zinc-100 mb-1">Notifications Push Commandes</div>
        <p class="text-zinc-500 dark:text-zinc-400 mb-3 leading-relaxed">
            Cet appareil reçoit instantanément chaque nouvelle commande COD.
        </p>

        <div class="flex flex-col gap-1.5">
            <button
                type="button"
                @click="sendTest()"
                :disabled="busy"
                class="w-full rounded-lg bg-[#0F0F0E] dark:bg-zinc-100 text-white dark:text-zinc-900 px-3 py-1.5 font-semibold hover:opacity-90 transition cursor-pointer"
            >
                🔔 Envoyer un test
            </button>
            <button
                type="button"
                @click="disablePush()"
                :disabled="busy"
                class="w-full rounded-lg border border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-300 px-3 py-1.5 font-medium hover:bg-zinc-50 dark:hover:bg-zinc-800 transition cursor-pointer"
            >
                Désactiver sur cet appareil
            </button>
        </div>

        <p x-show="feedback" x-text="feedback" class="mt-2 text-[11px] font-medium text-emerald-600 dark:text-emerald-400"></p>
    </div>

    {{-- Inline feedback toast when not yet subscribed (e.g. iOS instruction or denied permission) --}}
    <div
        x-show="!menuOpen && feedback"
        x-cloak
        class="absolute right-0 top-full mt-2 w-64 rounded-xl border border-amber-200 bg-amber-50 dark:bg-amber-950/90 dark:border-amber-800 text-amber-900 dark:text-amber-200 shadow-lg p-2.5 z-50 text-[11px] leading-snug"
    >
        <div class="flex items-start justify-between gap-2">
            <span x-text="feedback"></span>
            <button type="button" @click="feedback = ''" class="font-bold opacity-60 hover:opacity-100">×</button>
        </div>
    </div>
</div>

<script>
function adrinAdminPwaPush() {
    return {
        supported: false,
        subscribed: false,
        busy: false,
        menuOpen: false,
        canInstall: false,
        deferredPrompt: null,
        feedback: '',
        publicKey: '',

        async init() {
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.deferredPrompt = e;
                this.canInstall = true;
            });

            if (!('serviceWorker' in navigator)) return;

            try {
                const reg = await navigator.serviceWorker.register('/sw-admin.js', { scope: '/' });
                this.supported = ('PushManager' in window) && ('Notification' in window);
                if (!this.supported) return;

                const existing = await reg.pushManager.getSubscription();
                this.subscribed = !!existing;

                const res = await fetch('/admin/push/status', {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    const data = await res.json();
                    this.publicKey = data.public_key || '';
                    // Re-sync existing browser subscription if DB was cleared
                    if (existing && (data.subscriptions_count || 0) === 0) {
                        await this.saveSubscriptionToServer(existing);
                    }
                }
            } catch (e) {
                console.warn('ADRIN Admin PWA init:', e);
            }
        },

        async installApp() {
            if (!this.deferredPrompt) return;
            this.deferredPrompt.prompt();
            await this.deferredPrompt.userChoice;
            this.deferredPrompt = null;
            this.canInstall = false;
        },

        urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            return Uint8Array.from([...rawData].map((char) => char.charCodeAt(0)));
        },

        csrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        },

        async saveSubscriptionToServer(subscription) {
            const payload = subscription.toJSON();
            const res = await fetch('/admin/push/subscribe', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                body: JSON.stringify({
                    endpoint: payload.endpoint,
                    keys: payload.keys,
                    contentEncoding: (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm',
                }),
            });
            return res.ok;
        },

        async enablePush() {
            this.feedback = '';
            const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

            if (isIos && !isStandalone) {
                this.feedback = 'Sur iPhone : cliquez sur Partager → « Sur l’écran d’accueil », ouvrez l’app, puis activez Push.';
                return;
            }
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                this.feedback = 'Votre navigateur ne supporte pas les notifications Web Push (HTTPS requis).';
                return;
            }

            this.busy = true;
            try {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    this.feedback = 'Permission refusée. Autorisez les notifications dans les réglages du navigateur.';
                    return;
                }

                if (!this.publicKey) {
                    const st = await fetch('/admin/push/status', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (st.ok) this.publicKey = (await st.json()).public_key || '';
                }
                if (!this.publicKey) {
                    this.feedback = 'Clé VAPID indisponible sur le serveur.';
                    return;
                }

                const reg = await navigator.serviceWorker.ready;
                let sub = await reg.pushManager.getSubscription();
                if (!sub) {
                    sub = await reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: this.urlBase64ToUint8Array(this.publicKey),
                    });
                }

                const ok = await this.saveSubscriptionToServer(sub);
                if (ok) {
                    this.subscribed = true;
                    this.menuOpen = true;
                    this.feedback = 'Notifications activées ! Cliquez sur « Envoyer un test ».';
                } else {
                    this.feedback = 'Erreur lors de l’enregistrement de l’appareil.';
                }
            } catch (e) {
                this.feedback = 'Erreur : ' + (e.message || e);
            } finally {
                this.busy = false;
            }
        },

        async disablePush() {
            this.busy = true;
            this.feedback = '';
            try {
                const reg = await navigator.serviceWorker.ready;
                const sub = await reg.pushManager.getSubscription();
                if (sub) {
                    await fetch('/admin/push/unsubscribe', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken(),
                        },
                        body: JSON.stringify({ endpoint: sub.endpoint }),
                    });
                    await sub.unsubscribe();
                }
                this.subscribed = false;
                this.menuOpen = false;
            } finally {
                this.busy = false;
            }
        },

        async sendTest() {
            this.busy = true;
            this.feedback = '';
            try {
                const res = await fetch('/admin/push/test', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                const data = await res.json();
                this.feedback = data.message || (data.ok ? 'Test envoyé !' : 'Échec d’envoi.');
            } catch (e) {
                this.feedback = 'Erreur réseau lors du test.';
            } finally {
                this.busy = false;
            }
        },
    };
}
</script>
