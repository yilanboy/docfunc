<script lang="ts">
    import {
        Folder,
        Gamepad2,
        MessageCircle,
        SquareTerminal,
    } from '@lucide/svelte';
    import type { Component } from 'svelte';

    interface Props {
        name?: string | null;
        class?: string;
    }

    const iconMap: Record<string, Component> = {
        'message-circle': MessageCircle,
        'square-terminal': SquareTerminal,
        'gamepad-2': Gamepad2,
    };

    let { name = null, class: className = 'size-4' }: Props = $props();

    function resolveIcon(raw: string | null): Component {
        if (!raw) {
            return Folder;
        }

        if (raw in iconMap) {
            return iconMap[raw];
        }

        // Transitional fallback while legacy Bootstrap Icon strings remain before Phase 3 backfill
        if (raw.includes('chat-dots')) {
            return MessageCircle;
        }

        if (raw.includes('terminal')) {
            return SquareTerminal;
        }

        if (raw.includes('dpad')) {
            return Gamepad2;
        }

        return Folder;
    }

    const IconComponent = $derived(resolveIcon(name));
</script>

<IconComponent class={className} aria-hidden="true" />
