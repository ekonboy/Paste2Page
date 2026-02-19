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
});

const shareUrl = computed(() => `${window.location.origin}/d/${props.demo.token}`);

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
</script>

<template>
    <Head :title="`Demo ${demo.token}`" />

    <main class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6">
        <section class="mx-auto mb-6 grid max-w-6xl gap-6 lg:grid-cols-[360px,1fr]">
            <aside class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="mb-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Preview</p>
                    <h1 class="text-xl font-bold text-slate-900">Demo {{ demo.token }}</h1>
                    <p class="mt-1 text-xs text-slate-500">Estado import: {{ demo.status }}</p>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">H1</label>
                        <input
                            v-model="editForm.headline"
                            type="text"
                            class="w-full rounded-md border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Subtítulo</label>
                        <textarea
                            v-model="editForm.subheadline"
                            rows="3"
                            class="w-full rounded-md border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">CTA principal</label>
                        <input
                            v-model="editForm.cta_label"
                            type="text"
                            class="w-full rounded-md border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                </div>

                <button
                    :disabled="saving"
                    class="mt-4 w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-60"
                    @click="saveQuickEdits"
                >
                    {{ saving ? 'Guardando...' : 'Guardar retoques' }}
                </button>

                <p v-if="saveMessage" class="mt-2 text-xs text-slate-600">{{ saveMessage }}</p>

                <div class="mt-5 rounded-lg bg-slate-100 p-3">
                    <p class="text-xs font-semibold text-slate-600">Enlace compartible</p>
                    <p class="mt-1 break-all text-xs text-slate-800">{{ shareUrl }}</p>
                </div>

                <div v-if="demo.notes?.length" class="mt-4">
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">Notas import</p>
                    <ul class="space-y-1 text-xs text-slate-600">
                        <li v-for="note in demo.notes" :key="note">- {{ note }}</li>
                    </ul>
                </div>

                <Link
                    href="/demos/new"
                    class="mt-5 inline-block text-xs font-semibold text-emerald-700 hover:text-emerald-800"
                >
                    Crear otra demo
                </Link>
            </aside>

            <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <header class="rounded-xl bg-slate-900 p-6 text-white">
                    <p class="text-xs uppercase tracking-[0.2em] text-emerald-300">
                        {{ dataPayload.hero?.eyebrow || 'Propuesta' }}
                    </p>
                    <h2 class="mt-2 text-3xl font-bold leading-tight">
                        {{ dataPayload.hero?.headline || 'Titular pendiente' }}
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm text-slate-200">
                        {{ dataPayload.hero?.subheadline || 'Subtítulo pendiente' }}
                    </p>
                </header>

                <div class="mt-6 space-y-4">
                    <article
                        v-for="block in dataPayload.blocks || []"
                        :key="block.id"
                        class="rounded-xl border border-slate-200 p-4"
                    >
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                            {{ block.type }}
                        </p>
                        <h3 class="mt-1 text-lg font-semibold text-slate-900">{{ block.title }}</h3>
                        <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ block.body }}</p>
                    </article>
                </div>
            </section>
        </section>
    </main>
</template>
