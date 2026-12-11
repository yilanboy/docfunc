<?php

use App\Models\Post;
use App\Models\Tag;

test('user can see post outline', function () {
    $body = <<<'HTML'
    <h2>This is post-title 1</h2>
    <p>This is post-body 1</p>
    <h2>This is post-title 2</h2>
    <p>This is post-body 2</p>
    HTML;

    $post = Post::factory()->create([
        'body' => $body,
    ]);

    $page = visit($post->link_with_slug);

    $page->assertSee('目錄')
        ->assertSeeLink('This is post-title 1')
        ->assertSeeLink('This is post-title 2');
});

test('user cannot see post outline, if there is no heading', function () {
    $body = <<<'HTML'
    <p>This is a post-body</p>
    HTML;

    $post = Post::factory()->create([
        'body' => $body,
    ]);

    $page = visit($post->link_with_slug);

    $page->assertDontSee('目錄');
});

test('post outline stays within viewport and scrolls active heading into view when headings overflow', function () {
    $sections = [];

    for ($i = 1; $i <= 40; $i++) {
        $heading = $i === 2 ? 'Section 2 '.str_repeat('LongHeadingTitle', 8) : "Section {$i}";
        $sections[] = "<h2>{$heading}</h2><p>Paragraph A for section {$i}.</p><p>Paragraph B for section {$i}.</p>";
    }

    $post = Post::factory()->create([
        'body' => implode("\n", $sections),
    ]);

    $page = visit($post->link_with_slug);

    $page->assertNoJavaScriptErrors()
        ->assertSee('目錄')
        ->assertSeeLink('Section 1')
        ->assertSeeLink('Section 40');

    $initial = $page->script(<<<'JS'
        new Promise((resolve) => {
            const deadline = Date.now() + 5000;
            const check = () => {
                const outline = document.querySelector('[x-ref="postOutline"]');
                const list = outline?.querySelector('.post-outline-list');
                if (outline && list && list.scrollHeight > list.clientHeight) {
                    const rect = outline.getBoundingClientRect();
                    const leftCol = outline.parentElement?.parentElement;
                    const rightCol = leftCol?.parentElement?.lastElementChild;
                    return resolve({
                        top: rect.top,
                        bottom: rect.bottom,
                        innerHeight: window.innerHeight,
                        scrollHeight: list.scrollHeight,
                        clientHeight: list.clientHeight,
                        outlineWidth: rect.width,
                        leftColWidth: leftCol?.getBoundingClientRect().width ?? 0,
                        rightColWidth: rightCol?.getBoundingClientRect().width ?? 0,
                    });
                }
                if (Date.now() > deadline) {
                    const rect = outline?.getBoundingClientRect();
                    const leftCol = outline?.parentElement?.parentElement;
                    const rightCol = leftCol?.parentElement?.lastElementChild;
                    return resolve({
                        top: rect?.top ?? null,
                        bottom: rect?.bottom ?? null,
                        innerHeight: window.innerHeight,
                        scrollHeight: list?.scrollHeight ?? 0,
                        clientHeight: list?.clientHeight ?? 0,
                        outlineWidth: rect?.width ?? 0,
                        leftColWidth: leftCol?.getBoundingClientRect().width ?? 0,
                        rightColWidth: rightCol?.getBoundingClientRect().width ?? 0,
                    });
                }
                requestAnimationFrame(check);
            };
            check();
        })
    JS);

    expect($initial['top'])->toBeGreaterThanOrEqual(0)
        ->and($initial['bottom'])->toBeLessThanOrEqual($initial['innerHeight'])
        ->and($initial['scrollHeight'])->toBeGreaterThan($initial['clientHeight'])
        ->and(abs($initial['leftColWidth'] - $initial['rightColWidth']))->toBeLessThanOrEqual(1)
        ->and($initial['outlineWidth'])->toBeLessThanOrEqual($initial['leftColWidth'] + 1);

    $page->script('window.scrollTo(0, document.documentElement.scrollHeight)');

    $afterScroll = $page->script(<<<'JS'
        new Promise((resolve) => {
            const deadline = Date.now() + 5000;
            const check = () => {
                const list = document.querySelector('.post-outline-list');
                const activeLink = list?.querySelector('a[aria-current="location"]');
                if (list && activeLink && activeLink.textContent?.trim() === 'Section 40' && list.scrollTop > 0) {
                    const containerRect = list.getBoundingClientRect();
                    const linkRect = activeLink.getBoundingClientRect();
                    if (linkRect.top >= containerRect.top && linkRect.bottom <= containerRect.bottom) {
                        return resolve({
                            activeText: activeLink.textContent?.trim() ?? null,
                            scrollTop: list.scrollTop,
                            linkVisible: true,
                        });
                    }
                }
                if (Date.now() > deadline) {
                    const containerRect = list?.getBoundingClientRect();
                    const linkRect = activeLink?.getBoundingClientRect();
                    return resolve({
                        activeText: activeLink?.textContent?.trim() ?? null,
                        scrollTop: list?.scrollTop ?? 0,
                        linkVisible: Boolean(
                            containerRect &&
                            linkRect &&
                            linkRect.top >= containerRect.top &&
                            linkRect.bottom <= containerRect.bottom
                        ),
                    });
                }
                requestAnimationFrame(check);
            };
            check();
        })
    JS);

    expect($afterScroll)->toMatchArray([
        'activeText' => 'Section 40',
        'linkVisible' => true,
    ])
        ->and($afterScroll['scrollTop'])->toBeGreaterThan(0);

    $page->assertNoJavaScriptErrors();
});

