<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
import { computed, ref } from 'vue';
import ListeningController from '@/actions/App/Http/Controllers/Settings/ListeningController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Switch } from '@/components/ui/switch';
import { daysLabel } from '@/lib/listening';
import { edit } from '@/routes/listening-settings';
import type { ListeningSettings } from '@/types';

const props = defineProps<{
    settings: ListeningSettings;
    limits: number[];
    days: number[];
    draftingAvailable: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Listening settings',
                href: edit(),
            },
        ],
    },
});

const draftReplies = ref(props.settings.draft_replies);
const searchLimit = ref(String(props.settings.search_limit));
const searchDays = ref(
    props.settings.search_days === null
        ? 'any'
        : String(props.settings.search_days),
);

const drafting = computed(() => props.draftingAvailable && draftReplies.value);

const summary = computed(() => {
    const days = searchDays.value === 'any' ? null : Number(searchDays.value);
    const range =
        days === null
            ? 'from any time'
            : `from the ${daysLabel(days).toLowerCase()}`;
    const replies = drafting.value
        ? `Each new post gets a drafted reply, so one search uses up to ${searchLimit.value} drafting requests.`
        : 'Replies come from the templates, so searches use no drafting requests.';

    return `Each search checks up to ${searchLimit.value} posts ${range}. ${replies}`;
});
</script>

<template>
    <Head title="Listening settings" />

    <h1 class="sr-only">Listening settings</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Listening"
            description="Choose how searches run and how replies are suggested"
        />

        <Form
            v-bind="ListeningController.update.form()"
            :options="{ preserveScroll: true }"
            class="space-y-8"
            v-slot="{ errors, processing }"
        >
            <section class="space-y-4">
                <div>
                    <h3 class="text-sm font-medium">Suggested replies</h3>
                    <p class="text-sm text-muted-foreground">
                        How a reply is written for each new post
                    </p>
                </div>

                <div
                    class="flex items-start justify-between gap-6 rounded-lg border p-4"
                >
                    <div class="grid gap-1">
                        <Label for="draft_replies">
                            Draft a reply for each post
                        </Label>
                        <p
                            v-if="draftingAvailable"
                            class="text-sm text-muted-foreground"
                        >
                            Writes a reply that fits what the person said. When
                            off, replies come from the templates.
                        </p>
                        <p v-else class="text-sm text-muted-foreground">
                            Drafting is not set up on this server, so replies
                            come from the templates.
                        </p>
                    </div>
                    <Switch
                        id="draft_replies"
                        :model-value="drafting"
                        :disabled="!draftingAvailable"
                        @update:model-value="(value) => (draftReplies = value)"
                    />
                    <input
                        type="hidden"
                        name="draft_replies"
                        :value="draftReplies ? '1' : '0'"
                    />
                </div>
                <InputError :message="errors.draft_replies" />
            </section>

            <Separator />

            <section class="space-y-4">
                <div>
                    <h3 class="text-sm font-medium">Search</h3>
                    <p class="text-sm text-muted-foreground">
                        Fewer posts mean faster searches and fewer drafting
                        requests
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="search_limit">Posts per search</Label>
                        <Select
                            :model-value="searchLimit"
                            @update:model-value="
                                (value) => (searchLimit = String(value))
                            "
                        >
                            <SelectTrigger id="search_limit" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="limit in limits"
                                    :key="limit"
                                    :value="String(limit)"
                                >
                                    {{ limit }} posts
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <input
                            type="hidden"
                            name="search_limit"
                            :value="searchLimit"
                        />
                        <InputError :message="errors.search_limit" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="search_days">Time range</Label>
                        <Select
                            :model-value="searchDays"
                            @update:model-value="
                                (value) => (searchDays = String(value))
                            "
                        >
                            <SelectTrigger id="search_days" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="day in days"
                                    :key="day"
                                    :value="String(day)"
                                >
                                    {{ daysLabel(day) }}
                                </SelectItem>
                                <SelectItem value="any">Any time</SelectItem>
                            </SelectContent>
                        </Select>
                        <input
                            type="hidden"
                            name="search_days"
                            :value="searchDays === 'any' ? '' : searchDays"
                        />
                        <InputError :message="errors.search_days" />
                    </div>
                </div>
            </section>

            <div
                class="flex gap-3 rounded-lg bg-muted/60 p-4 text-sm text-muted-foreground"
            >
                <Info class="mt-0.5 size-4 shrink-0" />
                <p>{{ summary }}</p>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing">Save</Button>
            </div>
        </Form>
    </div>
</template>
