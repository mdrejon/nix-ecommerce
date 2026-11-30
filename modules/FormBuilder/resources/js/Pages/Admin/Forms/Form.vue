<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import draggable from 'vuedraggable';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SlugInput from '@panel/Components/Form/SlugInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import FormSchemaRenderer from '@modules/FormBuilder/resources/js/Components/FormSchemaRenderer.vue';

const props = defineProps({
    form: { type: Object, default: null },
    types: { type: Array, default: () => [] },
    visibilities: { type: Array, default: () => [] },
    field_types: { type: Array, default: () => ['text', 'textarea', 'number', 'email', 'tel', 'select', 'radio', 'checkbox', 'date', 'file'] },
});

const { t } = useTrans();
const isEdit = computed(() => Boolean(props.form?.id));
const showPreview = ref(false);
const previewData = ref({});

const formData = useForm({
    name: props.form?.name || '',
    slug: props.form?.slug || '',
    type: props.form?.type || props.types?.[0]?.value || 'custom',
    visibility: props.form?.visibility || props.visibilities?.[0]?.value || 'public',
    allows_edit: Boolean(props.form?.allows_edit ?? true),
    is_active: Boolean(props.form?.is_active ?? true),
    fields: (props.form?.fields || []).length
        ? props.form.fields.map((f) => ({
              key: f.key || 'field_1',
              label: f.label || 'Field',
              type: f.type || 'text',
              required: Boolean(f.required ?? false),
              options: Array.isArray(f.options) ? [...f.options] : [],
              placeholder: f.placeholder || '',
              help: f.help || '',
              width: f.width || 'full',
          }))
        : [{ key: 'full_name', label: 'Full Name', type: 'text', required: true, options: [], placeholder: '', help: '', width: 'full' }],
});

const selectedIdx = ref(0);
const selectedField = computed(() => formData.fields[selectedIdx.value] || null);

function addField(type = 'text') {
    const idx = formData.fields.length + 1;
    formData.fields.push({
        key: `field_${idx}`,
        label: `New ${type} field`,
        type,
        required: false,
        options: ['select', 'radio'].includes(type) ? ['Option 1', 'Option 2'] : [],
        placeholder: '',
        help: '',
        width: 'full',
    });
    selectedIdx.value = formData.fields.length - 1;
}

function removeField(idx) {
    if (formData.fields.length > 1) {
        formData.fields.splice(idx, 1);
        selectedIdx.value = Math.max(0, Math.min(selectedIdx.value, formData.fields.length - 1));
    }
}

function updateOptionsText(str) {
    if (!selectedField.value) {
        return;
    }
    selectedField.value.options = String(str)
        .split('\n')
        .map((s) => s.trim())
        .filter(Boolean);
}

function submit() {
    if (isEdit.value) {
        formData.put(route('admin.forms.update', props.form.id), { preserveScroll: true });
    } else {
        formData.post(route('admin.forms.store'));
    }
}
</script>

