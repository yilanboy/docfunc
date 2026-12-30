<script lang="ts">
    const currentYear = new Date().getFullYear();
</script>

<footer
    class="mt-6 bg-zinc-800 pt-4 [overflow-anchor:none] dark:bg-zinc-950"
    id="footer"
>
    <div class="justify-left m-auto flex max-w-6xl flex-wrap text-zinc-800">
        <!-- Col-1 -->
        <div class="w-1/2 p-5 sm:w-1/3">
            <div class="mb-6 text-lg font-semibold text-zinc-50 uppercase">
                About
            </div>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://github.com/YilanBoy/docfunc/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Website Source Code
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://portfolio.docfunc.com/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Author
            </a>
        </div>

        <!-- Col-2 -->
        <div class="w-1/2 p-5 sm:w-1/3">
            <div class="mb-6 text-lg font-semibold text-zinc-50 uppercase">
                Learning
            </div>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://www.freecodecamp.org/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                freeCodeCamp
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://laracasts.com/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Laracasts
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://www.jetbrains.com/academy/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                JetBrains Academy
            </a>
        </div>

        <!-- Col-3 -->
        <div class="w-1/2 p-5 sm:w-1/3">
            <div class="mb-6 text-lg font-semibold text-zinc-50 uppercase">
                Special Thanks
            </div>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://laravel.com/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Laravel
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://learnku.com/laravel/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Laravel China
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://www.facebook.com/groups/498481680220886/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Laravel Taiwan
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://svelte.dev/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Svelte
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://inertiajs.com/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Inertia.js
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://tailwindcss.com/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Tailwind CSS
            </a>
            <a
                class="my-3 block font-medium text-zinc-400 duration-300 hover:text-zinc-50"
                href="https://getbootstrap.com/"
                target="_blank"
                rel="nofollow noopener noreferrer"
            >
                Bootstrap
            </a>
        </div>
    </div>

    <!-- Copyright Bar -->
    <div class="pt-2">
        <div
            class="m-auto flex max-w-6xl flex-col border-t border-zinc-500 px-3 pt-5 pb-5 md:flex-row"
        >
            <div
                class="mb-2 flex items-center justify-center text-sm text-zinc-400 md:mb-0"
            >
                © Copyright 2020-{currentYear}. All Rights Reserved.
            </div>

            <div
                class="flex flex-row items-center justify-center space-x-4 md:flex-auto md:justify-end"
            >
                <a
                    class="text-2xl text-zinc-400 duration-300 hover:text-zinc-50"
                    href="https://github.com/yilanboy/"
                    aria-label="GitHub"
                    target="_blank"
                    rel="nofollow noopener noreferrer"
                >
                    <svg
                        class="w-6"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="currentColor"
                        viewBox="0 0 16 16"
                        aria-hidden="true"
                    >
                        <path
                            d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8"
                        />
                    </svg>
                </a>
                <a
                    class="text-2xl text-zinc-400 duration-300 hover:text-zinc-50"
                    href="https://x.com/bVK1uFaMvQkDyPR/"
                    aria-label="Twitter"
                    target="_blank"
                    rel="nofollow noopener noreferrer"
                >
                    <svg
                        class="w-6"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="currentColor"
                        viewBox="0 0 16 16"
                        aria-hidden="true"
                    >
                        <path
                            d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"
                        />
                    </svg>
                </a>
                <a
                    class="text-2xl text-zinc-400 duration-300 hover:text-zinc-50"
                    href="https://www.facebook.com/profile.php?id=100004204543711"
                    aria-label="Facebook"
                    target="_blank"
                    rel="nofollow noopener noreferrer"
                >
                    <svg
                        class="w-6"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="currentColor"
                        viewBox="0 0 16 16"
                        aria-hidden="true"
                    >
                        <path
                            d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"
                        />
                    </svg>
                </a>
            </div>
        </div>
    </div>
</footer>
