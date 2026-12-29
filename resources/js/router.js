import { createRouter, createWebHistory } from 'vue-router';
import { whenLoggedOut } from './lib/api';
import { loadSession, session } from './lib/session';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: () => import('./pages/HomePage.vue') },
        { path: '/login', name: 'login', component: () => import('./pages/LoginPage.vue') },
        { path: '/d/:id', name: 'document', component: () => import('./pages/DocumentPage.vue'), props: true },
        { path: '/:rest(.*)*', component: () => import('./pages/NotFoundPage.vue') },
    ],
});

router.beforeEach(async (to) => {
    if (!session.loaded) await loadSession().catch(() => {});
    if (!session.user && to.name !== 'login') return { name: 'login', query: to.path === '/' ? {} : { next: to.fullPath } };
    if (session.user && to.name === 'login') return { name: 'home' };
});

whenLoggedOut(() => {
    if (!session.user) return;
    session.user = null;
    // A full reload also fetches a fresh security token.
    window.location.assign(`/login?next=${encodeURIComponent(router.currentRoute.value.fullPath)}`);
});

export default router;
