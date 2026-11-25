<script setup>
import AppHeader from '@/components/AppHeader.vue'
import AppFooter from '@/components/AppFooter.vue'
</script>

<template>
  <AppHeader />

  <!-- вміст сторінки підставляє vue-router -->
  <main>
    <RouterView />
  </main>

  <AppFooter />
</template>
