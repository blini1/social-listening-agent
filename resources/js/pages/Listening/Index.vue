<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import ListenController from '@/actions/App/Http/Controllers/ListenController';
import {
    approve,
    dismiss,
    update,
} from '@/actions/App/Http/Controllers/SuggestionController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/listening';

type Pack = {
    value: string;
    label: string;
    keywords: string[];
};

type Mention = {
    id: number;
    author_name: string;
    author_handle: string;
    body: string;
    url: string;
    platform: string;
    sensitive: boolean;
    posted_at: string | null;
    suggestion: {
        id: number;
        body: string;
        status: 'new' | 'edited' | 'approved' | 'dismissed';
    } | null;
};

const props = defineProps<{
    packs: Pack[];
    mentions: Mention[];
}>();

const keywords = ref('');
const editingId = ref<number | null>(null);
const draft = ref('');
const copiedId = ref<number | null>(null);

const statusLabel = {
    new: 'New',
    edited: 'Edited',
    approved: 'Approved',
    dismissed: 'Dismissed',
} as const;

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

function fillKeywords(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    const pack = props.packs.find((item) => item.value === value);

    keywords.value = pack ? pack.keywords.join(', ') : '';
}

function postedOn(value: string | null): string {
    if (!value) {
        return '';
    }

    return new Date(value).toLocaleString();
}

function startEdit(suggestion: NonNullable<Mention['suggestion']>): void {
    editingId.value = suggestion.id;
    draft.value = suggestion.body;
}

function stopEdit(): void {
    editingId.value = null;
}

async function copyReply(id: number, body: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(body);
        copiedId.value = id;
    } catch {
        copiedId.value = null;
    }
}

function keywordError(errors: Record<string, string>): string | undefined {
    return (
        errors.keywords ??
        Object.entries(errors).find(([key]) => key.startsWith('keywords.'))?.[1]
    );
}
</script>

<template>
    <Head title="Listening" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <Heading
            title="Listening"
            description="Search public posts and save them."
        />

        <Form
            v-bind="ListenController.store.form()"
            class="grid max-w-2xl gap-4"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="life_event">Life event</Label>
                <select
                    id="life_event"
                    name="life_event"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    @change="fillKeywords"
                >
                    <option value="">Custom keywords</option>
                    <option
                        v-for="pack in packs"
                        :key="pack.value"
                        :value="pack.value"
                    >
                        {{ pack.label }}
                    </option>
                </select>
            </div>

            <div class="grid gap-2">
                <Label for="keywords">Keywords</Label>
                <Input
                    id="keywords"
                    v-model="keywords"
                    name="keywords"
                    placeholder="just had a baby, newborn"
                    required
                />
                <InputError :message="keywordError(errors)" />
            </div>

            <div>
                <Button type="submit" :disabled="processing">Search</Button>
            </div>
        </Form>

        <section class="grid gap-3">
            <h2 class="text-sm font-medium">Saved posts</h2>

            <p
                v-if="mentions.length === 0"
                class="text-sm text-muted-foreground"
            >
                No posts yet.
            </p>

            <article
                v-for="mention in mentions"
                :key="mention.id"
                class="grid gap-2 rounded-xl border p-4"
            >
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="font-medium">{{ mention.author_name }}</span>
                    <span class="text-muted-foreground"
                        >@{{ mention.author_handle }}</span
                    >
                    <span class="text-muted-foreground">{{
                        mention.platform
                    }}</span>
                    <span
                        v-if="mention.sensitive"
                        class="rounded-md bg-amber-100 px-2 py-0.5 text-xs text-amber-900 dark:bg-amber-950 dark:text-amber-200"
                    >
                        Sensitive
                    </span>
                </div>

                <p class="text-sm">{{ mention.body }}</p>

                <div v-if="mention.suggestion" class="grid gap-2 border-t pt-2">
                    <p class="text-xs text-muted-foreground">
                        Suggested reply ·
                        {{ statusLabel[mention.suggestion.status] }}
                    </p>

                    <Form
                        v-if="editingId === mention.suggestion.id"
                        v-bind="update.form(mention.suggestion.id)"
                        class="grid gap-2"
                        :options="{ preserveScroll: true }"
                        @success="stopEdit"
                        v-slot="{ errors, processing }"
                    >
                        <textarea
                            v-model="draft"
                            name="body"
                            rows="3"
                            class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError :message="errors.body" />
                        <div class="flex gap-2">
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="processing"
                            >
                                Save
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="stopEdit"
                            >
                                Cancel
                            </Button>
                        </div>
                    </Form>

                    <template v-else>
                        <p class="text-sm">{{ mention.suggestion.body }}</p>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="startEdit(mention.suggestion)"
                            >
                                Edit
                            </Button>
                            <Form
                                v-bind="approve.form(mention.suggestion.id)"
                                :options="{ preserveScroll: true }"
                            >
                                <Button
                                    type="submit"
                                    size="sm"
                                    variant="outline"
                                    :disabled="
                                        mention.suggestion.status === 'approved'
                                    "
                                >
                                    Approve
                                </Button>
                            </Form>
                            <Form
                                v-bind="dismiss.form(mention.suggestion.id)"
                                :options="{ preserveScroll: true }"
                            >
                                <Button
                                    type="submit"
                                    size="sm"
                                    variant="outline"
                                    :disabled="
                                        mention.suggestion.status ===
                                        'dismissed'
                                    "
                                >
                                    Dismiss
                                </Button>
                            </Form>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="
                                    copyReply(
                                        mention.suggestion.id,
                                        mention.suggestion.body,
                                    )
                                "
                            >
                                {{
                                    copiedId === mention.suggestion.id
                                        ? 'Copied'
                                        : 'Copy'
                                }}
                            </Button>
                        </div>
                    </template>
                </div>

                <div
                    class="flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                >
                    <span v-if="mention.posted_at">{{
                        postedOn(mention.posted_at)
                    }}</span>
                    <a
                        :href="mention.url"
                        class="underline"
                        target="_blank"
                        rel="noreferrer"
                    >
                        Open post
                    </a>
                </div>
            </article>
        </section>
    </div>
</template>
