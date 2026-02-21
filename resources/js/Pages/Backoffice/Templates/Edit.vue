<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import NavTabs from '@/Components/Backoffice/NavTabs.vue';

const props = defineProps({
    template: { type: Object, default: null },
    placeholders: { type: Object, default: () => ({}) },
});

const isEdit = computed(() => !!props.template?.id);

const form = useForm({
    name: props.template?.name || '',
    subject: props.template?.subject || '',
    html_body: props.template?.html_body || `
<div style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.6;">
  <p>Hola {{contacto_nombre}},</p>
  <p>Te escribo de parte de {{empresa}} para mostrarte una propuesta personalizada.</p>
  <p>Puedes revisar mi portfolio aqui: <a href="{{portfolio_url}}">{{portfolio_url}}</a></p>
</div>`.trim(),
});

const submit = () => {
    if (isEdit.value) {
        form.put(`/backoffice/templates/${props.template.id}`);
        return;
    }

    form.post('/backoffice/templates');
};
</script>

<template>
    <Head :title="isEdit ? `Editar plantilla #${template.id}` : 'Nueva plantilla'" />

    <main class="min-h-screen bg-slate-950 px-6 py-8 text-slate-100">
        <div class="mx-auto max-w-6xl">
            <NavTabs active="templates" :dark="true" />

            <div class="mb-6 flex items-center justify-between">
                <h1 class="text-3xl font-black">
                    {{ isEdit ? `Editar plantilla #${template.id}` : 'Nueva plantilla' }}
                </h1>
                <Link href="/backoffice/templates" class="text-sm font-bold text-slate-300 underline underline-offset-4">
                    Volver
                </Link>
            </div>

            <div class="grid gap-6 lg:grid-cols-[1fr,320px]">
                <form class="space-y-4 rounded-2xl bg-slate-900 p-5 shadow-sm" @submit.prevent="submit">
                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Nombre</label>
                        <input v-model="form.name" type="text" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder:text-slate-400" placeholder="Plantilla cold outreach" />
                        <p v-if="form.errors.name" class="mt-1 text-xs font-semibold text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">Asunto</label>
                        <input v-model="form.subject" type="text" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-sm text-slate-100 placeholder:text-slate-400" placeholder="Propuesta para {{empresa}}" />
                        <p v-if="form.errors.subject" class="mt-1 text-xs font-semibold text-rose-600">{{ form.errors.subject }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-300">HTML</label>
                        <textarea v-model="form.html_body" rows="18" class="w-full rounded-xl border border-slate-700 bg-slate-800 px-4 py-3 text-sm text-slate-100"></textarea>
                        <p v-if="form.errors.html_body" class="mt-1 text-xs font-semibold text-rose-600">{{ form.errors.html_body }}</p>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" class="rounded-full bg-cyan-600 px-5 py-2 text-sm font-bold text-white hover:bg-cyan-500" :disabled="form.processing">
                            {{ form.processing ? 'Guardando...' : 'Guardar' }}
                        </button>
                        <Link href="/backoffice/templates" class="rounded-full bg-slate-700 px-5 py-2 text-sm font-bold text-slate-100 hover:bg-slate-600">
                            Cancelar
                        </Link>
                    </div>
                </form>

                <aside class="rounded-2xl bg-slate-900 p-5 text-slate-100 shadow-sm">
                    <p class="text-sm font-black uppercase tracking-[0.16em] text-cyan-300">Variables</p>
                    <p class="mt-2 text-xs text-slate-300">Estas variables se sustituyen al guardar el borrador de envio.</p>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li v-for="(label, key) in placeholders" :key="key" class="rounded-xl bg-slate-800 p-3">
                            <p class="font-bold text-cyan-300">{{ key }}</p>
                            <p class="mt-1 text-xs text-slate-300">{{ label }}</p>
                        </li>
                    </ul>
                </aside>
            </div>
        </div>
    </main>
</template>
