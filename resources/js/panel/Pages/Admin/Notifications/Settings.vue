<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useTrans } from '@shared/composables/useTrans';
import { useLegacyStyles } from '@shared/composables/useLegacyStyles';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';

useLegacyStyles(['themes/panel/dist/css/notification.min.css']);

const props = defineProps({
    settings: { type: Array, default: () => [] },
    audiences: { type: Array, default: () => [] },
    channels: { type: Array, default: () => ['mail', 'sms', 'database'] },
});

const { t } = useTrans();
const saving = ref(false);
const localItems = ref((props.settings || []).map((s) => ({ ...s, channels: [...(s.channels || [])] })));

function toggleChannel(row, channel) {
    const idx = row.channels.indexOf(channel);
    if (idx === -1) {
        row.channels.push(channel);
    } else {
        row.channels.splice(idx, 1);
    }
}

function saveAll() {
    saving.value = true;
    router.put(
        route('admin.notifications.settings.update'),
        { items: localItems.value },
        {
            preserveScroll: true,
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="t('Notification Matrix')" />

    <div>
        <PageHeader
            :title="t('Notification Settings')"
            :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Notification Settings') }]"
        >
            <template #actions>
                <button type="button" class="btn btn-sm btn-primary" :disabled="saving" @click="saveAll">
                    {{ saving ? t('Saving...') : t('Save Matrix') }}
                </button>
            </template>
        </PageHeader>

        <Card>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ t('Event') }}</th>
                            <th>{{ t('Audience') }}</th>
                            <th v-for="ch in channels" :key="ch" class="text-center text-uppercase">{{ ch }}</th>
                            <th class="text-center">{{ t('Enabled') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in localItems" :key="`${row.event}-${row.audience}`">
                            <td class="fw-medium font-monospace small">{{ row.event }}</td>
                            <td class="text-capitalize">{{ row.audience }}</td>
                            <td v-for="ch in channels" :key="ch" class="text-center">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    :checked="row.channels.includes(ch)"
                                    @change="toggleChannel(row, ch)"
                                />
                            </td>
                            <td class="text-center">
                                <input v-model="row.is_active" type="checkbox" class="form-check-input" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </div>
</template>
