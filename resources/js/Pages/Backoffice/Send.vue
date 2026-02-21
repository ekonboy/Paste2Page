<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import NavTabs from '@/Components/Backoffice/NavTabs.vue';

const props = defineProps({
    templates: { type: Array, default: () => [] },
    history: { type: Array, default: () => [] },
    placeholders: { type: Object, default: () => ({}) },
    test_email: { type: String, default: 'gabrielrese@gmail.com' },
});

const draftId = ref(null);
const previewUrl = ref('');
const loading = ref(false);
const message = ref('');
const errorMessage = ref('');
const localHistory = ref(Array.isArray(props.history) ? [...props.history] : []);

const form = reactive({
    template_id: '',
    company: '',
    recipient_email: '',
    reply_to: '',
    contact_name: '',
    portfolio_url: '',
    subject: '',
    html_body: '',
});

const selectedTemplate = computed(() =>
    props.templates.find((template) => Number(template.id) === Number(form.template_id)) || null
);

const applyTemplate = () => {
    if (!selectedTemplate.value) {
        form.subject = '';
        form.html_body = '';
        return;
    }

    form.subject = selectedTemplate.value.subject || '';
    form.html_body = selectedTemplate.value.html_body || '';
};

const openTemplatePreview = () => {
    if (!form.template_id) {
        errorMessage.value = 'Selecciona una plantilla primero.';
        return;
    }

    window.open(`/backoffice/send/templates/${form.template_id}/preview`, '_blank', 'noopener');
};

const saveDraft = async () => {
    loading.value = true;
    message.value = '';
    errorMessage.value = '';

    try {
        const { data } = await window.axios.post('/backoffice/send/drafts', {
            draft_id: draftId.value,
            template_id: form.template_id || null,
            company: form.company,
            recipient_email: form.recipient_email,
            reply_to: form.reply_to || null,
            contact_name: form.contact_name || null,
            portfolio_url: form.portfolio_url || null,
            subject: form.subject,
            html_body: form.html_body,
        });

        draftId.value = data?.draft_id || draftId.value;
        previewUrl.value = data?.preview_url || '';
        message.value = 'Borrador guardado.';
        return true;
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'No se pudo guardar el borrador.';
        return false;
    } finally {
        loading.value = false;
    }
};

const ensureDraft = async () => {
    if (draftId.value) {
        return true;
    }

    return saveDraft();
};

const openPreview = async () => {
    const ok = await ensureDraft();
    if (!ok || !previewUrl.value) {
        return;
    }

    window.open(previewUrl.value, '_blank', 'noopener');
};

const sendTest = async () => {
    const ok = await ensureDraft();
    if (!ok || !draftId.value) {
        return;
    }

    loading.value = true;
    message.value = '';
    errorMessage.value = '';

    try {
        const { data } = await window.axios.post(`/backoffice/send/drafts/${draftId.value}/test`);
        message.value = data?.message || `Test enviado a ${props.test_email}.`;
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'No se pudo enviar el test.';
    } finally {
        loading.value = false;
    }
};

const sendFinal = async () => {
    const ok = await ensureDraft();
    if (!ok || !draftId.value) {
        return;
    }

    loading.value = true;
    message.value = '';
    errorMessage.value = '';

    try {
        const { data } = await window.axios.post(`/backoffice/send/drafts/${draftId.value}/final`);
        message.value = data?.message || 'Email enviado correctamente.';
        if (data?.history) {
            localHistory.value.unshift(data.history);
        }
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'No se pudo enviar el email.';
    } finally {
        loading.value = false;
    }
};

const formatDate = (value) => {
    if (!value) return '-';
    return new Date(value).toLocaleString('es-ES');
};
const totalSent = computed(() => localHistory.value.length);
</script>

