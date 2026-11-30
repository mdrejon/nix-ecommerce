<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import TextInput from '@panel/Components/Form/TextInput.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    group: { type: String, default: 'preference' },
    settings: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({ symbol_positions: [], timezones: [] }) },
});

const { t } = useTrans();

const form = useForm({
    date_format: props.settings?.date_format || 'Y-m-d',
    time_format: props.settings?.time_format || 'H:i',
    date_separator: props.settings?.date_separator || '-',
    default_timezone: props.settings?.default_timezone || 'UTC',
    row_per_page: Number(props.settings?.row_per_page ?? 25),
    decimal_digits: Number(props.settings?.decimal_digits ?? 2),
    hide_decimal: toBool(props.settings?.hide_decimal, false),
    thousand_separator: props.settings?.thousand_separator || ',',
    symbol_position: props.settings?.symbol_position || 'left',
    file_size: Number(props.settings?.file_size ?? 5120),
    guest_checkout: toBool(props.settings?.guest_checkout, true),
    password_min_length: Number(props.settings?.password_min_length ?? 8),
    password_require_mixed: toBool(props.settings?.password_require_mixed, false),
});

function submit() {
    form.put(route('admin.settings.update', 'preference'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Preferences')" />

    <SettingsShell :title="t('Preferences')" active-group="preference">
        <form @submit.prevent="submit">
            <Card :title="t('Formatting, Pagination & Security')">
                <div class="row g-2">
                    <div class="col-md-4">
                        <TextInput v-model="form.date_format" :label="t('Date Format')" :error="form.errors.date_format" required />
                    </div>
                    <div class="col-md-4">
                        <TextInput v-model="form.time_format" :label="t('Time Format')" />
                    </div>
                    <div class="col-md-4">
                        <SelectInput
                            v-model="form.default_timezone"
                            :label="t('Timezone')"
                            :options="(options.timezones || []).map((tz) => ({ value: tz, label: tz }))"
                            :error="form.errors.default_timezone"
                        />
                    </div>
                    <div class="col-md-3">
                        <TextInput v-model="form.row_per_page" type="number" :label="t('Rows per Page')" :error="form.errors.row_per_page" />
                    </div>
                    <div class="col-md-3">
                        <TextInput v-model="form.decimal_digits" type="number" :label="t('Decimal Digits')" :error="form.errors.decimal_digits" />
                    </div>
                    <div class="col-md-3">
                        <TextInput v-model="form.thousand_separator" :label="t('Thousand Separator')" />
                    </div>
                    <div class="col-md-3">
                        <SelectInput v-model="form.symbol_position" :label="t('Currency Symbol Position')" :options="options.symbol_positions || []" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.file_size" type="number" :label="t('Max Upload Size (KB)')" />
                    </div>
                    <div class="col-md-6">
                        <TextInput v-model="form.password_min_length" type="number" :label="t('Min Password Length')" />
                    </div>
                </div>

                <Switch v-model="form.hide_decimal" :label="t('Hide Zero Decimals (.00)')" />
                <Switch v-model="form.guest_checkout" :label="t('Enable Guest Checkout')" />
                <Switch v-model="form.password_require_mixed" :label="t('Require Mixed Case Passwords')" />

                <div class="mt-3">
                    <FormActions :processing="form.processing" />
                </div>
            </Card>
        </form>
    </SettingsShell>
</template>
