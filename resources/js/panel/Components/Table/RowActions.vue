<script setup>
import { Link, router } from '@inertiajs/vue3';
import { useConfirm } from '@shared/composables/useConfirm';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    showUrl: {
        type: String,
        default: '',
    },
    editUrl: {
        type: String,
        default: '',
    },
    deleteUrl: {
        type: String,
        default: '',
    },
    deleteTitle: {
        type: String,
        default: '',
    },
    deleteMethod: {
        type: String,
        default: 'delete',
    },
    /**
     * Extra icon actions: [{ label, icon, href?, onClick?, danger? }].
     * `href` renders an Inertia link; otherwise `onClick` is called.
     */
    actions: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['deleted']);
const { confirm } = useConfirm();
const { t } = useTrans();

async function handleDelete() {
    const ok = await confirm({
        title: props.deleteTitle || t('Delete record?'),
        text: t('This action cannot be undone.'),
        danger: true,
    });
    if (!ok) {
        return;
    }

    router[props.deleteMethod](props.deleteUrl, {
        preserveScroll: true,
        onSuccess: () => emit('deleted'),
    });
}
</script>

<template>
    <div class="d-inline-flex align-items-center gap-2">
        <slot name="before" />
        <template v-for="(action, idx) in actions" :key="`${action.label}-${idx}`">
            <Link
                v-if="action.href"
                :href="action.href"
                class="action-icon text-decoration-none"
                :class="{ 'text-danger': action.danger }"
                :title="action.label"
                :aria-label="action.label"
            >
                <i :class="action.icon || 'feather icon-chevron-right'" />
            </Link>
            <button
                v-else
                type="button"
                class="action-icon border-0 bg-transparent p-0"
                :class="{ 'text-danger': action.danger }"
                :title="action.label"
                :aria-label="action.label"
                @click="action.onClick?.()"
            >
                <i :class="action.icon || 'feather icon-chevron-right'" />
            </button>
        </template>
        <Link
            v-if="showUrl"
            :href="showUrl"
            class="action-icon text-decoration-none"
            :title="t('View')"
        >
            <i class="feather icon-eye" />
        </Link>
        <Link
            v-if="editUrl"
            :href="editUrl"
            class="action-icon text-decoration-none"
            :title="t('Edit')"
        >
            <i class="feather icon-edit-1" />
        </Link>
        <button
            v-if="deleteUrl"
            type="button"
            class="action-icon border-0 bg-transparent text-danger p-0"
            :title="t('Delete')"
            @click="handleDelete"
        >
            <i class="feather icon-trash" />
        </button>
        <slot name="after" />
    </div>
</template>
