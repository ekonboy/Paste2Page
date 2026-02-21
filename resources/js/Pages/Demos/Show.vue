<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    demo: { type: Object, required: true },
    payload: { type: Object, required: true },
});

const themeMode = computed(() => props.payload?.meta?.theme_mode || 'light');
const isDark = computed(() => themeMode.value === 'dark');
const heroLayout = computed(() => props.payload?.meta?.hero_layout || 'auto');
const heroDisplayMode = computed(() => props.payload?.hero?.display_mode || 'normal');

const menuItems = computed(() => {
    const items = props.payload?.meta?.menu_items;
    return Array.isArray(items) ? items : [];
});
const menuDarkBackground = computed(() => !!props.payload?.meta?.menu_dark_background);
const menuLogo = computed(() => {
    const id = props.payload?.meta?.logo_asset_id;
    return id ? assetMap.value[id] || '' : '';
});
const hasTopNav = computed(() => menuItems.value.length > 0 || !!menuLogo.value);

const assetMap = computed(() => {
    const assets = props.payload?.assets ?? [];

    return assets.reduce((acc, asset) => {
        const id = asset?.id || asset?.asset_id;
        if (!id) return acc;

        const stored = asset?.stored_path ? `/storage/${asset.stored_path}` : '';
        const original = asset?.original_url || '';
        acc[id] = stored || original || '';
        return acc;
    }, {});
});

const heroImage = computed(() => {
    const id = props.payload?.hero?.image_asset_id;
    return id ? assetMap.value[id] || '' : '';
});
const primaryColor = computed(() =>
    props.payload?.theme?.colors?.primary
    || props.payload?.meta?.primary_color
    || '#22d3ee'
);
const heroCtas = computed(() => {
    const ctas = props.payload?.hero?.ctas;
    if (Array.isArray(ctas) && ctas.length) {
        return ctas;
    }

    return [];
});
const showCenteredHeroCta = computed(() => !showHeroImage.value || isHeroBackground.value);

const showHeroImage = computed(() => {
    if (heroLayout.value === 'text') return false;
    if (heroLayout.value === 'image') return true;
    return !!heroImage.value;
});

const isHeroBackground = computed(() => heroDisplayMode.value === 'background' && !!heroImage.value);
const blocks = computed(() => props.payload?.blocks || []);
const showCookieBanner = ref(true);

const blockImage = (block) => {
    const id = block?.image_asset_id;
    return id ? assetMap.value[id] || '' : '';
};
const sectionBorderClass = computed(() => (isDark.value ? 'border-slate-800' : 'border-slate-200/30'));
const isStandardContentBlock = (block) => {
    const type = String(block?.type || 'richtext');
    return type !== 'ecommerce' && !!blockImage(block);
};
const layoutMeta = computed(() => {
    const meta = {};
    let pairId = 0;

    for (let i = 0; i < blocks.value.length; i++) {
        const current = blocks.value[i];
        const next = blocks.value[i + 1];

        if (isStandardContentBlock(current) && isStandardContentBlock(next)) {
            const bg = sectionClass(i + 1);
            meta[i] = { paired: true, reverse: false, bgClass: bg, pairId };
            meta[i + 1] = { paired: true, reverse: true, bgClass: bg, pairId };
            pairId++;
            i++;
            continue;
        }

        meta[i] = { paired: false, reverse: false, bgClass: sectionClass(i + 1), pairId: null };
    }

    return meta;
});
const galleryStyle = (block) => {
    const count = Math.max(1, Math.min(8, (block?.items || []).length));
    return {
        gridTemplateColumns: `repeat(${count}, 240px)`,
        justifyContent: 'center',
    };
};

const sectionClass = (index) => {
    if (isDark.value) {
        const darkPalette = ['bg-slate-950', 'bg-slate-900', 'bg-slate-800', 'bg-slate-900/90'];
        return darkPalette[index % darkPalette.length];
    }

    const lightPalette = ['bg-white', 'bg-slate-100', 'bg-cyan-50', 'bg-indigo-50', 'bg-amber-50'];
    return lightPalette[index % lightPalette.length];
};
const blockBgClass = (index) => {
    const block = blocks.value[index];
    if (!block) {
        return sectionClass(index + 1);
    }

    if (block?.type === 'ecommerce') {
        if (block?.is_gallery && isDark.value) {
            return 'bg-slate-900 text-slate-100';
        }
        return 'bg-white text-slate-900';
    }

    if (block?.type === 'form') {
        return isDark.value ? 'bg-slate-900 text-slate-100' : 'bg-slate-100 text-slate-900';
    }

    if (block?.type === 'cta' && block?.belongs_to_previous) {
        for (let i = index - 1; i >= 0; i--) {
            const prev = blocks.value[i];
            if (!prev) continue;

            if (prev?.type === 'ecommerce') {
                if (prev?.is_gallery && isDark.value) {
                    return 'bg-slate-900 text-slate-100';
                }
                return 'bg-white text-slate-900';
            }

            if (prev?.type === 'cta' && prev?.belongs_to_previous) {
                continue;
            }

            return layoutMeta.value[i]?.bgClass || sectionClass(i + 1);
        }

        return sectionClass(0);
    }

    return layoutMeta.value[index]?.bgClass || sectionClass(index + 1);
};

