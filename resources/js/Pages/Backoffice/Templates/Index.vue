<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import Swal from 'sweetalert2';
import NavTabs from '@/Components/Backoffice/NavTabs.vue';

const props = defineProps({
    templates: { type: Array, default: () => [] },
});
const localTemplates = ref(Array.isArray(props.templates) ? [...props.templates] : []);

const formatDate = (value) => {
    if (!value) return '-';
    return new Date(value).toLocaleString('es-ES');
};

const removeTemplate = async (template) => {
    const result = await Swal.fire({
        title: 'Eliminar plantilla',
        text: `Se eliminara "${template.name}".`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Si, eliminar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#dc2626',
        background: '#0f172a',
        color: '#e2e8f0',
    });

    if (!result.isConfirmed) return;

    try {
        await window.axios.delete(`/backoffice/templates/${template.id}`);
        localTemplates.value = localTemplates.value.filter((item) => item.id !== template.id);
        await Swal.fire({
            icon: 'success',
            title: 'Eliminada',
            text: 'La plantilla se elimino correctamente.',
            timer: 1500,
            showConfirmButton: false,
            background: '#0f172a',
            color: '#e2e8f0',
        });
    } catch (error) {
        await Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error?.response?.data?.message || 'No se pudo eliminar la plantilla.',
            background: '#0f172a',
            color: '#e2e8f0',
        });
    }
};
</script>

<template>
    <Head title="Email templates" />

    <main class="min-h-screen bg-slate-100 px-6 py-8 text-slate-900">
        <div class="mx-auto max-w-6xl">
            <NavTabs active="templates" />

            <div class="mb-6 flex items-center justify-between">
                <h1 class="text-3xl font-black">Email templates</h1>
                <Link href="/backoffice/templates/new" class="rounded-full bg-cyan-600 px-5 py-2 text-sm font-bold text-white hover:bg-cyan-500">
                    Nueva plantilla
                </Link>
            </div>

            <section class="overflow-hidden rounded-2xl bg-white shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">Nombre</th>
                            <th class="px-4 py-3">Asunto</th>
                            <th class="px-4 py-3">Actualizado</th>
                            <th class="px-4 py-3">Accion</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="localTemplates.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">No hay plantillas aun.</td>
                        </tr>
                        <tr v-for="template in localTemplates" :key="template.id" class="border-t border-slate-100">
                            <td class="px-4 py-3 font-semibold">{{ template.id }}</td>
                            <td class="px-4 py-3">{{ template.name }}</td>
                            <td class="px-4 py-3">{{ template.subject }}</td>
                            <td class="px-4 py-3">{{ formatDate(template.updated_at) }}</td>
                            <td class="px-4 py-3 space-x-3">
                                <Link :href="`/backoffice/templates/${template.id}/edit`" class="text-cyan-700 underline underline-offset-4">
                                    Editar
                                </Link>
                                <button type="button" class="text-rose-700 underline underline-offset-4" @click="removeTemplate(template)">
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </main>
</template>
