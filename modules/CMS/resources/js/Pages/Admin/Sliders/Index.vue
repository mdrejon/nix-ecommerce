<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';

const props = defineProps({
    items: { type: [Object, Array], default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const list = computed(() => (Array.isArray(props.items) ? props.items : props.items?.data || []));

const showModal = ref(false);
const editing = ref(null);
const form = useForm({
    name: '',
    slug: '',
    is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(row) {
    editing.value = row;
    form.name = row.name;
    form.slug = row.slug;
    form.is_active = Boolean(row.is_active);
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
        form.put(route('admin.cms.sliders.update', editing.value.id), opts);
    } else {
        form.post(route('admin.cms.sliders.store'), opts);
    }
}

async function destroySlider(row) {
    const ok = await confirm({
        title: t('Delete Slider'),
        text: t('Delete :name and all its slides?', { name: row.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.cms.sliders.destroy', row.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Sliders')" />

    <div>
        <PageHeader :title="t('Sliders')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Sliders') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">+ {{ t('New Slider') }}</button>
            </template>
        </PageHeader>

        <Card>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Name') }}</th>
                            <th>{{ t('Slug') }}</th>
                            <th>{{ t('Slides') }}</th>
                            <th>{{ t('Status') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="s in list" :key="s.id">
                            <td class="fw-semibold">{{ s.name }}</td>
                            <td><code>{{ s.slug }}</code></td>
                            <td>{{ s.slides_count ?? (s.slides || []).length }}</td>
                            <td>
                                <StatusBadge
                                    :value="s.is_active ? 'active' : 'inactive'"
                                    :label="s.is_active ? t('Active') : t('Inactive')"
                                    :color="s.is_active ? 'success' : 'secondary'"
                                />
                            </td>
                            <td class="text-end">
                                <Link :href="route('admin.cms.sliders.slides.index', s.id)" class="btn btn-xs btn-outline-primary me-1">
                                    {{ t('Manage Slides') }}
                                </Link>
                                <button type="button" class="btn btn-xs btn-outline-secondary me-1" @click="openEdit(s)">
                                    {{ t('Edit') }}
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-danger" @click="destroySlider(s)">
                                    {{ t('Delete') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Modal v-model:show="showModal" :title="editing ? t('Edit Slider') : t('New Slider')">
            <form @submit.prevent="submit">
                <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                <SlugInput v-model="form.slug" :source="form.name" :label="t('Slug')" :error="form.errors.slug" />
                <Switch v-model="form.is_active" :label="t('Active')" />
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-light" @click="showModal = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
