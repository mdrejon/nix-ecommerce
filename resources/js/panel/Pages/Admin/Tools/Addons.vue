<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import { useConfirm } from '@shared/composables/useConfirm';
import PageHeader from '@panel/Components/Layout/PageHeader.vue';
import Card from '@panel/Components/UI/Card.vue';
import StatusBadge from '@panel/Components/Table/StatusBadge.vue';

const props = defineProps({
    modules: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({ edit: true }) },
});

const { t } = useTrans();
const { confirm } = useConfirm();
const filterText = ref('');

function toggleModule(mod) {
    if (mod.required) {
        return;
    }
    if (mod.enabled) {
        confirm({
            title: t('Disable Addon'),
            text: t('Disable module :name?', { name: mod.name }),
            confirmText: t('Disable'),
            danger: true,
        }).then((ok) => {
            if (ok) {
                router.post(route('admin.addons.disable', mod.name), {}, { preserveScroll: true });
            }
        });
    } else {
        router.post(route('admin.addons.enable', mod.name), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="t('Addon Manager')" />

    <div>
        <PageHeader :title="t('Addon Manager')" :breadcrumbs="[{ label: t('Dashboard'), url: route('admin.dashboard') }, { label: t('Addons') }]">
            <template #actions>
                <input v-model="filterText" type="search" class="form-control form-control-sm" :placeholder="t('Filter modules...')" />
            </template>
        </PageHeader>

        <div class="row g-3">
            <div
                v-for="m in modules.filter((mod) => !filterText || mod.name.toLowerCase().includes(filterText.toLowerCase()))"
                :key="m.name"
                class="col-md-6 col-xl-4"
            >
                <Card>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="fw-semibold mb-0">{{ m.name }}</h6>
                            <span class="small text-muted">v{{ m.version }} · {{ m.type }}</span>
                        </div>
                        <StatusBadge
                            :value="m.enabled ? 'enabled' : 'disabled'"
                            :label="m.enabled ? t('Active') : t('Disabled')"
                            :color="m.enabled ? 'success' : 'secondary'"
                        />
                    </div>
                    <p class="small text-muted mb-3">{{ m.description }}</p>

                    <div class="d-flex justify-content-between align-items-center">
                        <span v-if="m.required" class="badge bg-info-subtle text-info">{{ t('Core Required') }}</span>
                        <span v-else-if="(m.requires || []).length" class="small text-muted">{{ t('Requires') }}: {{ m.requires.join(', ') }}</span>
                        <span v-else />

                        <button
                            v-if="can.edit && !m.required"
                            type="button"
                            class="btn btn-sm"
                            :class="m.enabled ? 'btn-outline-danger' : 'btn-primary'"
                            @click="toggleModule(m)"
                        >
                            {{ m.enabled ? t('Disable') : t('Enable') }}
                        </button>
                    </div>
                </Card>
            </div>
        </div>
    </div>
</template>
