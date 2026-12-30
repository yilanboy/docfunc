import { createContext, tick } from 'svelte';
import { SvelteSet } from 'svelte/reactivity';
import CommentChildrenController from '@/actions/App/Http/Controllers/CommentChildrenController';
import CommentController from '@/actions/App/Http/Controllers/CommentController';
import PostCommentController from '@/actions/App/Http/Controllers/PostCommentController';
import { showToast } from '@/lib/flashToast';
import type {
    CommentItem,
    CommentOrder,
    CommentPageData,
    ToastPayload,
} from '@/types';

interface CommentsControllerOptions {
    postId: number;
    postUserId: number;
    initialCount: number;
    initialComments: CommentPageData;
    onRootDeleted?: (redirect?: string) => void;
}

interface DeleteResponse {
    toast?: ToastPayload;
    redirect?: string;
}

interface JsonResult<T> {
    ok: boolean;
    status: number;
    data: T | null;
}

function getCsrfToken(): string {
    return (
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? ''
    );
}

function parseToast(raw: unknown): ToastPayload | undefined {
    if (
        typeof raw === 'object' &&
        raw !== null &&
        'toast' in raw &&
        typeof (raw as { toast?: unknown }).toast === 'object' &&
        (raw as { toast?: unknown }).toast !== null
    ) {
        return (raw as { toast: ToastPayload }).toast;
    }

    return undefined;
}

async function requestJson<T>(
    url: string,
    options: { method?: 'GET' | 'DELETE'; signal?: AbortSignal } = {},
): Promise<JsonResult<T>> {
    const method = options.method ?? 'GET';
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    if (method !== 'GET') {
        headers['X-CSRF-TOKEN'] = getCsrfToken();
    }

    const response = await fetch(url, {
        method,
        headers,
        signal: options.signal,
    });

    let data: T | null = null;
    try {
        data = (await response.json()) as T;
    } catch {
        data = null;
    }

    return {
        ok: response.ok,
        status: response.status,
        data,
    };
}

function sortById(items: CommentItem[]): CommentItem[] {
    return [...items].sort((a, b) => a.id - b.id);
}

function isAbortError(error: unknown): boolean {
    return error instanceof DOMException && error.name === 'AbortError';
}

export class CommentThread {
    comment = $state<CommentItem>()!;
    replies = $state<CommentItem[]>([]);
    hasLoaded = $state(false);
    exhausted = $state(false);
    loadingReplies = $state(false);
    nextCursor: string | null = null;

    private readonly createdReplyIds = new Set<number>();

    readonly isRoot = $derived(this.comment.parent_id === null);
    readonly remainingCount = $derived(
        Math.max(0, this.comment.children_count - this.replies.length),
    );
    readonly hasMore = $derived(
        this.isRoot && !this.exhausted && this.remainingCount > 0,
    );
    readonly loadMoreLabel = $derived(
        this.hasLoaded
            ? '顯示更多回覆'
            : this.remainingCount > 0
              ? `${this.remainingCount} 則回覆`
              : '',
    );

    constructor(comment: CommentItem) {
        this.comment = comment;
    }

    createdExcludeIds(): string {
        return [...this.createdReplyIds].join(',');
    }

    addReply(reply: CommentItem): void {
        if (this.replies.some((item) => item.id === reply.id)) {
            return;
        }

        this.createdReplyIds.add(reply.id);
        this.replies = sortById([...this.replies, reply]);
        this.comment = {
            ...this.comment,
            children_count: this.comment.children_count + 1,
        };
    }

    appendLoadedReplies(
        loaded: CommentItem[],
        serverHasMore: boolean,
        nextCursor: string | null,
    ): void {
        const existingIds = new Set(this.replies.map((item) => item.id));
        const nextItems = loaded.filter((item) => !existingIds.has(item.id));

        this.replies = sortById([...this.replies, ...nextItems]);
        this.hasLoaded = true;
        this.nextCursor = nextCursor;
        this.exhausted = !serverHasMore || nextCursor === null;
    }

    update(updated: CommentItem): void {
        if (updated.id === this.comment.id) {
            this.comment = updated;
            return;
        }

        this.replies = this.replies.map((item) =>
            item.id === updated.id ? updated : item,
        );
    }

    removeReply(replyId: number): boolean {
        const next = this.replies.filter((item) => item.id !== replyId);

        if (next.length === this.replies.length) {
            return false;
        }

        this.createdReplyIds.delete(replyId);
        this.replies = next;
        this.comment = {
            ...this.comment,
            children_count: Math.max(0, this.comment.children_count - 1),
        };

        return true;
    }
}

