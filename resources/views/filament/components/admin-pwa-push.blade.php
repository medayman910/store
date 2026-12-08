<div
    x-data="adrinAdminPwaPush()"
    x-init="init()"
    class="adrin-push-wrap"
>
    {{-- Install App Button --}}
    <button
        x-show="canInstall"
        x-cloak
        type="button"
        @click="installApp()"
        class="adrin-push-btn is-install"
        title="Installer ADRIN Admin sur cet appareil"
    >
        <span>📲</span>
        <span>App</span>
    </button>

    {{-- Web Push Toggle / Menu Button --}}
    <button
        type="button"
        @click="subscribed ? (menuOpen = !menuOpen) : enablePush()"
        :disabled="busy"
        class="adrin-push-btn"
        :class="subscribed ? 'is-active' : ''"
        :title="subscribed ? 'Notifications Push actives' : 'Activer les notifications Push'"
    >
        <span class="adrin-push-dot"></span>
        <span x-text="busy ? '...' : (subscribed ? 'Push Actif' : 'Activer Push')"></span>
    </button>

    {{-- Dropdown Menu when Push is Active --}}
    <div
        x-show="menuOpen"
        x-cloak
        @click.outside="menuOpen = false"
        class="adrin-push-menu"
    >
        <div class="adrin-push-menu-title">Notifications Push Commandes</div>
        <p class="adrin-push-menu-desc">
            Cet appareil reçoit instantanément chaque nouvelle commande COD (priorité haute).
        </p>

        <div class="adrin-push-actions">
            <button
                type="button"
                @click="sendTest()"
                :disabled="busy"
                class="adrin-push-action-primary"
            >
                🔔 Envoyer un test
            </button>
            <button
                type="button"
                @click="disablePush()"
                :disabled="busy"
                class="adrin-push-action-secondary"
            >
                Désactiver sur cet appareil
            </button>
        </div>

        <p x-show="feedback" x-text="feedback" class="adrin-push-feedback"></p>
    </div>

    {{-- Inline feedback toast --}}
    <div
        x-show="!menuOpen && feedback"
        x-cloak
        class="adrin-push-toast"
    >
        <span x-text="feedback"></span>
        <button type="button" @click="feedback = ''" style="border:none;background:none;font-weight:700;cursor:pointer;color:inherit;">×</button>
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
                this.feedback = 'Sur iPhone : Partager → « Sur l’écran d’accueil », ouvrez l’app, puis activez Push.';
                return;
            }
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                this.feedback = 'Navigateur non compatible Web Push (HTTPS requis).';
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
