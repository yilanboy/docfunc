import type { Editor, ModelNode, ViewElement } from 'ckeditor5';

type BlockStatus = 'unchanged' | 'modified' | 'added';

function serializeModelNode(node: ModelNode): string {
    const attrs = Array.from(node.getAttributes())
        .filter(([key]) => key !== 'listItemId')
        .sort(([a], [b]) => a.localeCompare(b))
        .map(([key, value]) => `${key}=${JSON.stringify(value)}`)
        .join(' ');

    if (node.is('$text')) {
        return attrs ? `[${attrs}]${node.data}` : node.data;
    }

    if (node.is('element')) {
        const children = Array.from(node.getChildren())
            .map(serializeModelNode)
            .join('');

        return `<${node.name}${attrs ? ` ${attrs}` : ''}>${children}</${node.name}>`;
    }

    return '';
}

function diffBlocks(baseline: string[], current: string[]): BlockStatus[] {
    const m = baseline.length;
    const n = current.length;
    const dp: number[][] = Array.from({ length: m + 1 }, () =>
        Array<number>(n + 1).fill(0)
    );

    for (let i = m - 1; i >= 0; i--) {
        for (let j = n - 1; j >= 0; j--) {
            dp[i][j] =
                baseline[i] === current[j]
                    ? dp[i + 1][j + 1] + 1
                    : Math.max(dp[i + 1][j], dp[i][j + 1]);
        }
    }

    const matches: Array<[number, number]> = [[-1, -1]];
    let i = 0;
    let j = 0;

    while (i < m && j < n) {
        if (baseline[i] === current[j]) {
            matches.push([i, j]);
            i++;
            j++;
        } else if (dp[i + 1][j] >= dp[i][j + 1]) {
            i++;
        } else {
            j++;
        }
    }

    matches.push([m, n]);

    const statuses: BlockStatus[] = Array<BlockStatus>(n).fill('unchanged');

    for (let k = 0; k < matches.length - 1; k++) {
        const [prevO, prevC] = matches[k];
        const [nextO, nextC] = matches[k + 1];
        const removed = nextO - prevO - 1;
        const inserted = nextC - prevC - 1;
        const modifiedCount = Math.min(removed, inserted);

        for (let offset = 0; offset < inserted; offset++) {
            statuses[prevC + 1 + offset] =
                offset < modifiedCount ? 'modified' : 'added';
        }
    }

    return statuses;
}

/**
 * Decorate modified/added top-level blocks in CKEditor's editing view without mutating the model.
 */
export function attachChangeGutter(editor: Editor, originalData: string): void {
    const baselineFragment = editor.data.parse(originalData);
    const baseline = Array.from(baselineFragment.getChildren()).map(
        serializeModelNode
    );

    const viewRoot = editor.editing.view.document.getRoot();
    if (viewRoot) {
        editor.editing.view.change((writer) => {
            writer.addClass('ck-has-change-gutter', viewRoot);
        });
    }

    const decorated = new Set<ViewElement>();

    const updateGutter = (): void => {
        const modelRoot = editor.model.document.getRoot();
        if (!modelRoot) {
            return;
        }

        const children = Array.from(modelRoot.getChildren());
        const current = children.map(serializeModelNode);
        const statuses = diffBlocks(baseline, current);

        editor.editing.view.change((writer) => {
            for (const viewEl of decorated) {
                writer.removeClass(['ck-block-modified', 'ck-block-added'], viewEl);
            }
            decorated.clear();

            for (let idx = 0; idx < children.length; idx++) {
                const status = statuses[idx];
                const child = children[idx];

                if (status === 'unchanged' || !child.is('element')) {
                    continue;
                }

                const viewEl = editor.editing.mapper.toViewElement(child);
                if (!viewEl) {
                    continue;
                }

                writer.addClass(
                    status === 'modified'
                        ? 'ck-block-modified'
                        : 'ck-block-added',
                    viewEl
                );
                decorated.add(viewEl);
            }
        });
    };

    updateGutter();

    let timer: ReturnType<typeof setTimeout> | undefined;

    editor.model.document.on('change:data', () => {
        clearTimeout(timer);
        timer = setTimeout(updateGutter, 250);
    });

    editor.on('destroy', () => {
        clearTimeout(timer);
    });
}
