<script setup lang="ts">
import { X } from '@lucide/vue';
import { ref } from 'vue';

const keywords = defineModel<string[]>({ required: true });

const props = withDefaults(
    defineProps<{
        id?: string;
        max?: number;
    }>(),
    {
        max: 5,
    },
);

const draft = ref('');

function add(): void {
    const value = draft.value.replace(/,/g, '').trim();
    draft.value = '';

    if (
        value === '' ||
        keywords.value.length >= props.max ||
        keywords.value.includes(value)
    ) {
        return;
    }

    keywords.value = [...keywords.value, value];
}

function remove(index: number): void {
    keywords.value = keywords.value.filter((_, position) => position !== index);
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();
        add();

        return;
    }

    if (
        event.key === 'Backspace' &&
        draft.value === '' &&
        keywords.value.length > 0
    ) {
        remove(keywords.value.length - 1);
    }
}
</script>

<template>
    <div
        class="flex min-h-9 w-full flex-wrap items-center gap-1.5 rounded-md border border-input bg-transparent px-2 py-1 text-sm shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 dark:bg-input/30"
    >
        <span
            v-for="(keyword, index) in keywords"
            :key="keyword"
            class="inline-flex items-center gap-1 rounded-md bg-secondary py-0.5 pr-1 pl-2 text-xs text-secondary-foreground"
        >
            {{ keyword }}
            <button
                type="button"
                class="rounded-sm p-0.5 text-muted-foreground hover:text-foreground"
                :aria-label="`Remove ${keyword}`"
                @click="remove(index)"
            >
                <X class="size-3" />
            </button>
        </span>
        <input
            :id="id"
            v-model="draft"
            type="text"
            class="h-7 min-w-28 flex-1 bg-transparent outline-none placeholder:text-muted-foreground"
            :placeholder="
                keywords.length >= max
                    ? `Up to ${max} keywords`
                    : 'Add a keyword and press Enter'
            "
            @keydown="onKeydown"
            @blur="add"
        />
        <input
            v-for="keyword in keywords"
            :key="`field-${keyword}`"
            type="hidden"
            name="keywords[]"
            :value="keyword"
        />
    </div>
</template>
