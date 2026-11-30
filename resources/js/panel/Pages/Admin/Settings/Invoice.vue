<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useMoney } from '@shared/composables/useMoney';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import { toBool } from '@shared/utils/settings';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextArea from '@panel/Components/Form/TextArea.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';
import MediaPicker from '@modules/MediaManager/resources/js/Components/MediaPicker.vue';

useLegacyStyles(['themes/panel/dist/css/invoice.min.css']);

const props = defineProps({
    group: { type: String, default: 'invoice' },
    settings: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({}) },
});

const { format: formatMoney } = useMoney();
const { t } = useTrans();

const logoPreviewUrl = ref(null);

const form = useForm({
    logo_id: props.settings?.logo_id || null,
    company_address: props.settings?.company_address || '',
    footer_note: props.settings?.footer_note || 'Thank you for shopping with us!',
    show_tax_column: toBool(props.settings?.show_tax_column, true),
});

function onLogoSelected(media) {
    logoPreviewUrl.value = media?.url || media?.thumb_url || null;
}

function submit() {
    form.put(route('admin.settings.update', 'invoice'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Invoice Settings')" />

    <div>
        <PageHeader
            :title="t('Invoice Settings')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Invoice Settings') }]"
        />

        <div class="row g-3">
            <div class="col-lg-5">
                <Card :title="t('Invoice Appearance')">
                    <form @submit.prevent="submit">
                        <MediaPicker
                            v-model="form.logo_id"
                            :label="t('Invoice Logo')"
                            :error="form.errors.logo_id"
                            @selected="onLogoSelected"
                        />
                        <TextArea
                            v-model="form.company_address"
                            :label="t('Company Address')"
                            :rows="3"
                            :error="form.errors.company_address"
                        />
                        <TextArea
                            v-model="form.footer_note"
                            :label="t('Footer Note')"
                            :rows="2"
                            :error="form.errors.footer_note"
                        />
                        <Switch v-model="form.show_tax_column" :label="t('Show Tax Column on Invoice')" />
                        <div class="mt-3">
                            <FormActions :processing="form.processing" />
                        </div>
                    </form>
                </Card>
            </div>

            <div class="col-lg-7">
                <Card :title="t('Live Preview')">
                    <div class="invoice-preview-box p-4 border rounded bg-white">
                        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                            <div>
                                <img
                                    v-if="logoPreviewUrl"
                                    :src="logoPreviewUrl"
                                    alt="Logo"
                                    style="max-height: 44px; object-fit: contain"
                                    class="mb-2"
                                />
                                <div v-else class="fw-bold fs-4 text-primary">INVOICE</div>
                                <pre class="small text-muted mb-0" style="font-family: inherit; white-space: pre-wrap">{{
                                    form.company_address || '123 Commerce Street, Dhaka'
                                }}</pre>
                            </div>
                            <div class="text-end small">
                                <div class="fw-bold fs-6">#INV-000101</div>
                                <div class="text-muted">{{ new Date().toLocaleDateString() }}</div>
                            </div>
                        </div>

                        <table class="table table-sm table-bordered mb-3">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ t('Product') }}</th>
                                    <th class="text-center">{{ t('Qty') }}</th>
                                    <th class="text-end">{{ t('Price') }}</th>
                                    <th v-if="form.show_tax_column" class="text-end">{{ t('Tax') }}</th>
                                    <th class="text-end">{{ t('Total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Sample Sneakers</td>
                                    <td class="text-center">2</td>
                                    <td class="text-end">{{ formatMoney(50) }}</td>
                                    <td v-if="form.show_tax_column" class="text-end">{{ formatMoney(5) }}</td>
                                    <td class="text-end fw-semibold">{{ formatMoney(form.show_tax_column ? 105 : 100) }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <div class="text-center small text-muted border-top pt-2">
                            {{ form.footer_note }}
                        </div>
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
