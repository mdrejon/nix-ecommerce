<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

useLegacyStyles(['themes/panel/dist/css/mv-import-hub-cards.min.css']);

const props = defineProps({
    panel: { type: String, default: 'admin' },
});

const { t } = useTrans();

const form = useForm({ file: null });

function submit() {
    form.post(route(`${props.panel}.products.import.store`), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset('file'),
    });
}
</script>

<template>
    <Head :title="t('Import Products')" />

    <div>
        <PageHeader :title="t('Import Products CSV')" :breadcrumbs="[{ label: t('Dashboard'), url: route(`${panel}.dashboard`) }, { label: t('Import Products') }]">
            <template #actions>
                <a :href="route(`${panel}.products.import.sample`)" class="btn btn-sm btn-outline-secondary me-2">
                    <i class="feather icon-download me-1" />{{ t('Download Sample CSV') }}
                </a>
                <Link v-if="panel === 'admin'" :href="route('admin.imports.index')" class="btn btn-sm btn-outline-primary">
                    {{ t('View Import Queue') }}
                </Link>
            </template>
        </PageHeader>

        <div class="row">
            <div class="col-lg-6">
                <Card :title="t('Upload Product CSV')">
                    <form @submit.prevent="submit">
                        <p class="small text-muted">
                            {{ t('Required columns: sku, name, type, regular_price. Optional: sale_price, stock_qty, status, category, brand, barcode, short_description.') }}
                        </p>
                        <input
                            type="file"
                            accept=".csv,.txt"
                            class="form-control mb-2"
                            @change="(e) => (form.file = e.target.files?.[0] || null)"
                            required
                        />
                        <div v-if="form.errors.file" class="text-danger small mb-2">{{ form.errors.file }}</div>
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="form.processing">
                            {{ form.processing ? t('Uploading...') : t('Start Import') }}
                        </button>
                    </form>
                </Card>
            </div>
        </div>
    </div>
</template>
