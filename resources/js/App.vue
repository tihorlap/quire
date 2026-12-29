<template>
    <!-- The key gives every document its own fresh page. -->
    <RouterView :key="$route.path" />
</template>
