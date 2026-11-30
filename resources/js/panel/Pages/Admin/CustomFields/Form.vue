<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import FormCard from '@panel/Components/Form/FormCard.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import NumberInput from '@panel/Components/Form/NumberInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({ entities: [], types: [] }) },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    entity: record.value?.entity || props.options?.entities?.[0]?.value || 'product',
    name: record.value?.name || '',
    key: record.value?.key || '',
    type: record.value?.type || props.options?.types?.[0]?.value || 'text',
    options: Array.isArray(record.value?.options) ? [...record.value.options] : [],
    default_value: record.value?.default_value || '',
    rules: record.value?.rules || '',
    is_active: Boolean(record.value?.is_active ?? true),
    sort_order: Number(record.value?.sort_order ?? 0),
});

const needsOptions = computed(() => ['select', 'radio', 'checkbox'].includes(form.type));

function addOption() {
    form.options.push({ value: '', label: '' });
}

function submit() {
    if (isEdit.value) {
        form.put(route('admin.custom-fields.update', record.value.id));
    } else {
        form.post(route('admin.custom-fields.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Custom Field') : t('Create Custom Field')" />

    <div class="mv-form-page">
        <PageHeader
            :title="isEdit ? t('Edit Custom Field') : t('Create Custom Field')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Custom Fields'), url: route('admin.custom-fields.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit">
            <FormCard :title="t('Field Configuration')">
                <div class="row">
                    <div class="col-md-4"><SelectInput v-model="form.entity" :label="t('Entity')" :options="options.entities || []" :error="form.errors.entity" required /></div>
                    <div class="col-md-4"><TextInput v-model="form.name" :label="t('Label Name')" :error="form.errors.name" required /></div>
                    <div class="col-md-4"><TextInput v-model="form.key" :label="t('Field Key (snake_case)')" :error="form.errors.key" required /></div>
                </div>

                <div class="row">
                    <div class="col-md-4"><SelectInput v-model="form.type" :label="t('Field Type')" :options="options.types || []" :error="form.errors.type" required /></div>
                    <div class="col-md-4"><TextInput v-model="form.default_value" :label="t('Default Value')" /></div>
                    <div class="col-md-4"><NumberInput v-model="form.sort_order" :label="t('Sort Order')" :min="0" /></div>
                </div>

                <TextInput v-model="form.rules" :label="t('Validation Rules (e.g. required|string)')" :error="form.errors.rules" />

                <div v-if="needsOptions" class="mb-3 p-3 border rounded bg-light-subtle">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="small">{{ t('Select / Choice Options') }}</strong>
                        <button type="button" class="btn btn-xs btn-outline-primary" @click="addOption">+ {{ t('Add Option') }}</button>
                    </div>
                    <div v-for="(opt, idx) in form.options" :key="idx" class="row g-2 mb-2 align-items-center">
                        <div class="col-5"><input v-model="opt.value" type="text" placeholder="value" class="form-control form-control-sm" required /></div>
                        <div class="col-5"><input v-model="opt.label" type="text" placeholder="Label" class="form-control form-control-sm" required /></div>
                        <div class="col-2 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="form.options.splice(idx, 1)">
                                <i class="feather icon-trash-2" />
                            </button>
                        </div>
                    </div>
                </div>

                <Checkbox v-model="form.is_active" :label="t('Active')" class="mb-3" />

                <FormActions :processing="form.processing" :cancel-url="route('admin.custom-fields.index')" />
            </FormCard>
        </form>
    </div>
</template>
