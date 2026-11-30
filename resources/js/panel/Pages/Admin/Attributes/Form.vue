<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import FormCard from '@panel/Components/Form/FormCard.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import MultiSelect from '@panel/Components/Form/MultiSelect.vue';
import NumberInput from '@panel/Components/Form/NumberInput.vue';
import Checkbox from '@panel/Components/Form/Checkbox.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

const props = defineProps({
    item: { type: Object, default: null },
    options: { type: Object, default: () => ({ types: [], categories: [] }) },
});

const { t } = useTrans();
const record = computed(() => props.item?.data || props.item || null);
const isEdit = computed(() => Boolean(record.value?.id));

const form = useForm({
    name: record.value?.name || '',
    slug: record.value?.slug || '',
    type: record.value?.type || props.options?.types?.[0]?.value || 'select',
    is_filterable: Boolean(record.value?.is_filterable ?? true),
    is_required: Boolean(record.value?.is_required ?? false),
    is_active: Boolean(record.value?.is_active ?? true),
    sort_order: Number(record.value?.sort_order ?? 0),
    category_ids: record.value?.category_ids || [],
    values: (record.value?.values || []).map((v, idx) => ({
        id: v.id || null,
        value: v.value || '',
        slug: v.slug || '',
        color_code: v.color_code || '',
        image_id: v.image_id || null,
        sort_order: v.sort_order ?? idx,
    })),
});

function addValueRow() {
    form.values.push({
        id: null,
        value: '',
        slug: '',
        color_code: '',
        image_id: null,
        sort_order: form.values.length,
    });
}

function removeValueRow(index) {
    form.values.splice(index, 1);
}

function submit() {
    if (isEdit.value) {
        form.put(route('admin.attributes.update', record.value.id));
    } else {
        form.post(route('admin.attributes.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Attribute') : t('Create Attribute')" />

    <div class="mv-form-page">
        <PageHeader
            :title="isEdit ? t('Edit Attribute') : t('Create Attribute')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Attributes'), url: route('admin.attributes.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        />

        <form @submit.prevent="submit">
            <FormCard :title="t('Attribute Details')">
                <div class="row">
                    <div class="col-md-4"><TextInput v-model="form.name" :label="t('Name')" :error="form.errors.name" required /></div>
                    <div class="col-md-4"><SlugInput v-model="form.slug" :source="form.name" :label="t('Slug')" :error="form.errors.slug" /></div>
                    <div class="col-md-4"><SelectInput v-model="form.type" :label="t('Type')" :options="options.types || []" :error="form.errors.type" required /></div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <MultiSelect
                            v-model="form.category_ids"
                            :label="t('Bind to Categories (Optional)')"
                            :options="(options.categories || []).map((c) => ({ value: c.id, label: c.name }))"
                        />
                    </div>
                    <div class="col-md-4"><NumberInput v-model="form.sort_order" :label="t('Sort Order')" :min="0" /></div>
                </div>

                <div class="d-flex flex-wrap gap-4 mb-4">
                    <Checkbox v-model="form.is_filterable" :label="t('Use in Storefront Filters')" />
                    <Checkbox v-model="form.is_required" :label="t('Required')" />
                    <Checkbox v-model="form.is_active" :label="t('Active')" />
                </div>

                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0 fw-semibold">{{ t('Attribute Values') }}</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" @click="addValueRow">
                        + {{ t('Add Value') }}
                    </button>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>{{ t('Value') }} *</th>
                                <th>{{ t('Color Swatch') }}</th>
                                <th>{{ t('Swatch Image') }}</th>
                                <th style="width: 90px">{{ t('Order') }}</th>
                                <th style="width: 60px" />
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="form.values.length === 0">
                                <td colspan="5" class="text-center text-muted small py-3">{{ t('No values added yet.') }}</td>
                            </tr>
                            <tr v-for="(val, idx) in form.values" :key="idx">
                                <td>
                                    <input v-model="val.value" type="text" class="form-control form-control-sm" required />
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <input v-model="val.color_code" type="color" class="form-control form-control-color form-control-sm" />
                                        <input v-model="val.color_code" type="text" class="form-control form-control-sm" placeholder="#000000" />
                                    </div>
                                </td>
                                <td>
                                    <MediaPicker v-model="val.image_id" />
                                </td>
                                <td>
                                    <input v-model.number="val.sort_order" type="number" min="0" class="form-control form-control-sm" />
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="removeValueRow(idx)">
                                        <i class="feather icon-trash-2" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <FormActions :processing="form.processing" :cancel-url="route('admin.attributes.index')" />
            </FormCard>
        </form>
    </div>
</template>
