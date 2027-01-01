<script setup>
import InputLabel from '@/Components/InputLabel.vue';

defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
});

const model = defineModel({ type: String, default: '' });
</script>

<template>
    <div>
        <InputLabel for="filter-category" value="Характеристики: категория" />

        <select
            id="filter-category"
            v-model="model"
            class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        >
            <option value="">Все категории</option>
            <option v-for="category in categories" :key="category" :value="category">
                {{ category }}
            </option>
        </select>
    </div>
</template>
