import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Saves shortly after the last change, one request at a time.
 * `save` sends the current state. States: saved, waiting, saving, retrying, stopped.
 */
export function useAutosave(save, { delay = 800, retry = 5000 } = {}) {
    const state = ref('saved');
    let timer = null;
    let running = null;
    let dirty = false;

    function changed() {
        if (state.value === 'stopped') return;
        dirty = true;
        if (!running) state.value = 'waiting';
        schedule(delay);
    }

    function schedule(wait) {
        clearTimeout(timer);
        timer = setTimeout(flush, wait);
    }

    async function flush() {
        clearTimeout(timer);
        if (running) await running;
        if (!dirty || state.value === 'stopped') return;
        running = run();
        await running;
    }

    async function run() {
        dirty = false;
        state.value = 'saving';

        try {
            await save();
            state.value = dirty ? 'waiting' : 'saved';
        } catch (error) {
            dirty = true;
            // Lost connection or server trouble: keep trying. Anything else needs the user.
            if (error.status === 0 || error.status >= 500 || error.status === 429) {
                state.value = 'retrying';
                schedule(retry);
            } else {
                stop();
            }
        } finally {
            running = null;
        }
    }

    function stop() {
        clearTimeout(timer);
        state.value = 'stopped';
    }

    function reset() {
        clearTimeout(timer);
        dirty = false;
        state.value = 'saved';
    }

    const hasUnsaved = () => dirty || running !== null;
    const warn = (event) => hasUnsaved() && event.preventDefault();

    onMounted(() => window.addEventListener('beforeunload', warn));
    onBeforeUnmount(() => {
        clearTimeout(timer);
        window.removeEventListener('beforeunload', warn);
    });

    return { state, changed, flush, stop, reset, hasUnsaved };
}
