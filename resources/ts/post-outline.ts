import debounce from "./debounce.js";

declare global {
    interface Window {
        setupPostOutline: (
            postOutline: HTMLElement | null,
            postBody: HTMLElement | null,
        ) => void;
    }
}

const ACTIVE_LINK_CLASSES = [
    "border-emerald-500",
    "text-emerald-700",
    "font-medium",
    "dark:border-lividus-400",
    "dark:text-lividus-300",
];

const INACTIVE_LINK_CLASSES = [
    "border-transparent",
    "text-zinc-500",
    "dark:text-zinc-400",
];

function renderPostOutline(
    postOutline: HTMLElement,
    headings: NodeListOf<HTMLHeadingElement>,
): HTMLElement {
    postOutline.innerHTML = "";

    const header = document.createElement("div");
    header.className =
        "mb-3 shrink-0 text-xs font-semibold tracking-wider text-zinc-500 dark:text-zinc-400";
    header.setAttribute("role", "heading");
    header.setAttribute("aria-level", "2");
    header.textContent = "目錄";

    const listContainer = document.createElement("div");
    listContainer.className =
        "post-outline-list relative min-h-0 flex-1 overflow-y-auto overscroll-contain pr-2";

    const list = document.createElement("div");
    list.className =
        "flex flex-col border-l border-zinc-300/80 dark:border-zinc-700";

    headings.forEach((heading: HTMLHeadingElement): void => {
        const label = heading.textContent?.trim() ?? "";

        const link = document.createElement("a");
        link.href = `#${heading.id}`;
        link.id = `${heading.id}-link`;
        link.title = label;
        link.className =
            "-ml-px block truncate border-l-2 border-transparent py-1.5 leading-snug text-zinc-500 transition-colors duration-150 " +
            "hover:border-zinc-400 hover:text-zinc-900 dark:text-zinc-400 dark:hover:border-zinc-500 dark:hover:text-zinc-100 " +
            (heading.tagName === "H3" ? "pl-6 text-[0.8125rem]" : "pl-3 text-sm");
        link.textContent = label;

        list.appendChild(link);
    });

    listContainer.appendChild(list);
    postOutline.appendChild(header);
    postOutline.appendChild(listContainer);
    postOutline.setAttribute("aria-label", "Table of contents");
    postOutline.setAttribute("role", "navigation");

    return listContainer;
}

function scrollActiveLinkIntoView(
    listContainer: HTMLElement,
    activeLink: HTMLElement,
): void {
    if (
        listContainer.scrollHeight <= listContainer.clientHeight ||
        listContainer.matches(":hover")
    ) {
        return;
    }

    const top = activeLink.offsetTop;
    const bottom = top + activeLink.offsetHeight;
    const visibleTop = listContainer.scrollTop;
    const visibleBottom = visibleTop + listContainer.clientHeight;

    if (top >= visibleTop && bottom <= visibleBottom) {
        return;
    }

    listContainer.scrollTo({
        top: Math.max(
            0,
            top - listContainer.clientHeight / 2 + activeLink.offsetHeight / 2,
        ),
        behavior: "smooth",
    });
}

function setupOutlineNavigation(container: HTMLElement): void {
    const outlineLinks: NodeListOf<HTMLAnchorElement> =
        container.querySelectorAll("a");

    outlineLinks.forEach((outlineLink: HTMLAnchorElement) => {
        outlineLink.addEventListener("click", (event: MouseEvent) => {
            const hash = outlineLink.getAttribute("href");
            if (!hash?.startsWith("#")) {
                return;
            }

            const target = document.getElementById(hash.slice(1));
            if (target) {
                event.preventDefault();
                target.scrollIntoView({
                    behavior: "smooth",
                    block: "start",
                });
                history.replaceState(null, "", hash);
            }
        });
    });
}

function setupScrollSpy(
    postOutline: HTMLElement,
    listContainer: HTMLElement,
    postBody: HTMLElement,
    headings: NodeListOf<HTMLHeadingElement>,
): void {
    const outlineLinks: NodeListOf<HTMLAnchorElement> =
        postOutline.querySelectorAll("a");

    let currentActiveId: string | null = null;

    const clearActiveLinks = () => {
        outlineLinks.forEach((link) => {
            link.classList.remove(...ACTIVE_LINK_CLASSES);
            link.classList.add(...INACTIVE_LINK_CLASSES);
            link.removeAttribute("aria-current");
        });
    };

    const updateActiveSection = () => {
        const postRect = postBody.getBoundingClientRect();

        // If user hasn't scrolled down to post yet or scrolled past the article
        if (postRect.top > window.innerHeight * 0.5 || postRect.bottom < 50) {
            if (currentActiveId !== null) {
                clearActiveLinks();
                currentActiveId = null;
            }
            return;
        }

        // When scrolled near the bottom of page, highlight the last section
        const isAtBottom =
            window.innerHeight + window.scrollY >=
            document.documentElement.scrollHeight - 50;

        let activeHeading: HTMLHeadingElement | null = null;

        if (isAtBottom) {
            activeHeading = headings[headings.length - 1];
        } else {
            const activationOffset = 120;
            for (let i = headings.length - 1; i >= 0; i--) {
                const heading = headings[i];
                if (heading.getBoundingClientRect().top <= activationOffset) {
                    activeHeading = heading;
                    break;
                }
            }

            // If none crossed activationOffset yet but reader is inside article, default to first heading
            if (!activeHeading && headings.length > 0) {
                activeHeading = headings[0];
            }
        }

        const nextActiveId = activeHeading ? activeHeading.id : null;

        if (nextActiveId === currentActiveId) {
            return;
        }

        currentActiveId = nextActiveId;
        clearActiveLinks();

        if (activeHeading) {
            const activeLink = document.getElementById(
                `${activeHeading.id}-link`,
            );
            if (activeLink) {
                activeLink.classList.remove(...INACTIVE_LINK_CLASSES);
                activeLink.classList.add(...ACTIVE_LINK_CLASSES);
                activeLink.setAttribute("aria-current", "location");
                scrollActiveLinkIntoView(listContainer, activeLink);
            }
        }
    };

    const debouncedUpdate = debounce(updateActiveSection, 50);

    const resizeObserver = new ResizeObserver(() => {
        updateActiveSection();
    });

    resizeObserver.observe(postBody);

    window.addEventListener("scroll", debouncedUpdate, { passive: true });
    window.addEventListener("resize", debouncedUpdate, { passive: true });

    // Initial check
    updateActiveSection();

    document.addEventListener(
        "livewire:navigating",
        () => {
            resizeObserver.disconnect();
            window.removeEventListener("scroll", debouncedUpdate);
            window.removeEventListener("resize", debouncedUpdate);
        },
        { once: true },
    );
}

window.setupPostOutline = function (
    postOutline: HTMLElement | null,
    postBody: HTMLElement | null,
): void {
    if (!postOutline || !postBody) {
        return;
    }

    const headings: NodeListOf<HTMLHeadingElement> =
        postBody.querySelectorAll("h2, h3");

    if (headings.length === 0) {
        return;
    }

    headings.forEach((heading: HTMLHeadingElement, index: number): void => {
        heading.id = heading.id || `heading-${index}`;
        heading.setAttribute("tabindex", "-1");
    });

    const listContainer = renderPostOutline(postOutline, headings);
    setupOutlineNavigation(postOutline);
    setupScrollSpy(postOutline, listContainer, postBody, headings);
};
