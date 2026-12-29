/**
 * The public subscribe form. The email part also works without this script. The browser part needs a service worker
 * at the root of the site, because a worker controls only the pages below its own address.
 */
(function () {
    'use strict';

    const WORKER_URL = '/push-worker.js';
    const canPush =
        'serviceWorker' in navigator &&
        'PushManager' in window &&
        'Notification' in window;

    /** Never registers the worker, so a visitor who does not use notifications gets none. */
    async function currentSubscription() {
        const registration = canPush
            ? await navigator.serviceWorker.getRegistration('/')
            : undefined;

        return registration ? registration.pushManager.getSubscription() : null;
    }

    /** `PushManager` takes the key as bytes, and the server has it as base64url text. */
    function keyBytes(key) {
        const text = atob(key.replace(/-/g, '+').replace(/_/g, '/'));

        return Uint8Array.from(text, (character) => character.charCodeAt(0));
    }

    async function subscribeBrowser(vapidKey) {
        await navigator.serviceWorker.register(WORKER_URL);

        const { pushManager } = await navigator.serviceWorker.ready;
        const options = {
            userVisibleOnly: true,
            applicationServerKey: keyBytes(vapidKey),
        };

        try {
            return await pushManager.subscribe(options);
        } catch (error) {
            // The browser has a subscription with an old key of the site.
            const old = await pushManager.getSubscription();

            if (!old) {
                throw error;
            }

            await old.unsubscribe();

            return pushManager.subscribe(options);
        }
    }

    function setUp(root) {
        const form = root.querySelector('form');
        const turnOn = root.querySelector('[data-push-on]');
        const turnOff = root.querySelector('[data-push-off]');
        const message = root.querySelector('[role="status"]');
        const text = root.dataset;

        const show = (isOn) => {
            turnOn.hidden = isOn;
            turnOff.hidden = !isOn;
        };

        /** Returns true when the server accepted the data. The message is already on the page. */
        async function send(data) {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify({ locale: text.locale, ...data }),
            });
            const body = await response.json().catch(() => ({}));

            message.textContent =
                response.ok || response.status === 422
                    ? body.message
                    : response.status === 429
                      ? text.textLimit
                      : text.textError;

            return response.ok;
        }

        /** One request at a time, and one message for every unexpected problem. */
        const run = (button, action) => async (event) => {
            event.preventDefault();
            button.disabled = true;

            try {
                await action();
            } catch {
                message.textContent = text.textError;
            } finally {
                button.disabled = false;
            }
        };

        form.addEventListener(
            'submit',
            run(form.querySelector('[type="submit"]'), async () => {
                const subscription = await currentSubscription();
                const isSent = await send({
                    email: form.elements.email.value,
                    website: form.elements.website.value,
                    endpoint: subscription ? subscription.endpoint : null,
                });

                if (isSent) {
                    form.reset();
                }
            }),
        );

        if (!canPush || !text.vapidKey) {
            return;
        }

        turnOn.addEventListener(
            'click',
            run(turnOn, async () => {
                if ((await Notification.requestPermission()) !== 'granted') {
                    message.textContent = text.textDenied;

                    return;
                }

                const subscription = await subscribeBrowser(text.vapidKey);
                const { endpoint, keys } = subscription.toJSON();

                if (await send({ endpoint, keys })) {
                    show(true);
                } else {
                    await subscription.unsubscribe();
                }
            }),
        );

        // The push service then refuses our next message, and the server deletes the browser.
        turnOff.addEventListener(
            'click',
            run(turnOff, async () => {
                const subscription = await currentSubscription();

                if (subscription) {
                    await subscription.unsubscribe();
                }

                message.textContent = text.textOff;
                show(false);
            }),
        );

        currentSubscription().then((subscription) =>
            show(subscription !== null),
        );
    }

    document.querySelectorAll('[data-cms-subscribe]').forEach(setUp);

    // The person used the unsubscribe link of an email, and the server forgot this browser.
    if (document.querySelector('[data-cms-unsubscribed]')) {
        currentSubscription().then((subscription) =>
            subscription ? subscription.unsubscribe() : null,
        );
    }
})();
