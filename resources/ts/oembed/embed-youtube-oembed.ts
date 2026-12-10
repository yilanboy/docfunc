declare global {
    interface Window {
        processYoutubeOembeds: (postBody?: HTMLElement) => void;
    }
}

function extractYouTubeVideoId(rawUrl: string): string | null {
    const match =
        /^https?:\/\/(?:www\.)?(?:youtube\.com\/watch\?(?:[^#]*&)?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})(?:[&#?/]|$)/.exec(
            rawUrl,
        );

    return match ? match[1] : null;
}

function createYouTubeIframe(videoId: string): HTMLIFrameElement {
    const isSmallScreen = window.screen.width <= 425;
    const iframe = document.createElement('iframe');
    iframe.width = isSmallScreen ? '320' : '640';
    iframe.height = isSmallScreen ? '180' : '360';
    iframe.src = `https://www.youtube-nocookie.com/embed/${videoId}`;
    iframe.title = 'YouTube video player';
    iframe.loading = 'lazy';
    iframe.allow =
        'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    iframe.allowFullscreen = true;
    iframe.setAttribute('frameborder', '0');

    return iframe;
}

window.processYoutubeOembeds = function (postBody?: HTMLElement): void {
    const root: ParentNode = postBody ?? document;

    root.querySelectorAll<HTMLElement>(
        'figure.media oembed:not(.oembed-processed)',
    ).forEach((oembedElement) => {
        const videoId = extractYouTubeVideoId(
            oembedElement.getAttribute('url') ?? '',
        );
        if (!videoId) {
            return;
        }

        oembedElement.insertAdjacentElement(
            'afterend',
            createYouTubeIframe(videoId),
        );
        oembedElement.classList.add('oembed-processed');
    });
};
