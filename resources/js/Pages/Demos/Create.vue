<script setup>
import { Head } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

const form = reactive({
    source_url: '',
    content: '',
    cta_label: '',
    tone: 'profesional',
});

const loading = ref(false);
const errorMessage = ref('');

const submit = async () => {
    loading.value = true;
    errorMessage.value = '';

    try {
        const { data } = await window.axios.post('/api/import', form);
        if (data?.demo?.share_url) {
            window.location.href = data.demo.share_url;
            return;
        }

        errorMessage.value = 'La importación terminó sin enlace de preview.';
    } catch (error) {
        errorMessage.value = error?.response?.data?.message ?? 'No se pudo generar la demo.';
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <Head title="Nueva demo" />

    <main class="min-h-screen bg-slate-50 px-4 py-10 sm:px-6">
        <section class="mx-auto max-w-4xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
            <header class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-wide text-emerald-700">Paste2Page</p>
                <h1 class="mt-1 text-3xl font-bold text-slate-900">Generar demo de HOME</h1>
                <p class="mt-2 text-sm text-slate-600">
                    Pega una URL o el contenido de la home original. El sistema devolverá una propuesta estructurada.
                </p>
            </header>

            <div class="space-y-5">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">URL origen</label>
                    <input
                        v-model="form.source_url"
                        type="url"
                        placeholder="https://dominio.com"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Contenido pegado (fallback)</label>
                    <textarea
                        v-model="form.content"
                        rows="9"
                        placeholder="Pega aquí HTML o texto..."
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">CTA principal</label>
                        <input
                            v-model="form.cta_label"
                            type="text"
                            placeholder="Solicitar presupuesto"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Tono</label>
                        <select
                            v-model="form.tone"
                            class="w-full rounded-lg border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                            <option value="profesional">Profesional</option>
                            <option value="comercial">Comercial</option>
                            <option value="corporativo">Corporativo</option>
                        </select>
                    </div>
                </div>
            </div>

            <p v-if="errorMessage" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                {{ errorMessage }}
            </p>

            <div class="mt-7 flex items-center gap-3">
                <button
                    :disabled="loading"
                    class="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                    @click="submit"
                >
                    {{ loading ? 'Generando demo...' : 'Generar demo' }}
                </button>
                <span class="text-sm text-slate-500">Estado: URL + fallback por pegado</span>
            </div>
        </section>
    </main>
</template>
