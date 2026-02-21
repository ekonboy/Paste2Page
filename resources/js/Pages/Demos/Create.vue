<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const newSection = () => ({
    type: 'content',
    title: '',
    body: '',
    content_width_percent: 100,
    button_text: '',
    belongs_to_previous: false,
    image_mode: 'none',
    image_asset_id: '',
    is_gallery: false,
    ecommerce_image_ids: [],
});

const uiTheme = ref('dark');

const form = reactive({
    source_url: '',
    menu_text: '',
    menu_logo_asset_id: '',
    menu_dark_background: false,
    theme_mode: 'dark',
    hero: {
        headline: '',
        subheadline: '',
        enable_cta: false,
        cta_text: '',
        image_mode: 'none',
        image_asset_id: '',
    },
    sections: [newSection()],
});

const loading = ref(false);
const detectingImages = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const detectedAssets = ref([]);
const generatedDemo = ref(null);
const buttonColor = ref('#22d3ee');
const copiedShare = ref(false);
const loadingMock = ref(false);

const canChooseHeroImage = computed(() => ['select', 'background_select'].includes(form.hero.image_mode));
const isUiDark = computed(() => uiTheme.value === 'dark');
const shareUrl = computed(() => generatedDemo.value?.share_url || '');
const hasDemo = computed(() => !!generatedDemo.value?.token);
const iaResponseValid = computed(() => {
    const status = String(generatedDemo.value?.status || '');
    return status === 'ok' || status === 'partial';
});

const shellClass = computed(() =>
    isUiDark.value ? 'bg-slate-950 text-slate-100' : 'bg-slate-100 text-slate-900'
);
const panelClass = computed(() =>
    isUiDark.value ? 'bg-slate-900' : 'bg-white'
);
const fieldClass = computed(() =>
    'w-full rounded-xl border-0 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:ring-cyan-500'
);

const assetSrc = (asset) => {
    if (!asset) return '';
    return asset.stored_path ? `/storage/${asset.stored_path}` : (asset.original_url || '');
};

const selectedHeroAsset = computed(() =>
    detectedAssets.value.find((asset) => asset.id === form.hero.image_asset_id) || null
);
const selectedLogoAsset = computed(() =>
    detectedAssets.value.find((asset) => asset.id === form.menu_logo_asset_id) || null
);

const addSection = () => {
    form.sections.push(newSection());
};

const resetForNewDemo = () => {
    form.source_url = '';
    form.menu_text = '';
    form.menu_logo_asset_id = '';
    form.menu_dark_background = false;
    form.hero.headline = '';
    form.hero.subheadline = '';
    form.hero.enable_cta = false;
    form.hero.cta_text = '';
    form.hero.image_mode = 'none';
    form.hero.image_asset_id = '';
    form.sections = [newSection()];
    detectedAssets.value = [];
    generatedDemo.value = null;
    successMessage.value = '';
    errorMessage.value = '';
    buttonColor.value = '#22d3ee';
};

