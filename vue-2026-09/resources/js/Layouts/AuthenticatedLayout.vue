<script setup>
import NavMenu from '@/Components/NavMenu.vue';
</script>

<template>
    <div>
        <div class="min-h-screen bg-gray-100">
            <NavMenu />

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
