<script lang="ts">
    import { cn } from '@/lib/utils';

    interface Props {
        left: number;
        top: number;
        width: number;
        height: number;
        visible: boolean;
        animated: boolean;
    }

    let { left, top, width, height, visible, animated }: Props = $props();
</script>

<div
    aria-hidden="true"
    class={cn(
        'pointer-events-none absolute top-0 left-0 z-10',
        visible ? 'opacity-100' : 'opacity-0',
        animated &&
            'transition-[transform,width,height] duration-300 ease-out motion-reduce:transition-none',
    )}
    style={`transform: translate3d(${left}px, ${top}px, 0); width: ${width}px; height: ${height}px;`}
>
    <div
        class="size-full rounded-[calc(var(--radius-xl)-(--spacing(1)))] bg-zinc-50 shadow-2xs dark:bg-zinc-800"
    ></div>
</div>