test('right scroll indicator appears when a code block overflows horizontally', function () {
    // a monospace line >150 chars is wider than the 768px center column
    $longLine = str_repeat('echo("aaaaaaaaaaaaaaaa"); ', 12);

    $body = <<<HTML
    <pre><code class="language-php">{$longLine}</code></pre>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);
    $page->assertSee($post->title);

    // Shiki highlight + fonts.ready + ResizeObserver all need to settle
    // before the indicator opacity flips, so poll instead of guessing a wait().
    $opacity = $page->script(<<<'JS'
        new Promise((resolve) => {
            const deadline = Date.now() + 5000;
            const check = () => {
                const el = document.querySelector('.scroll-indicator-right');
                if (el && el.style.opacity === '1') {
                    return resolve('1');
                }
                if (Date.now() > deadline) {
                    return resolve(el ? el.style.opacity : 'missing');
                }
                requestAnimationFrame(check);
            };
            check();
        })
    JS
    );

    expect($opacity)->toBe('1');
});

test('scroll indicators flip as the user scrolls a code block', function () {
    $longLine = str_repeat('echo("aaaaaaaaaaaaaaaa"); ', 12);

    $body = <<<HTML
    <pre><code class="language-php">{$longLine}</code></pre>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);
    $page->assertSee($post->title);

    // wait for fonts AND for the right indicator to flip to '1'.
    // Returns the indicator opacity so we can fail fast if it never settled.
    $ready = $page->script(<<<'JS'
        new Promise(async (resolve) => {
            await document.fonts.ready;
            const deadline = Date.now() + 5000;
            const check = () => {
                const right = document.querySelector('.scroll-indicator-right');
                if (right && right.style.opacity === '1') return resolve('1');
                if (Date.now() > deadline) return resolve(right ? right.style.opacity : 'missing');
                requestAnimationFrame(check);
            };
            check();
        })
    JS
    );
    expect($ready)->toBe('1');

    // scroll to the far right (999999 → browser clamps to true max scroll)
    $state = $page->script(<<<'JS'
        new Promise((resolve) => {
            const pre = document.querySelector('pre.shiki');
            pre.addEventListener('scroll', () => {
                requestAnimationFrame(() => {
                    resolve({
                        left: document.querySelector('.scroll-indicator-left').style.opacity,
                        right: document.querySelector('.scroll-indicator-right').style.opacity,
                    });
                });
            }, { once: true });
            pre.scrollLeft = 999999;
        })
    JS
    );

    // at the far right: left indicator visible, right indicator hidden
    expect($state)->toMatchArray(['left' => '1', 'right' => '0']);
});

