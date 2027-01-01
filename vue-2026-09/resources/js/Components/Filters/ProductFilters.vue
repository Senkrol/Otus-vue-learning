<script setup>
import { computed } from 'vue';
import CategorySelect from '@/Components/Filters/CategorySelect.vue';
import PriceRange from '@/Components/Filters/PriceRange.vue';
import SearchField from '@/Components/Filters/SearchField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['apply', 'reset']);

const search = defineModel('search', { type: String, default: '' });
const category = defineModel('category', { type: String, default: '' });
const priceFrom = defineModel('priceFrom', { type: String, default: '' });
const priceTo = defineModel('priceTo', { type: String, default: '' });

const hasActiveFilters = computed(() =>
    [search.value, category.value, priceFrom.value, priceTo.value].some((value) => value !== '')
);
</script>

<template>
    <form class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6" @submit.prevent="emit('apply')">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <SearchField v-model="search" />

            <CategorySelect v-model="category" :categories="categories" />

            <PriceRange
                v-model:price-from="priceFrom"
                v-model:price-to="priceTo"
                class="sm:col-span-2"
            />
        </div>

        <div class="mt-4 flex items-center gap-2 sm:gap-3">
            <PrimaryButton type="submit">Применить</PrimaryButton>

            <SecondaryButton v-if="hasActiveFilters" @click="emit('reset')">Сбросить</SecondaryButton>
        </div>
    </form>
</template>
