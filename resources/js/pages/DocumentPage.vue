<script setup>
import { ArrowLeft, Eye, UserPlus } from '@lucide/vue';
import Placeholder from '@tiptap/extension-placeholder';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { onBeforeRouteLeave, useRouter } from 'vue-router';
import EditorToolbar from '@/components/EditorToolbar.vue';
import PersonBadge from '@/components/PersonBadge.vue';
import ShareDialog from '@/components/ShareDialog.vue';
import { api } from '@/lib/api';
import { extensions } from '@/lib/extensions';
import { useAutosave } from '@/lib/useAutosave';

const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();
const path = `/documents/${props.id}`;

const doc = ref(null);
const loadError = ref(null);
const title = ref('');
const sharing = ref(false);
const notice = ref(window.history.state?.notice ?? '');
/** Set when saving had to stop: { type: 'conflict' | 'denied' | 'invalid', message } */
const blocked = ref(null);
const canEdit = computed(() => ['owner', 'editor'].includes(doc.value?.role));

const editor = useEditor({
    extensions: [...extensions, Placeholder.configure({ placeholder: 'Start writing…' })],
    editable: false,
    editorProps: { attributes: { 'aria-label': 'Document text', role: 'textbox', 'aria-multiline': 'true' } },
    onUpdate: () => {
        contentChanged = true;
        autosave.changed();
    },
});

let contentChanged = false;
let titleChanged = false;

const autosave = useAutosave(async () => {
    const body = {};
    if (titleChanged) body.title = title.value.trim() || 'Untitled document';
    if (contentChanged) Object.assign(body, { content: JSON.stringify(editor.value.getJSON()), version: doc.value.version });
    const sent = { content: contentChanged, title: titleChanged };
    contentChanged = titleChanged = false;

    try {
        const { data } = await api.patch(path, body);
        doc.value = { ...data, content: undefined };
    } catch (error) {
        contentChanged ||= sent.content;
        titleChanged ||= sent.title;
        if (error.status === 409) {
            const name = error.data.latest.updated_by?.name ?? 'Someone else';
            blocked.value = { type: 'conflict', message: `${name} saved changes while you were editing. Your latest changes are not saved yet.` };
        } else if ([403, 404].includes(error.status)) {
            editor.value.setEditable(false, false);
            blocked.value = { type: 'denied', message: 'You can no longer edit this document. Your latest changes were not saved.' };
        } else if (error.status === 422) {
            blocked.value = { type: 'invalid', message: Object.values(error.errors)[0] ?? error.message };
        }
        throw error;
    }
});

const status = computed(() => ({
    saved: 'Saved',
    waiting: 'Saving…',
    saving: 'Saving…',
    retrying: 'Offline. Trying again…',
    stopped: 'Not saved',
})[autosave.state.value]);

function show(data) {
    doc.value = data;
    title.value = data.title;
    document.title = `${data.title} | Quire`;
    contentChanged = titleChanged = false;
    blocked.value = null;
    autosave.reset();
    editor.value.commands.setContent(JSON.parse(data.content), { emitUpdate: false });
    editor.value.setEditable(['owner', 'editor'].includes(data.role), false);
}

async function load() {
    loadError.value = null;
    try {
        show((await api.get(path)).data);
    } catch (error) {
        loadError.value = error;
    }
}

/** Coming back to the tab shows what others saved, unless there is unsaved text here. */
async function refresh() {
    if (document.visibilityState !== 'visible' || !doc.value || blocked.value || autosave.hasUnsaved()) return;
    try {
        const { data } = await api.get(path);
        const changed = data.version !== doc.value.version || data.title !== doc.value.title || data.role !== doc.value.role;
        if (changed && !autosave.hasUnsaved()) show(data);
    } catch (error) {
        if (error.status === 404) loadError.value = error;
    }
}

function rename() {
    titleChanged = true;
    document.title = `${title.value.trim() || 'Untitled document'} | Quire`;
    autosave.changed();
}

function finishRename() {
    if (!title.value.trim()) title.value = 'Untitled document';
    autosave.flush();
}

/** Keeps both versions: the other person's stays here, mine becomes a new document. */
async function saveAsCopy() {
    try {
        const { data } = await api.post('/documents', {
            title: `${(title.value.trim() || 'Untitled document').slice(0, 190)} (my copy)`,
            content: JSON.stringify(editor.value.getJSON()),
        });
        autosave.reset();
        router.push({ name: 'document', params: { id: data.id } });
    } catch (error) {
        blocked.value = { ...blocked.value, message: error.message };
    }
}