test('ckeditor and tagify are visible on create page after the spinner clears', function () {
    loginAsUser();

    $page = visit(route('posts.create'));

    // "文章不公開" sits inside x-show="isReady", which only flips on
    // after both ckeditor-ready and tagify-ready events fire. assertSee
    // will retry until the spinner is gone and the form is shown.
    $page->assertSee('文章不公開');

    // Confirm both libraries actually mounted into the DOM.
    $hasCkeditor = $page->script('!!document.querySelector(".ck-editor")');
    $hasTagify = $page->script('!!document.querySelector("tags.tagify")');

    expect($hasCkeditor)->toBeTrue();
    expect($hasTagify)->toBeTrue();
});

test('ckeditor and tagify are visible on edit page after the spinner clears', function () {
    $user = loginAsUser();
    $post = Post::factory()
        ->hasAttached(Tag::factory()->count(2))
        ->create(['user_id' => $user->id]);

    $page = visit(route('posts.edit', ['id' => $post->id]));

    $page->assertSee('文章不公開');

    $hasCkeditor = $page->script('!!document.querySelector(".ck-editor")');
    $hasTagify = $page->script('!!document.querySelector("tags.tagify")');

    expect($hasCkeditor)->toBeTrue();
    expect($hasTagify)->toBeTrue();
});

test('reading progress bar starts at 0 and advances as user scrolls', function () {
    // long body so the post is taller than the viewport
    $body = str_repeat('<p>'.fake()->paragraph(20).'</p>', 30);

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);

    // assertSee on the title naturally waits for the isReady gate to flip
    // (title sits inside x-show="isReady"), so by the time this passes,
    // setupProgressBar has run on a laid-out section.
    $page->assertSee($post->title)
        ->assertAttribute('[role=progressbar]', 'aria-valuenow', '0');

    // scroll halfway down and let the scroll handler fire
    $page->script('window.scrollTo(0, document.documentElement.scrollHeight / 2)');
    $page->wait(1);

    $progress = (int) $page->script(
        'document.querySelector("[role=progressbar]").getAttribute("aria-valuenow")'
    );

    expect($progress)->toBeGreaterThan(0);
});

test('it renders mermaid svg diagram, provides zoom button, and opens zoom modal', function () {
    $body = <<<'HTML'
    <p>Diagram below:</p>
    <pre><code class="language-mermaid">graph TD;
        A-->B;
        A-->C;
        B-->D;
        C-->D;</code></pre>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);

    $page->assertNoJavascriptErrors()
        ->assertSee($post->title)
        ->assertPresent('.mermaid-diagram-container svg')
        ->assertPresent('.mermaid-diagram-container button[aria-label="Zoom diagram"]')
        ->assertNotPresent('pre > code.language-mermaid');

    $page->click('.mermaid-diagram-container button[aria-label="Zoom diagram"]');

    $page->assertPresent('#zoom-in-mermaid-modal[open]')
        ->assertPresent('#zoom-in-mermaid svg');

    $isLocked = $page->script("document.documentElement.style.overflow === 'hidden'");
    expect($isLocked)->toBeTrue();

    // Click close button
    $page->click('#zoom-in-mermaid-modal .close-modal-button');

    $page->wait(0.5);

    $page->assertNotPresent('#zoom-in-mermaid-modal[open]');

    $isUnlocked = $page->script("document.documentElement.style.overflow === ''");
    expect($isUnlocked)->toBeTrue();

    // Re-open and close with Escape key
    $page->click('.mermaid-diagram-container button[aria-label="Zoom diagram"]');
    $page->assertPresent('#zoom-in-mermaid-modal[open]');

    $page->keys('#zoom-in-mermaid-modal', 'Escape');

    $page->wait(0.5);

    $page->assertNotPresent('#zoom-in-mermaid-modal[open]');
    $isUnlockedAgain = $page->script("document.documentElement.style.overflow === ''");
    expect($isUnlockedAgain)->toBeTrue();

    // Re-open and close by clicking backdrop
    $page->click('.mermaid-diagram-container button[aria-label="Zoom diagram"]');
    $page->assertPresent('#zoom-in-mermaid-modal[open]');

    $page->script("document.querySelector('#zoom-in-mermaid-modal').click()");

    $page->wait(0.5);

    $page->assertNotPresent('#zoom-in-mermaid-modal[open]');
    $isUnlockedThird = $page->script("document.documentElement.style.overflow === ''");
    expect($isUnlockedThird)->toBeTrue();
});

