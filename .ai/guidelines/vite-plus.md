# Frontend Verification (Vite Plus)

- **Code Formatting & Linting**: Always run `pnpm run check` (or `pnpm run check:fix` to automatically fix formatting) on modified files (including TypeScript, Svelte, CSS, Markdown, and YAML configuration files) to ensure zero formatting issues and zero lint errors.
- **Type Checking**: Run `pnpm run types:check` (`svelte-check --tsconfig ./tsconfig.svelte.json`) to verify zero TypeScript and Svelte diagnostics.
- **Build Verification**: Run `pnpm run build` (or `vp build`) to ensure frontend assets compile successfully with zero errors.
- **Full CI Check**: Before pushing or merging, run `composer ci:check` to execute the complete frontend and backend verification suite (`pnpm run check`, `pnpm run types:check`, `pint`, `phpstan`, and `pest`).
