<script setup>
// обгортка поля форми: підпис, саме поле (слот) і текст помилки під ним
defineProps({
  label: { type: String, required: true },
  // id поля всередині слота — для <label for> і aria-describedby
  id: { type: String, default: '' },
  error: { type: String, default: '' },
  hint: { type: String, default: '' },
})
</script>

<template>
  <div class="field" :class="{ 'field--invalid': error }">
    <label v-if="id" class="field__label" :for="id">{{ label }}</label>
    <span v-else class="field__label">{{ label }}</span>
    <slot />
    <p v-if="error" :id="id ? `${id}-error` : undefined" class="field__error">{{ error }}</p>
    <p v-else-if="hint" class="field__hint">{{ hint }}</p>
  </div>
</template>
