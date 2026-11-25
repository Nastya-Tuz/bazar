<script setup>
// універсальний блок «порожньо»: нічого не знайдено, порожній кошик тощо
defineProps({
  icon: { type: String, default: '🔍' },
  title: { type: String, required: true },
  text: { type: String, default: '' },
})
</script>

<template>
  <div class="state">
    <div class="state__icon" aria-hidden="true">{{ icon }}</div>
    <h2 class="state__title">{{ title }}</h2>
    <p v-if="text" class="state__text">{{ text }}</p>
    <!-- кнопки дії передаються зі сторінки через слот -->
    <slot />
  </div>
</template>
