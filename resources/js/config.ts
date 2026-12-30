// use Tailwind CSS class names
export const label = {
    BASE_CLASS_NAME: [
        'rounded-md',
        'h-8',
        'flex',
        'items-center',
        'justify-center',
        'text-zinc-50',
        'bg-emerald-500',
        'dark:bg-gray-500',
        'text-sm',
        'font-semibold',
        'font-mono',
        'italic',
        'px-2',
        'pointer-events-none',
    ],
};

type LanguagesSetting = {
    label: string;
    backgroundColor: string;
    color: string;
};

export const languageSettings: { [Name: string]: LanguagesSetting } = {
    text: {
        label: 'Text',
        backgroundColor: 'white',
        color: 'black',
    }, // The default language.
    bash: {
        label: 'Bash',
        backgroundColor: '#e95420',
        color: 'white',
    },
    blade: {
        label: 'Blade',
        backgroundColor: '#ff2d20',
        color: 'white',
    },
    c: {
        label: 'C',
        backgroundColor: '#00599d',
        color: 'white',
    },
    cs: {
        label: 'C#',
        backgroundColor: '#39008d',
        color: 'white',
    },
    cpp: {
        label: 'C++',
        backgroundColor: '#00599d',
        color: 'white',
    },
    css: {
        label: 'CSS',
        backgroundColor: '#2965f1',
        color: 'white',
    },
    dart: {
        label: 'Dart',
        backgroundColor: '#2bb6f5',
        color: 'white',
    },
    docker: {
        label: 'Docker',
        backgroundColor: '#1d5ee9',
        color: 'white',
    },
    go: {
        label: 'Go',
        backgroundColor: '#00a9d2',
        color: 'white',
    },
    hcl: {
        label: 'HCL',
        backgroundColor: '#5f3add',
        color: 'white',
    },
    html: {
        label: 'HTML',
        backgroundColor: '#dd4b25',
        color: 'white',
    },
    ini: {
        label: 'INI',
        backgroundColor: 'white',
        color: 'black',
    },
    java: {
        label: 'Java',
        backgroundColor: '#f89820',
        color: 'white',
    },
    javascript: {
        label: 'JavaScript',
        backgroundColor: '#f0db4f',
        color: '#323330',
    },
    json: {
        label: 'JSON',
        backgroundColor: '#f0db4f',
        color: '#323330',
    },
    kotlin: {
        label: 'Kotlin',
        backgroundColor: '#b125ea',
        color: 'white',
    },
    mermaid: {
        label: 'Mermaid',
        backgroundColor: '#ff3670',
        color: 'white',
    },
    nginx: {
        label: 'Nginx',
        backgroundColor: '#009900',
        color: 'white',
    },
    php: {
        label: 'PHP',
        backgroundColor: '#787cb5',
        color: 'white',
    },
    python: {
        label: 'Python',
        backgroundColor: '#ffd43b',
        color: '#646464',
    },
    ruby: {
        label: 'Ruby',
        backgroundColor: '#d30001',
        color: 'white',
    },
    rust: {
        label: 'Rust',
        backgroundColor: '#ce412b',
        color: 'white',
    },
    svelte: {
        label: 'Svelte',
        backgroundColor: '#f73c00',
        color: 'white',
    },
    sql: {
        label: 'SQL',
        backgroundColor: '#2d99d6',
        color: 'white',
    },
    swift: {
        label: 'Swift',
        backgroundColor: '#f05138',
        color: 'white',
    },
    toml: {
        label: 'TOML',
        backgroundColor: 'white',
        color: 'black',
    },
    typescript: {
        label: 'TypeScript',
        backgroundColor: '#007acc',
        color: 'white',
    },
    xml: {
        label: 'XML',
        backgroundColor: 'white',
        color: 'black',
    },
    yaml: {
        label: 'YAML',
        backgroundColor: 'white',
        color: 'black',
    },
};

export const button = {
    BASE_CLASS_NAME: [
        'size-8',
        'flex',
        'justify-center',
        'items-center',
        'text-zinc-50',
        'bg-emerald-500',
        'dark:bg-lividus-600',
        'rounded-md',
        'text-lg',
        'hover:bg-emerald-600',
        'dark:hover:bg-lividus-500',
        'active:bg-emerald-500',
        'dark:active:bg-lividus-500',
        'transition',
        'duration-200',
        'cursor-pointer',
    ],
};

export const icon = {
    ARROWS_ANGLE_EXPAND: `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M15 3h6v6" />
    <path d="m21 3-7 7" />
    <path d="m3 21 7-7" />
    <path d="M9 21H3v-6" />
</svg>`,
    CHECK: `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M20 6 9 17l-5-5" />
</svg>`,
    CLIPBOARD: `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <rect width="8" height="4" x="8" y="2" rx="1" ry="1" />
    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
</svg>`,
};
