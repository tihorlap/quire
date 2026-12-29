<script setup>
import { Bold, Italic, List, ListOrdered, Quote, Redo2, Strikethrough, Underline, Undo2 } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps({ editor: { type: Object, required: true } });
const run = (command, ...options) => props.editor.chain().focus()[command](...options).run();

const groups = [
    [
        { label: 'Undo (Ctrl+Z)', icon: Undo2, command: 'undo', can: true },
        { label: 'Redo (Ctrl+Shift+Z)', icon: Redo2, command: 'redo', can: true },
    ],
    [
        { label: 'Bold (Ctrl+B)', icon: Bold, command: 'toggleBold', name: 'bold' },
        { label: 'Italic (Ctrl+I)', icon: Italic, command: 'toggleItalic', name: 'italic' },
        { label: 'Underline (Ctrl+U)', icon: Underline, command: 'toggleUnderline', name: 'underline' },
        { label: 'Strikethrough', icon: Strikethrough, command: 'toggleStrike', name: 'strike' },
    ],
    [
        { label: 'Bulleted list', icon: List, command: 'toggleBulletList', name: 'bulletList' },
        { label: 'Numbered list', icon: ListOrdered, command: 'toggleOrderedList', name: 'orderedList' },
        { label: 'Quote', icon: Quote, command: 'toggleBlockquote', name: 'blockquote' },
    ],
];

const style = computed(() => [1, 2, 3].find((level) => props.editor.isActive('heading', { level })) ?? 0);

function setStyle(value) {
    const level = Number(value);
    if (level) run('setHeading', { level });
    else run('setParagraph');
}
</script>

<template>
    <div class="flex items-center gap-1 overflow-x-auto" role="toolbar" aria-label="Formatting">
        <template v-for="(group, index) in groups" :key="index">
            <button
                v-for="item in group"
                :key="item.label"
                type="button"
                class="grid size-10 shrink-0 place-items-center rounded-lg hover:bg-desk disabled:opacity-35"
                :class="{ 'bg-tint text-brand': item.name && editor.isActive(item.name) }"
                :title="item.label"
                :aria-label="item.label"
                :aria-pressed="item.name ? editor.isActive(item.name) : undefined"
                :disabled="item.can && !editor.can()[item.command]()"
                @mousedown.prevent
                @click="run(item.command)"
            ><component :is="item.icon" class="size-5" aria-hidden="true" /></button>
            <select v-if="index === 0" class="mx-1 min-h-10 shrink-0 rounded-lg border border-line bg-white px-2" aria-label="Text style" :value="style" @change="setStyle($event.target.value)">
                <option :value="0">Normal text</option>
                <option :value="1">Heading 1</option>
                <option :value="2">Heading 2</option>
                <option :value="3">Heading 3</option>
            </select>
            <span v-else-if="index < groups.length - 1" class="mx-1 h-6 w-px shrink-0 bg-line" aria-hidden="true"></span>
        </template>
    </div>
</template>
