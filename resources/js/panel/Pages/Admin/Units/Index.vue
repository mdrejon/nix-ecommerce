<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import Modal from '@panel/Components/UI/Modal.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';

const props = defineProps({
    items: { type: [Object, Array], default: () => [] },
});

const { t } = useTrans();
const { confirm } = useConfirm();

const rows = computed(() => props.items?.data || props.items || []);
const modalOpen = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    short_name: '',
    is_default: false,
    is_active: true,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    modalOpen.value = true;
}

function openEdit(unit) {
    editing.value = unit;
    form.clearErrors();
    form.name = unit.name || '';
    form.short_name = unit.short_name || '';
    form.is_default = Boolean(unit.is_default);
    form.is_active = Boolean(unit.is_active ?? true);
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(route('admin.units.update', editing.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('admin.units.store'), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
}

async function destroyUnit(unit) {
    const ok = await confirm({
        title: t('Delete Unit'),
        text: t('Delete :name?', { name: unit.name }),
        confirmText: t('Delete'),
        danger: true,
    });
    if (ok) {
        router.delete(route('admin.units.destroy', unit.id), {
            data: { confirm: 1 },
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head :title="t('Units')" />

    <div class="mv-table-page">
        <PageHeader :title="t('Units')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Units') }]">
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" @click="openCreate">
                    + {{ t('Add Unit') }}
                </button>
            </template>
        </PageHeader>

        <Card>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ t('Name') }}</th>
                            <th>{{ t('Short Name') }}</th>
                            <th>{{ t('Default') }}</th>
                            <th>{{ t('Status') }}</th>
                            <th class="text-end">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="unit in rows" :key="unit.id">
                            <td class="fw-semibold">{{ unit.name }}</td>
                            <td><code>{{ unit.short_name }}</code></td>
                            <td>
                                <span v-if="unit.is_default" class="badge bg-primary-subtle text-primary">{{ t('Default') }}</span>
                            </td>
                            <td>
                                <span class="badge" :class="unit.is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'">
                                    {{ unit.is_active ? t('Active') : t('Inactive') }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" @click="openEdit(unit)">
                                    <i class="feather icon-edit-2" />
                                </button>
                                <button
                                    v-if="!unit.is_default"
                                    type="button"
                                    class="btn btn-sm btn-outline-danger"
                                    @click="destroyUnit(unit)"
                                >
                                    <i class="feather icon-trash-2" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Modal v-model:show="modalOpen" :title="editing ? t('Edit Unit') : t('Add Unit')">
            <form @submit.prevent="submit">
                <TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required />
                <TextInput v-model="form.short_name" :label="t('Short Name (e.g. pcs, kg)')" :error="form.errors.short_name" required />
                <div class="d-flex gap-4 mb-3">
                    <Checkbox v-model="form.is_default" :label="t('Default Unit')" />
                    <Checkbox v-model="form.is_active" :label="t('Active')" />
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-light" @click="modalOpen = false">{{ t('Cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Save') }}</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
