<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import draggable from 'vuedraggable';
import { useTrans } from '@shared/composables/useTrans';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import ColorPicker from '@panel/Components/Form/ColorPicker.vue';
import RichEditor from '@panel/Components/Form/RichEditor.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    page: { type: Object, required: true },
    sections: { type: Array, default: () => [] },
    components: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({ categories: [], brands: [], sliders: [], products_search_url: '' }) },
    saveUrl: { type: String, required: true },
    previewUrl: { type: String, default: '' },
});

const { t } = useTrans();

let uidCounter = 1;
const localSections = ref(
    (props.sections || []).map((s) => ({
        ...s,
        _uid: `sec_${uidCounter++}`,
        settings: { ...(s.settings || {}) },
    })),
);

const selectedUid = ref(localSections.value[0]?._uid || null);
const newComponentKey = ref(props.components?.[0]?.key || '');
const saving = ref(false);
const productSearchQuery = ref('');
const productSearchResults = ref([]);

const componentMap = computed(() => {
    const map = {};
    for (const comp of props.components || []) {
        map[comp.key] = comp;
    }
    return map;
});

const selectedSection = computed(() => localSections.value.find((s) => s._uid === selectedUid.value) || null);
const selectedDefinition = computed(() =>
    selectedSection.value ? componentMap.value[selectedSection.value.component] || null : null,
);

const productSourceOptions = [
    { value: 'latest', label: t('Latest Products') },
    { value: 'featured', label: t('Featured Products') },
    { value: 'best_selling', label: t('Best Selling') },
    { value: 'on_sale', label: t('On Sale') },
    { value: 'manual', label: t('Manual Selection') },
];

function addSection() {
    const def = componentMap.value[newComponentKey.value];
    if (!def) {
        return;
    }
    const defaults = {};
    for (const field of def.settings_schema || []) {
        defaults[field.name] = Array.isArray(field.default) ? [...field.default] : field.default ?? '';
    }
    const created = {
        id: null,
        _uid: `sec_${uidCounter++}`,
        component: def.key,
        title: def.label,
        settings: defaults,
        sort_order: localSections.value.length,
        is_active: true,
    };
    localSections.value.push(created);
    selectedUid.value = created._uid;
}

function duplicateSection(sec) {
    const copy = {
        ...JSON.parse(JSON.stringify(sec)),
        id: null,
        _uid: `sec_${uidCounter++}`,
        title: `${sec.title || sec.component} (Copy)`,
    };
    localSections.value.push(copy);
    selectedUid.value = copy._uid;
}

function removeSection(uid) {
    localSections.value = localSections.value.filter((s) => s._uid !== uid);
    if (selectedUid.value === uid) {
        selectedUid.value = localSections.value[0]?._uid || null;
    }
}

function selectOptionsFor(field) {
    if (field.name === 'slider_id') {
        return (props.options?.sliders || []).map((s) => ({ value: s.id, label: s.name }));
    }
    if (field.name === 'category_id' || field.name === 'category_ids') {
        return (props.options?.categories || []).map((c) => ({ value: c.id ?? c.value, label: c.name ?? c.label }));
    }
    if (field.name === 'source') {
        return productSourceOptions;
    }
    return field.options || [];
}

function toggleMultiId(fieldName, id) {
    if (!selectedSection.value) {
        return;
    }
    const arr = Array.isArray(selectedSection.value.settings[fieldName]) ? [...selectedSection.value.settings[fieldName]] : [];
    const numId = Number(id);
    const idx = arr.indexOf(numId);
    if (idx === -1) {
        arr.push(numId);
    } else {
        arr.splice(idx, 1);
    }
    selectedSection.value.settings[fieldName] = arr;
}

async function searchProducts() {
    if (!props.options?.products_search_url || !productSearchQuery.value.trim()) {
        productSearchResults.value = [];
        return;
    }
    const { data } = await axios.get(props.options.products_search_url, { params: { q: productSearchQuery.value } });
    productSearchResults.value = data?.data || data || [];
}

