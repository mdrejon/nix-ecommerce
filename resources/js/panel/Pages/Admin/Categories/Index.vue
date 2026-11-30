<script setup>
import { ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import NumberInput from '@panel/Components/Form/NumberInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';
import CategoryTreeNode from './CategoryTreeNode.vue';

useLegacyStyles(['themes/panel/dist/css/custom-category.min.css']);

const props = defineProps({
    tree: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({ parents: [], view_modes: [] }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();

function cloneTree(list) {
    return (list || []).map((node) => ({
        ...node,
        children: cloneTree(node.children || []),
    }));
}

const localTree = ref(cloneTree(props.tree));
const dirtyOrder = ref(false);
const savingOrder = ref(false);
const editingCategory = ref(null);
const deleteModalOpen = ref(false);
const reassignTo = ref('');

watch(
    () => props.tree,
    (next) => {
        localTree.value = cloneTree(next);
        dirtyOrder.value = false;
    },
);

const form = useForm({
    parent_id: '',
    name: '',
    slug: '',
    description: '',
    icon_id: null,
    image_id: null,
    banner_id: null,
    sort_order: 0,
    view_mode: props.options?.view_modes?.[0]?.value || 'grid',
    is_active: true,
    is_featured: false,
    is_searchable: true,
    show_in_menu: true,
    commission_rate: '',
    meta_title: '',
    meta_description: '',
});

function startCreate(parentId = '') {
    editingCategory.value = null;
    form.reset();
    form.clearErrors();
    form.parent_id = parentId || '';
    form.is_active = true;
    form.is_searchable = true;
    form.show_in_menu = true;
}

function selectCategory(node) {
    editingCategory.value = node;
    form.clearErrors();
    form.parent_id = node.parent_id || '';
    form.name = node.name || '';
    form.slug = node.slug || '';
    form.description = node.description || '';
    form.icon_id = node.icon_id || null;
    form.image_id = node.image_id || null;
    form.banner_id = node.banner_id || null;
    form.sort_order = Number(node.sort_order ?? 0);
    form.view_mode = node.view_mode || 'grid';
    form.is_active = Boolean(node.is_active ?? true);
    form.is_featured = Boolean(node.is_featured ?? false);
    form.is_searchable = Boolean(node.is_searchable ?? true);
    form.show_in_menu = Boolean(node.show_in_menu ?? true);
    form.commission_rate = node.commission_rate ?? '';
    form.meta_title = node.meta_title || '';
    form.meta_description = node.meta_description || '';
}

function submit() {
    if (editingCategory.value) {
        form.put(route('admin.categories.update', editingCategory.value.id), {
            preserveScroll: true,
        });
    } else {
        form.post(route('admin.categories.store'), {
            preserveScroll: true,
            onSuccess: () => startCreate(''),
        });
    }
}

function flattenForReorder(nodes, parentId = null, acc = []) {
    nodes.forEach((node, index) => {
        acc.push({
            id: node.id,
            parent_id: parentId,
            sort_order: index,
        });
        if (node.children?.length) {
            flattenForReorder(node.children, node.id, acc);
        }
    });
    return acc;
}

function saveOrder() {
    const items = flattenForReorder(localTree.value);
    if (!items.length) {
        return;
    }
    savingOrder.value = true;
    router.post(
        route('admin.categories.reorder'),
        { items },
        {
            preserveScroll: true,
            onFinish: () => {
                savingOrder.value = false;
                dirtyOrder.value = false;
            },
        },
    );
}

async function deleteSelected() {
    if (!editingCategory.value) {
        return;
    }
    if ((editingCategory.value.children || []).length > 0) {
        reassignTo.value = '';
        deleteModalOpen.value = true;
        return;
    }
    const ok = await confirm({
        title: t('Delete Category'),
        text: t('Are you sure you want to delete this category?'),
        confirmText: t('Delete'),
        danger: true,
    });
    if (!ok) {
        return;
    }
    router.delete(route('admin.categories.destroy', editingCategory.value.id), {
        preserveScroll: true,
        onSuccess: () => startCreate(''),
    });
}

function confirmDeleteWithReassign() {
    if (!editingCategory.value) {
        return;
    }
    router.delete(route('admin.categories.destroy', editingCategory.value.id), {
        data: { reassign_to: reassignTo.value || null },
        preserveScroll: true,
        onSuccess: () => {
            deleteModalOpen.value = false;
            startCreate('');
        },
    });
}
</script>

<template>
    <Head :title="t('Categories')" />

    <div class="mv-form-page">
        <PageHeader :title="t('Categories')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Categories') }]">
            <template #actions>
                <button
                    v-if="dirtyOrder"
                    type="button"
                    class="btn btn-sm btn-success me-2"
                    :disabled="savingOrder"
                    @click="saveOrder"
                >
                    <i class="feather icon-save me-1" />
                    {{ savingOrder ? t('Saving...') : t('Save Tree Order') }}
                </button>
                <button type="button" class="btn btn-sm btn-primary" @click="startCreate('')">
                    + {{ t('New Root Category') }}
                </button>
            </template>
        </PageHeader>

        <div class="row g-3">
            <!-- Left: Draggable Tree -->
            <div class="col-lg-5">
                <Card :title="t('Category Hierarchy')">
                    <div v-if="localTree.length === 0" class="text-muted small py-4 text-center">
                        {{ t('No categories yet. Create your first root category.') }}
                    </div>
                    <CategoryTreeNode
                        v-else
                        :nodes="localTree"
                        :selected-id="editingCategory?.id || null"
                        @select="selectCategory"
                        @add-child="startCreate"
                        @changed="dirtyOrder = true"
                    />
                </Card>
            </div>

            <!-- Right: Side Form -->
            <div class="col-lg-7">
                <Card :title="editingCategory ? `${t('Edit Category')}: ${editingCategory.name}` : t('Create Category')">
                    <form @submit.prevent="submit">
                        <div class="row">
                            <div class="col-md-6">
                                <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                            </div>
                            <div class="col-md-6">
                                <SlugInput v-model="form.slug" :source="form.name" :label="t('Slug')" :error="form.errors.slug" />
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <SelectInput
                                    v-model="form.parent_id"
                                    :label="t('Parent Category')"
                                    :options="(options.parents || []).map((p) => ({ value: p.id, label: p.name }))"
                                    :placeholder="t('None (Root)')"
                                    :error="form.errors.parent_id"
                                />
                            </div>
                            <div class="col-md-3">
                                <SelectInput
                                    v-model="form.view_mode"
                                    :label="t('View Mode')"
                                    :options="options.view_modes || []"
                                />
                            </div>
                            <div class="col-md-3">
                                <NumberInput v-model="form.commission_rate" :label="t('Commission %')" :min="0" :max="100" step="0.01" />
                            </div>
                        </div>

                        <TextArea v-model="form.description" :label="t('Description')" :rows="3" />

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <MediaPicker v-model="form.icon_id" :label="t('Icon')" />
                            </div>
                            <div class="col-md-4">
                                <MediaPicker v-model="form.image_id" :label="t('Thumbnail')" />
                            </div>
                            <div class="col-md-4">
                                <MediaPicker v-model="form.banner_id" :label="t('Banner')" />
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-6 col-md-3"><Checkbox v-model="form.is_active" :label="t('Active')" /></div>
                            <div class="col-6 col-md-3"><Checkbox v-model="form.is_featured" :label="t('Featured')" /></div>
                            <div class="col-6 col-md-3"><Checkbox v-model="form.is_searchable" :label="t('Searchable')" /></div>
                            <div class="col-6 col-md-3"><Checkbox v-model="form.show_in_menu" :label="t('Show in Menu')" /></div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <TextInput v-model="form.meta_title" :label="t('Meta Title')" />
                            </div>
                            <div class="col-md-6">
                                <TextInput v-model="form.meta_description" :label="t('Meta Description')" />
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                            <button
                                v-if="editingCategory"
                                type="button"
                                class="btn btn-sm btn-outline-danger"
                                @click="deleteSelected"
                            >
                                {{ t('Delete Category') }}
                            </button>
                            <div class="ms-auto d-flex gap-2">
                                <button v-if="editingCategory" type="button" class="btn btn-sm btn-light" @click="startCreate('')">
                                    {{ t('Cancel Edit') }}
                                </button>
                                <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">
                                    {{ form.processing ? t('Saving...') : editingCategory ? t('Update Category') : t('Create Category') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </Card>
            </div>
        </div>

        <Modal v-model:show="deleteModalOpen" :title="t('Reassign & Delete Category')">
            <SelectInput
                v-model="reassignTo"
                :label="t('Move child categories & products to')"
                :options="(options.parents || []).filter((p) => p.id !== editingCategory?.id).map((p) => ({ value: p.id, label: p.name }))"
                :placeholder="t('Select replacement category')"
            />
            <template #footer>
                <button type="button" class="btn btn-sm btn-light" @click="deleteModalOpen = false">{{ t('Cancel') }}</button>
                <button type="button" class="btn btn-sm btn-danger" @click="confirmDeleteWithReassign">{{ t('Delete Category') }}</button>
            </template>
        </Modal>
    </div>
</template>
