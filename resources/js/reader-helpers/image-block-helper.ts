import { button, icon } from '../config.js';

function createExpandImageButton(
    onZoom: (() => void) | undefined,
): HTMLButtonElement {
    const expandImageButton: HTMLButtonElement =
        document.createElement('button');
    expandImageButton.type = 'button';
    expandImageButton.setAttribute('aria-label', '放大檢視圖片');
    expandImageButton.title = '放大檢視';
    expandImageButton.classList.add(
        'absolute',
        'top-2',
        'right-2',
        ...button.BASE_CLASS_NAME,
    );
    expandImageButton.innerHTML = icon.ARROWS_ANGLE_EXPAND;

    expandImageButton.addEventListener('click', () => {
        onZoom?.();
    });

    return expandImageButton;
}

export function imageBlockHelper(
    element: HTMLElement,
    onZoom?: (src: string, alt: string) => void,
): () => void {
    const figureTags: HTMLCollectionOf<HTMLElement> =
        element.getElementsByTagName('figure');

    if (figureTags.length === 0) {
        return () => {};
    }

    const cleanups: Array<() => void> = [];

    for (const figureTag of figureTags) {
        if (figureTag.classList.contains('image-block-helper-added')) {
            continue;
        }

        const images = figureTag.getElementsByTagName('img');

        if (images.length === 0) {
            continue;
        }

        figureTag.classList.add(
            'image-block-helper-added',
            'group',
            'relative',
        );

        const image: HTMLImageElement = images[0];

        const expandImageButton = createExpandImageButton(
            onZoom ? () => onZoom(image.src, image.alt || '') : undefined,
        );
        expandImageButton.classList.remove('flex');
        expandImageButton.classList.add(
            'hidden',
            'lg:flex',
            'opacity-0',
            'group-hover:opacity-100',
            'focus-within:opacity-100',
            'transition-opacity',
            'duration-200',
        );

        figureTag.appendChild(expandImageButton);

        cleanups.push(() => {
            expandImageButton.remove();
            figureTag.classList.remove(
                'image-block-helper-added',
                'group',
                'relative',
            );
        });
    }

    return () => {
        for (const cleanup of cleanups) {
            cleanup();
        }
    };
}