const normalizeUrl = (url) => {
    const trimmed = String(url || '').trim();
    if (!trimmed) return '';
    if (/^https?:\/\//i.test(trimmed)) return trimmed;
    return `https://${trimmed}`;
};

const detectImages = async () => {
    const sourceUrl = normalizeUrl(form.source_url);
    if (!sourceUrl) {
        errorMessage.value = 'Indica una URL para detectar imagenes.';
        return;
    }

    detectingImages.value = true;
    errorMessage.value = '';

    try {
        const { data } = await window.axios.post('/api/import/detect-images', {
            source_url: sourceUrl,
        });

        detectedAssets.value = Array.isArray(data?.assets) ? data.assets : [];

        if (detectedAssets.value.length === 0) {
            errorMessage.value = 'No se detectaron imagenes en esa URL.';
        } else {
            form.source_url = sourceUrl;
        }
    } catch (error) {
        errorMessage.value = error?.response?.data?.message ?? 'No se pudieron detectar imagenes.';
    } finally {
        detectingImages.value = false;
    }
};

const toggleEcommerceAsset = (section, assetId) => {
    const idx = section.ecommerce_image_ids.indexOf(assetId);
    if (idx >= 0) {
        section.ecommerce_image_ids.splice(idx, 1);
        return;
    }

    if (section.ecommerce_image_ids.length >= 8) {
        return;
    }

    section.ecommerce_image_ids.push(assetId);
};

const applyButtonColor = async () => {
    if (!generatedDemo.value?.token) {
        return;
    }

    try {
        await window.axios.patch(`/api/demos/${generatedDemo.value.token}/quick-edit`, {
            primary_color: buttonColor.value,
        });
        successMessage.value = 'Color de botones actualizado.';
    } catch (error) {
        errorMessage.value = error?.response?.data?.message ?? 'No se pudo actualizar el color.';
    }
};

const saveTweaks = async () => {
    if (!generatedDemo.value?.token) {
        errorMessage.value = 'Primero genera la demo.';
        return;
    }

    try {
        await window.axios.patch(`/api/demos/${generatedDemo.value.token}/quick-edit`, {
            primary_color: buttonColor.value,
            theme_mode: form.theme_mode,
        });
        successMessage.value = 'Retoques guardados.';
    } catch (error) {
        errorMessage.value = error?.response?.data?.message ?? 'No se pudieron guardar los retoques.';
    }
};

const copyShareUrl = async () => {
    if (!shareUrl.value) {
        return;
    }

    try {
        await navigator.clipboard.writeText(shareUrl.value);
        copiedShare.value = true;
        setTimeout(() => {
            copiedShare.value = false;
        }, 1500);
    } catch {
        errorMessage.value = 'No se pudo copiar el enlace.';
    }
};

const submit = async () => {
    loading.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const payload = JSON.parse(JSON.stringify(form));
        if (payload?.hero?.image_asset_id) {
            if (!['select', 'background_select'].includes(payload.hero.image_mode)) {
                payload.hero.image_mode = 'select';
            }
        }

        payload.sections = (payload.sections || []).map((section) => {
            if (section?.type === 'content' && section?.image_asset_id) {
                return {
                    ...section,
                    image_mode: 'select',
                };
            }
            return section;
        });

        const { data } = await window.axios.post('/api/import', payload);
        if (data?.demo?.share_url) {
            generatedDemo.value = data.demo;
            buttonColor.value = data?.payload?.theme?.colors?.primary || '#22d3ee';
            successMessage.value = 'Demo creada. Ya puedes abrir la web publica.';
            return;
        }

        errorMessage.value = 'La importacion termino sin enlace de preview.';
    } catch (error) {
        errorMessage.value = error?.response?.data?.message ?? 'No se pudo generar la demo.';
    } finally {
        loading.value = false;
    }
};

