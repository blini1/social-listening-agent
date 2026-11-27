import { formatTimeAgo } from '@vueuse/core';
import type { Mention, MentionBadge, ReviewTab } from '@/types';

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
        return mention.drafting ? 'review' : 'none';
    }

    if (status === 'approved' || status === 'dismissed') {
        return status;
    }

    return 'review';
}

export function badgeFor(mention: Mention): MentionBadge {
    if (mention.sensitive) {
        return 'sensitive';
    }

    if (mention.drafting) {
        return 'drafting';
    }

    return mention.suggestion?.status ?? 'none';
}

export function daysLabel(days: number | null): string {
    if (days === null) {
        return 'Any time';
    }

    return days === 1 ? 'Last 24 hours' : `Last ${days} days`;
}