const sectionPaddingClass = (block) =>
    block?.type === 'cta' && block?.belongs_to_previous
        ? 'pt-0 pb-24'
        : 'py-24';

const sectionBorderForBlock = (block) =>
    block?.type === 'cta' && block?.belongs_to_previous
        ? 'border-transparent'
        : sectionBorderClass.value;
const contentWidthPercent = (block) => {
    const direct = Number(block?.content_width_percent);
    if (Number.isFinite(direct)) {
        return Math.max(0, Math.min(100, direct));
    }

    // Backward compatibility with old px-based field.
    const legacy = Number(block?.text_max_width);
    if (Number.isFinite(legacy)) {
        return Math.max(0, Math.min(100, Math.round((legacy / 1312) * 100)));
    }

    return 100;
};
const contentBlockStyle = (block) => ({
    width: '100%',
    maxWidth: `calc(82rem * ${contentWidthPercent(block)} / 100)`,
});

const escapeHtml = (value) =>
    String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
const listIconSvg = '<svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="p2p-li-icon-fallback"><path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.2 7.26a1 1 0 0 1-1.42-.005L3.3 9.148a1 1 0 1 1 1.4-1.43l4.08 3.996 6.51-6.418a1 1 0 0 1 1.414-.006Z" clip-rule="evenodd"/></svg>';
const listIconHtml = `<span class="p2p-li-icon-wrap">${listIconSvg}<img src="/images/li-check.png" alt="" class="p2p-li-icon-img" onload="this.style.display='block'; this.previousElementSibling.style.display='none';" onerror="this.style.display='none';"></span>`;

const sanitizeSectionHtml = (value) => {
    const parser = new DOMParser();
    const doc = parser.parseFromString(`<div>${String(value || '')}</div>`, 'text/html');
    const root = doc.body.firstElementChild;
    if (!root) return '';

    const serialize = (node) => {
        if (node.nodeType === Node.TEXT_NODE) {
            return escapeHtml(node.textContent || '').replace(/\n/g, '<br>');
        }

        if (node.nodeType !== Node.ELEMENT_NODE) {
            return '';
        }

        const tag = node.tagName.toLowerCase();
        const inner = Array.from(node.childNodes || []).map(serialize).join('');

        if (tag === 'blockquote') {
            return `<blockquote class="p2p-quote">${inner}</blockquote>`;
        }

        if (tag === 'ul') {
            return `<ul class="p2p-ul">${inner}</ul>`;
        }

        if (tag === 'li') {
            return `<li class="p2p-li">${listIconHtml}<span>${inner}</span></li>`;
        }

        return inner;
    };

    return Array.from(root.childNodes || []).map(serialize).join('');
};

