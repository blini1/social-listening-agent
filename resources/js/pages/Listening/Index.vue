<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import ListeningSearch from '@/components/listening/ListeningSearch.vue';
import MentionDetail from '@/components/listening/MentionDetail.vue';
import MentionList from '@/components/listening/MentionList.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { tabFor } from '@/lib/listening';
import { index } from '@/routes/listening';
import type { Mention, Pack, ReviewTab } from '@/types';

const props = defineProps<{
    packs: Pack[];
    mentions: Mention[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Listening',
                href: index(),
            },
        ],
    },
});

const tabs: { value: ReviewTab; label: string; empty: string }[] = [
    {
        value: 'review',
        label: 'To review',
        empty: 'Nothing is waiting for review.',
    },
    {
        value: 'approved',
        label: 'Approved',
        empty: 'No approved replies yet.',
    },
    {
        value: 'dismissed',
        label: 'Dismissed',
        empty: 'No dismissed replies.',
    },
    {
        value: 'none',
        label: 'No reply',
        empty: 'Every post has a suggested reply.',
    },
];

const tab = ref<ReviewTab>('review');
const selectedId = ref<number | null>(null);
const sheetOpen = ref(false);
const isDesktop = useMediaQuery('(min-width: 1024px)');

const counts = computed(() => {
    const totals: Record<ReviewTab, number> = {
        review: 0,
        approved: 0,
        dismissed: 0,
        none: 0,
    };

    for (const mention of props.mentions) {
        totals[tabFor(mention)]++;
    }

    return totals;
});

const visible = computed(() =>
    props.mentions.filter((mention) => tabFor(mention) === tab.value),
);

const selected = computed(
    () =>
        visible.value.find((mention) => mention.id === selectedId.value) ??
        visible.value[0] ??
        null,
);

const sheetMention = computed(
    () =>
        props.mentions.find((mention) => mention.id === selectedId.value) ??
        null,
);

const emptyText = computed(
    () => tabs.find((item) => item.value === tab.value)?.empty ?? '',
);

function chooseTab(value: string | number): void {
    tab.value = value as ReviewTab;
    selectedId.value = null;
}

function select(id: number): void {
    selectedId.value = id;

    if (!isDesktop.value) {
        sheetOpen.value = true;
    }
}
</script>

<template>
    <Head title="Listening" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4">
        <Heading
            title="Listening"
            description="Find public posts about life events and review suggested replies."
        />

        <ListeningSearch :packs="packs" />

        <div
            v-if="mentions.length === 0"
            class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground"
        >
            Run a search to find posts.
        </div>

        <template v-else>
            <Tabs
                class="overflow-x-auto"
                :model-value="tab"
                @update:model-value="chooseTab"
            >
                <TabsList>
                    <TabsTrigger
                        v-for="item in tabs"
                        :key="item.value"
                        :value="item.value"
                    >
                        {{ item.label }}
                        <span class="text-muted-foreground tabular-nums">
                            {{ counts[item.value] }}
                        </span>
                    </TabsTrigger>
                </TabsList>
            </Tabs>

            <div
                class="grid gap-4 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)] lg:items-start"
            >
                <div class="overflow-hidden rounded-xl border bg-card">
                    <MentionList
                        v-if="visible.length > 0"
                        :mentions="visible"
                        :selected-id="selected?.id ?? null"
                        @select="select"
                    />
                    <p
                        v-else
                        class="p-6 text-center text-sm text-muted-foreground"
                    >
                        {{ emptyText }}
                    </p>
                </div>

                <div
                    class="hidden rounded-xl border bg-card p-5 lg:sticky lg:top-4 lg:block"
                >
                    <MentionDetail
                        v-if="selected"
                        :mention="selected"
                        :packs="packs"
                    />
                    <p
                        v-else
                        class="py-10 text-center text-sm text-muted-foreground"
                    >
                        Select a post to review.
                    </p>
                </div>
            </div>
        </template>

        <Sheet v-model:open="sheetOpen">
            <SheetContent class="w-full overflow-y-auto sm:max-w-lg">
                <SheetHeader>
                    <SheetTitle>Review post</SheetTitle>
                    <SheetDescription>
                        Read the post and check the suggested reply.
                    </SheetDescription>
                </SheetHeader>
                <div class="px-4 pb-6">
                    <MentionDetail
                        v-if="sheetMention"
                        :mention="sheetMention"
                        :packs="packs"
                    />
                </div>
            </SheetContent>
        </Sheet>
    </div>
</template>
