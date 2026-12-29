import { reactive } from 'vue';
import { api } from './api';

/** The logged-in user. One small object is enough, so there is no store library. */
export const session = reactive({ user: null, loaded: false });

export async function loadSession() {
    session.user = (await api.get('/me')).user;
    session.loaded = true;
}

export async function login(credentials) {
    session.user = (await api.post('/login', credentials)).user;
}

export async function logout() {
    await api.post('/logout');
    session.user = null;
}