const loadMockContent = async () => {
    loadingMock.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const fallbackUrl = 'https://thehempnetwork.org/';
        const mockUrl = normalizeUrl(form.source_url) || fallbackUrl;
        form.source_url = mockUrl;
        form.menu_text = 'Productos\nServicios\nIndustrias\nEmpresa\nBlog\nContacto';
        form.theme_mode = 'dark';
        form.hero.headline = 'CBD AL POR MAYOR';
        form.hero.subheadline = 'Distribuidores y Mayoristas de CBD. Venta de Canamo Industrial.\n\nLideres de la industria verde.\n\nDe una sola planta, miles de usos y beneficios. De una sola empresa, miles de soluciones para su negocio.';
        form.hero.enable_cta = true;
        form.hero.cta_text = 'Contacta con nosotros';
        form.hero.image_mode = 'none';
        form.hero.image_asset_id = '';

        if (!Array.isArray(detectedAssets.value) || detectedAssets.value.length === 0) {
            const response = await window.axios.post('/api/import/detect-images', {
                source_url: mockUrl,
            });
            detectedAssets.value = Array.isArray(response?.data?.assets) ? response.data.assets : [];
        }

        const firstAssetId = detectedAssets.value[0]?.id || '';
        const ecommerceIds = detectedAssets.value.slice(0, 6).map((asset) => asset.id);

        const longBody = 'Si prefiere llenar o embalar usted mismo su mercancia, tambien podemos suministrarle nuestros productos de CBD a granel. Ya sean aislados (como el CBD, CBG o CBN), extractos (aceite crudo), destilados, aceites de CBD en envases mas grandes, CBD soluble en agua o sabores.\n\nQuiere producir sus propios productos o bien prefiere distribuir marcas ya conocidas? Sea como sea, cuente con nosotros. Le ofrecemos cualquier tipo de materia prima para la produccion de aceites cannabinoides y otros muchos productos de canamo a un precio optimo, gracias a una amplia red de proveedores y adaptandonos a las cantidades de compra que necesite.\n\n<blockquote>Si por el contrario desea que lo hagamos nosotros, nos ocuparemos de llenar la mercancia en la cantidad necesaria. Podemos ofrecerle cualquier dosis de cannabinoides posible, por lo que no dude en ponerse en contacto con nosotros para obtener una oferta individual que se adapte a sus necesidades.</blockquote>';

        const baseSections = [
            {
                ...newSection(),
                type: 'content',
                title: 'Materia prima y suministro integral',
                body: 'Quiere producir sus propios productos o bien prefiere distribuir marcas ya conocidas? Sea como sea, cuente con nosotros. Le ofrecemos cualquier tipo de materia prima para la produccion de aceites cannabinoides y otros muchos productos de canamo a un precio optimo, gracias a una amplia red de proveedores y adaptandonos a las cantidades de compra que necesite. Nos adaptamos a sus exigencias respecto a la calidad, origen y certificaciones.',
                image_mode: firstAssetId ? 'select' : 'none',
                image_asset_id: firstAssetId,
            },
            {
                ...newSection(),
                type: 'content',
                title: 'CBD a granel y soluciones flexibles',
                body: longBody,
                image_mode: detectedAssets.value[1]?.id ? 'select' : 'none',
                image_asset_id: detectedAssets.value[1]?.id || '',
            },
        ];

        if (ecommerceIds.length >= 4) {
            baseSections.push({
                ...newSection(),
                type: 'ecommerce',
                title: 'Catalogo mayorista CBD',
                body: 'Seleccion de productos para ecommerce y venta al por mayor.',
                is_gallery: true,
                ecommerce_image_ids: ecommerceIds,
            });
        }

        baseSections.push({
            ...newSection(),
            type: 'form',
        });

        baseSections.push({
            ...newSection(),
            type: 'cta',
            title: '',
            body: 'Hablemos de su distribucion y de como aumentar su margen comercial desde esta misma semana.',
            button_text: 'Solicitar llamada',
            belongs_to_previous: true,
        });

        form.sections = baseSections;
        successMessage.value = 'Contenido ficticio cargado. Revisa y genera la demo.';
    } catch (error) {
        errorMessage.value = error?.response?.data?.message ?? 'No se pudo cargar el contenido ficticio.';
    } finally {
        loadingMock.value = false;
    }
};
</script>

