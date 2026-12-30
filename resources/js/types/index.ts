export interface AuthUser {
    id: number;
    name: string;
    email: string;
    gravatar_url: string;
    email_verified_at: string | null;
}

export interface CategoryItem {
    id: number;
    name: string;
    icon: string | null;
    link_with_name: string;
}

export type ToastStatus = 'success' | 'info' | 'warning' | 'danger';

export interface ToastPayload {
    status: ToastStatus;
    message: string;
}

export interface FlashData {
    status: string | null;
    toast: ToastPayload | null;
}

export interface AppPageProps {
    name: string;
    auth: {
        user: AuthUser | null;
    };
    hasUnreadNotifications: boolean;
    flash: FlashData;
    categories: CategoryItem[];
    allowRegister: boolean;
    assetUrl: string;
    captchaSiteKey: string | null;
    [key: string]: unknown;
}

export type PostOrder = 'latest' | 'recent' | 'comment';

export interface PostTagItem {
    id: number;
    name: string;
}

export interface PostListItem {
    id: number;
    title: string;
    excerpt: string | null;
    link_with_slug: string;
    created_at_date: string | null;
    created_at_human: string | null;
    comments_count: number;
    tags_count: number;
    category: {
        id: number;
        name: string;
        icon: string | null;
    };
    user: {
        id: number;
        name: string;
    };
    tags: PostTagItem[];
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginationMeta {
    current_page: number;
    from: number | null;
    last_page: number;
    links: PaginationLink[];
    path: string;
    per_page: number;
    to: number | null;
    total: number;
}

export interface PaginatedResource<T> {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: PaginationMeta;
}

export type PaginatedPosts = PaginatedResource<PostListItem>;

export interface PopularTag {
    id: number;
    name: string;
    posts_count: number;
}

export interface SidebarLink {
    id: number;
    title: string;
    url: string;
}

export interface SidebarData {
    popularTags: PopularTag[];
    links: SidebarLink[];
    feedUrl: string;
}

export interface PostDetail {
    id: number;
    title: string;
    body: string;
    excerpt: string | null;
    cover_image_url: string | null;
    link_with_slug: string;
    created_at_date: string | null;
    updated_at_date: string | null;
    is_revised: boolean;
    read_time: number;
    comments_count: number;
    category: {
        id: number;
        name: string;
        icon: string | null;
        link_with_name: string;
    };
    user: {
        id: number;
        name: string;
        gravatar_url: string;
        introduction: string | null;
    };
    tags: PostTagItem[];
}

export interface SearchPostResult {
    id: number;
    title: string;
    excerpt: string | null;
    link_with_slug: string;
}

export type CommentOrder = 'popular' | 'latest' | 'oldest';

export interface CommentItem {
    id: number;
    user_id: number | null;
    parent_id: number | null;
    body: string;
    rendered_body: string;
    created_at: string;
    updated_at: string;
    created_at_date: string;
    created_at_display: string;
    is_edited: boolean;
    children_count: number;
    user_name: string | null;
    user_gravatar_url: string | null;
}

export interface CommentPageData {
    comments: CommentItem[];
    hasMore: boolean;
    nextCursor: string | null;
}

export interface UserProfileUser {
    id: number;
    name: string;
    gravatar_url: string;
    introduction: string | null;
    created_at_date: string | null;
    created_at_human: string | null;
}

export interface UserProfileCategoryStat {
    id: number;
    name: string;
    icon: string | null;
    link_with_name: string;
    posts_count: number;
    percentage: number;
    bar_width: number;
}

export interface UserProfileStats {
    public_posts_count: number;
    posts_this_year_count: number;
    received_comments_count: number;
    sent_comments_count: number;
    total_words: number;
    formatted_words: string;
    latest_activity_label: string;
    categories: UserProfileCategoryStat[];
    frequent_tags: PostTagItem[];
}

export interface UserPostItem {
    id: number;
    title: string;
    link_with_slug: string;
    is_private: boolean;
    is_trashed: boolean;
    created_at_date: string | null;
    created_at_md: string | null;
    category: {
        id: number;
        name: string;
        icon: string | null;
    } | null;
}

export interface UserPostsYearGroup {
    year: string;
    posts: UserPostItem[];
}

export interface UserCommentItem {
    id: number;
    rendered_body: string;
    created_at_date: string | null;
    created_at_title: string | null;
    created_at_human: string | null;
    post_title: string;
    comment_url: string;
}

export type PaginatedUserComments = PaginatedResource<UserCommentItem>;

export interface UserPasskeyItem {
    id: number;
    name: string;
    created_at_human: string | null;
    last_used_at: string | null;
    last_used_at_human: string | null;
    authenticator_name: string | null;
    is_usb: boolean;
}

export interface NotificationItem {
    id: string;
    post_title: string;
    post_link: string;
    created_at: string;
    created_at_human: string;
}

export type PaginatedNotifications = PaginatedResource<NotificationItem>;