function addRepeaterRow(fieldName) {
    if (!selectedSection.value) {
        return;
    }
    const list = Array.isArray(selectedSection.value.settings[fieldName]) ? [...selectedSection.value.settings[fieldName]] : [];
    if (selectedSection.value.component === 'services_strip') {
        list.push({ icon: 'fas fa-truck', title: 'Fast Shipping', subtitle: 'On orders over 50' });
    } else if (selectedSection.value.component === 'banner') {
        list.push({ title: 'Promo Banner', subtitle: '', link: '/categories', image_url: '' });
    } else if (selectedSection.value.component === 'product_tabs_grid') {
        list.push({ label: 'New Tab', source: 'latest', limit: 10 });
    } else {
        list.push({ title: '', value: '' });
    }
    selectedSection.value.settings[fieldName] = list;
}

function removeRepeaterRow(fieldName, idx) {
    if (!selectedSection.value) {
        return;
    }
    selectedSection.value.settings[fieldName].splice(idx, 1);
}

function saveLayout() {
    saving.value = true;
    const payload = localSections.value.map((s, idx) => ({
        id: s.id || null,
        component: s.component,
        title: s.title,
        settings: s.settings || {},
        sort_order: idx,
        is_active: Boolean(s.is_active),
    }));

    router.put(
        props.saveUrl,
        { sections: payload },
        {
            preserveScroll: true,
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}
</script>

<template>
    <div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <select v-model="newComponentKey" class="form-select form-select-sm" style="width: 240px">
                    <option v-for="c in components" :key="c.key" :value="c.key">{{ c.label }}</option>
                </select>
                <button type="button" class="btn btn-sm btn-outline-primary" @click="addSection">+ {{ t('Add Section') }}</button>
            </div>
            <div class="d-flex gap-2">
                <a v-if="previewUrl" :href="previewUrl" target="_blank" class="btn btn-sm btn-outline-secondary">
                    <i class="feather icon-external-link me-1" />{{ t('Preview') }}
                </a>
                <button type="button" class="btn btn-sm btn-primary" :disabled="saving" @click="saveLayout">
                    {{ saving ? t('Saving...') : t('Save Layout') }}
                </button>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-5">
                <Card :title="t('Sections Order')">
                    <draggable v-model="localSections" item-key="_uid" handle=".sec-drag" class="d-flex flex-column gap-2">
                        <template #item="{ element }">
                            <div
                                class="p-2 border rounded d-flex align-items-center justify-content-between gap-2"
                                :class="selectedUid === element._uid ? 'border-primary bg-primary-subtle' : 'bg-white'"
                                style="cursor: pointer"
                                @click="selectedUid = element._uid"
                            >
                                <div class="d-flex align-items-center gap-2 overflow-hidden">
                                    <span class="sec-drag text-muted px-1" style="cursor: grab">☰</span>
                                    <div class="text-truncate">
                                        <div class="fw-semibold small text-truncate">{{ element.title || element.component }}</div>
                                        <div class="text-muted" style="font-size: 11px">
                                            {{ componentMap[element.component]?.label || element.component }}
                                            <span v-if="!element.is_active" class="badge bg-secondary ms-1">{{ t('Hidden') }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0" @click.stop>
                                    <input
                                        type="checkbox"
                                        class="form-check-input"
                                        v-model="element.is_active"
                                        :title="t('Toggle active')"
                                    />
                                    <button type="button" class="btn btn-xs btn-light" @click="duplicateSection(element)" :title="t('Duplicate')">⧉</button>
                                    <button type="button" class="btn btn-xs btn-outline-danger" @click="removeSection(element._uid)" :title="t('Delete')">&times;</button>
                                </div>
                            </div>
                        </template>
                    </draggable>
                    <p v-if="!localSections.length" class="small text-muted text-center py-4 mb-0">
                        {{ t('No sections added yet.') }}
                    </p>
                </Card>
            </div>

            <div class="col-lg-7">
                <Card v-if="selectedSection" :title="`${t('Configure')}: ${selectedDefinition?.label || selectedSection.component}`">
                    <TextInput v-model="selectedSection.title" :label="t('Section Heading Title')" />
                    <Switch v-model="selectedSection.is_active" :label="t('Visible on Storefront')" />

                    <div v-for="field in selectedDefinition?.settings_schema || []" :key="field.name" class="mt-3 pt-2 border-top">
                        <TextInput
                            v-if="field.type === 'text'"
                            v-model="selectedSection.settings[field.name]"
                            :label="field.label"
                        />
                        <TextInput
                            v-else-if="field.type === 'number'"
                            v-model="selectedSection.settings[field.name]"
                            type="number"
                            :label="field.label"
                        />
                        <TextInput
                            v-else-if="field.type === 'datetime'"
                            v-model="selectedSection.settings[field.name]"
                            type="datetime-local"
                            :label="field.label"
                        />
                        <TextArea
                            v-else-if="field.type === 'textarea'"
                            v-model="selectedSection.settings[field.name]"
                            :label="field.label"
                            :rows="3"
                        />
                        <RichEditor
                            v-else-if="field.type === 'richtext'"
                            v-model="selectedSection.settings[field.name]"
                            :label="field.label"
                        />
                        <Switch
                            v-else-if="field.type === 'switch'"
                            v-model="selectedSection.settings[field.name]"
                            :label="field.label"
                        />
                        <ColorPicker
                            v-else-if="field.type === 'color'"
                            v-model="selectedSection.settings[field.name]"
                            :label="field.label"
                        />
                        <MediaPicker
                            v-else-if="field.type === 'image'"
                            v-model="selectedSection.settings[field.name]"
                            :label="field.label"
                        />
                        <SelectInput
                            v-else-if="field.type === 'select'"
                            v-model="selectedSection.settings[field.name]"
                            :label="field.label"
                            :options="selectOptionsFor(field)"
                            :placeholder="t('Select...')"
                        />

                        <div v-else-if="field.type === 'multiselect' && field.name === 'category_ids'">
                            <label class="form-label small fw-medium">{{ field.label }}</label>
                            <div class="border rounded p-2 d-flex flex-wrap gap-2" style="max-height: 150px; overflow: auto">
                                <label
                                    v-for="opt in selectOptionsFor(field)"
                                    :key="opt.value"
                                    class="form-check form-check-inline small"
                                >
                                    <input
                                        type="checkbox"
                                        class="form-check-input"
                                        :checked="(selectedSection.settings[field.name] || []).includes(Number(opt.value))"
                                        @change="toggleMultiId(field.name, opt.value)"
                                    />
                                    <span class="form-check-label">{{ opt.label }}</span>
                                </label>
                            </div>
                        </div>

                        <div v-else-if="field.type === 'multiselect'">
                            <label class="form-label small fw-medium">{{ field.label }}</label>
                            <div class="input-group input-group-sm mb-2">
                                <input
                                    v-model="productSearchQuery"
                                    type="text"
                                    class="form-control"
                                    :placeholder="t('Search products...')"
                                    @keyup.enter.prevent="searchProducts"
                                />
                                <button type="button" class="btn btn-outline-primary" @click="searchProducts">{{ t('Search') }}</button>
                            </div>
                            <div v-if="productSearchResults.length" class="list-group list-group-flush border rounded mb-2" style="max-height: 140px; overflow: auto">
                                <button
                                    v-for="p in productSearchResults"
                                    :key="p.id"
                                    type="button"
                                    class="list-group-item list-group-item-action py-1 small"
                                    @click="toggleMultiId(field.name, p.id)"
                                >
                                    {{ p.name }} (#{{ p.id }})
                                </button>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <span v-for="id in selectedSection.settings[field.name] || []" :key="id" class="badge bg-primary-subtle text-primary">
                                    #{{ id }}
                                    <button type="button" class="btn-close btn-close-sm ms-1" style="font-size: 9px" @click="toggleMultiId(field.name, id)" />
                                </span>
                            </div>
                        </div>

                        <div v-else-if="field.type === 'repeater'">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-medium mb-0">{{ field.label }}</label>
                                <button type="button" class="btn btn-xs btn-outline-primary" @click="addRepeaterRow(field.name)">
                                    + {{ t('Add Row') }}
                                </button>
                            </div>
                            <div
                                v-for="(row, rIdx) in selectedSection.settings[field.name] || []"
                                :key="rIdx"
                                class="border rounded p-2 mb-2 bg-light"
                            >
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small fw-semibold">#{{ rIdx + 1 }}</span>
                                    <button type="button" class="btn btn-xs btn-outline-danger" @click="removeRepeaterRow(field.name, rIdx)">&times;</button>
                                </div>
                                <div class="row g-2">
                                    <div v-for="(val, key) in row" :key="key" class="col-6">
                                        <input
                                            v-model="row[key]"
                                            type="text"
                                            class="form-control form-control-sm"
                                            :placeholder="String(key)"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </Card>

                <Card v-else>
                    <p class="text-muted text-center py-5 mb-0">{{ t('Select a section on the left to configure its settings.') }}</p>
                </Card>
            </div>
        </div>
    </div>
</template>
