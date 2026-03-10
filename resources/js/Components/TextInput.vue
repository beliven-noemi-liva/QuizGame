<template>
    <div class="mb-4">
        <label
        v-if="label"
        :for="id"
        class="block text-sky-200 text-sm font-bold mb-2"
        >
            {{ label }}
        </label>

        <input
        :id="id"
        v-model="modelValueLocal"
        type="text"
        class="shadow appearance-none border border-sky-800 rounded w-full py-2 px-3 text-sky-200 leading-tight focus:outline-none focus:shadow-outline"
        v-bind="$attrs"
        />

        <div v-if="error" class="text-sky-500 text-xs mt-1">
            {{ error }}
        </div>
    </div>
</template>

<script setup>
    import { computed } from 'vue';
    const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    label: {
        type: String,
        default: '',
    },
    id: {
        type: String,
        required: true,
    },
    error: {
        type: String,
        default: '',
    },
    });

    // Emit update:modelValue for v-model support
    const emit = defineEmits(['update:modelValue']);

    // Create a local computed to connect v-model with the parent
    const modelValueLocal = computed({
    get() {
        return props.modelValue;
    },
    set(value) {
        emit('update:modelValue', value);
    },
    });
</script>