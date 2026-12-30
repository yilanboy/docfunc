import { button, icon, label, languageSettings } from '../config.js';

function createCopyCodeButton(codeElement: HTMLElement): HTMLButtonElement {
    // create a copy button
    const copyButton: HTMLButtonElement = document.createElement('button');
    copyButton.type = 'button';
    copyButton.setAttribute('aria-label', '複製程式碼');
    copyButton.title = '複製程式碼';
    // set button position
    copyButton.classList.add(...button.BASE_CLASS_NAME);
    copyButton.innerHTML = icon.CLIPBOARD;

    let resetTimer: ReturnType<typeof setTimeout> | null = null;

    // when the copy button is clicked, copy code to the clipboard
    copyButton.addEventListener('click', function (this: HTMLButtonElement) {
        if (!navigator.clipboard) {
            console.warn('Clipboard API not supported in current environment');
            return;
        }

        const code = codeElement.innerText;

        // copy code to clipboard
        navigator.clipboard.writeText(code).then(
            () => {
                if (resetTimer !== null) {
                    clearTimeout(resetTimer);
                }

                // change the button icon to "Copied!" for 2 seconds
                this.innerHTML = icon.CHECK;
                this.setAttribute('aria-label', '已複製！');
                this.title = '已複製！';
                resetTimer = setTimeout(() => {
                    this.innerHTML = icon.CLIPBOARD;
                    this.setAttribute('aria-label', '複製程式碼');
                    this.title = '複製程式碼';
                    resetTimer = null;
                }, 2000);
            },
            (err) => console.error('Failed to copy to clipboard', err),
        );
    });

    return copyButton;
}

function createExpandCodeButton(
    onZoom: (() => void) | undefined,
): HTMLButtonElement {
    const expandCodeButton: HTMLButtonElement =
        document.createElement('button');
    expandCodeButton.type = 'button';
    expandCodeButton.setAttribute('aria-label', '放大檢視程式碼');
    expandCodeButton.title = '放大檢視';
    expandCodeButton.classList.add(...button.BASE_CLASS_NAME);
    expandCodeButton.innerHTML = icon.ARROWS_ANGLE_EXPAND;

    expandCodeButton.addEventListener('click', () => {
        onZoom?.();
    });

    return expandCodeButton;
}

function getProgramLanguage(element: HTMLPreElement) {
    const foundClass = element.getAttribute('data-program-language');

    if (!foundClass) {
        return 'text';
    }

    return foundClass;
}

// create language label
function createLanguageLabel(language: string): HTMLSpanElement {
    const labelElement: HTMLSpanElement = document.createElement('span');
    labelElement.classList.add('language-label', ...label.BASE_CLASS_NAME);

    if (languageSettings[language]) {
        labelElement.innerText = languageSettings[language].label;
        labelElement.style.backgroundColor =
            languageSettings[language].backgroundColor;
        labelElement.style.color = languageSettings[language].color;
    } else {
        labelElement.innerText = language;
    }

    return labelElement;
}

export function codeBlockHelper(
    element: HTMLElement,
    onZoom?: (html: string) => void,
): () => void {
    const preTags: HTMLCollectionOf<HTMLPreElement> =
        element.getElementsByTagName('pre');

    if (preTags.length === 0) {
        return () => {};
    }

    const marker = 'code-block-helper-added';
    const cleanups: Array<() => void> = [];

    // add a code block helper to all pre-tags
    for (const preTag of preTags) {
        if (preTag.classList.contains(marker)) {
            continue;
        }

        const codes = preTag.getElementsByTagName('code');

        if (codes.length === 0) {
            continue;
        }

        const code: HTMLElement = codes[0];

        if (code.classList.contains('language-mermaid')) {
            continue;
        }

        // to make the copy button fixed in the container, we wrap it in the container
        let wrapper: HTMLDivElement = document.createElement('div');
        // add 'relative' to make this element to become an anchor
        wrapper.classList.add('code-block-wrapper', 'group', 'relative');

        // set the wrapper as sibling of the pre-tag
        preTag.parentNode?.insertBefore(wrapper, preTag);
        // set element as child of wrapper
        wrapper.appendChild(preTag);

        preTag.classList.add(marker);

        // to get language from code class name, the class name is like "language-JavaScript"
        // we need to get the last part of the class name
        const language = getProgramLanguage(preTag);

        const languageLabelElement: HTMLSpanElement =
            createLanguageLabel(language);
        languageLabelElement.classList.add('hidden', 'sm:flex');

        // start to create the copy button...
        const copyButton: HTMLButtonElement = createCopyCodeButton(code);

        const expandCodeButton = createExpandCodeButton(
            onZoom ? () => onZoom(preTag.outerHTML) : undefined,
        );
        expandCodeButton.classList.add('hidden', 'sm:flex');

        wrapper.style.setProperty(
            '--pre-light-bg',
            preTag.style.backgroundColor,
        );
        wrapper.style.setProperty(
            '--pre-dark-bg',
            preTag.style.getPropertyValue('--shiki-dark-bg').trim(),
        );

        const codeHelperGroup: HTMLDivElement = document.createElement('div');
        codeHelperGroup.classList.add(
            'flex',
            'gap-2',
            'absolute',
            'top-2',
            'right-2',
            'z-10',
            'opacity-100',
            'lg:opacity-0',
            'lg:group-hover:opacity-100',
            'focus-within:opacity-100',
            'transition-opacity',
            'duration-200',
        );

        wrapper.appendChild(codeHelperGroup);

        // append these buttons in the pre-tag
        // appended language label
        codeHelperGroup.appendChild(languageLabelElement);
        codeHelperGroup.appendChild(copyButton);
        codeHelperGroup.appendChild(expandCodeButton);

        cleanups.push(() => {
            wrapper.replaceWith(preTag);
            preTag.classList.remove(marker);
        });
    }

    return () => {
        for (const cleanup of cleanups) {
            cleanup();
        }
    };
}
