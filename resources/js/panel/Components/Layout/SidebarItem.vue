<script setup>
import { Link } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    item: {
        type: Object,
        required: true,
    },
    collapsed: {
        type: Boolean,
        default: false,
    },
    /** 0 = top-level item; >0 = item inside a `.pcoded-submenu` (rendered like the Datta Able markup). */
    depth: {
        type: Number,
        default: 0,
    },
});

const { t } = useTrans();

const hasChildren = Array.isArray(props.item.children) && props.item.children.length > 0;
const isChildActive = (children = []) =>
    children.some((c) => c.active || (Array.isArray(c.children) && isChildActive(c.children)));

const isOpen = ref(Boolean(props.item.active || (hasChildren && isChildActive(props.item.children))));

watch(
    () => props.item,
    (next) => {
        if (next?.active || (next?.children && isChildActive(next.children))) {
            isOpen.value = true;
        }
    },
    { deep: true }
);

function toggle() {
    isOpen.value = !isOpen.value;
}
</script>

<template>
    <li v-if="depth > 0 && !hasChildren" :class="{ active: item.active }">
        <Link v-if="item.url" :href="item.url" class="d-flex align-items-center" :aria-current="item.active ? 'page' : undefined">
            <span class="pcoded-micon"><i :class="item.icon || ''" aria-hidden="true" /></span>{{ t(item.label) }}
        </Link>
        <span v-else class="d-flex align-items-center text-muted">
            <span class="pcoded-micon"><i aria-hidden="true" /></span>{{ t(item.label) }}
        </span>
    </li>

    <li
        v-else
        class="nav-item"
        :class="{
            'pcoded-hasmenu': hasChildren,
            'pcoded-trigger': hasChildren && isOpen,
            active: item.active || (hasChildren && isChildActive(item.children)),
        }"
    >
        <a
            v-if="hasChildren"
            href="javascript:void(0)"
            class="nav-link"
            :aria-expanded="isOpen"
            @click.prevent="toggle"
        >
            <span v-if="item.icon" class="pcoded-micon">
                <i :class="item.icon" aria-hidden="true" />
            </span>
            <span class="pcoded-mtext">{{ t(item.label) }}</span>
            <span v-if="item.badge" class="badge bg-warning text-dark ms-auto">{{ item.badge }}</span>
        </a>

        <Link
            v-else-if="item.url"
            :href="item.url"
            class="nav-link"
        >
            <span v-if="item.icon" class="pcoded-micon">
                <i :class="item.icon" aria-hidden="true" />
            </span>
            <span class="pcoded-mtext">{{ t(item.label) }}</span>
            <span v-if="item.badge" class="badge bg-warning text-dark ms-auto">{{ item.badge }}</span>
        </Link>

        <span v-else class="nav-link text-muted">
            <span v-if="item.icon" class="pcoded-micon">
                <i :class="item.icon" aria-hidden="true" />
            </span>
            <span class="pcoded-mtext">{{ t(item.label) }}</span>
        </span>

        <ul v-if="hasChildren && isOpen" class="pcoded-submenu sub-menu-custom" style="display: block;">
            <SidebarItem
                v-for="child in item.children"
                :key="child.key || child.label"
                :item="child"
                :collapsed="collapsed"
                :depth="depth + 1"
            />
        </ul>
    </li>
</template>
