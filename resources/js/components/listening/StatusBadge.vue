<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import type { MentionBadge } from '@/types';

const props = defineProps<{
    status: MentionBadge;
}>();

const badges = {
    sensitive: {
        label: 'Sensitive',
        class: 'border-transparent bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    },
    new: {
        label: 'New',
        class: 'border-transparent bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200',
    },
    edited: {
        label: 'Edited',
        class: 'border-transparent bg-secondary text-secondary-foreground',
    },
    approved: {
        label: 'Approved',
        class: 'border-transparent bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    },
    dismissed: {
        label: 'Dismissed',
        class: 'text-muted-foreground',
    },
    none: {
        label: 'No reply',
        class: 'text-muted-foreground',
    },
    drafting: {
        label: 'Writing reply',
        class: 'animate-pulse text-muted-foreground',
    },
} as const;

const badge = computed(() => badges[props.status]);
</script>

<template>
    <Badge variant="outline" :class="badge.class">{{ badge.label }}</Badge>
</template>
