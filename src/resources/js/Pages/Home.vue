<script setup lang="ts">
defineProps<{ appName: string }>();
</script>

<template>
    <main class="mx-auto max-w-xl p-6">
        <h1 class="text-2xl font-semibold">{{ appName }}</h1>
        <p class="mt-2">The front end is running (Vue, Inertia, TypeScript, Vite).</p>
    </main>
</template>