const blockBodyHtml = (block) => sanitizeSectionHtml(block?.body || '');
const ecommerceProductMeta = (itemIndex) => {
    const names = [
        'CBD Premium Oil',
        'Pack Relax + Sleep',
        'Extracto Natural 10%',
        'Kit Bienestar Daily',
        'CBD Essentials Pro',
        'Formula Balance 360',
        'Drops Recovery Max',
        'Linea Calm Boost',
    ];
    const offers = [
        'Oferta limitada',
        'Top ventas',
        'Envio 24h',
        'Nuevo',
        'Solo online',
        'Recomendado',
    ];
    const base = 19 + ((itemIndex * 7) % 42);
    const discount = 8 + ((itemIndex * 5) % 28);
    const oldPrice = Number((base * (1 + discount / 100)).toFixed(2));

    return {
        name: names[itemIndex % names.length],
        offer: offers[itemIndex % offers.length],
        price: base.toFixed(2),
        oldPrice: oldPrice.toFixed(2),
        discount,
    };
};
const blogPosts = [
    {
        title: 'FixPulse: el "PageSpeed que te arregla la web"',
        excerpt: 'Hay herramientas que te dicen lo que esta mal y herramientas que te ayudan a arreglarlo. FixPulse nace justo de esa frustracion.',
        image: 'https://panel.exitus.es/storage/blog/posts/01KHTWNTW8G5B8CEE41Q2DD24C.webp',
        href: 'https://exitus.es/media/fixpulse-el-pagespeed-que-te-arregla-la-web',
        author: 'Gabriel Rese',
        authorImage: 'https://panel.exitus.es/storage/blog/authors/01KDQMP7B1P5AKTEF26YKA2SFC.jpg',
        date: 'May 23, 2025',
    },
    {
        title: 'Artefactos de Claude: que son y como usarlos para crear aplicaciones web',
        excerpt: 'Los artefactos son una de las funciones que hacen a Claude una IA diferente y mas util.',
        image: 'https://panel.exitus.es/storage/blog/posts/01KHTTTV96HTHT5YMT6MDNNKVR.webp',
        href: 'https://exitus.es/media/artefactos-de-claude-que-son-y-como-usarlos-para-crear-aplicaciones-web-dentro-de-la-inteligencia-artificial',
        author: 'Equipo Exitus',
        authorImage: 'https://panel.exitus.es/storage/blog/authors/01KDWHVCB1G9PQFMXDTQTT64YP.png',
        date: 'Feb 19, 2026',
    },
    {
        title: 'Por que depender de un mal gestor cuando puedes tener el control total',
        excerpt: 'La tecnologia bien aplicada no solo automatiza tareas, tambien devuelve la tranquilidad y libertad.',
        image: 'https://panel.exitus.es/storage/blog/posts/01KEEZ9B0J7H76YTPZ7DR52YGM.webp',
        href: 'https://exitus.es/media/por-que-depender-de-un-mal-gestor-cuando-puedes-tener-el-control-total',
        author: 'Gabriel Rese',
        authorImage: 'https://panel.exitus.es/storage/blog/authors/01KDQMP7B1P5AKTEF26YKA2SFC.jpg',
        date: 'Jan 08, 2026',
    },
    {
        title: 'Desacoplando el blog del core eCommerce PrestaShop/Filament',
        excerpt: 'Como escalar una estrategia de contenidos sin comprometer la seguridad de un eCommerce.',
        image: 'https://panel.exitus.es/storage/blog/posts/01KDWN2Y134C9JK6J3Q4Q9VKX2.JPG',
        href: 'https://exitus.es/media/desacoplando-blog-del-core-ecommerce-prestashopfilament',
        author: 'Gabriel Rese',
        authorImage: 'https://panel.exitus.es/storage/blog/authors/01KDQMP7B1P5AKTEF26YKA2SFC.jpg',
        date: 'Jan 01, 2026',
    },
];
const isProductsMenuItem = (item) => String(item || '').trim().toLowerCase() === 'productos';
const megaMenuGroups = [
    {
        title: 'Flores CBD',
        items: ['Flores CBD Indoor al por mayor', 'Flores Green House', 'Flores Outdoor CBD', 'Hachis CBD al por mayor', 'Trim CBD'],
    },
    {
        title: 'Cosmetica CBD',
        items: ['Cremas de CBD al por mayor', 'Exfoliante facial', 'Serum facial CBD', 'Aceite de masaje corporal CBD'],
    },
    {
        title: 'Materias crudas',
        items: ['Biomasa de canamo', 'Fibras de canamo', 'Pellets de canamo', 'Extractos', 'Destilados', 'Aislados', 'Terpenos'],
    },
    {
        title: 'Aceites y Vapers',
        items: ['Aceite CBD al por mayor', 'Aceites portadores', 'Opciones de embalaje', 'Sabores y aditivos', 'Baterias CCELL'],
    },
];
const megaMenuPromo = {
    image: '/images/submenu-products.svg',
    title: 'Catalogo mayorista CBD',
    body: 'Seleccionamos formatos listos para escalar tu distribucion: flor, extractos, cosmetica y soluciones private label en un solo proveedor.',
};
</script>

