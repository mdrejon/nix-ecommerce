<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';

defineProps({
    transfers: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    entity: 'countries',
    file: null,
});

function onFileChange(e) {
    form.file = e.target.files?.[0] || null;
}

function submit() {
    form.post(route('admin.locations.import.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset('file'),
    });
}
</script>

<template>
    <Head :title="t('Import Locations')" />

    <div>
        <PageHeader :title="t('Import Locations CSV')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Import Locations') }]" />

        <div class="row g-3">
            <div class="col-lg-5">
                <Card :title="t('Upload CSV')">
                    <form @submit.prevent="submit">
                        <SelectInput
                            v-model="form.entity"
                            :label="t('Location Level')"
                            :options="[
                                { value: 'countries', label: t('Countries') },
                                { value: 'states', label: t('States / Divisions') },
                                { value: 'cities', label: t('Cities') },
                            ]"
                        />
                        <div class="mb-3">
                            <label class="form-label small fw-medium">{{ t('CSV File') }}</label>
                            <input type="file" accept=".csv,.txt" class="form-control form-control-sm" @change="onFileChange" required />
                            <div v-if="form.errors.file" class="text-danger small mt-1">{{ form.errors.file }}</div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary" :disabled="form.processing">{{ t('Queue Import') }}</button>
                    </form>
                </Card>
            </div>

            <div class="col-lg-7">
                <Card :title="t('Recent Imports')">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Entity') }}</th>
                                    <th>{{ t('Status') }}</th>
                                    <th>{{ t('Processed') }}</th>
                                    <th>{{ t('Date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tr in transfers" :key="tr.id">
                                    <td class="text-capitalize">{{ tr.entity }}</td>
                                    <td><span class="badge bg-info-subtle text-info text-capitalize">{{ tr.status }}</span></td>
                                    <td>{{ tr.processed_rows ?? 0 }} / {{ tr.total_rows ?? '-' }}</td>
                                    <td class="small text-muted">{{ new Date(tr.created_at).toLocaleString() }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