<template>
    <Head title="Nueva demo" />

    <main class="min-h-screen px-6 py-14" :class="shellClass">
        <div class="fixed left-[calc(1.5rem+18rem+1rem)] top-5 z-50 w-[360px] space-y-2">
            <p v-if="errorMessage" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white shadow-lg">
                {{ errorMessage }}
            </p>
            <p v-if="successMessage" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white shadow-lg">
                {{ successMessage }}
            </p>
        </div>

        <aside class="fixed left-6 top-5 z-40 w-72 rounded-2xl p-4 shadow-2xl" :class="panelClass">
            <p class="text-xs font-bold uppercase tracking-[0.2em]" :class="isUiDark ? 'text-cyan-300' : 'text-cyan-700'">Controles</p>

            <div class="mt-4 space-y-3">
                <button
                    type="button"
                    class="w-full rounded-xl bg-violet-700 px-4 py-2 text-left text-sm font-bold text-white hover:bg-violet-600 disabled:opacity-60"
                    :disabled="loadingMock"
                    @click="loadMockContent"
                >
                    {{ loadingMock ? 'Cargando...' : 'Cargar contenido ficticio' }}
                </button>

                <button
                    type="button"
                    class="w-full rounded-xl bg-slate-700 px-4 py-2 text-left text-sm font-bold text-white hover:bg-slate-600"
                    @click="uiTheme = uiTheme === 'dark' ? 'light' : 'dark'"
                >
                    Pantalla: {{ uiTheme === 'dark' ? 'Oscura' : 'Clara' }}
                </button>

                <label class="block text-xs font-semibold uppercase tracking-wide" :class="isUiDark ? 'text-slate-300' : 'text-slate-600'">
                    Tema demo
                </label>
                <select v-model="form.theme_mode" class="w-full rounded-xl border-0 bg-white text-sm text-slate-900 focus:ring-cyan-500">
                    <option value="dark">Oscuro</option>
                    <option value="light">Claro</option>
                </select>

                <button
                    type="button"
                    class="w-full rounded-xl bg-blue-700 px-4 py-2 text-left text-sm font-bold text-white hover:bg-blue-600"
                    @click="addSection"
                >
                    Anadir seccion
                </button>

                <button
                    :disabled="loading"
                    type="button"
                    class="w-full rounded-xl bg-cyan-700 px-4 py-2 text-left text-sm font-bold text-white hover:bg-cyan-600 disabled:opacity-60"
                    @click="submit"
                >
                    {{ loading ? 'Generando...' : 'Generar demo' }}
                </button>
            </div>

            <div class="mt-6 border-t border-slate-800 pt-4">
                <p class="text-xs font-bold uppercase tracking-[0.2em]" :class="isUiDark ? 'text-cyan-300' : 'text-cyan-700'">Acciones demo</p>
                <div class="mt-3 space-y-3">
                    <button
                        type="button"
                        class="w-full rounded-xl bg-fuchsia-700 px-4 py-2 text-left text-sm font-bold text-white hover:bg-fuchsia-600 disabled:opacity-50"
                        :disabled="!hasDemo"
                        @click="saveTweaks"
                    >
                        Guardar retoques
                    </button>

                    <div class="rounded-xl p-3" :class="isUiDark ? 'bg-slate-800' : 'bg-slate-200'">
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide" :class="isUiDark ? 'text-slate-300' : 'text-slate-700'">Cambiar color principal</label>
                        <div class="flex items-center gap-2">
                            <input v-model="buttonColor" type="color" class="h-10 w-12 rounded border-0 bg-white p-1">
                            <input v-model="buttonColor" type="text" class="w-full rounded-md border-0 bg-white text-sm text-slate-900">
                        </div>
                        <button
                            type="button"
                            class="mt-2 w-full rounded-lg bg-fuchsia-700 px-3 py-2 text-sm font-bold text-white hover:bg-fuchsia-600 disabled:opacity-50"
                            :disabled="!hasDemo"
                            @click="applyButtonColor"
                        >
                            Guardar color
                        </button>
                    </div>

                    <div class="rounded-xl p-3" :class="isUiDark ? 'bg-slate-800' : 'bg-slate-200'">
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide" :class="isUiDark ? 'text-slate-300' : 'text-slate-700'">Enlace compartible</label>
                        <input
                            :value="shareUrl"
                            readonly
                            class="w-full rounded-md border-0 bg-white text-xs text-slate-900"
                        >
                        <button
                            type="button"
                            class="mt-2 w-full rounded-lg bg-slate-700 px-3 py-2 text-xs font-bold text-white hover:bg-slate-600 disabled:opacity-50"
                            :disabled="!hasDemo"
                            @click="copyShareUrl"
                        >
                            {{ copiedShare ? 'Copiado' : 'Copiar enlace' }}
                        </button>
                    </div>

                    <a
                        :href="shareUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block w-full rounded-xl bg-blue-600 px-4 py-2 text-left text-sm font-bold text-white hover:bg-blue-500"
                        :class="!hasDemo ? 'pointer-events-none opacity-50' : ''"
                    >
                        Abrir web publica
                    </a>

                    <a
                        href="/backoffice/templates"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block w-full rounded-xl bg-indigo-700 px-4 py-2 text-left text-sm font-bold text-white hover:bg-indigo-600"
                    >
                        Backoffice templates
                    </a>

                    <button
                        type="button"
                        class="w-full rounded-xl bg-emerald-600 px-4 py-2 text-left text-sm font-bold text-white hover:bg-emerald-500"
                        @click="resetForNewDemo"
                    >
                        Crear otra demo
                    </button>

                    <div class="rounded-xl px-3 py-2 text-xs font-bold uppercase tracking-wide"
                        :class="iaResponseValid ? 'bg-emerald-700 text-white' : 'bg-amber-600 text-white'">
                        Respuesta valida IA: {{ iaResponseValid ? 'Si' : 'No / fallback' }}
                    </div>
                </div>
            </div>
        </aside>

        <section class="mx-auto max-w-6xl pb-16 pl-80 pt-8">
            <header class="mb-10">
                <p class="text-xs font-bold uppercase tracking-[0.25em]" :class="isUiDark ? 'text-cyan-300' : 'text-cyan-700'">Paste2Page V2</p>
                <h1 class="mt-2 text-5xl font-black leading-tight">Contenido exacto por secciones</h1>
            </header>

            <div class="space-y-5">
                <section class="rounded-2xl p-5" :class="panelClass">
                    <h2 class="text-sm font-black uppercase tracking-wide" :class="isUiDark ? 'text-slate-200' : 'text-slate-800'">Imagenes desde URL (opcional)</h2>
                    <div class="mt-3 grid grid-cols-[1fr,auto] gap-3">
                        <input
                            v-model="form.source_url"
                            type="text"
                            placeholder="https://dominio.com"
                            :class="fieldClass"
                        >
                        <button
                            :disabled="detectingImages"
                            type="button"
                            class="rounded-xl bg-slate-700 px-4 py-2 text-sm font-bold text-white hover:bg-slate-600 disabled:opacity-60"
                            @click="detectImages"
                        >
                            {{ detectingImages ? 'Detectando...' : 'Detectar imagenes' }}
                        </button>
                    </div>
                    <p class="mt-2 text-xs" :class="isUiDark ? 'text-slate-300' : 'text-slate-700'">
                        Detectadas: <span class="font-bold">{{ detectedAssets.length }}</span>
                    </p>
                </section>

                <section class="rounded-2xl p-5" :class="panelClass">
                    <h2 class="mb-3 text-sm font-black uppercase tracking-wide" :class="isUiDark ? 'text-slate-200' : 'text-slate-800'">Menu (arriba del hero)</h2>
                    <textarea
                        v-model="form.menu_text"
                        rows="6"
                        placeholder="Productos&#10;Servicios&#10;Industrias&#10;Empresa&#10;Blog&#10;Contacto"
                        :class="fieldClass"
                    ></textarea>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <select v-model="form.menu_logo_asset_id" :class="fieldClass">
                            <option value="">Sin logo</option>
                            <option
                                v-for="asset in detectedAssets"
                                :key="`logo-${asset.id}`"
                                :value="asset.id"
                            >
                                {{ asset.id }} - {{ asset.original_url }}
                            </option>
                        </select>
                        <div class="flex items-center gap-3 rounded-xl bg-slate-100 px-3">
                            <div
                                v-if="form.menu_logo_asset_id && selectedLogoAsset && assetSrc(selectedLogoAsset)"
                                class="flex h-16 items-center justify-start overflow-hidden"
                            >
                                <img :src="assetSrc(selectedLogoAsset)" alt="Logo seleccionado" class="h-10 w-auto max-w-[180px] object-contain">
                            </div>
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <input
                                    v-model="form.menu_dark_background"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-0 text-cyan-600 focus:ring-cyan-500"
                                >
                                Logo negro -> menu oscuro
                            </label>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl p-5" :class="panelClass">
                    <h2 class="mb-3 text-sm font-black uppercase tracking-wide" :class="isUiDark ? 'text-slate-200' : 'text-slate-800'">Hero</h2>

                    <div class="grid gap-3">
                        <input
                            v-model="form.hero.headline"
                            type="text"
                            placeholder="Titulo principal (H1)"
                            :class="fieldClass"
                        >
                        <textarea
                            v-model="form.hero.subheadline"
                            rows="4"
                            placeholder="Texto principal del hero"
                            :class="fieldClass"
                        ></textarea>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold" :class="isUiDark ? 'text-slate-200' : 'text-slate-700'">
                            <input
                                v-model="form.hero.enable_cta"
                                type="checkbox"
                                class="h-4 w-4 rounded border-0 text-cyan-600 focus:ring-cyan-500"
                            >
                            Hero con CTA
                        </label>
                        <input
                            v-if="form.hero.enable_cta"
                            v-model="form.hero.cta_text"
                            type="text"
                            placeholder="Texto del boton CTA hero"
                            :class="fieldClass"
                        >
                        <div class="grid grid-cols-2 gap-3">
                            <select v-model="form.hero.image_mode" :class="fieldClass">
                                <option value="none">Sin imagen</option>
                                <option value="auto">Imagen normal auto</option>
                                <option value="select">Imagen normal elegida</option>
                                <option value="background_auto">Fondo completo auto</option>
                                <option value="background_select">Fondo completo elegido</option>
                            </select>
                            <select
                                v-model="form.hero.image_asset_id"
                                :disabled="!canChooseHeroImage"
                                :class="fieldClass"
                            >
                                <option value="">Seleccionar</option>
                                <option
                                    v-for="asset in detectedAssets"
                                    :key="asset.id"
                                    :value="asset.id"
                                >
                                    {{ asset.id }} - {{ asset.original_url }}
                                </option>
                            </select>
                        </div>
                        <div
                            v-if="canChooseHeroImage && selectedHeroAsset && assetSrc(selectedHeroAsset)"
                            class="overflow-hidden rounded-xl"
                        >
                            <img :src="assetSrc(selectedHeroAsset)" alt="Hero seleccionada" class="h-44 w-full object-cover">
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl p-5" :class="panelClass">
                    <h2 class="mb-4 text-sm font-black uppercase tracking-wide" :class="isUiDark ? 'text-slate-200' : 'text-slate-800'">Secciones</h2>

                    <article
                        v-for="(section, index) in form.sections"
                        :key="index"
                        class="mb-4 rounded-xl p-4"
                        :class="isUiDark ? 'bg-slate-800' : 'bg-slate-200'"
                    >
                        <p class="mb-2 text-xs font-bold uppercase tracking-wide" :class="isUiDark ? 'text-slate-300' : 'text-slate-700'">Seccion {{ index + 1 }}</p>
                        <div class="grid gap-3">
                            <select v-model="section.type" :class="fieldClass">
                                <option value="content">Contenido</option>
                                <option value="ecommerce">Ecommerce (4-8 imagenes)</option>
                                <option value="cta">CTA</option>
                                <option value="form">Formulario (fijo)</option>
                            </select>

                            <input
                                v-if="section.type !== 'form'"
                                v-model="section.title"
                                type="text"
                                placeholder="Titulo de seccion (H2)"
                                :class="fieldClass"
                            >

                            <textarea
                                v-if="section.type !== 'form'"
                                v-model="section.body"
                                rows="5"
                                :placeholder="section.type === 'cta' ? 'Texto de llamada a la accion' : 'Texto exacto de la seccion'"
                                :class="fieldClass"
                            ></textarea>

                            <div
                                v-if="section.type === 'form'"
                                class="rounded-xl px-4 py-3 text-xs font-semibold"
                                :class="isUiDark ? 'bg-slate-700 text-slate-100' : 'bg-slate-300 text-slate-800'"
                            >
                                Formulario fijo: se renderiza con contenido predeterminado y solo puedes elegir su posicion.
                            </div>

                            <input
                                v-if="section.type === 'cta'"
                                v-model="section.button_text"
                                type="text"
                                placeholder="Texto boton"
                                :class="fieldClass"
                            >
                            <label
                                v-if="section.type === 'cta'"
                                class="inline-flex items-center gap-2 text-xs font-semibold"
                                :class="isUiDark ? 'text-slate-200' : 'text-slate-700'"
                            >
                                <input
                                    v-model="section.belongs_to_previous"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-0 text-cyan-600 focus:ring-cyan-500"
                                >
                                Pertenece a la seccion anterior
                            </label>

                            <template v-if="section.type === 'ecommerce'">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold" :class="isUiDark ? 'text-slate-200' : 'text-slate-700'">
                                    <input
                                        v-model="section.is_gallery"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-0 text-cyan-600 focus:ring-cyan-500"
                                    >
                                    Es galeria
                                </label>
                                <p class="text-xs" :class="isUiDark ? 'text-slate-300' : 'text-slate-700'">
                                    Seleccionadas: <span class="font-bold">{{ section.ecommerce_image_ids.length }}</span> (min 4, max 8)
                                </p>
                                <div class="flex flex-wrap items-start gap-2">
                                    <button
                                        v-for="asset in detectedAssets"
                                        :key="`${index}-${asset.id}`"
                                        type="button"
                                        class="h-[100px] w-[100px] overflow-hidden rounded-lg p-0 text-center text-[10px] font-semibold transition"
                                        :class="section.ecommerce_image_ids.includes(asset.id)
                                            ? 'ring-4 ring-cyan-300 bg-cyan-700 text-white'
                                            : 'bg-slate-500 text-white hover:bg-slate-600'"
                                        @click="toggleEcommerceAsset(section, asset.id)"
                                    >
                                        <img
                                            v-if="assetSrc(asset)"
                                            :src="assetSrc(asset)"
                                            alt="Imagen detectada"
                                            class="h-full w-full object-cover"
                                        >
                                        <div v-else class="grid h-full w-full place-items-center bg-slate-600 text-[9px] font-bold text-white">
                                            IMG
                                        </div>
                                    </button>
                                </div>
                            </template>

                            <template v-else-if="section.type === 'content'">
                                <div class="rounded-xl p-3" :class="isUiDark ? 'bg-slate-700' : 'bg-slate-300'">
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide" :class="isUiDark ? 'text-slate-100' : 'text-slate-700'">
                                        Ancho contenido total: {{ section.content_width_percent }}%
                                    </label>
                                    <input
                                        v-model.number="section.content_width_percent"
                                        type="range"
                                        min="0"
                                        max="100"
                                        step="1"
                                        class="w-full accent-cyan-500"
                                    >
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <select v-model="section.image_mode" :class="fieldClass">
                                        <option value="none">Sin imagen</option>
                                        <option value="auto">Imagen auto</option>
                                        <option value="select">Elegir imagen</option>
                                    </select>
                                    <select
                                        v-model="section.image_asset_id"
                                        :disabled="section.image_mode !== 'select'"
                                        :class="fieldClass"
                                    >
                                        <option value="">Seleccionar</option>
                                        <option
                                            v-for="asset in detectedAssets"
                                            :key="`${section.title}-${asset.id}`"
                                            :value="asset.id"
                                        >
                                            {{ asset.id }} - {{ asset.original_url }}
                                        </option>
                                    </select>
                                </div>
                                <div
                                    v-if="section.image_mode === 'select' && section.image_asset_id"
                                    class="overflow-hidden rounded-xl"
                                >
                                    <img
                                        :src="assetSrc(detectedAssets.find((asset) => asset.id === section.image_asset_id))"
                                        alt="Imagen seccion seleccionada"
                                        class="h-40 w-full object-cover"
                                    >
                                </div>
                            </template>
                        </div>
                    </article>
                </section>
            </div>

        </section>
    </main>
</template>
