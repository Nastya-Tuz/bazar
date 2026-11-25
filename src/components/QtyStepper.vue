<script setup>
// перемикач кількості «− 2 +»: число приходить через props,
// натискання кнопок — події increment / decrement
defineProps({
  value: { type: Number, required: true },
  min: { type: Number, default: 1 },
  max: { type: Number, default: 10 },
  label: { type: String, default: 'товару' },
})

const emit = defineEmits(['increment', 'decrement'])
</script>

<template>
  <div class="qty" role="group" :aria-label="`Кількість ${label}`">
    <button
      type="button"
      class="qty__btn"
      :disabled="value <= min"
      aria-label="Зменшити кількість"
      @click="emit('decrement')"
    >
      −
    </button>
    <span class="qty__value" aria-live="polite">
      <RollingNumber :value="value" :currency="false" />
    </span>
    <button
      type="button"
      class="qty__btn"
      :disabled="value >= max"
      aria-label="Збільшити кількість"
      @click="emit('increment')"
    >
      +
    </button>
  </div>
</template>