<template>
    <Head :title="payload?.meta?.page_title || 'Demo web'" />

    <main class="min-h-screen overflow-x-hidden pt-[96px]" :class="isDark ? 'bg-slate-950 text-slate-100' : 'bg-white text-slate-900'">
        <nav
            v-if="hasTopNav"
            class="fixed inset-x-0 top-0 z-50 h-[96px] border-b px-6"
            :class="menuDarkBackground ? 'border-slate-700 bg-black text-white' : 'border-slate-200 bg-white text-slate-900'"
        >
            <div v-if="menuLogo" class="absolute left-6 top-1/2 flex -translate-y-1/2 items-center">
                <img
                    :src="menuLogo"
                    alt="Logo corporativo"
                    class="max-h-[72px] w-auto object-contain"
                >
            </div>
            <div class="relative mx-auto flex h-full max-w-6xl items-center justify-center">
                <div class="flex items-center justify-center">
                    <ul class="flex items-center gap-10 text-sm font-bold uppercase tracking-wide">
                        <li v-for="(item, index) in menuItems" :key="`${item}-${index}`">
                            <div class="relative group">
                                <span class="inline-flex items-center gap-2">
                                    {{ item }}
                                    <svg v-if="isProductsMenuItem(item)" xmlns="http://www.w3.org/2000/svg" width="12px" fill="none" viewBox="0 0 13 12" class="navigation_dropdown-icon" style="transform: translate3d(0px, 0px, 0px) scale3d(1, 1, 1) rotateX(0deg) rotateY(0deg) rotateZ(0deg) skew(0deg, 0deg); transform-style: preserve-3d;">
                                        <g id="Avatar" class="Avatar">
                                            <g id="icon/angle-down" class="icon/angle-down">
                                                <path id="Vector" fill="currentColor" d="M11.615 4.19 7.296 8.289a.612.612 0 0 1-.469.212.68.68 0 0 1-.468-.188L2.04 4.191a.694.694 0 0 1-.026-.974.677.677 0 0 1 .964-.026l3.85 3.674 3.85-3.677a.677.677 0 0 1 .963.027.698.698 0 0 1-.026.976Z" class="Vector"></path>
                                            </g>
                                        </g>
                                    </svg>
                                </span>

                                <div
                                    v-if="isProductsMenuItem(item)"
                                    class="pointer-events-none absolute left-1/2 top-full z-[70] mt-3 w-[min(1100px,calc(100vw-3rem))] -translate-x-1/2 translate-y-2 opacity-0 transition duration-200 group-hover:pointer-events-auto group-hover:translate-y-0 group-hover:opacity-100"
                                >
                                    <div
                                        class="rounded-3xl border p-6 shadow-2xl"
                                        :class="menuDarkBackground ? 'border-slate-700 bg-slate-950 text-slate-100' : 'border-slate-200 bg-white text-slate-900'"
                                    >
                                        <div class="grid gap-6 lg:grid-cols-[1fr,320px]">
                                            <div class="grid gap-5 sm:grid-cols-2">
                                                <article
                                                    v-for="(group, groupIndex) in megaMenuGroups"
                                                    :key="`mega-group-${groupIndex}`"
                                                    class="rounded-2xl p-4 transition duration-200"
                                                    :class="menuDarkBackground ? 'bg-slate-900 hover:bg-slate-800' : 'bg-slate-50 hover:bg-slate-100'"
                                                >
                                                    <h3 class="text-xs font-black uppercase tracking-[0.16em]" :style="{ color: primaryColor }">
                                                        {{ group.title }}
                                                    </h3>
                                                    <ul class="mt-3 space-y-2 text-[13px] normal-case tracking-normal">
                                                        <li
                                                            v-for="(subItem, subIndex) in group.items"
                                                            :key="`mega-group-${groupIndex}-${subIndex}`"
                                                            class="leading-snug transition duration-200 hover:translate-x-0.5"
                                                        >
                                                            {{ subItem }}
                                                        </li>
                                                    </ul>
                                                </article>
                                            </div>

                                            <article
                                                class="flex h-full flex-col overflow-hidden rounded-2xl border"
                                                :class="menuDarkBackground ? 'border-slate-700 bg-slate-900' : 'border-slate-200 bg-slate-50'"
                                            >
                                                <div class="p-5">
                                                    <p class="text-xs font-black uppercase tracking-[0.16em]" :style="{ color: primaryColor }">Destacado</p>
                                                    <p class="mt-2 text-2xl font-black leading-tight">{{ megaMenuPromo.title }}</p>
                                                    <p class="mt-3 text-sm leading-relaxed normal-case tracking-normal" :class="menuDarkBackground ? 'text-slate-300' : 'text-slate-700'">
                                                        {{ megaMenuPromo.body }}
                                                    </p>
                                                </div>
                                                <div class="mt-auto p-5 pt-0">
                                                    <div class="overflow-hidden rounded-2xl border" :class="menuDarkBackground ? 'border-slate-700 bg-slate-950' : 'border-slate-200 bg-white'">
                                                        <img :src="megaMenuPromo.image" alt="Preview productos" class="h-48 w-full object-cover">
                                                    </div>
                                                </div>
                                            </article>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <section
            class="relative overflow-hidden border-t border-slate-800"
            :class="[sectionClass(0), isHeroBackground ? 'h-[600px] py-0' : 'py-24']"
        >
            <img
                v-if="isHeroBackground && heroImage"
                :src="heroImage"
                alt="Hero fondo"
                class="absolute inset-0 h-full w-full object-cover"
            >
            <div class="mx-auto max-w-6xl px-5 sm:px-8 lg:px-10" :class="isHeroBackground ? 'grid h-full place-items-center' : ''">
                <article
                    class="relative z-10 grid items-center gap-8 p-2"
                    :class="[
                        isHeroBackground ? 'w-full text-center' : '',
                        !isHeroBackground && showHeroImage ? 'lg:grid-cols-[1.1fr,0.9fr]' : 'w-full text-center',
                    ]"
                >
                    <div class="p-6" :class="!isHeroBackground && showHeroImage ? '' : 'w-full'">
                        <h1 class="text-4xl font-black leading-tight sm:text-5xl md:text-6xl">
                            {{ payload?.hero?.headline || 'Titulo principal' }}
                        </h1>
                        <p class="mt-4 whitespace-pre-line text-lg leading-relaxed" :class="isDark ? 'text-slate-200' : 'text-slate-800'">
                            {{ payload?.hero?.subheadline || 'Descripcion principal' }}
                        </p>
                        <div
                            v-if="heroCtas.length"
                            class="mt-6 flex flex-wrap gap-3"
                            :class="showCenteredHeroCta ? 'justify-center' : 'justify-start'"
                        >
                            <a
                                v-for="(cta, ctaIndex) in heroCtas"
                                :key="`hero-cta-${ctaIndex}`"
                                :href="cta?.href || '#contacto'"
                                class="rounded-full px-7 py-3 text-sm font-bold text-white"
                                :style="{ backgroundColor: primaryColor }"
                            >
                                {{ cta?.label || 'Contactar' }}
                            </a>
                        </div>
                    </div>

                    <div v-if="!isHeroBackground && showHeroImage" class="overflow-hidden rounded-2xl">
                        <img
                            v-if="heroImage"
                            :src="heroImage"
                            alt="Imagen hero"
                            class="h-[360px] w-full object-cover"
                        >
                        <div v-else class="grid h-[360px] place-items-center text-sm" :class="isDark ? 'bg-slate-900 text-slate-300' : 'bg-slate-50 text-slate-500'">
                            Sin imagen en hero
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <section
            v-for="(block, index) in blocks"
            :id="`sec-${index + 1}`"
            :key="block?.id || index"
            class="border-t"
            :class="[
                sectionBorderForBlock(block),
                sectionPaddingClass(block),
                blockBgClass(index),
            ]"
        >
            <div v-if="block?.type === 'ecommerce' && block?.is_gallery" class="relative left-1/2 right-1/2 -mx-[50vw] w-screen">
                <h2
                    class="mx-auto max-w-6xl px-5 text-center text-3xl font-black sm:px-8 sm:text-4xl lg:px-10"
                    :class="isDark ? 'text-slate-100' : 'text-slate-900'"
                >
                    {{ block?.title || `Seccion ${index + 1}` }}
                </h2>
                <div
                    v-if="block?.body"
                    class="p2p-rich mx-auto mt-3 max-w-6xl px-5 text-center text-base sm:px-8 lg:px-10"
                    :class="isDark ? 'text-slate-200' : 'text-slate-700'"
                    :style="{ '--p2p-primary': primaryColor }"
                    v-html="blockBodyHtml(block)"
                ></div>
                <div class="mx-auto mt-8 w-full px-8">
                    <div class="grid items-center justify-center gap-6" :style="galleryStyle(block)">
                        <article
                            v-for="(item, itemIndex) in block.items || []"
                            :key="item.id || itemIndex"
                            class="group"
                        >
                            <div class="overflow-hidden rounded-3xl shadow-xl transition duration-300 group-hover:-translate-y-1 group-hover:shadow-2xl">
                                <img
                                    v-if="blockImage(item)"
                                    :src="blockImage(item)"
                                    alt="Imagen galeria"
                                    class="h-[300px] w-[240px] object-cover transition duration-500 group-hover:scale-105"
                                >
                                <div v-else class="grid h-[300px] w-[240px] place-items-center bg-slate-700 text-sm text-white">
                                    Sin imagen
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </div>

            <div v-else-if="block?.type === 'ecommerce'" class="mx-auto max-w-6xl px-5 text-center sm:px-8 lg:px-10">
                <h2 class="text-3xl font-black text-slate-900 sm:text-4xl">{{ block?.title || `Seccion ${index + 1}` }}</h2>
                <p v-if="block?.body" class="mt-3 whitespace-pre-line text-base text-slate-700">{{ block.body }}</p>

                <div class="mt-8 grid grid-cols-4 gap-6">
                    <article
                        v-for="(item, itemIndex) in block.items || []"
                        :key="item.id || itemIndex"
                        class="rounded-2xl border border-slate-200 bg-white p-3 text-slate-900 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl"
                    >
                        <div class="mb-2 flex items-center justify-between">
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-700">
                                {{ ecommerceProductMeta(itemIndex).offer }}
                            </span>
                            <span class="text-[10px] font-bold text-rose-600">
                                -{{ ecommerceProductMeta(itemIndex).discount }}%
                            </span>
                        </div>
                        <img
                            v-if="blockImage(item)"
                            :src="blockImage(item)"
                            alt="Producto"
                            class="h-48 w-full rounded-xl object-cover"
                        >
                        <div v-else class="grid h-48 place-items-center rounded-xl bg-slate-200 text-sm text-slate-500">
                            Sin imagen
                        </div>
                        <p class="mt-3 text-sm font-black leading-tight">{{ ecommerceProductMeta(itemIndex).name }}</p>
                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-base font-black" :style="{ color: primaryColor }">{{ ecommerceProductMeta(itemIndex).price }} €</span>
                            <span class="text-xs text-slate-400 line-through">{{ ecommerceProductMeta(itemIndex).oldPrice }} €</span>
                        </div>
                        <p class="mt-1 text-[11px] font-semibold text-amber-600">Ultimas unidades en oferta</p>
                        <button
                            v-if="blockImage(item)"
                            class="mt-3 w-full rounded-full px-6 py-3 text-sm font-bold text-white"
                            :style="{ backgroundColor: primaryColor }">
                            Comprar
                        </button>
                    </article>
                </div>
            </div>

            <div v-else-if="block?.type === 'cta'" class="mx-auto max-w-6xl px-5 text-center sm:px-8 lg:px-10">
                <h2 v-if="block?.title" class="text-3xl font-black sm:text-4xl">{{ block.title }}</h2>
                <div
                    class="p2p-rich mx-auto max-w-4xl text-lg leading-relaxed"
                    :class="[block?.title ? 'mt-4' : 'mt-0', isDark ? 'text-slate-300' : 'text-slate-700']"
                    :style="{ '--p2p-primary': primaryColor }"
                    v-html="blockBodyHtml(block)"
                ></div>
                <div class="mt-8">
                    <a
                        :href="block?.ctas?.[0]?.href || '#'"
                        class="inline-flex rounded-full px-7 py-3 text-sm font-bold text-white"
                        :style="{ backgroundColor: primaryColor }"
                    >
                        {{ block?.ctas?.[0]?.label || 'Contactar' }}
                    </a>
                </div>
            </div>
            <div v-else-if="block?.type === 'form'" class="mx-auto grid max-w-6xl items-stretch gap-10 px-5 lg:grid-cols-[1.15fr,0.85fr] lg:px-10">
                <article class="self-center">
                    <p class="text-sm font-black uppercase tracking-[0.2em]" :class="isDark ? 'text-cyan-300' : 'text-cyan-700'">
                        Optimiza tus ingresos
                    </p>
                    <h2 class="mt-4 text-4xl font-black leading-tight sm:text-5xl">
                        !Solicita una demo y veras lo bien que funciona Exitus!
                    </h2>
                    <p class="mt-5 text-lg leading-relaxed" :class="isDark ? 'text-slate-300' : 'text-slate-700'">
                        Con nuestra red mundial de PSP locales puedes ahorrar costes innecesarios, mejorar tu tasa de aprobacion e impulsar tus ganancias.
                    </p>
                    <div class="mt-8 space-y-4">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 inline-flex h-10 w-10 items-center justify-center rounded-full bg-cyan-100 text-cyan-700">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor" aria-hidden="true">
                                    <path d="M3.75 5.25A2.25 2.25 0 0 0 1.5 7.5v9A2.25 2.25 0 0 0 3.75 18.75h16.5A2.25 2.25 0 0 0 22.5 16.5v-9a2.25 2.25 0 0 0-2.25-2.25H3.75Zm.53 1.5h15.44L12 12.29 4.28 6.75Zm-1.28 1.9 5.53 3.96L3 16.56V8.65Zm18 0v7.91l-5.53-3.95L21 8.65Zm-1.28 7.91-5.95-4.25-1.32.95a.75.75 0 0 1-.88 0l-1.32-.95-5.95 4.25h15.44Z"/>
                                </svg>
                            </span>
                            <div class="leading-tight">
                                <p class="text-sm font-black">Email</p>
                                <p class="mt-1 text-sm" :class="isDark ? 'text-slate-300' : 'text-slate-700'">hola@exitus.es</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 inline-flex h-10 w-10 items-center justify-center rounded-full bg-cyan-100 text-cyan-700">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor" aria-hidden="true">
                                    <path d="M6.62 2.25c.63 0 1.2.39 1.42.98l1.1 2.9a1.5 1.5 0 0 1-.32 1.57L7.43 9.1a13.5 13.5 0 0 0 7.47 7.47l1.4-1.39a1.5 1.5 0 0 1 1.57-.32l2.9 1.1c.59.22.98.79.98 1.42v3.37a1.5 1.5 0 0 1-1.62 1.5C10.64 21.58 2.42 13.36 2.25 3.87a1.5 1.5 0 0 1 1.5-1.62h2.87Z"/>
                                </svg>
                            </span>
                            <div class="leading-tight">
                                <p class="text-sm font-black">Telefono</p>
                                <p class="mt-1 text-sm" :class="isDark ? 'text-slate-300' : 'text-slate-700'">+ 34 687 483 746</p>
                            </div>
                        </div>
                    </div>
                </article>

                <div class="mx-auto w-full max-w-[440px] overflow-hidden rounded-3xl shadow-xl" :class="isDark ? 'bg-slate-900' : 'bg-white'">
                    <div class="px-6 py-5" :class="isDark ? 'bg-slate-900 text-slate-100' : 'bg-slate-100 text-slate-900'">
                        <p class="text-2xl font-black leading-tight">{{ block?.title || 'Solicitar demo' }}</p>
                        <p class="mt-2 text-sm">
                            {{ block?.body || 'Completa el formulario y te contactaremos con una propuesta adaptada a tu negocio.' }}
                        </p>
                    </div>

                    <form class="p-6">
                        <div class="grid gap-4">
                            <input type="text" placeholder="Nombre" class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-500">
                            <input type="email" placeholder="Correo corporativo" class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-500">
                            <input type="text" placeholder="Sitio web" class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-500">
                            <input type="text" placeholder="Tamano empresa" class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-500">
                            <input type="text" placeholder="Telefono" class="w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-500">
                            <button type="button" class="mt-2 inline-flex w-full justify-center rounded-full px-7 py-3 text-sm font-bold text-white" :style="{ backgroundColor: primaryColor }">
                                Enviar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div
                v-else
                class="mx-auto max-w-6xl items-start gap-[50px] px-5 sm:px-8 lg:px-10"
                :class="[
                    blockImage(block) ? 'grid lg:grid-cols-[1.1fr,0.9fr]' : 'block text-center',
                    layoutMeta[index]?.reverse ? 'lg:[&>article]:order-2 lg:[&>div]:order-1' : '',
                ]"
                :style="contentBlockStyle(block)"
            >
                <article>
                    <h2 class="text-3xl font-black sm:text-4xl">{{ block?.title || `Seccion ${index + 1}` }}</h2>
                    <div
                        class="p2p-rich mt-4 text-lg leading-relaxed"
                        :class="[
                            isDark ? 'text-slate-300' : 'text-slate-700',
                            blockImage(block) ? '' : 'mx-auto w-full',
                        ]"
                        :style="{ '--p2p-primary': primaryColor }"
                        v-html="blockBodyHtml(block)"
                    >
                    </div>
                </article>

                <div v-if="blockImage(block)" class="self-start overflow-hidden rounded-2xl">
                    <img :src="blockImage(block)" alt="Imagen seccion" class="h-auto w-full object-cover">
                </div>
            </div>
        </section>

        <section class="border-t py-24" :class="[sectionBorderClass, sectionClass(blocks.length + 2)]">
            <div class="mx-auto max-w-6xl px-5 text-center sm:px-8 lg:px-10">
                <h2 class="text-4xl font-black leading-tight sm:text-5xl">
                    !Descarga la aplicacion hoy y comienza a hacer realidad tus deseos!
                </h2>
                <p class="mx-auto mt-6 max-w-4xl text-lg leading-relaxed" :class="isDark ? 'text-slate-300' : 'text-slate-700'">
                    Mantenete inspirado y organizado con Wisher. Crea tu tablero de suenos personal, guarda tu lista de deseos y haz seguimiento de cada articulo, desde lo esencial hasta grandes suenos e ideas de regalo perfectas.
                </p>
                <div class="mt-8 flex items-center justify-center gap-4">
                    <a
                        href="#"
                        class="rounded-full px-7 py-3 text-sm font-bold text-white"
                        :style="{ backgroundColor: primaryColor }"
                    >
                        Hablamos 15 minutos
                    </a>
                    <a
                        href="#"
                        class="rounded-full border px-7 py-3 text-sm font-bold"
                        :style="{ borderColor: primaryColor, color: primaryColor, backgroundColor: 'transparent' }"
                    >
                        hola@exitus.es
                    </a>
                </div>
            </div>
        </section>

        <section class="border-t py-24" :class="[sectionBorderClass, sectionClass(blocks.length + 3)]">
            <div class="mx-auto max-w-6xl px-5 sm:px-8 lg:px-10">
                <div class="mb-10 text-center">
                    <p class="text-xs font-black uppercase tracking-[0.2em]" :class="isDark ? 'text-cyan-300' : 'text-cyan-700'">Blog</p>
                    <h2 class="mt-3 text-4xl font-black leading-tight sm:text-5xl">Ultimos articulos</h2>
                </div>

                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                    <a
                        v-for="(post, postIndex) in blogPosts"
                        :key="`blog-${postIndex}`"
                        :href="post.href"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="group overflow-hidden rounded-2xl border shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-2xl"
                        :class="isDark ? 'border-slate-800 bg-slate-900' : 'border-slate-200 bg-white'"
                    >
                        <div class="overflow-hidden">
                            <img :src="post.image" :alt="post.title" class="h-48 w-full object-cover transition duration-500 group-hover:scale-105">
                        </div>
                        <div class="p-4">
                            <p class="text-xs font-bold uppercase tracking-wide" :class="isDark ? 'text-cyan-300' : 'text-cyan-700'">{{ post.date }}</p>
                            <h3 class="mt-2 text-lg font-black leading-tight transition duration-300 group-hover:text-cyan-500">{{ post.title }}</h3>
                            <p class="mt-3 text-sm leading-relaxed" :class="isDark ? 'text-slate-300' : 'text-slate-600'">{{ post.excerpt }}</p>
                            <div class="mt-5 flex items-center gap-3">
                                <img :src="post.authorImage" :alt="post.author" class="h-10 w-10 rounded-full object-cover">
                                <div class="leading-tight">
                                    <p class="text-sm font-bold">{{ post.author }}</p>
                                    <p class="text-xs" :class="isDark ? 'text-slate-400' : 'text-slate-500'">{{ post.date }}</p>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="mt-8 text-left">
                    <a
                        href="https://exitus.es/media"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-sm font-bold underline underline-offset-4"
                        :class="isDark ? 'text-cyan-300 hover:text-cyan-200' : 'text-cyan-700 hover:text-cyan-600'"
                    >
                        Ver mas post
                    </a>
                </div>
            </div>
        </section>

        <a
            href="https://wa.me/34687483746"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="WhatsApp"
            class="fixed bottom-6 left-6 z-[60] inline-flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-2xl hover:scale-105"
        >
            <svg viewBox="0 0 32 32" class="h-7 w-7 fill-current" aria-hidden="true">
                <path d="M19.11 17.33c-.26-.13-1.53-.75-1.77-.83-.24-.09-.41-.13-.59.13-.17.26-.67.83-.82 1-.15.17-.3.2-.56.07-.26-.13-1.09-.4-2.08-1.29-.76-.67-1.27-1.5-1.42-1.76-.15-.26-.02-.4.11-.53.12-.12.26-.3.39-.45.13-.15.17-.26.26-.43.09-.17.04-.32-.02-.45-.07-.13-.59-1.42-.81-1.95-.21-.5-.43-.43-.59-.43h-.5c-.17 0-.45.07-.69.32-.24.26-.9.88-.9 2.15 0 1.27.92 2.5 1.05 2.67.13.17 1.8 2.74 4.36 3.84.61.26 1.09.42 1.46.54.61.19 1.17.16 1.61.1.49-.07 1.53-.63 1.75-1.24.22-.61.22-1.14.15-1.24-.06-.1-.24-.16-.5-.29z"/>
                <path d="M27.16 4.82A15.83 15.83 0 0 0 16 0C7.16 0 .01 7.16.01 15.99c0 2.82.74 5.58 2.14 8.01L0 32l8.2-2.11a15.96 15.96 0 0 0 7.8 2.01h.01c8.83 0 15.99-7.16 15.99-15.99 0-4.27-1.66-8.29-4.84-11.09zM16 29.17h-.01a13.3 13.3 0 0 1-6.78-1.86l-.48-.28-4.87 1.25 1.3-4.74-.31-.49a13.25 13.25 0 0 1-2.03-7.06C2.82 8.62 8.63 2.82 16 2.82c3.54 0 6.86 1.38 9.36 3.88 2.5 2.5 3.88 5.82 3.88 9.36 0 7.37-5.81 13.11-13.24 13.11z"/>
            </svg>
        </a>

        <aside
            v-if="showCookieBanner"
            class="fixed bottom-6 right-6 z-[60] w-[340px] rounded-2xl border p-4 shadow-2xl"
            :class="isDark ? 'border-slate-700 bg-slate-900 text-slate-100' : 'border-slate-200 bg-white text-slate-900'"
        >
            <button
                type="button"
                aria-label="Cerrar aviso de cookies"
                class="absolute right-3 top-3 inline-flex h-6 w-6 items-center justify-center rounded-full text-xs"
                :class="isDark ? 'bg-slate-800 text-slate-300 hover:bg-slate-700' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                @click="showCookieBanner = false"
            >
                ×
            </button>
            <p class="pr-8 text-sm font-bold">Cookies</p>
            <p class="mt-2 text-xs leading-relaxed" :class="isDark ? 'text-slate-300' : 'text-slate-600'">
                Usamos cookies para mejorar la experiencia de esta demo. Es un aviso visual y no guarda ninguna preferencia.
            </p>
        </aside>

        <footer class="border-t border-slate-800 bg-slate-900 py-14 text-slate-200">
            <div class="mx-auto grid max-w-6xl gap-8 px-5 sm:px-8 md:grid-cols-2 lg:grid-cols-4 lg:px-10">
                <article>
                    <div class="flex items-start gap-5">
                        <img
                            src="https://cdn.prod.website-files.com/6256799c3b49378c9309d264/67936173c02c864264f791fc_Illustration-51.avif"
                            alt="Telefono"
                            class="h-12 w-12 object-cover"
                        >
                        <div>
                            <h3 class="text-lg font-black">Telefono</h3>
                            <p class="mt-3 text-sm leading-relaxed">Nuestros asesores estan disponibles de lunes a viernes, entre las 9 y las 18 h.</p>
                            <p class="mt-3 text-sm font-bold">+34 687 483 746</p>
                        </div>
                    </div>
                </article>

                <article>
                    <div class="flex items-start gap-5">
                        <img
                            src="https://cdn.prod.website-files.com/6256799c3b49378c9309d264/6793617389bc69a5937eb436_Illustration-54.avif"
                            alt="Email"
                            class="h-12 w-12 object-cover"
                        >
                        <div>
                            <h3 class="text-lg font-black">Email</h3>
                            <p class="mt-3 text-sm leading-relaxed">Mandanos un correo y te responderemos enseguida.</p>
                            <p class="mt-3 text-sm font-bold">hola@exitus.es</p>
                        </div>
                    </div>
                </article>

                <article>
                    <div class="flex items-start gap-5">
                        <img
                            src="https://cdn.prod.website-files.com/6256799c3b49378c9309d264/6793617329c38f4340f42402_Illustration-53.avif"
                            alt="WhatsApp"
                            class="h-12 w-12 object-cover"
                        >
                        <div>
                            <h3 class="text-lg font-black">WhatsApp</h3>
                            <p class="mt-3 text-sm leading-relaxed">Respondemos a todas tus preguntas de lunes a viernes, de 9 a 18 h.</p>
                            <p class="mt-3 text-sm font-bold">Escribenos</p>
                        </div>
                    </div>
                </article>

                <article>
                    <div class="flex items-start gap-5">
                        <img
                            src="https://cdn.prod.website-files.com/6256799c3b49378c9309d264/67936173099eef75f4763188_Illustration-52.avif"
                            alt="Siniestros"
                            class="h-12 w-12 object-cover"
                        >
                        <div>
                            <h3 class="text-lg font-black">Siniestros</h3>
                            <p class="mt-3 text-sm leading-relaxed">Nuestros expertos estan disponibles para gestionar cualquier incidente.</p>
                            <p class="mt-3 text-sm font-bold">Hablar con un experto</p>
                        </div>
                    </div>
                </article>
            </div>

            <div class="mx-auto mt-10 max-w-6xl border-t border-slate-800 px-5 pt-6 sm:px-8 lg:px-10">
                <div class="flex flex-wrap items-center justify-center gap-5 text-xs font-semibold uppercase tracking-wide">
                    <span>© {{ new Date().getFullYear() }} gabiirese</span>
                    <span>Security</span>
                    <span>Terms of Use</span>
                    <span>Privacy Policy</span>
                    <span>Cookie Settings</span>
                    <span>Accessibility Statement</span>
                    <span>Contact Us</span>
                    <span>Modern Slavery Statement</span>
                </div>
            </div>
        </footer>
    </main>
</template>

<style scoped>
.p2p-rich :deep(blockquote.p2p-quote) {
    margin-top: 1rem;
    margin-bottom: 1rem;
    border-left: 4px solid var(--p2p-primary, #22d3ee);
    padding-left: 1rem;
    padding-top: 0.75rem;
    padding-right: 1rem;
    padding-bottom: 0.75rem;
    border-radius: 0.75rem;
    background-color: color-mix(in srgb, var(--p2p-primary, #22d3ee) 18%, transparent);
    font-style: italic;
}
</style>
