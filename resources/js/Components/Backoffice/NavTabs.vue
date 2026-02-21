<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    active: { type: String, required: true },
    dark: { type: Boolean, default: false },
});

const tabs = [
    { key: 'templates', label: 'Email templates', href: '/backoffice/templates' },
    { key: 'send', label: 'Enviar', href: '/backoffice/send' },
];
</script>

<template>
    <nav class="mb-8 flex items-center gap-3 border-b pb-4" :class="dark ? 'border-slate-700' : 'border-slate-200'">
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="tab.href"
            class="rounded-full px-4 py-2 text-sm font-bold transition"
            :class="active === tab.key
                ? (dark ? 'bg-cyan-500 text-slate-950' : 'bg-slate-900 text-white')
                : (dark ? 'bg-slate-800 text-slate-200 hover:bg-slate-700' : 'bg-slate-100 text-slate-700 hover:bg-slate-200')"
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
