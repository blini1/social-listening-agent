<script setup lang="ts">
import { useMounted } from '@vueuse/core';
import StatusBadge from '@/components/listening/StatusBadge.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { getInitials } from '@/composables/useInitials';
import { badgeFor, fullDate, platformLabel, timeAgo } from '@/lib/listening';
import type { Mention } from '@/types';

defineProps<{
    mentions: Mention[];
    selectedId: number | null;
}>();

const mounted = useMounted();

const emit = defineEmits<{
    select: [id: number];
}>();
</script>

<template>
    <ul class="divide-y">
        <li v-for="mention in mentions" :key="mention.id">
            <button
                type="button"
                class="flex w-full flex-col gap-1.5 px-4 py-3 text-left transition-colors hover:bg-muted/50"
                :class="{
                    'lg:bg-muted lg:hover:bg-muted': mention.id === selectedId,
                }"
                :aria-current="mention.id === selectedId ? 'true' : undefined"
                @click="emit('select', mention.id)"
            >
                <div class="flex items-center gap-3">
                    <Avatar class="size-8">
                        <AvatarFallback class="text-xs">
                            {{ getInitials(mention.author_name) }}
                        </AvatarFallback>
                    </Avatar>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ mention.author_name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ platformLabel(mention.platform) }}
                            <template v-if="mounted && mention.posted_at">
                                ·
                                <time
                                    :datetime="mention.posted_at"
                                    :title="fullDate(mention.posted_at)"
                                >
                                    {{ timeAgo(mention.posted_at) }}
                                </time>
                            </template>
                        </p>
                    </div>
                    <StatusBadge :status="badgeFor(mention)" />
                </div>
                <p class="line-clamp-2 text-sm text-muted-foreground">
                    {{ mention.body }}
                </p>
            </button>
        </li>
    </ul>
</template>
