<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

// input[type=number] с v-model отдаёт число, а TextInput ждёт строку
const normalizePrice = (value) => (value === '' || value === null || value === undefined ? '' : String(value));

const priceFrom = defineModel('priceFrom', { type: String, default: '', set: normalizePrice });
const priceTo = defineModel('priceTo', { type: String, default: '', set: normalizePrice });
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <InputLabel for="filter-price-from" value="Цена от" />

            <TextInput
                id="filter-price-from"
                v-model="priceFrom"
                type="number"
                min="0"
                step="1"
                class="mt-1 block w-full"
                placeholder="0"
            />
        </div>

        <div>
            <InputLabel for="filter-price-to" value="Цена до" />

            <TextInput
                id="filter-price-to"
                v-model="priceTo"
                type="number"
                min="0"
                step="1"
                class="mt-1 block w-full"
                placeholder="Без ограничений"
            />
        </div>
    </div>
</template>
