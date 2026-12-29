<script setup>
import { computed, ref } from 'vue';
import { api } from '@/lib/api';
import ModalDialog from './ModalDialog.vue';
import PersonBadge from './PersonBadge.vue';

const props = defineProps({ document: { type: Object, required: true } });
const emit = defineEmits(['close', 'change']);
const people = ref([]);
const email = ref('');
const role = ref('editor');
const problem = ref('');
const busy = ref(false);
const available = computed(() => people.value.filter((person) => !props.document.shares.some((share) => share.id === person.id)));

api.get('/people').then(({ data }) => (people.value = data)).catch((error) => (problem.value = error.message));

async function run(action) {
    busy.value = true;
    problem.value = '';
    try {
        await action();
    } catch (error) {
        problem.value = Object.values(error.errors ?? {})[0] ?? error.message;
    } finally {
        busy.value = false;
    }
}

const setRole = (address, newRole) =>
    run(async () => {
        const { data } = await api.post(`/documents/${props.document.id}/shares`, { email: address, role: newRole });
        emit('change', [...props.document.shares.filter((share) => share.id !== data.id), data]);
        email.value = '';
    });

const remove = (person) =>
    run(async () => {
        await api.delete(`/documents/${props.document.id}/shares/${person.id}`);
        emit('change', props.document.shares.filter((share) => share.id !== person.id));
    });
</script>

<template>
    <ModalDialog :title="`Share “${document.title}”`" @close="emit('close')">
        <form v-if="available.length" class="flex flex-wrap items-end gap-3" @submit.prevent="setRole(email, role)">
            <div class="min-w-44 flex-1">
                <label for="share-person" class="mb-1 block font-semibold">Person</label>
                <select id="share-person" v-model="email" class="input" required>
                    <option value="" disabled>Choose a person</option>
                    <option v-for="person in available" :key="person.id" :value="person.email">{{ person.name }} ({{ person.email }})</option>
                </select>
            </div>
            <div>
                <label for="share-role" class="mb-1 block font-semibold">Access</label>
                <select id="share-role" v-model="role" class="input"><option value="editor">Can edit</option><option value="viewer">Can view</option></select>
            </div>
            <button class="btn-primary" :disabled="busy || !email">Share</button>
        </form>
        <p v-else-if="people.length" class="text-muted">Everyone on the team already has access.</p>
        <p v-if="problem" class="mt-3 text-danger" role="alert">{{ problem }}</p>

        <h3 class="mt-6 font-semibold">People with access</h3>
        <ul class="mt-1 divide-y divide-line">
            <li class="flex items-center gap-3 py-3">
                <PersonBadge :person="document.owner" />
                <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ document.owner.name }} (you)</span><span class="block truncate text-muted">{{ document.owner.email }}</span></span>
                <span class="text-muted">Owner</span>
            </li>
            <li v-for="person in document.shares" :key="person.id" class="flex flex-wrap items-center gap-3 py-3">
                <PersonBadge :person="person" />
                <span class="min-w-32 flex-1"><span class="block truncate font-semibold">{{ person.name }}</span><span class="block truncate text-muted">{{ person.email }}</span></span>
                <select class="input w-auto" :value="person.role" :disabled="busy" :aria-label="`Access for ${person.name}`" @change="setRole(person.email, $event.target.value)">
                    <option value="editor">Can edit</option>
                    <option value="viewer">Can view</option>
                </select>
                <button type="button" class="min-h-10 px-1 font-semibold text-danger hover:underline" :disabled="busy" :aria-label="`Remove ${person.name}`" @click="remove(person)">Remove</button>
            </li>
        </ul>
    </ModalDialog>
</template>
