/**
 * State of push notifications on this device, for the
 * <x-push-notifications> component.
 *
 * status: loading | unavailable | install (iPhone, not on the home screen yet)
 *         | denied | off | on
 */
export default function pushNotifications({ publicKey, urls, csrfToken, messages }) {
    return {
        status: 'loading',
        busy: false,
        feedback: null,
        failed: false,
        dismissed: localStorage.getItem('rappelo-push-dismissed') === '1',

        async init() {
            const isAppleMobile = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            const isInstalled = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

            if (isAppleMobile && !isInstalled) {
                this.status = 'install';
                return;
            }

            if (!publicKey || !window.isSecureContext || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                this.status = 'unavailable';
                return;
            }

            if (Notification.permission === 'denied') {
                this.status = 'denied';
                return;
            }

            try {
                const registration = await navigator.serviceWorker.register('/sw.js');
                const subscription = await registration.pushManager.getSubscription();

                // Saved again on each visit: the server may have dropped this device.
                this.status = subscription && Notification.permission === 'granted' && (await this.save(subscription)) ? 'on' : 'off';
            } catch {
                this.status = 'unavailable';
            }
        },

        async enable() {
            await this.run(async () => {
                if ((await Notification.requestPermission()) !== 'granted') {
                    this.status = Notification.permission === 'denied' ? 'denied' : 'off';
                    return;
                }

                const registration = await navigator.serviceWorker.ready;

                // A subscription made with older server keys would never receive anything.
                await (await registration.pushManager.getSubscription())?.unsubscribe();

                const subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: decodeKey(publicKey),
                });

                if (!(await this.save(subscription))) {
                    await subscription.unsubscribe();
                    throw new Error('refused');
                }

                this.status = 'on';
                await this.sendTest();
            });
        },

        async disable() {
            await this.run(async () => {
                const registration = await navigator.serviceWorker.ready;
                const subscription = await registration.pushManager.getSubscription();

                if (subscription) {
                    await this.request('DELETE', urls.device, { endpoint: subscription.endpoint });
                    await subscription.unsubscribe();
                }

                this.status = 'off';
            });
        },

        async test() {
            await this.run(() => this.sendTest());
        },

        async sendTest() {
            const response = await this.request('POST', urls.test);

            if (!response.ok || (await response.json()).sent === 0) {
                throw new Error('not sent');
            }

            this.feedback = messages.sent;
        },

        dismiss() {
            this.dismissed = true;
            localStorage.setItem('rappelo-push-dismissed', '1');
        },

        async save(subscription) {
            const { endpoint, keys } = subscription.toJSON();
            const encodings = PushManager.supportedContentEncodings ?? ['aes128gcm'];
            const encoding = encodings.includes('aes128gcm') ? 'aes128gcm' : encodings[0];

            return (await this.request('POST', urls.device, { endpoint, keys, encoding })).ok;
        },

        async run(action) {
            this.busy = true;
            this.feedback = null;
            this.failed = false;

            try {
                // Some browsers never answer when they cannot reach their push service.
                await Promise.race([action(), new Promise((_, reject) => setTimeout(reject, 30000))]);
            } catch {
                this.failed = true;
                this.feedback = messages.failed;
            } finally {
                this.busy = false;
            }
        },

        request(method, url, body = {}) {
            return fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(body),
            });
        },
    };
}

/**
 * The VAPID public key is sent as URL-safe base64; browsers want its bytes.
 */
function decodeKey(key) {
    const base64 = key.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(key.length / 4) * 4, '=');

    return Uint8Array.from(atob(base64), (character) => character.charCodeAt(0));
}
