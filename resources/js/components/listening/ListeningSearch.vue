<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { Search, SlidersHorizontal } from '@lucide/vue';
import { ref } from 'vue';
import ListenController from '@/actions/App/Http/Controllers/ListenController';
import InputError from '@/components/InputError.vue';
import KeywordInput from '@/components/listening/KeywordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { daysLabel } from '@/lib/listening';
import { edit as editSettings } from '@/routes/listening-settings';
import type { ListeningSettings, Pack } from '@/types';

const props = defineProps<{
    packs: Pack[];
    settings: ListeningSettings;
}>();

const lifeEvent = ref('custom');
const keywords = ref<string[]>([]);

function choosePack(value: string): void {
    lifeEvent.value = value;

    const pack = props.packs.find((item) => item.value === value);

    keywords.value = pack ? [...pack.keywords] : [];
}

function keywordError(errors: Record<string, string>): string | undefined {
    return (
        errors.keywords ??
        Object.entries(errors).find(([key]) => key.startsWith('keywords.'))?.[1]
    );
}
</script>

<template>
    <Form
        v-bind="ListenController.store.form()"
        :options="{ preserveScroll: true, preserveState: true }"
        class="rounded-xl border bg-card p-3"
        v-slot="{ errors, processing }"
    >
        <div class="flex flex-col gap-3 md:flex-row md:items-start">
            <div class="md:w-52">
                <label for="life_event" class="sr-only">Life event</label>
                <Select
                    :model-value="lifeEvent"
                    @update:model-value="(value) => choosePack(String(value))"
                >
                    <SelectTrigger id="life_event" class="w-full">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="custom">Custom keywords</SelectItem>
                        <SelectItem
                            v-for="pack in packs"
                            :key="pack.value"
                            :value="pack.value"
                        >
                            {{ pack.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <input
                    type="hidden"
                    name="life_event"
                    :value="lifeEvent === 'custom' ? '' : lifeEvent"
                />
            </div>

            <div class="grid flex-1 gap-1.5">
                <label for="keywords" class="sr-only">Keywords</label>
                <KeywordInput id="keywords" v-model="keywords" />
                <InputError :message="keywordError(errors)" />
            </div>

            <Button type="submit" :disabled="processing">
                <Spinner v-if="processing" />
                <Search v-else class="size-4" />
                Search
            </Button>
        </div>

        <div
            class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 border-t pt-3 text-xs text-muted-foreground"
        >
            <span>Up to {{ settings.search_limit }} posts</span>
            <span aria-hidden="true">·</span>
            <span>{{ daysLabel(settings.search_days) }}</span>
            <span aria-hidden="true">·</span>
            <span>
                {{
                    settings.draft_replies
                        ? 'Drafted replies'
                        : 'Template replies'
                }}
            </span>
            <Link
                :href="editSettings()"
                class="ml-auto inline-flex items-center gap-1.5 font-medium text-foreground hover:underline"
            >
                <SlidersHorizontal class="size-3.5" />
                Search settings
            </Link>
        </div>
    </Form>
</template>