<template>
    <Head title="Enviar email" />

    <main class="min-h-screen bg-slate-950 px-6 py-8 text-slate-100">
        <div class="mx-auto max-w-6xl">
            <NavTabs active="send" :dark="true" />

            <div class="mb-6 flex items-center justify-between">
                <h1 class="text-3xl font-black">Enviar</h1>
                <Link href="/backoffice/templates/new" class="text-sm font-bold text-slate-300 underline underline-offset-4">
                    Crear plantilla
                </Link>
            </div>

            <section class="rounded-2xl bg-slate-900 p-5 shadow-sm">
                <div class="grid gap-4 lg:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Plantilla</label>
                        <select v-model="form.template_id" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100" @change="applyTemplate">
                            <option value="">Selecciona plantilla</option>
                            <option v-for="template in templates" :key="template.id" :value="template.id">#{{ template.id }} - {{ template.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Empresa</label>
                        <input v-model="form.company" type="text" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder:text-slate-400" placeholder="Nombre de empresa" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Para</label>
                        <input v-model="form.recipient_email" type="email" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder:text-slate-400" placeholder="cliente@empresa.com" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Tu email (reply-to)</label>
                        <input v-model="form.reply_to" type="email" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder:text-slate-400" placeholder="tuemail@gmail.com" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Contacto nombre</label>
                        <input v-model="form.contact_name" type="text" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder:text-slate-400" placeholder="Nombre del contacto" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Portfolio URL</label>
                        <input v-model="form.portfolio_url" type="url" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder:text-slate-400" placeholder="https://..." />
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Asunto final</label>
                    <input v-model="form.subject" type="text" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder:text-slate-400" placeholder="Asunto del email" />
                </div>

                <div class="mt-4">
                    <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Contenido HTML</label>
                    <textarea v-model="form.html_body" rows="16" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-3 text-sm text-slate-100"></textarea>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button type="button" class="rounded-full bg-indigo-600 px-5 py-2 text-sm font-bold text-white" @click="openTemplatePreview">
                        Ver plantilla test
                    </button>
                    <button type="button" class="rounded-full bg-slate-900 px-5 py-2 text-sm font-bold text-white" :disabled="loading" @click="saveDraft">
                        Guardar borrador
                    </button>
                    <button type="button" class="rounded-full bg-slate-200 px-5 py-2 text-sm font-bold text-slate-700" :disabled="loading" @click="openPreview">
                        Ver en navegador
                    </button>
                    <button type="button" class="rounded-full bg-cyan-600 px-5 py-2 text-sm font-bold text-white" :disabled="loading" @click="sendTest">
                        Enviar test
                    </button>
                    <button type="button" class="rounded-full bg-emerald-600 px-5 py-2 text-sm font-bold text-white" :disabled="loading" @click="sendFinal">
                        Enviar final
                    </button>
                </div>

                <p v-if="message" class="mt-3 text-sm font-semibold text-emerald-700">{{ message }}</p>
                <p v-if="errorMessage" class="mt-3 text-sm font-semibold text-rose-700">{{ errorMessage }}</p>
            </section>

            <section class="mt-6 grid gap-6 lg:grid-cols-[1fr,320px]">
                <div class="rounded-2xl bg-slate-900 p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-xl font-black">Historial</h2>
                        <span class="text-xs text-slate-400">Solo fecha y empresa</span>
                    </div>

                    <div class="mb-4 rounded-xl bg-slate-800 px-4 py-3">
                        <p class="text-xs uppercase tracking-wide text-slate-400">Totales enviados</p>
                        <p class="mt-1 text-2xl font-black text-cyan-300">{{ totalSent }}</p>
                    </div>

                    <table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-400">
                            <tr>
                                <th class="pb-2">Empresa</th>
                                <th class="pb-2">Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="localHistory.length === 0">
                                <td colspan="2" class="py-4 text-slate-400">No hay envios aun.</td>
                            </tr>
                            <tr v-for="row in localHistory" :key="row.id" class="border-t border-slate-700">
                                <td class="py-2 font-semibold">{{ row.company }}</td>
                                <td class="py-2">{{ formatDate(row.sent_at) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <aside class="rounded-2xl bg-slate-900 p-5 text-slate-100 shadow-sm">
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-cyan-300">Variables</p>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li v-for="(label, key) in placeholders" :key="key" class="rounded-xl bg-slate-800 p-3">
                            <p class="font-bold text-cyan-300">{{ key }}</p>
                            <p class="mt-1 text-xs text-slate-300">{{ label }}</p>
                        </li>
                    </ul>
                    <p class="mt-4 text-xs text-slate-300">El test siempre se envia a {{ test_email }}.</p>
                </aside>
            </section>
        </div>
    </main>
</template>
