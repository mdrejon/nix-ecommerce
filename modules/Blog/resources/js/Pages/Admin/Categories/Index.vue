<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    categories: { type: [Object, Array], required: true },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const list = computed(() => props.categories?.data || props.categories || []);
const showModal = ref(false);
const editing = ref(null);
const form = useForm({ name: '', slug: '', description: '', is_active: true, sort_order: 0 });

function openCreate() {
    editing.value = null;
    form.reset();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(cat) {
    editing.value = cat;
    form.name = cat.name;
    form.slug = cat.slug;
    form.description = cat.description || '';
    form.is_active = Boolean(cat.is_active ?? true);
    form.sort_order = Number(cat.sort_order ?? 0);
    showModal.value = true;
}

function submit() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
        },
    };
    if (editing.value) {
        form.put(route('admin.blog-categories.update', editing.value.id), opts);
    } else {
        form.post(route('admin.blog-categories.store'), opts);
    }
}

async function destroyCat(cat) {
    const ok = await confirm({ title: t('Delete Category'), text: cat.name, confirmText: t('Delete'), danger: true });
    if (ok) {
        router.delete(route('admin.blog-categories.destroy', cat.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Blog Categories')" />

    <div>
        <PageHeader :title="t('Blog Categories')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Blog Categories') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('Add Category') }}</button>
            </template>
        </PageHeader>

        <Card>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Name') }}</th>
                            <th>{{ t('Slug') }}</th>
                            <th>{{ t('Posts') }}</th>
                            <th>{{ t('Status') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in list" :key="c.id">
                            <td class="fw-semibold">{{ c.name }}</td>
                            <td><code>{{ c.slug }}</code></td>
                            <td>{{ c.posts_count ?? 0 }}</td>
                            <td>
                                <StatusBadge
                                    :value="c.is_active ? 'active' : 'inactive'"
                                    :label="c.is_active ? t('Active') : t('Inactive')"
                                    :color="c.is_active ? 'success' : 'secondary'"
                                />
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openEdit(c)">{{ t('Edit') }}</button>
                                <button type="button" class="btn btn-xs btn-outline-danger" @click="destroyCat(c)">{{ t('Delete') }}</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Modal v-model:show="showModal" :title="editing ? t('Edit Category') : t('Add Category')">
            <form @submit.prevent="submit">
                <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                <SlugInput v-model="form.slug" :source="form.name" :label="t('Slug')" :error="form.errors.slug" />
                <TextArea v-model="form.description" :label="t('Description')" :rows="2" />
                <TextInput v-model="form.sort_order" type="number" :label="t('Sort Order')" />
                <Switch v-model="form.is_active" :label="t('Active')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