test('it re-renders mermaid diagram when theme changes', function () {
    $body = <<<'HTML'
    <pre><code class="language-mermaid">graph TD;
        A-->B;</code></pre>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);

    $page->assertSee($post->title)
        ->assertPresent('.mermaid-diagram-container svg');

    // Switch theme to dark
    $page->script(<<<'JS'
        document.documentElement.setAttribute('data-theme', 'dark');
    JS);

    $page->wait(1);

    $page->assertPresent('.mermaid-diagram-container svg');
});

test('it renders friendly error message when mermaid syntax is invalid', function () {
    $body = <<<'HTML'
    <pre><code class="language-mermaid">invalid_syntax_definitely_not_mermaid</code></pre>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);

    $page->assertSee($post->title)
        ->assertPresent('.mermaid-error')
        ->assertSee('Error rendering diagram:');
});

test('it opens and closes code block zoom modal', function () {
    $body = <<<'HTML'
    <pre><code class="language-php">echo 'Hello World!';</code></pre>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);

    $page->assertNoJavascriptErrors()
        ->assertSee($post->title)
        ->assertPresent('button[aria-label="放大檢視程式碼"]');

    $page->click('button[aria-label="放大檢視程式碼"]');

    $page->assertPresent('#zoom-in-pre-modal[open]')
        ->assertPresent('#zoom-in-pre pre');

    $isLocked = $page->script("document.documentElement.style.overflow === 'hidden'");
    expect($isLocked)->toBeTrue();

    $page->click('#zoom-in-pre-modal .close-modal-button');

    $page->wait(0.5);

    $page->assertNotPresent('#zoom-in-pre-modal[open]');

    $isUnlocked = $page->script("document.documentElement.style.overflow === ''");
    expect($isUnlocked)->toBeTrue();
});

test('it opens and closes image zoom modal', function () {
    $body = <<<'HTML'
    <figure><img src="/images/icon/icon.png" alt="Test Image"></figure>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);

    $page->assertNoJavascriptErrors()
        ->assertSee($post->title)
        ->assertPresent('button[aria-label="放大檢視圖片"]');

    $page->click('button[aria-label="放大檢視圖片"]');

    $page->assertPresent('#zoom-in-image-modal[open]')
        ->assertPresent('#zoom-in-image');

    $isLocked = $page->script("document.documentElement.style.overflow === 'hidden'");
    expect($isLocked)->toBeTrue();

    $page->click('#zoom-in-image-modal .close-modal-button');

    $page->wait(0.5);

    $page->assertNotPresent('#zoom-in-image-modal[open]');

    $isUnlocked = $page->script("document.documentElement.style.overflow === ''");
    expect($isUnlocked)->toBeTrue();
});

