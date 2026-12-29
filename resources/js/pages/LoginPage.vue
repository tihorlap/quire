<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PersonBadge from '@/components/PersonBadge.vue';
import { login } from '@/lib/session';

const route = useRoute();
const router = useRouter();
const form = reactive({ email: '', password: '' });
const problem = ref('');
const busy = ref(false);
const demo = ['Asha Rao', 'Ben Carter', 'Chen Li'].map((name, index) => ({ id: index + 1, name, email: `${name.split(' ')[0].toLowerCase()}@example.com` }));

async function submit() {
    busy.value = true;
    problem.value = '';
    try {
        await login(form);
        const { next } = route.query;
        // Follow only addresses inside this app.
        router.replace(typeof next === 'string' && /^\/(?![/\\])/.test(next) ? next : '/');
    } catch (error) {
        problem.value = Object.values(error.errors ?? {})[0] ?? error.message;
    } finally {
        busy.value = false;
    }
}

function enterAs(person) {
    Object.assign(form, { email: person.email, password: 'password' });
    submit();
}
</script>

<template>
    <main class="grid min-h-dvh bg-white lg:grid-cols-[1.1fr_1fr]">
        <section class="relative hidden overflow-hidden bg-brand p-12 text-white lg:flex lg:flex-col xl:p-16">
            <p class="flex items-center gap-3 text-2xl font-bold"><img src="/favicon.svg" alt="" class="size-10 rounded-lg ring-1 ring-white/40" />Quire</p>
            <p class="mt-14 max-w-md text-4xl leading-tight font-bold xl:text-5xl">Write it once. Work on it together.</p>
            <p class="mt-4 max-w-md text-lg text-[#d3e6e6]">Documents that save themselves, with you deciding who can edit and who can read.</p>
            <!-- A sample page, for decoration only. -->
            <div class="mt-14 -mb-32 w-full max-w-lg flex-1 self-center rounded-t-lg bg-white px-10 pt-10 text-ink shadow-2xl" aria-hidden="true">
                <div class="flex items-center justify-between font-page"><p class="text-2xl font-bold">Launch plan</p><span class="flex gap-1.5 font-sans"><PersonBadge v-for="person in demo" :key="person.id" :person="person" /></span></div>
                <p class="mt-4 font-page leading-relaxed">We open sign-ups <strong>on Monday</strong>. Before that, the pricing page needs <span class="bg-coral">one last review</span>.</p>
                <ul class="mt-4 list-disc space-y-1 pl-5 font-page"><li>Finish the pricing page</li><li>Test sign-up on a phone</li><li>Write the welcome email</li></ul>
            </div>
        </section>

        <section class="grid place-items-center px-5 py-10">
            <div class="w-full max-w-sm">
                <p class="mb-10 flex items-center gap-3 text-2xl font-bold lg:hidden"><img src="/favicon.svg" alt="" class="size-10" />Quire</p>
                <h1 class="text-3xl font-bold">Log in</h1>
                <form class="mt-6 space-y-4" novalidate @submit.prevent="submit">
                    <p v-if="problem" class="rounded-lg bg-[#fde8e6] p-3 text-danger" role="alert">{{ problem }}</p>
                    <div><label for="email" class="mb-1 block font-semibold">Email</label><input id="email" v-model="form.email" type="email" autocomplete="username" class="input min-h-12" /></div>
                    <div><label for="password" class="mb-1 block font-semibold">Password</label><input id="password" v-model="form.password" type="password" autocomplete="current-password" class="input min-h-12" /></div>
                    <button class="btn-primary min-h-12 w-full" :disabled="busy">{{ busy ? 'Logging in…' : 'Log in' }}</button>
                </form>
                <h2 class="mt-10 font-semibold">Or try a demo account</h2>
                <p class="text-muted">Use two browsers to see sharing from both sides.</p>
                <div class="mt-3 divide-y divide-line overflow-hidden rounded-xl border border-line">
                    <button v-for="person in demo" :key="person.email" type="button" class="flex w-full items-center gap-3 px-3 py-2.5 text-left hover:bg-tint focus-visible:-outline-offset-2" :disabled="busy" :aria-label="person.name" @click="enterAs(person)">
                        <PersonBadge :person="person" /><span class="min-w-0"><span class="block font-semibold">{{ person.name }}</span><span class="block truncate text-muted">{{ person.email }}</span></span>
                    </button>
                </div>
            </div>
        </section>
    </main>
</template>
