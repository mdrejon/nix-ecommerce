<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import Switch from '@panel/Components/Form/Switch.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    settings: { type: Object, default: () => ({}) },
    countries: { type: Array, default: () => [] },
});

const { t } = useTrans();

const form = useForm({
    default_country: props.settings?.default_country || 'BD',
    detect_by_ip: toBool(props.settings?.detect_by_ip, true),
});

function submit() {
    form.put(route('admin.geolocale.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('GeoLocale Settings')" />

    <SettingsShell :title="t('GeoLocale Settings')" active-group="general">
        <Card :title="t('IP & Default Region Detection')">
            <form @submit.prevent="submit" class="col-md-6 p-0">
                <SelectInput
                    v-model="form.default_country"
                    :label="t('Default Fallback Country')"
                    :options="countries.map((c) => ({ value: c.iso2, label: `${c.name} (${c.iso2})` }))"
                    :error="form.errors.default_country"
                />
                <Switch v-model="form.detect_by_ip" :label="t('Detect Customer Country Automatically by IP')" />
                <div class="mt-3">
                    <FormActions :processing="form.processing" />
                </div>
            </form>
        </Card>
    </SettingsShell>
</template>
