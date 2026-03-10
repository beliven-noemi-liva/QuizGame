<template>
    <button
        class="bg-sky-800 hover:bg-sky-900 cursor-pointer text-white font-bold mt-2 py-2 px-4 rounded focus:outline-none focus:shadow-outline disabled:opacity-50"
        :disabled="disabled"
        v-bind="$attrs"
    >
        <slot />
    </button>
</template>

<script setup>
    const props = defineProps({
        disabled: {
            type: Boolean,
            default: false,
        },
    });
</script>