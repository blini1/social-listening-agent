import { formatTimeAgo } from '@vueuse/core';
import type { Mention, ReviewTab, SuggestionStatus } from '@/types';

export function platformLabel(platform: string): string {
    return platform.charAt(0).toUpperCase() + platform.slice(1);
}

export function timeAgo(value: string | null): string {
    return value ? formatTimeAgo(new Date(value)) : '';
}

export function fullDate(value: string | null): string {
    return value ? new Date(value).toLocaleString() : '';
}

export function tabFor(mention: Mention): ReviewTab {
    const status = mention.suggestion?.status;

    if (status === undefined) {
        return 'none';
    }

    if (status === 'approved' || status === 'dismissed') {
        return status;
    }

    return 'review';
}

export function badgeFor(
    mention: Mention,
): SuggestionStatus | 'none' | 'sensitive' {
    if (mention.sensitive) {
        return 'sensitive';
    }

    return mention.suggestion?.status ?? 'none';
}
