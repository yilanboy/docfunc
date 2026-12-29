# Svelte 5 + Inertia.js 3 Guidelines

- **Svelte 5 Runes Only**: Always use `$props()`, `$state()`, `$derived()`, `$effect()`, `$bindable()`, and `Snippet` (`{@render children?.()}`). Do not use legacy Svelte 3/4 `export let`, `$:`, `<slot>`, or `createEventDispatcher`.
- **Inertia.js 3**:
    - Access shared page props via the `page` rune (`import { page } from '@inertiajs/svelte'`).
    - Use `<Link>` and `router` for client-side navigation and mutations.
    - Use `useForm()` for form submissions and validation error display.
    - Do not use SSR (`config/inertia.php` keeps `ssr.enabled => false`); keep initial `<head>` SEO/OG tags via `laravel/head` (`@head`).
- **Route Type Safety (Wayfinder)**: Prefer generated Wayfinder actions/routes under `resources/js/actions/` and `resources/js/routes/` (`formVariants: true`) once controllers are wired.
- **Icons & Toasts**:
    - Use `@lucide/svelte` with named imports (never `import * as Lucide`).
    - Render category icons through `resources/js/components/CategoryIcon.svelte` with explicit mapping (never `{@html}`).
    - Use `svelte-sonner` via `resources/js/lib/flashToast.ts` for toast notifications.
- **File Naming**: Keep directories lowercase and `.svelte` filenames PascalCase (e.g., `resources/js/pages/posts/Index.svelte`, `resources/js/components/posts/PostList.svelte`).
- **No Unapproved UI Libraries**: Keep components lightweight and styled directly with Tailwind CSS (using `cn` via `@/lib/utils` for class merging); do not install `shadcn-svelte`, `bits-ui`, or `tw-animate-css`.
