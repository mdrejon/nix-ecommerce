<script setup>
import { ref, watch } from 'vue';
import http from '@shared/utils/http';
import { useTrans } from '@shared/composables/useTrans';

const props = defineProps({
    modelValue: { type: Object, required: true },
    countries: { type: Array, default: () => [] },
    prefix: { type: String, default: 'billing' },
    errors: { type: Object, default: () => ({}) },
});

const emit = defineEmits(['update:modelValue', 'address-changed']);
const { t } = useTrans();

const states = ref([]);
const cities = ref([]);

function fieldError(name) {
    return props.errors?.[`${props.prefix}.${name}`] || null;
}

function updateField(key, val) {
    const next = { ...props.modelValue, [key]: val };
    if (key === 'country_id') {
        next.state_id = '';
        next.city_id = '';
    }
    if (key === 'state_id') {
        next.city_id = '';
    }
    emit('update:modelValue', next);
    if (['country_id', 'state_id', 'city_id', 'zip'].includes(key)) {
        emit('address-changed', next);
    }
}

watch(
    () => props.modelValue?.country_id,
    async (countryId) => {
        states.value = [];
        cities.value = [];
        if (!countryId) {
            return;
        }
        try {
            const { data } = await http.get(route('ajax.locations.states'), {
                params: { country_id: countryId },
            });
            states.value = data.states || data.data || (Array.isArray(data) ? data : []);
        } catch {
            states.value = [];
        }
    },
    { immediate: true },
);

watch(
    () => props.modelValue?.state_id,
    async (stateId) => {
        cities.value = [];
        if (!stateId) {
            return;
        }
        try {
            const { data } = await http.get(route('ajax.locations.cities'), {
                params: { state_id: stateId, country_id: props.modelValue?.country_id },
            });
            cities.value = data.cities || data.data || (Array.isArray(data) ? data : []);
        } catch {
            cities.value = [];
        }
    },
    { immediate: true },
);
</script>

<template>
    <div class="tw-grid tw-grid-cols-1 sm:tw-grid-cols-2 tw-gap-3.5">
        <div>
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('First Name') }} *</label>
            <input
                :name="`${prefix}.first_name`"
                :value="modelValue.first_name"
                type="text"
                required
                class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                @input="updateField('first_name', $event.target.value)"
            />
            <p v-if="fieldError('first_name')" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ fieldError('first_name') }}</p>
        </div>

        <div>
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Last Name') }}</label>
            <input
                :name="`${prefix}.last_name`"
                :value="modelValue.last_name"
                type="text"
                class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                @input="updateField('last_name', $event.target.value)"
            />
        </div>

        <div>
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Phone') }} *</label>
            <input
                :name="`${prefix}.phone`"
                :value="modelValue.phone"
                type="tel"
                required
                class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                @input="updateField('phone', $event.target.value)"
            />
            <p v-if="fieldError('phone')" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ fieldError('phone') }}</p>
        </div>

        <div>
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Email') }}</label>
            <input
                :name="`${prefix}.email`"
                :value="modelValue.email"
                type="email"
                class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                @input="updateField('email', $event.target.value)"
            />
            <p v-if="fieldError('email')" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ fieldError('email') }}</p>
        </div>

        <div class="sm:tw-col-span-2">
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Street Address') }} *</label>
            <input
                :name="`${prefix}.address_1`"
                :value="modelValue.address_1"
                type="text"
                required
                class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                @input="updateField('address_1', $event.target.value)"
            />
            <p v-if="fieldError('address_1')" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ fieldError('address_1') }}</p>
        </div>

        <div>
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Country') }} *</label>
            <select
                :name="`${prefix}.country_id`"
                :value="modelValue.country_id"
                required
                class="tw-w-full tw-h-9 tw-px-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white focus:tw-outline-none focus:tw-border-[#fcca19]"
                @change="updateField('country_id', $event.target.value ? Number($event.target.value) : '')"
            >
                <option value="">{{ t('Select country') }}</option>
                <option v-for="c in countries" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <p v-if="fieldError('country_id')" class="tw-mt-1 tw-text-[11px] tw-text-red-600">{{ fieldError('country_id') }}</p>
        </div>

        <div v-if="states.length > 0">
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('State / Division') }}</label>
            <select
                :name="`${prefix}.state_id`"
                :value="modelValue.state_id"
                class="tw-w-full tw-h-9 tw-px-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white focus:tw-outline-none focus:tw-border-[#fcca19]"
                @change="updateField('state_id', $event.target.value ? Number($event.target.value) : '')"
            >
                <option value="">{{ t('Select state') }}</option>
                <option v-for="s in states" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
        </div>

        <div v-if="cities.length > 0">
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('City') }}</label>
            <select
                :name="`${prefix}.city_id`"
                :value="modelValue.city_id"
                class="tw-w-full tw-h-9 tw-px-2.5 tw-text-xs tw-border tw-border-gray-300 tw-rounded tw-bg-white focus:tw-outline-none focus:tw-border-[#fcca19]"
                @change="updateField('city_id', $event.target.value ? Number($event.target.value) : '')"
            >
                <option value="">{{ t('Select city') }}</option>
                <option v-for="c in cities" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
        </div>

        <div v-else>
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('City') }}</label>
            <input
                :name="`${prefix}.city_name`"
                :value="modelValue.city_name"
                type="text"
                class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                @input="updateField('city_name', $event.target.value)"
            />
        </div>

        <div>
            <label class="tw-block tw-text-xs tw-font-semibold tw-text-gray-700 tw-mb-1">{{ t('Postal / ZIP Code') }}</label>
            <input
                :name="`${prefix}.zip`"
                :value="modelValue.zip"
                type="text"
                class="tw-w-full tw-h-9 tw-px-3 tw-text-xs tw-border tw-border-gray-300 tw-rounded focus:tw-outline-none focus:tw-border-[#fcca19]"
                @input="updateField('zip', $event.target.value)"
            />
        </div>
    </div>
</template>
