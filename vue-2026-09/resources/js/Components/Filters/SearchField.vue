<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const model = defineModel({ type: String, default: '' });
</script>

<template>
    <div>
        <InputLabel for="filter-search" value="Поиск по названию" />

        <TextInput
            id="filter-search"
            v-model="model"
            type="search"
            class="mt-1 block w-full"
            placeholder="Название товара"
        />
    </div>
</template>
