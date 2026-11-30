<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { toBool } from '@shared/utils/settings';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';
import SelectInput from '@panel/Components/Form/SelectInput.vue';
import FormActions from '@panel/Components/Form/FormActions.vue';

const props = defineProps({
    settings: { type: Object, default: () => ({}) },
    fields: { type: Array, default: () => [] },
});

const { t } = useTrans();

const initial = {
    city_input_type: props.settings?.city_input_type || 'dropdown',
};
for (const field of props.fields || []) {
    initial[`${field}_visible`] = toBool(props.settings?.[`${field}_visible`], true);
    initial[`${field}_required`] = toBool(props.settings?.[`${field}_required`], ['first_name', 'phone', 'street_address_1', 'country'].includes(field));
}

const form = useForm(initial);

function submit() {
    form.put(route('admin.address.settings.update'), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Checkout Address Fields')" />

    <SettingsShell :title="t('Address Field Configuration')" active-group="order">
        <form @submit.prevent="submit">
            <Card :title="t('Checkout Address Field Rules')">
                <div class="col-md-4 p-0 mb-3">
                    <SelectInput
                        v-model="form.city_input_type"
                        :label="t('City Input Mode')"
                        :options="[
                            { value: 'dropdown', label: t('Cascading Dropdown') },
                            { value: 'text', label: t('Free Text Input') },
                        ]"
                    />
                </div>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>{{ t('Field') }}</th>
                                <th class="text-center">{{ t('Visible') }}</th>
                                <th class="text-center">{{ t('Required') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="field in fields" :key="field">
                                <td class="text-capitalize">{{ String(field).replaceAll('_', ' ') }}</td>
                                <td class="text-center">
                                    <input v-model="form[`${field}_visible`]" type="checkbox" class="form-check-input" />
                                </td>
                                <td class="text-center">
                                    <input v-model="form[`${field}_required`]" type="checkbox" class="form-check-input" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <FormActions :processing="form.processing" />
            </Card>
        </form>
    </SettingsShell>
</template>