export class CommentsController {
    postId = $state(0);
    postUserId = $state(0);
    totalCount = $state(0);
    threads = $state<CommentThread[]>([]);
    hasMore = $state(false);
    order = $state<CommentOrder>('popular');
    loadingOrder = $state(false);
    loadingMore = $state(false);

    createModalOpen = $state(false);
    replyTarget = $state<CommentItem | null>(null);
    editingComment = $state<CommentItem | null>(null);

    readonly deletingIds = new SvelteSet<number>();

    private readonly onRootDeleted?: (redirect?: string) => void;
    private nextCursor: string | null = null;
    private readonly createdRootIds = new Set<number>();
    private orderAbort: AbortController | null = null;
    private moreAbort: AbortController | null = null;
    private readonly replyAborts = new Map<number, AbortController>();

    constructor(options: CommentsControllerOptions) {
        this.postId = options.postId;
        this.postUserId = options.postUserId;
        this.totalCount = options.initialCount;
        this.threads = options.initialComments.comments.map(
            (comment) => new CommentThread(comment),
        );
        this.hasMore = options.initialComments.hasMore;
        this.nextCursor = options.initialComments.nextCursor;
        this.onRootDeleted = options.onRootDeleted;
    }

    get replyParentId(): number | null {
        return this.replyTarget?.id ?? null;
    }

    get replyToName(): string {
        return this.replyTarget ? (this.replyTarget.user_name ?? '訪客') : '';
    }

    syncSingle(postId: number, postUserId: number, comment: CommentItem): void {
        if (
            this.postId === postId &&
            this.threads.length === 1 &&
            this.threads[0].comment.id === comment.id
        ) {
            return;
        }

        this.destroy();
        this.postId = postId;
        this.postUserId = postUserId;
        this.totalCount = 1 + comment.children_count;
        this.threads = [new CommentThread(comment)];
        this.hasMore = false;
        this.nextCursor = null;
        this.createdRootIds.clear();
        this.order = 'popular';
        this.loadingOrder = false;
        this.loadingMore = false;
        this.createModalOpen = false;
        this.replyTarget = null;
        this.editingComment = null;
        this.deletingIds.clear();
    }

    isDeleting(commentId: number): boolean {
        return this.deletingIds.has(commentId);
    }

    openCreate(replyTo: CommentItem | null = null): void {
        this.replyTarget = replyTo;
        this.createModalOpen = true;
    }

    closeCreate(): void {
        this.createModalOpen = false;
    }

    openEdit(comment: CommentItem): void {
        this.editingComment = comment;
    }

    closeEdit(): void {
        this.editingComment = null;
    }

    async changeOrder(nextOrder: CommentOrder): Promise<void> {
        if (nextOrder === this.order) {
            return;
        }

        this.orderAbort?.abort();
        const controller = new AbortController();
        this.orderAbort = controller;

        this.order = nextOrder;
        this.loadingOrder = true;

        const url = PostCommentController.index.url(this.postId, {
            query: { order: nextOrder },
        });

        try {
            const result = await requestJson<CommentPageData>(url, {
                signal: controller.signal,
            });

            if (!result.ok || !result.data) {
                showToast('danger', '載入留言失敗，請稍後再試');
                return;
            }

            this.createdRootIds.clear();
            this.threads = result.data.comments.map(
                (comment) => new CommentThread(comment),
            );
            this.hasMore = result.data.hasMore;
            this.nextCursor = result.data.nextCursor;
        } catch (error) {
            if (!isAbortError(error)) {
                showToast('danger', '載入留言失敗，請稍後再試');
            }
        } finally {
            if (this.orderAbort === controller) {
                this.orderAbort = null;
                this.loadingOrder = false;
            }
        }
    }

    async loadMore(): Promise<boolean> {
        if (this.loadingMore || !this.hasMore || this.nextCursor === null) {
            return false;
        }

        this.moreAbort?.abort();
        const controller = new AbortController();
        this.moreAbort = controller;
        this.loadingMore = true;

        const exclude = [...this.createdRootIds].join(',');
        const url = PostCommentController.index.url(this.postId, {
            query: {
                order: this.order,
                cursor: this.nextCursor,
                ...(exclude ? { exclude } : {}),
            },
        });

        try {
            const result = await requestJson<CommentPageData>(url, {
                signal: controller.signal,
            });

            if (!result.ok || !result.data) {
                showToast('danger', '載入留言失敗，請稍後再試');
                return false;
            }

            if (result.data.comments.length === 0) {
                this.hasMore = false;
                this.nextCursor = null;
                return false;
            }

            const existingIds = new Set(
                this.threads.map((thread) => thread.comment.id),
            );
            const nextThreads = result.data.comments
                .filter((comment) => !existingIds.has(comment.id))
                .map((comment) => new CommentThread(comment));

            const scrollY = window.scrollY;
            this.threads = [...this.threads, ...nextThreads];
            this.hasMore = result.data.hasMore;
            this.nextCursor = result.data.nextCursor;

            await tick();
            if (window.scrollY !== scrollY) {
                window.scrollTo({ top: scrollY, behavior: 'instant' });
            }

            return true;
        } catch (error) {
            if (!isAbortError(error)) {
                showToast('danger', '載入留言失敗，請稍後再試');
            }
            return false;
        } finally {
            if (this.moreAbort === controller) {
                this.moreAbort = null;
                this.loadingMore = false;
            }
        }
    }