<template>
    <Head :title="isEdit ? t('Edit Form') : t('Create Form')" />

    <div>
        <PageHeader
            :title="isEdit ? `${t('Edit Form')}: ${form.name}` : t('Create Form')"
            :breadcrumbs="[
                { label: t('Dashboard'), url: route('admin.dashboard') },
                { label: t('Forms'), url: route('admin.forms.index') },
                { label: isEdit ? t('Edit') : t('Create') },
            ]"
        >
            <template #actions>
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="showPreview = !showPreview">
                    {{ showPreview ? t('Back to Builder') : t('Preview Form') }}
                </button>
            </template>
        </PageHeader>

        <Card v-if="showPreview" :title="`${t('Live Preview')}: ${formData.name || t('Untitled Form')}`">
            <FormSchemaRenderer :fields="formData.fields" :model-value="previewData" />
        </Card>

        <form v-else @submit.prevent="submit" class="row g-3">
            <div class="col-12">
                <Card :title="t('Form Metadata')">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <TextInput v-model="formData.name" :label="t('Name')" :error="formData.errors.name" required />
                        </div>
                        <div class="col-md-3">
                            <SlugInput v-model="formData.slug" :source="formData.name" :label="t('Slug')" :error="formData.errors.slug" />
                        </div>
                        <div class="col-md-2">
                            <SelectInput v-model="formData.type" :label="t('Type')" :options="types" />
                        </div>
                        <div class="col-md-2">
                            <SelectInput v-model="formData.visibility" :label="t('Visibility')" :options="visibilities" />
                        </div>
                        <div class="col-md-2 pt-3">
                            <Switch v-model="formData.is_active" :label="t('Active')" />
                            <Switch v-model="formData.allows_edit" :label="t('Editable')" />
                        </div>
                    </div>
                </Card>
            </div>

            <div class="col-lg-5">
                <Card :title="t('Field Palette & Order')">
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <button
                            v-for="ft in field_types"
                            :key="ft"
                            type="button"
                            class="btn btn-xs btn-outline-primary text-capitalize"
                            @click="addField(ft)"
                        >
                            + {{ ft }}
                        </button>
                    </div>

                    <draggable v-model="formData.fields" item-key="key" handle=".fb-drag" class="d-flex flex-column gap-2">
                        <template #item="{ element, index }">
                            <div
                                class="p-2 border rounded d-flex justify-content-between align-items-center"
                                :class="selectedIdx === index ? 'border-primary bg-primary-subtle' : 'bg-white'"
                                style="cursor: pointer"
                                @click="selectedIdx = index"
                            >
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fb-drag text-muted" style="cursor: grab">☰</span>
                                    <div>
                                        <div class="fw-semibold small">
                                            {{ element.label }} <span v-if="element.required" class="text-danger">*</span>
                                        </div>
                                        <div class="text-muted" style="font-size: 11px">{{ element.key }} · {{ element.type }}</div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-danger" @click.stop="removeField(index)">&times;</button>
                            </div>
                        </template>
                    </draggable>
                </Card>
            </div>

            <div class="col-lg-7">
                <Card v-if="selectedField" :title="`${t('Field Properties')}: ${selectedField.label}`">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <TextInput v-model="selectedField.label" :label="t('Label')" required />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="selectedField.key" :label="t('Key (a-z, 0-9, _)')" required />
                        </div>
                        <div class="col-md-6">
                            <SelectInput
                                v-model="selectedField.type"
                                :label="t('Field Type')"
                                :options="field_types.map((ft) => ({ value: ft, label: ft.toUpperCase() }))"
                            />
                        </div>
                        <div class="col-md-6">
                            <SelectInput
                                v-model="selectedField.width"
                                :label="t('Width')"
                                :options="[
                                    { value: 'full', label: t('Full Width (12 cols)') },
                                    { value: 'half', label: t('Half Width (6 cols)') },
                                ]"
                            />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="selectedField.placeholder" :label="t('Placeholder')" />
                        </div>
                        <div class="col-md-6">
                            <TextInput v-model="selectedField.help" :label="t('Help Text')" />
                        </div>
                    </div>

                    <div v-if="['select', 'radio'].includes(selectedField.type)" class="mb-2">
                        <label class="form-label small fw-medium">{{ t('Options (one per line)') }}</label>
                        <textarea
                            class="form-control form-control-sm"
                            rows="3"
                            :value="(selectedField.options || []).join('\n')"
                            @input="(e) => updateOptionsText(e.target.value)"
                        />
                    </div>

                    <Switch v-model="selectedField.required" :label="t('Required field')" />
                </Card>

                <div class="mt-3 d-flex justify-content-end">
                    <FormActions :processing="formData.processing" :cancel-url="route('admin.forms.index')" />
                </div>
            </div>
        </form>
    </div>
</template>
