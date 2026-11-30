<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useTrans } from '@shared/composables/useTrans';
import SettingsShell from '@panel/Components/Settings/SettingsShell.vue';
import Card from '@panel/Components/UI/Card.vue';

const props = defineProps({
    language: { type: Object, required: true },
    translations: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '' }) },
});

const { t } = useTrans();
const langRecord = computed(() => props.language?.data || props.language);

const search = ref(props.filters?.search || '');
const rows = ref([]);
const saving = ref(false);

watch(
    () => props.translations?.data,
    (val) => {
        rows.value = (val || []).map((r) => ({ ...r }));
    },
    { immediate: true },
);

function doSearch() {
    router.get(route('admin.languages.translations.index', langRecord.value.id), { search: search.value }, { preserveState: true });
}

function saveAll() {
    saving.value = true;
    router.put(
        route('admin.languages.translations.update', langRecord.value.id),
        { translations: rows.value },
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
    <Head :title="`${t('Translations')}: ${langRecord.name}`" />

    <SettingsShell :title="`${t('Translations')}: ${langRecord.name} (${langRecord.code})`" active-group="languages">
        <Card>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <form @submit.prevent="doSearch" class="d-flex gap-2">
                    <input v-model="search" type="search" class="form-control form-control-sm" :placeholder="t('Search translation key or text...')" />
                    <button type="submit" class="btn btn-sm btn-outline-primary">{{ t('Filter') }}</button>
                </form>
                <div class="d-flex gap-2">
                    <Link :href="route('admin.languages.index')" class="btn btn-sm btn-outline-secondary">{{ t('Back') }}</Link>
                    <button type="button" class="btn btn-sm btn-primary" :disabled="saving" @click="saveAll">
                        {{ saving ? t('Saving...') : t('Save Changes') }}
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-2">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 45%">{{ t('Key') }}</th>
                            <th>{{ t('Translation') }} ({{ langRecord.code }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in rows" :key="item.key">
                            <td class="small font-monospace">{{ item.key }}</td>
                            <td>
                                <input v-model="item.value" type="text" class="form-control form-control-sm" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="(translations.links || []).length > 3" class="d-flex justify-content-end gap-1 mt-2 flex-wrap">
                <Link
                    v-for="(lnk, idx) in translations.links"
                    :key="idx"
                    :href="lnk.url || '#'"
                    class="btn btn-xs"
                    :class="lnk.active ? 'btn-primary' : 'btn-outline-secondary'"
                    v-html="lnk.label"
                />
            </div>
        </Card>
    </SettingsShell>
</template>
