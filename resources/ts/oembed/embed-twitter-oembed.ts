interface TwitterWidgets {
    _e: Array<() => void>;
    ready: (callback: () => void) => void;
    widgets?: {
        load: (element?: HTMLElement) => void;
    };
}

declare global {
    interface Window {
        processTwitterOembeds: (postBody: HTMLElement) => Promise<void>;
        twttr?: TwitterWidgets;
    }
}

// 定義一個函式來檢查是否為 X (舊稱 Twitter) 連結
function isTwitterUrl(url: string): boolean {
    return /^https?:\/\/(www\.)?(twitter|x)\.com\/[^/]+\/status\/\d+/.test(url);
}

function loadTwitterWidgets(postBody: HTMLElement): void {
    if (window.twttr?.widgets?.load) {
        window.twttr.widgets.load(postBody);

        return;
    }

    window.twttr ??= {
        _e: [],
        ready(callback: () => void) {
            this._e.push(callback);
        },
    };
    window.twttr.ready(() => window.twttr?.widgets?.load(postBody));

    if (!document.getElementById('twitter-wjs')) {
        const script = document.createElement('script');
        script.id = 'twitter-wjs';
        script.src = 'https://platform.twitter.com/widgets.js';
        script.async = true;
        document.head.appendChild(script);
    }
}

async function convertTwitterOembedToIframe(
    oembedElement: HTMLElement,
): Promise<boolean> {
    const csrfToken =
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? '';
    const theme =
        document.documentElement.getAttribute('data-theme') === 'dark'
            ? 'dark'
            : 'light';
    const url = oembedElement.getAttribute('url');

    if (!url || !isTwitterUrl(url)) {
        return false;
    }

    try {
        const response = await fetch('/api/oembed/twitter', {
            method: 'POST',
            body: JSON.stringify({ url, theme }),
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'x-csrf-token': csrfToken,
            },
        });
        const data = await response.json();

        if (!data.html) {
            return false;
        }

        oembedElement.insertAdjacentHTML('afterend', data.html);
        oembedElement.classList.add('oembed-processed');

        return response.ok;
    } catch (error) {
        console.log(
            'Error on convert X (The old name was Twitter.) oembed:',
            error,
        );

        return false;
    }
}

window.processTwitterOembeds = async function (
    postBody: HTMLElement,
): Promise<void> {
    const oembedElements = Array.from(
        postBody.querySelectorAll<HTMLElement>(
            'figure.media oembed:not(.oembed-processed)',
        ),
    ).filter((el) => isTwitterUrl(el.getAttribute('url') ?? ''));

    if (oembedElements.length === 0) {
        return;
    }

    const results = await Promise.all(
        oembedElements.map(convertTwitterOembedToIframe),
    );

    if (results.some(Boolean)) {
        loadTwitterWidgets(postBody);
    }
};
