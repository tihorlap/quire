<script setup>
import { FilePlus2, FileUp, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import ModalDialog from '@/components/ModalDialog.vue';
import PersonBadge from '@/components/PersonBadge.vue';
import { api } from '@/lib/api';
import { timeAgo } from '@/lib/format';
import { ACCEPTED, importFile } from '@/lib/importFile';
import { logout, session } from '@/lib/session';

const router = useRouter();
const documents = ref(null);
const problem = ref('');
const busy = ref('');
const deleting = ref(null);
const owned = computed(() => documents.value?.filter((item) => item.role === 'owner') ?? []);
const shared = computed(() => documents.value?.filter((item) => item.role !== 'owner') ?? []);

async function load() {
    problem.value = '';
    try {
        documents.value = (await api.get('/documents')).data;
    } catch (error) {
        problem.value = error.message;
    }
}
load();
document.title = 'Documents | Quire';

async function create(details = {}, notice = '') {
    const { data } = await api.post('/documents', details);
    router.push({ name: 'document', params: { id: data.id }, state: { notice } });
}

async function attempt(name, action) {
    busy.value = name;
    problem.value = '';
    try {
        await action();
    } catch (error) {
        problem.value = Object.values(error.errors ?? {})[0] ?? error.message;
    } finally {
        busy.value = '';
    }
}

function upload(event) {
    const [file] = event.target.files;
    // Clear the input, so the same file can be chosen again after a problem.
    event.target.value = '';
    if (!file) return;
    attempt('import', async () => {
        const { title, content, notice } = await importFile(file);
        await create({ title, content: JSON.stringify(content) }, notice);
    });
}

const remove = () =>
    attempt('delete', async () => {
        await api.delete(`/documents/${deleting.value.id}`);
        documents.value = documents.value.filter((item) => item.id !== deleting.value.id);
        deleting.value = null;
    });

async function leave() {
    await attempt('logout', logout);
    if (!session.user) router.push({ name: 'login' });
}
</script>

<template>
    <header class="bg-brand text-white">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-4 sm:px-6">
            <p class="mr-auto flex items-center gap-2.5 text-xl font-bold"><img src="/favicon.svg" alt="" class="size-9 rounded-lg ring-1 ring-white/40" />Quire</p>
            <template v-if="session.user"><PersonBadge :person="session.user" class="ring-2 ring-white" /><span class="hidden sm:block">{{ session.user.name }}</span></template>
            <button type="button" class="btn text-white hover:bg-white/15 focus-visible:outline-white" @click="leave">Log out</button>
        </div>
        <div class="mx-auto flex max-w-6xl flex-wrap items-end gap-x-6 gap-y-5 px-4 pt-8 pb-10 sm:px-6">
            <div class="mr-auto">
                <h1 class="text-4xl font-bold">Documents</h1>
                <p class="mt-1 text-[#d3e6e6]">Import accepts .txt, .md and .docx, up to 5 MB.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <label class="btn min-h-12 cursor-pointer border border-white/50 text-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-white hover:bg-white/15">
                    <FileUp class="size-5" aria-hidden="true" />{{ busy === 'import' ? 'Importing…' : 'Import a file' }}
                    <input type="file" class="sr-only" :accept="ACCEPTED" :disabled="Boolean(busy)" @change="upload" />
                </label>
                <button type="button" class="btn min-h-12 bg-white text-brand hover:bg-tint focus-visible:outline-white" :disabled="Boolean(busy)" @click="attempt('create', create)"><FilePlus2 class="size-5" aria-hidden="true" />New document</button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 pb-16 sm:px-6">
        <div v-if="problem && !deleting" class="mt-4 flex flex-wrap items-center gap-4 rounded-lg bg-[#fde8e6] p-3 text-danger" role="alert">
            {{ problem }}<button v-if="!documents" type="button" class="font-semibold underline" @click="load">Try again</button>
        </div>
        <p v-if="!documents && !problem" class="py-16 text-center text-muted" role="status">Loading…</p>

        <template v-if="documents">
            <section
                v-for="[title, list, empty] in [
                    ['My documents', owned, 'You have no documents yet. Start a new one or import a file.'],
                    ['Shared with me', shared, 'When someone shares a document with you, it appears here.'],
                ]"
                :key="title"
                class="mt-8"
            >
                <h2 class="text-xl font-bold">{{ title }} <span class="font-normal text-muted">({{ list.length }})</span></h2>
                <p v-if="!list.length" class="mt-3 rounded-xl border border-dashed border-[#a9babd] p-6 text-muted">{{ empty }}</p>
                <ul v-else class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="item in list" :key="item.id" class="group relative flex flex-col overflow-hidden rounded-xl border border-line bg-white hover:border-brand">
                        <!-- The top of the page, as a preview. -->
                        <div class="h-36 overflow-hidden border-b border-line bg-desk px-7 pt-6" aria-hidden="true">
                            <p class="h-full bg-white px-5 pt-4 font-page text-[0.8rem] leading-relaxed text-muted shadow-md">{{ item.excerpt || 'Empty document' }}</p>
                        </div>
                        <div class="flex flex-1 items-start gap-2 py-4 pr-2 pl-5">
                            <div class="min-w-0 flex-1">
                                <!-- The link covers the whole card. -->
                                <RouterLink :to="{ name: 'document', params: { id: item.id } }" class="block truncate text-lg font-bold group-hover:text-brand after:absolute after:inset-0 after:rounded-xl focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-brand">{{ item.title }}</RouterLink>
                                <p class="text-muted">Edited {{ timeAgo(item.updated_at) }}</p>
                                <p v-if="item.role !== 'owner'" class="mt-3 flex flex-wrap items-center gap-2"><span class="rounded-md bg-coral px-2 font-semibold">{{ item.role === 'editor' ? 'Can edit' : 'Can view' }}</span>Owned by {{ item.owner.name }}</p>
                                <p v-else class="mt-3" :class="item.shares.length ? '' : 'text-muted'"><span :class="{ 'rounded-md bg-tint px-2 font-semibold text-brand': item.shares.length }">{{ item.shares.length ? `Shared with ${item.shares.map((person) => person.name.split(' ')[0]).join(', ')}` : 'Only you' }}</span></p>
                            </div>
                            <button v-if="item.role === 'owner'" type="button" class="relative z-10 grid size-10 shrink-0 place-items-center rounded-lg text-muted hover:bg-desk hover:text-danger" :aria-label="`Delete ${item.title}`" @click="deleting = item"><Trash2 class="size-5" aria-hidden="true" /></button>
                        </div>
                    </li>
                </ul>
            </section>
        </template>
    </main>

    <ModalDialog v-if="deleting" title="Delete this document?" @close="deleting = null">
        <p>“{{ deleting.title }}” will be removed for you{{ deleting.shares.length ? ' and everyone it is shared with' : '' }}. This cannot be undone.</p>
        <p v-if="problem" class="mt-3 text-danger" role="alert">{{ problem }}</p>
        <div class="mt-6 flex gap-3">
            <button type="button" class="btn bg-danger text-white" :disabled="busy === 'delete'" @click="remove">Delete document</button>
            <button type="button" class="btn-plain" @click="deleting = null">Keep it</button>
        </div>
    </ModalDialog>
</template>
