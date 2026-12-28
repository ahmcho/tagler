/*
 * Loads a linked social media post after the visitor asks for it. Before the click, nothing goes to the network.
 */
(() => {
    /* The networks that report the height of their post, each in its own message format. */
    const heightReaders = {
        'https://www.instagram.com': (data) => {
            const message = JSON.parse(data);

            return message.type === 'MEASURE' ? message.details.height : null;
        },
        'https://www.threads.com': (data) => data,
        'https://t.me': (data) => {
            const message = JSON.parse(data);

            return message.event === 'resize' ? message.height : null;
        },
        'https://platform.twitter.com': (data) => {
            const message = data['twttr.embed'];

            return message.method === 'twttr.private.resize'
                ? message.params[0].height
                : null;
        },
    };

    const iframes = [];

    window.addEventListener('message', (event) => {
        const iframe = iframes.find(
            (item) => item.contentWindow === event.source,
        );

        if (
            !iframe ||
            event.origin !== new URL(iframe.src).origin ||
            !Object.hasOwn(heightReaders, event.origin)
        ) {
            return;
        }

        let height = null;

        try {
            height = heightReaders[event.origin](event.data);
        } catch {
            return; // Another message of the network, without a height.
        }

        if (Number.isFinite(height) && height > 0) {
            iframe.style.height = `${Math.min(Math.ceil(height), 3000)}px`;
        }
    });

    document.querySelectorAll('[data-social-post]').forEach((frame) => {
        const consent = frame.querySelector('[data-social-post-consent]');

        // Without JavaScript the button does nothing, so it is hidden until now.
        consent.hidden = false;

        consent.querySelector('button').addEventListener('click', () => {
            const iframe = document.createElement('iframe');

            iframe.title = frame.dataset.title;
            iframe.allow =
                'autoplay; encrypted-media; fullscreen; picture-in-picture';
            iframe.allowFullscreen = true;
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            iframe.src = frame.dataset.embedUrl;

            // Instagram always draws a scrollbar, also when the height fits.
            if (new URL(iframe.src).origin === 'https://www.instagram.com') {
                iframe.scrolling = 'no';
            }

            iframes.push(iframe);
            frame.replaceChildren(iframe);
            iframe.focus();
        });
    });
})();