    async loadReplies(thread: CommentThread): Promise<void> {
        if (thread.loadingReplies) {
            return;
        }

        const parentId = thread.comment.id;
        this.replyAborts.get(parentId)?.abort();
        const controller = new AbortController();
        this.replyAborts.set(parentId, controller);
        thread.loadingReplies = true;

        const exclude = thread.createdExcludeIds();
        const url = CommentChildrenController.index.url(parentId, {
            query: {
                ...(thread.nextCursor ? { cursor: thread.nextCursor } : {}),
                ...(exclude ? { exclude } : {}),
            },
        });

        try {
            const result = await requestJson<CommentPageData>(url, {
                signal: controller.signal,
            });

            if (!result.ok || !result.data) {
                showToast('danger', '載入回覆失敗，請稍後再試');
                return;
            }

            thread.appendLoadedReplies(
                result.data.comments,
                result.data.hasMore,
                result.data.nextCursor,
            );
        } catch (error) {
            if (!isAbortError(error)) {
                showToast('danger', '載入回覆失敗，請稍後再試');
            }
        } finally {
            if (this.replyAborts.get(parentId) === controller) {
                this.replyAborts.delete(parentId);
                thread.loadingReplies = false;
            }
        }
    }

    handleCreated(created: CommentItem): void {
        this.totalCount += 1;

        if (created.parent_id === null) {
            if (!this.threads.some((t) => t.comment.id === created.id)) {
                this.createdRootIds.add(created.id);
                this.threads = [new CommentThread(created), ...this.threads];
            }
            return;
        }

        const parent = this.threads.find(
            (thread) => thread.comment.id === created.parent_id,
        );
        parent?.addReply(created);
    }

    handleUpdated(updated: CommentItem): void {
        const targetThreadId = updated.parent_id ?? updated.id;
        const thread = this.threads.find(
            (item) => item.comment.id === targetThreadId,
        );
        thread?.update(updated);
    }

    async deleteComment(target: CommentItem): Promise<void> {
        if (this.deletingIds.has(target.id)) {
            return;
        }

        if (!window.confirm('你確定要刪除該留言？')) {
            return;
        }

        this.deletingIds.add(target.id);

        try {
            const result = await requestJson<DeleteResponse>(
                CommentController.destroy.url(target.id),
                { method: 'DELETE' },
            );

            if (!result.ok && result.status !== 404) {
                showToast('danger', '刪除留言失敗，請稍後再試');
                return;
            }

            const toast = parseToast(result.data);
            if (toast) {
                showToast(toast.status, toast.message);
            }

            if (target.parent_id === null) {
                if (this.onRootDeleted) {
                    this.onRootDeleted(result.data?.redirect);
                    return;
                }

                const existing = this.threads.find(
                    (thread) => thread.comment.id === target.id,
                );
                if (existing) {
                    this.createdRootIds.delete(target.id);
                    this.threads = this.threads.filter(
                        (thread) => thread.comment.id !== target.id,
                    );
                    this.totalCount = Math.max(
                        0,
                        this.totalCount - 1 - existing.comment.children_count,
                    );
                }
                return;
            }

            const parent = this.threads.find(
                (thread) => thread.comment.id === target.parent_id,
            );
            if (parent?.removeReply(target.id)) {
                this.totalCount = Math.max(0, this.totalCount - 1);
            }
        } catch {
            showToast('danger', '刪除留言失敗，請稍後再試');
        } finally {
            this.deletingIds.delete(target.id);
        }
    }

    destroy(): void {
        this.orderAbort?.abort();
        this.orderAbort = null;
        this.moreAbort?.abort();
        this.moreAbort = null;
        for (const controller of this.replyAborts.values()) {
            controller.abort();
        }
        this.replyAborts.clear();
    }
}

export const [getCommentsContext, setCommentsContext] =
    createContext<CommentsController>();