test('does not load x or youtube embeds when post has no oembed elements', function () {
    $body = <<<'HTML'
    <h2>Heading</h2>
    <p>Regular post without media embeds.</p>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);

    $page->assertNoJavaScriptErrors()
        ->assertSee($post->title)
        ->assertSee('目錄')
        ->assertNotPresent('#twitter-wjs')
        ->assertNotPresent('script[src*="platform.twitter.com"]')
        ->assertNotPresent('iframe[src*="youtube.com"]')
        ->assertNotPresent('iframe[src*="youtube-nocookie.com"]');

    $result = $page->script(<<<'JS'
        () => {
            const resources = performance
                .getEntriesByType('resource')
                .map((entry) => entry.name)
                .filter((name) => /platform\.twitter\.com|publish\.(twitter|x)\.com|\/api\/oembed\/twitter|youtube\.com|youtube-nocookie\.com/i.test(name));

            return {
                hasTwitterProcessor: typeof window.processTwitterOembeds === 'function',
                hasYoutubeProcessor: typeof window.processYoutubeOembeds === 'function',
                hasTwttrGlobal: typeof window.twttr !== 'undefined',
                matchingResources: resources,
            };
        }
    JS);

    expect($result)->toMatchArray([
        'hasTwitterProcessor' => true,
        'hasYoutubeProcessor' => true,
        'hasTwttrGlobal' => false,
        'matchingResources' => [],
    ]);
});

test('renders youtube oembed using youtube-nocookie iframe without loading x widgets', function () {
    $body = <<<'HTML'
    <figure class="media"><oembed url="https://www.youtube.com/watch?v=dQw4w9WgXcQ"></oembed></figure>
    <figure class="media"><oembed url="https://youtu.be/dQw4w9WgXcQ"></oembed></figure>
    HTML;

    $post = Post::factory()->create(['body' => $body]);

    $page = visit($post->link_with_slug);

    $page->assertNoJavaScriptErrors()
        ->assertSee($post->title)
        ->assertPresent('figure.media iframe[src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"][loading="lazy"]')
        ->assertNotPresent('iframe[src*="www.youtube.com"]')
        ->assertNotPresent('#twitter-wjs');

    $iframeCount = $page->script('document.querySelectorAll("figure.media iframe[src=\'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ\']").length');
    expect($iframeCount)->toBe(2);

    $result = $page->script(<<<'JS'
        () => {
            const resources = performance
                .getEntriesByType('resource')
                .map((entry) => entry.name)
                .filter((name) => /platform\.twitter\.com|\/api\/oembed\/twitter|youtube\.com\/oembed/i.test(name));

            return {
                hasTwttrGlobal: typeof window.twttr !== 'undefined',
                matchingResources: resources,
            };
        }
    JS);

    expect($result)->toMatchArray([
        'hasTwttrGlobal' => false,
        'matchingResources' => [],
    ]);
});

test('loads x widgets script when post contains an x oembed', function () {
    $post = Post::factory()->create([
        'body' => '<h2>Heading</h2><p>Post body</p>',
    ]);

    $page = visit($post->link_with_slug);

    $page->assertNoJavaScriptErrors()
        ->assertSee($post->title)
        ->assertSee('目錄')
        ->assertNotPresent('#twitter-wjs');

    $result = $page->script(<<<'JS'
        (async () => {
            const originalFetch = window.fetch.bind(window);
            window.fetch = async (input, init) => {
                if (typeof input === 'string' && input === '/api/oembed/twitter') {
                    return new Response(JSON.stringify({
                        html: '<blockquote class="twitter-tweet" data-dnt="true"><p>Hello X</p></blockquote>',
                    }), {
                        status: 200,
                        headers: { 'Content-Type': 'application/json' },
                    });
                }

                return originalFetch(input, init);
            };

            const postBody = document.querySelector('.rich-text');
            const figure = document.createElement('figure');
            figure.className = 'media';
            const oembed = document.createElement('oembed');
            oembed.setAttribute('url', 'https://x.com/TwitterDev/status/1603823063690199040');
            figure.appendChild(oembed);
            postBody.appendChild(figure);

            await window.processTwitterOembeds(postBody);

            const script = document.getElementById('twitter-wjs');

            return {
                scriptSrc: script?.getAttribute('src') ?? null,
                processed: oembed.classList.contains('oembed-processed'),
                hasTwttr: typeof window.twttr === 'object',
            };
        })()
    JS);

    expect($result)->toMatchArray([
        'scriptSrc' => 'https://platform.twitter.com/widgets.js',
        'processed' => true,
        'hasTwttr' => true,
    ]);

    $page->assertNoJavaScriptErrors();
});
