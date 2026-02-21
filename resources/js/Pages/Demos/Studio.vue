<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    demo: {
        type: Object,
        required: true,
    },
    payload: {
        type: Object,
        required: true,
    },
});

const dataPayload = ref(props.payload);
const saving = ref(false);
const saveMessage = ref('');

const editForm = reactive({
    headline: props.demo.manual_edits?.headline ?? dataPayload.value?.hero?.headline ?? '',
    subheadline: props.demo.manual_edits?.subheadline ?? dataPayload.value?.hero?.subheadline ?? '',
    cta_label: props.demo.manual_edits?.cta_label ?? dataPayload.value?.hero?.ctas?.[0]?.label ?? '',
    primary_color: props.demo.manual_edits?.primary_color
        ?? dataPayload.value?.theme?.colors?.primary
        ?? dataPayload.value?.meta?.primary_color
        ?? '#22d3ee',
});

const shareUrl = computed(() => `${window.location.origin}/d/${props.demo.token}`);
const isDark = computed(() => (dataPayload.value?.meta?.theme_mode || 'light') === 'dark');

const saveQuickEdits = async () => {
    saving.value = true;
    saveMessage.value = '';

    try {
        const { data } = await window.axios.patch(`/api/demos/${props.demo.token}/quick-edit`, editForm);
        if (data?.payload) {
            dataPayload.value = data.payload;
        }
        saveMessage.value = 'Cambios guardados.';
    } catch (error) {
        saveMessage.value = error?.response?.data?.message ?? 'No se pudieron guardar los cambios.';
    } finally {
        saving.value = false;
    }
};

const sectionClass = (index) => {
    if (isDark.value) {
        const darkPalette = ['bg-slate-950', 'bg-slate-900', 'bg-slate-800', 'bg-slate-900/90'];
        return darkPalette[index % darkPalette.length];
    }

    const lightPalette = ['bg-white', 'bg-slate-100', 'bg-cyan-50', 'bg-indigo-50', 'bg-amber-50'];
    return lightPalette[index % lightPalette.length];
};
</script>

<template>
    <Head :title="`Studio ${demo.token}`" />

    <main class="min-h-screen px-4 py-8 sm:px-6" :class="isDark ? 'bg-slate-950 text-slate-100' : 'bg-white text-slate-900'">
        <section class="mx-auto mb-6 grid max-w-6xl gap-6 lg:grid-cols-[380px,1fr]">
            <aside class="rounded-3xl bg-slate-900 p-5 text-slate-100">
                <div class="mb-4">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-cyan-300">Studio</p>
                    <h1 class="text-xl font-black">Demo {{ demo.token }}</h1>
                    <p class="mt-1 text-xs text-slate-300">Estado: <span class="font-bold">{{ demo.status }}</span></p>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-300">H1</label>
                        <input
                            v-model="editForm.headline"
                            type="text"
                            class="w-full rounded-md border-0 bg-slate-800 text-sm text-slate-100 focus:ring-cyan-500"
                        >
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-300">Subtitulo</label>
                        <textarea
                            v-model="editForm.subheadline"
                            rows="3"
                            class="w-full rounded-md border-0 bg-slate-800 text-sm text-slate-100 focus:ring-cyan-500"
                        ></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-300">CTA principal</label>
                        <input
                            v-model="editForm.cta_label"
                            type="text"
                            class="w-full rounded-md border-0 bg-slate-800 text-sm text-slate-100 focus:ring-cyan-500"
                        >
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-300">Color principal</label>
                        <div class="flex items-center gap-2">
                            <input
                                v-model="editForm.primary_color"
                                type="color"
                                class="h-10 w-12 rounded border-0 bg-slate-800 p-1"
                            >
                            <input
                                v-model="editForm.primary_color"
                                type="text"
                                class="w-full rounded-md border-0 bg-slate-800 text-sm text-slate-100 focus:ring-cyan-500"
                                placeholder="#22d3ee"
                            >
                        </div>
                    </div>
                </div>

                <button
                    :disabled="saving"
                    class="mt-4 w-full rounded-xl bg-cyan-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-cyan-500 disabled:cursor-not-allowed disabled:opacity-60"
                    @click="saveQuickEdits"
                >
                    {{ saving ? 'Guardando...' : 'Guardar retoques' }}
                </button>

                <p v-if="saveMessage" class="mt-2 text-xs text-slate-200">{{ saveMessage }}</p>

                <div class="mt-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-cyan-300">Enlace compartible</p>
                    <p class="mt-1 break-all text-xs text-slate-100">{{ shareUrl }}</p>
                </div>

                <div class="mt-5 grid gap-3">
                    <a
                        :href="shareUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white hover:bg-blue-500"
                    >
                        Abrir web publica
                    </a>

                    <Link
                        href="/demos/new"
                        class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-500"
                    >
                        Crear otra demo
                    </Link>
                </div>

                <div v-if="demo.notes?.length" class="mt-4 border-t border-slate-800 pt-4">
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-300">Notas import</p>
                    <ul class="space-y-1 text-xs text-slate-200">
                        <li v-for="note in demo.notes" :key="note">- {{ note }}</li>
                    </ul>
                </div>
            </aside>

            <section class="rounded-3xl overflow-hidden">
                <header class="border-t border-slate-800 p-6" :class="sectionClass(0)">
                    <h2 class="text-3xl font-black leading-tight">
                        {{ dataPayload.hero?.headline || 'Titular pendiente' }}
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm" :class="isDark ? 'text-slate-200' : 'text-slate-700'">
                        {{ dataPayload.hero?.subheadline || 'Subtitulo pendiente' }}
                    </p>
                </header>

                <article
                    v-for="(block, index) in dataPayload.blocks || []"
                    :key="block.id || index"
                    class="border-t border-slate-800 p-6"
                    :class="sectionClass(index + 1)"
                >
                    <h3 class="text-lg font-bold">{{ block.title }}</h3>
                    <p class="mt-2 whitespace-pre-line text-sm" :class="isDark ? 'text-slate-300' : 'text-slate-700'">{{ block.body }}</p>
                </article>
            </section>
        </section>
    </main>
</template>
