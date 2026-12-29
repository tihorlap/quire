<template>
    <main class="grid min-h-dvh place-content-center gap-4 px-4 text-center">
        <h1 class="text-2xl font-bold">Page not found</h1>
        <RouterLink :to="{ name: 'home' }" class="btn-primary">Go to documents</RouterLink>
    </main>
</template>
