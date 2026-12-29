<script setup>
import { computed } from 'vue';
import { initials } from '@/lib/format';

const props = defineProps({ person: { type: Object, required: true } });
const colours = ['#0f5257', '#8f3b1b', '#4a3f8c', '#7a2348', '#2f5d2f'];
const colour = computed(() => colours[props.person.id % colours.length]);
</script>

<template>
    <span class="grid size-9 shrink-0 place-items-center rounded-full text-sm font-bold text-white" :style="{ background: colour }" :title="person.name" aria-hidden="true">{{ initials(person.name) }}</span>
</template>
