<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';

useLegacyStyles(['themes/panel/dist/css/mv-import-hub-cards.min.css']);

const props = defineProps({
    panel: { type: String, default: 'admin' },
    statuses: { type: Array, default: () => [] },
    types: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    status: '',
    type: '',
    search: '',
});

function submit() {
    form.post(route(`${props.panel}.products.export.store`), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Export Products')" />

    <div>
        <PageHeader :title="t('Export Products CSV')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Export Products') }]">
            <template #actions>
                <Link v-if="panel === 'admin'" :href="route('admin.exports.index')" class="btn btn-sm btn-outline-primary">
                    {{ t('View Exports Queue') }}
                </Link>
            </template>
        </PageHeader>

        <div class="row">
            <div class="col-lg-6">
                <Card :title="t('Export Filters')">
                    <form @submit.prevent="submit">
                        <SelectInput v-model="form.status" :label="t('Status (optional)')" :options="statuses" :placeholder="t('All Statuses')" />
                        <SelectInput v-model="form.type" :label="t('Product Type (optional)')" :options="types" :placeholder="t('All Types')" />
                        <TextInput v-model="form.search" :label="t('Search Filter (optional)')" :placeholder="t('Name or SKU...')" />
                        <button type="submit" class="btn btn-primary btn-sm mt-2" :disabled="form.processing">
                            {{ form.processing ? t('Queueing...') : t('Queue CSV Export') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