onMounted(() => {
    load();
    window.addEventListener('focus', refresh);
    document.addEventListener('visibilitychange', refresh);
});
onBeforeUnmount(() => {
    window.removeEventListener('focus', refresh);
    document.removeEventListener('visibilitychange', refresh);
});
onBeforeRouteLeave(async () => {
    await autosave.flush();
    return !autosave.hasUnsaved() || window.confirm('Your latest changes are not saved. Leave anyway?');
});
</script>

<template>
    <div v-if="loadError" class="grid min-h-dvh place-content-center gap-4 px-4 text-center">
        <h1 class="text-2xl font-bold">{{ loadError.status === 404 ? 'Document not found' : 'The document did not open' }}</h1>
        <p class="max-w-md text-muted">{{ loadError.status === 404 ? 'It may have been deleted, or it is not shared with you.' : loadError.message }}</p>
        <div class="flex justify-center gap-3">
            <button v-if="loadError.status !== 404" type="button" class="btn-primary" @click="load">Try again</button>
            <RouterLink :to="{ name: 'home' }" class="btn-plain">Go to documents</RouterLink>
        </div>
    </div>

    <template v-else>
        <header class="sticky top-0 z-20 border-b border-line bg-white">
            <div class="mx-auto flex max-w-6xl items-center gap-2 px-2 py-2 sm:px-4">
                <RouterLink :to="{ name: 'home' }" class="grid size-10 shrink-0 place-items-center rounded-lg hover:bg-desk" aria-label="All documents"><ArrowLeft class="size-5" aria-hidden="true" /></RouterLink>
                <div v-if="doc" class="min-w-0 flex-1">
                    <input v-if="canEdit" v-model="title" maxlength="200" class="w-full max-w-xl truncate rounded-md border border-transparent px-2 py-0.5 text-lg font-bold hover:border-line focus:border-brand focus:outline-none" aria-label="Document name" @input="rename" @blur="finishRename" @keydown.enter="$event.target.blur()" />
                    <h1 v-else class="truncate px-2 text-lg font-bold">{{ title }}</h1>
                    <p class="truncate px-2 text-[0.95rem] text-muted">
                        <span v-if="canEdit" role="status" :class="{ 'font-semibold text-danger': ['retrying', 'stopped'].includes(autosave.state.value) }">{{ status }}</span>
                        <template v-if="doc.role !== 'owner'">{{ canEdit ? ', owned' : 'Owned' }} by {{ doc.owner.name }}</template>
                    </p>
                </div>
                <span v-if="doc?.role === 'viewer'" class="flex items-center gap-2 rounded-lg bg-coral px-3 py-1.5 font-semibold"><Eye class="size-5" aria-hidden="true" />View only</span>
                <span v-if="doc?.role === 'owner' && doc.shares.length" class="hidden gap-1.5 sm:flex"><PersonBadge v-for="person in doc.shares.slice(0, 4)" :key="person.id" :person="person" /></span>
                <button v-if="doc?.role === 'owner'" type="button" class="btn-primary" @click="sharing = true"><UserPlus class="size-5" aria-hidden="true" />Share<span v-if="doc.shares.length" class="rounded-full bg-white/25 px-2">{{ doc.shares.length }}</span></button>
            </div>
        </header>

        <div v-if="editor && canEdit && blocked?.type !== 'denied'" class="sticky top-[4.25rem] z-10 border-b border-line bg-white sm:top-20 sm:mx-auto sm:mt-4 sm:w-fit sm:rounded-xl sm:border sm:shadow-md"><EditorToolbar :editor="editor" class="px-2 py-1" /></div>

        <main class="mx-auto max-w-[52rem] px-0 pb-20 sm:px-4 sm:pt-6">
            <div v-if="blocked" class="mb-5 rounded-xl border border-danger bg-white p-4" role="alert">
                <p class="font-semibold">{{ blocked.message }}</p>
                <div class="mt-3 flex flex-wrap gap-3">
                    <button type="button" class="btn-primary" @click="saveAsCopy">Save mine as a copy</button>
                    <button type="button" class="btn-plain" @click="load">Discard mine and load the latest</button>
                </div>
            </div>
            <div v-if="notice" class="mb-5 flex items-center justify-between gap-4 rounded-xl bg-tint p-4">
                <p>{{ notice }}</p><button type="button" class="font-semibold underline" @click="notice = ''">Close</button>
            </div>
            <p v-if="!doc" class="py-16 text-center text-muted" role="status">Loading…</p>
            <div v-show="doc" class="page bg-white px-5 py-8 sm:rounded-sm sm:px-16 sm:py-16 sm:shadow-lg"><EditorContent :editor="editor" /></div>
        </main>

        <ShareDialog v-if="sharing" :document="doc" @close="sharing = false" @change="(shares) => (doc = { ...doc, shares })" />
    </template>
</template>
