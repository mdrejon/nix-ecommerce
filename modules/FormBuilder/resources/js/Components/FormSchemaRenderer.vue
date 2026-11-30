<script setup>
defineProps({
    fields: { type: Array, default: () => [] },
    modelValue: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
    disabled: { type: Boolean, default: false },
});

function onFileChange(key, event) {
    const file = event.target.files?.[0] || null;
    if (file) {
        // Store File directly on the reactive data object bound by Inertia useForm.
        modelValue[key] = file;
    }
}
</script>

<template>
    <div class="row g-3">
        <div
            v-for="field in fields"
            :key="field.key"
            :class="field.width === 'half' ? 'col-md-6' : 'col-12'"
        >
            <label class="form-label small fw-medium mb-1">
                {{ field.label }}
                <span v-if="field.required" class="text-danger">*</span>
            </label>

            <textarea
                v-if="field.type === 'textarea'"
                v-model="modelValue[field.key]"
                class="form-control form-control-sm"
                rows="3"
                :placeholder="field.placeholder || ''"
                :required="Boolean(field.required)"
                :disabled="disabled"
            />

            <select
                v-else-if="field.type === 'select'"
                v-model="modelValue[field.key]"
                class="form-select form-select-sm"
                :required="Boolean(field.required)"
                :disabled="disabled"
            >
                <option value="">{{ field.placeholder || '-- Select --' }}</option>
                <option v-for="opt in field.options || []" :key="opt" :value="opt">{{ opt }}</option>
            </select>

            <div v-else-if="field.type === 'radio'" class="d-flex flex-wrap gap-3 pt-1">
                <label v-for="opt in field.options || []" :key="opt" class="form-check small">
                    <input
                        v-model="modelValue[field.key]"
                        type="radio"
                        class="form-check-input"
                        :name="`fb_${field.key}`"
                        :value="opt"
                        :disabled="disabled"
                    />
                    <span class="form-check-label">{{ opt }}</span>
                </label>
            </div>

            <div v-else-if="field.type === 'checkbox'" class="form-check pt-1">
                <input
                    v-model="modelValue[field.key]"
                    type="checkbox"
                    class="form-check-input"
                    :id="`fb_${field.key}`"
                    :disabled="disabled"
                />
                <label class="form-check-label small" :for="`fb_${field.key}`">
                    {{ field.placeholder || field.label }}
                </label>
            </div>

            <input
                v-else-if="field.type === 'file' || field.type === 'image'"
                type="file"
                :accept="field.type === 'image' ? 'image/*' : undefined"
                class="form-control form-control-sm"
                :disabled="disabled"
                @change="(e) => onFileChange(field.key, e)"
            />

            <input
                v-else
                v-model="modelValue[field.key]"
                :type="['email', 'number', 'tel', 'date'].includes(field.type) ? field.type : 'text'"
                class="form-control form-control-sm"
                :placeholder="field.placeholder || ''"
                :required="Boolean(field.required)"
                :disabled="disabled"
            />

            <div v-if="field.help" class="form-text small">{{ field.help }}</div>
            <div v-if="errors[`data.${field.key}`] || errors[field.key]" class="text-danger small mt-1">
                {{ errors[`data.${field.key}`] || errors[field.key] }}
            </div>
        </div>
    </div>
</template>
