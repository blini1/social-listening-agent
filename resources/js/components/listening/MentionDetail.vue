<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Copy, ExternalLink, TriangleAlert } from '@lucide/vue';
import { useMounted } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import {
    approve,
    dismiss,
    store,
    update,
} from '@/actions/App/Http/Controllers/SuggestionController';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/listening/StatusBadge.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { getInitials } from '@/composables/useInitials';
import { fullDate, platformLabel, timeAgo } from '@/lib/listening';
import type { Mention, Pack } from '@/types';

const props = defineProps<{
    mention: Mention;
    packs: Pack[];
}>();

const emit = defineEmits<{
    written: [id: number];
}>();

const limit = 280;
const mounted = useMounted();

const draft = ref(props.mention.suggestion?.body ?? '');
const error = ref<string | undefined>();
const busy = ref(false);
const replyField = ref<HTMLElement | null>(null);

watch(
    () => [props.mention.id, props.mention.suggestion?.body],
    () => {
        draft.value = props.mention.suggestion?.body ?? '';
        error.value = undefined;
    },
);

const suggestion = computed(() => props.mention.suggestion);
const changed = computed(
    () => suggestion.value !== null && draft.value !== suggestion.value.body,
);
const approved = computed(
    () => suggestion.value?.status === 'approved' && !changed.value,
);
const lifeEvent = computed(
    () =>
        props.packs.find(
            (pack) => pack.value === props.mention.listen?.life_event,
        )?.label,
);
const countClass = computed(() => {
    if (draft.value.length > limit) {
        return 'text-destructive';
    }

    if (draft.value.length > limit - 20) {
        return 'text-amber-600 dark:text-amber-400';
    }

    return 'text-muted-foreground';
});
const reviewedLabel = computed(() => {
    const value = suggestion.value;

    if (!mounted.value || !value?.reviewed_at || changed.value) {
        return '';
    }

    if (value.status === 'approved') {
        return `Approved ${timeAgo(value.reviewed_at)}`;
    }

    if (value.status === 'dismissed') {
        return `Dismissed ${timeAgo(value.reviewed_at)}`;
    }

    return '';
});

function send(
    method: 'patch' | 'post',
    url: string,
    data: Record<string, string>,
    after?: () => void,
): void {
    busy.value = true;

    router[method](url, data, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            error.value = undefined;
            after?.();
        },
        onError: (errors) => {
            error.value = errors.body;
        },
        onFinish: () => {
            busy.value = false;
        },
    });
}

function save(): void {
    if (suggestion.value) {
        send('patch', update.url(suggestion.value.id), { body: draft.value });
    }
}

function write(): void {
    const id = props.mention.id;

    send('post', store.url(id), { body: draft.value }, () =>
        emit('written', id),
    );
}

function approveReply(): void {
    if (!suggestion.value) {
        return;
    }

    const id = suggestion.value.id;

    if (changed.value) {
        send('patch', update.url(id), { body: draft.value }, () =>
            send('post', approve.url(id), {}),
        );

        return;
    }

    send('post', approve.url(id), {});
}

function dismissReply(): void {
    if (suggestion.value) {
        send('post', dismiss.url(suggestion.value.id), {});
    }
}

async function copyAndOpen(): Promise<void> {
    try {
        await navigator.clipboard.writeText(draft.value);
        toast.success('Reply copied. Paste it on the post.');
    } catch {
        replyField.value?.querySelector('textarea')?.select();
        toast.info('Copy the selected reply, then paste it on the post.');
    }

    window.open(props.mention.url, '_blank', 'noopener');
}
</script>

<template>
    <article class="grid grid-cols-1 gap-4">
        <header class="flex items-start gap-3">
            <Avatar class="size-10">
                <AvatarFallback>{{
                    getInitials(mention.author_name)
                }}</AvatarFallback>
            </Avatar>
            <div class="min-w-0 flex-1">
                <p class="truncate font-medium">{{ mention.author_name }}</p>
                <p class="truncate text-sm text-muted-foreground">
                    @{{ mention.author_handle }} ·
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
            <Button variant="ghost" size="sm" as-child>
                <a :href="mention.url" target="_blank" rel="noreferrer">
                    View post
                    <ExternalLink class="size-3.5" />
                </a>
            </Button>
        </header>

        <blockquote
            class="border-l-2 pl-4 text-sm leading-relaxed whitespace-pre-line"
        >
            {{ mention.body }}
        </blockquote>

        <p v-if="mention.listen" class="text-xs text-muted-foreground">
            Found by {{ mention.listen.keywords.join(', ') }}
            <template v-if="lifeEvent"> · {{ lifeEvent }}</template>
        </p>

        <Alert
            v-if="mention.sensitive"
            class="border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200"
        >
            <TriangleAlert />
            <AlertDescription class="text-current">
                Sensitive post. Condolences only. Read it carefully before
                replying.
            </AlertDescription>
        </Alert>

        <section class="grid gap-3 border-t pt-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-medium">
                        {{ suggestion ? 'Suggested reply' : 'Your reply' }}
                    </h3>
                    <StatusBadge
                        v-if="suggestion"
                        :status="suggestion.status"
                    />
                </div>
                <span
                    v-if="!mention.drafting || suggestion"
                    class="text-xs tabular-nums"
                    :class="countClass"
                >
                    {{ draft.length }} / {{ limit }}
                </span>
            </div>

            <template v-if="suggestion">
                <div ref="replyField">
                    <Textarea
                        :model-value="draft"
                        rows="4"
                        aria-label="Suggested reply"
                        @update:model-value="(value) => (draft = String(value))"
                    />
                </div>
                <InputError :message="error" />
                <p v-if="reviewedLabel" class="text-xs text-muted-foreground">
                    {{ reviewedLabel }}
                </p>

                <div class="flex flex-wrap justify-end gap-2">
                    <template v-if="approved">
                        <Button :disabled="busy" @click="copyAndOpen">
                            <Copy class="size-4" />
                            Copy and open post
                        </Button>
                    </template>
                    <template v-else>
                        <Button
                            v-if="suggestion.status !== 'dismissed' || changed"
                            variant="ghost"
                            :disabled="busy"
                            @click="dismissReply"
                        >
                            Dismiss
                        </Button>
                        <Button
                            v-if="changed"
                            variant="outline"
                            :disabled="busy"
                            @click="save"
                        >
                            Save
                        </Button>
                        <Button :disabled="busy" @click="approveReply">
                            <Check class="size-4" />
                            Approve
                        </Button>
                    </template>
                </div>
            </template>

            <p
                v-else-if="mention.drafting"
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <Spinner />
                Writing a suggested reply…
            </p>

            <template v-else>
                <p class="text-sm text-muted-foreground">
                    No reply was suggested for this post. You can write your
                    own.
                </p>
                <p
                    v-if="mention.reply_reason"
                    class="text-xs text-muted-foreground"
                >
                    Reason: {{ mention.reply_reason }}
                </p>
                <Textarea
                    :model-value="draft"
                    rows="4"
                    placeholder="Write a reply…"
                    aria-label="Your reply"
                    @update:model-value="(value) => (draft = String(value))"
                />
                <InputError :message="error" />

                <div class="flex justify-end">
                    <Button
                        :disabled="busy || draft.trim() === ''"
                        @click="write"
                    >
                        <Spinner v-if="busy" />
                        Save reply
                    </Button>
                </div>
            </template>
        </section>
    </article>
</template>
