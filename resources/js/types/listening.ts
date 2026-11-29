export type SuggestionStatus = 'new' | 'edited' | 'approved' | 'dismissed';

export type ReviewTab = 'review' | 'approved' | 'dismissed' | 'none';

export type MentionBadge = SuggestionStatus | 'none' | 'sensitive' | 'drafting';

export type ListeningSettings = {
    draft_replies: boolean;
    search_limit: number;
    search_days: number | null;
};

export type Pack = {
    value: string;
    label: string;
    keywords: string[];
};

export type Suggestion = {
    id: number;
    body: string;
    status: SuggestionStatus;
    reviewed_at: string | null;
};

export type Mention = {
    id: number;
    author_name: string;
    author_handle: string;
    body: string;
    url: string;
    platform: string;
    sensitive: boolean;
    drafting: boolean;
    reply_reason: string | null;
    posted_at: string | null;
    listen: {
        id: number;
        life_event: string | null;
        keywords: string[];
    } | null;
    suggestion: Suggestion | null;
};
