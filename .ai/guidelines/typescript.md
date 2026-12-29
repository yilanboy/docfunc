# TypeScript Guidelines

- **Location**: Keep all frontend TypeScript and Svelte source files under `resources/js/` (aliased as `@/*` in `tsconfig.json` and `vite.config.ts`).
- **Module Section Ordering**: Order top-level `.ts` sections consistently: imports → types & interfaces → constants → module state → internal helpers → public exports → module-level side effects & event bindings (always last).
- **Hoisted Function Declarations**: Use `function` declarations for top-level helpers so state initializers above can reference them cleanly without initialization-order errors.
