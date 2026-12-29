<script setup>
import { X } from '@lucide/vue';
import { onMounted, ref } from 'vue';

defineProps({ title: { type: String, required: true } });
const emit = defineEmits(['close']);
const dialog = ref(null);
onMounted(() => dialog.value.showModal());
</script>

<template>
    <dialog ref="dialog" class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-lg overflow-y-auto rounded-2xl bg-white text-ink backdrop:bg-ink/50" :aria-label="title" @cancel.prevent="emit('close')">
        <div class="flex items-center justify-between gap-4 border-b border-line py-3 pr-3 pl-6">
            <h2 class="truncate text-lg font-bold">{{ title }}</h2>
            <button type="button" class="grid size-10 shrink-0 place-items-center rounded-lg hover:bg-desk" aria-label="Close" @click="emit('close')"><X class="size-5" aria-hidden="true" /></button>
        </div>
        <div class="p-6"><slot /></div>
    </dialog>
</template>
