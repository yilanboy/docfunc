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

    const IconComponent = $derived(
        name && name in iconMap ? iconMap[name] : Folder,
    );
</script>

<IconComponent class={className} aria-hidden="true" />
