<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import MenuTreeNode from '@modules/MenuBuilder/resources/js/Components/MenuTreeNode.vue';

useLegacyStyles(['themes/panel/dist/css/menu-builder.min.css']);

const props = defineProps({
    menus: { type: Array, default: () => [] },
    menu: { type: Object, default: null },
    options: { type: Object, default: () => ({ types: [], pages: [], categories: [], brands: [], routes: [] }) },
});

const { t } = useTrans();

let uid = 1;
function hydrate(nodes = []) {
    return (nodes || []).map((n) => ({
        ...n,
        _uid: `m_${uid++}`,
        is_active: n.is_active !== false,
        target: n.target || '_self',
        children: hydrate(n.children || []),
    }));
}

const localItems = ref(hydrate(props.menu?.items || []));
watch(
    () => props.menu,
    (val) => {
        localItems.value = hydrate(val?.items || []);
    },
);

const newForm = ref({
    label: '',
    type: props.options?.types?.[0]?.value || 'custom',
    linkable_id: '',
    url: '/',
    route_name: 'home',
    target: '_self',
    icon: '',
    is_active: true,
});

const editModal = ref(false);
const editingNode = ref(null);
const saving = ref(false);

function switchLocation(location) {
    router.visit(route('admin.menus.index', { location }));
}

function addItem() {
    if (!newForm.value.label.trim()) {
        return;
    }
    const item = {
        _uid: `m_${uid++}`,
        label: newForm.value.label,
        type: newForm.value.type,
        linkable_id: newForm.value.linkable_id ? Number(newForm.value.linkable_id) : null,
        url: newForm.value.url,
        route_name: newForm.value.route_name,
        target: newForm.value.target,
        icon: newForm.value.icon,
        is_active: newForm.value.is_active,
        children: [],
    };
    localItems.value.push(item);
    newForm.value.label = '';
}

function openEdit(node) {
    editingNode.value = node;
    editModal.value = true;
}

function removeNode(parentArray, index) {
    parentArray.splice(index, 1);
}

function serialize(nodes) {
    return nodes.map((n) => ({
        label: n.label,
        type: n.type,
        linkable_type: n.linkable_type || null,
        linkable_id: n.linkable_id || null,
        url: n.url || null,
        route_name: n.route_name || null,
        target: n.target || '_self',
        icon: n.icon || null,
        is_active: Boolean(n.is_active),
        children: serialize(n.children || []),
    }));
}

function saveMenu() {
    if (!props.menu?.id) {
        return;
    }
    saving.value = true;
    router.put(
        route('admin.menus.update', props.menu.id),
        { items: serialize(localItems.value) },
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
    <Head :title="t('Menu Builder')" />

    <div>
        <PageHeader :title="t('Menu Builder')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Menu Builder') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" :disabled="saving || !menu" @click="saveMenu">
                    {{ saving ? t('Saving...') : t('Save Menu') }}
                </button>
            </template>
        </PageHeader>

        <ul class="nav nav-pills mb-3 flex-wrap gap-1">
            <li v-for="m in menus" :key="m.id" class="nav-item">
                <button
                    type="button"
                    class="nav-link py-1 px-3"
                    :class="menu?.id === m.id ? 'active' : 'bg-white border text-dark'"
                    @click="switchLocation(m.location)"
                >
                    {{ m.name }} ({{ m.location }})
                </button>
            </li>
        </ul>

        <div class="row g-3">
            <div class="col-lg-4">
                <Card :title="t('Add Menu Item')">
                    <form @submit.prevent="addItem">
                        <TextInput v-model="newForm.label" :label="t('Label')" required />
                        <SelectInput v-model="newForm.type" :label="t('Type')" :options="options.types || []" />

                        <TextInput v-if="newForm.type === 'custom'" v-model="newForm.url" :label="t('URL')" placeholder="/categories" />
                        <SelectInput
                            v-else-if="newForm.type === 'page'"
                            v-model="newForm.linkable_id"
                            :label="t('Page')"
                            :options="(options.pages || []).map((p) => ({ value: p.id, label: p.title }))"
                        />
                        <SelectInput
                            v-else-if="newForm.type === 'category'"
                            v-model="newForm.linkable_id"
                            :label="t('Category')"
                            :options="(options.categories || []).map((c) => ({ value: c.id ?? c.value, label: c.name ?? c.label }))"
                        />
                        <SelectInput
                            v-else-if="newForm.type === 'brand'"
                            v-model="newForm.linkable_id"
                            :label="t('Brand')"
                            :options="(options.brands || []).map((b) => ({ value: b.id, label: b.name }))"
                        />
                        <SelectInput
                            v-else-if="newForm.type === 'route'"
                            v-model="newForm.route_name"
                            :label="t('Named Route')"
                            :options="(options.routes || []).map((r) => ({ value: r.name, label: r.label }))"
                        />

                        <SelectInput
                            v-model="newForm.target"
                            :label="t('Open Target')"
                            :options="[
                                { value: '_self', label: t('Same Tab') },
                                { value: '_blank', label: t('New Tab') },
                            ]"
                        />
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100 mt-2">+ {{ t('Add to Menu') }}</button>
                    </form>
                </Card>
            </div>

            <div class="col-lg-8">
                <Card :title="t('Menu Structure (Drag to Reorder or Nest)')">
                    <MenuTreeNode :items="localItems" @edit="openEdit" @remove="removeNode" />
                    <p v-if="!localItems.length" class="small text-muted text-center py-4 mb-0">
                        {{ t('No items in this menu yet.') }}
                    </p>
                </Card>
            </div>
        </div>

        <Modal v-model:show="editModal" :title="t('Edit Menu Item')">
            <div v-if="editingNode">
                <TextInput v-model="editingNode.label" :label="t('Label')" />
                <TextInput v-if="editingNode.type === 'custom'" v-model="editingNode.url" :label="t('URL')" />
                <SelectInput
                    v-model="editingNode.target"
                    :label="t('Target')"
                    :options="[
                        { value: '_self', label: t('Same Tab') },
                        { value: '_blank', label: t('New Tab') },
                    ]"
                />
                <Switch v-model="editingNode.is_active" :label="t('Active')" />
                <div class="text-end mt-3">
                    <button type="button" class="btn btn-sm btn-primary" @click="editModal = false">{{ t('Done') }}</button>
                </div>
            </div>
        </Modal>
    </div>
</template>
