<script setup>
import { ref } from 'vue'

// поле промокоду: що застосовано і текст помилки — через props,
// введений код і прибирання коду — подіями apply / remove
defineProps({
  applied: { type: String, default: '' },
  error: { type: String, default: '' },
  message: { type: String, default: '' },
})

const emit = defineEmits(['apply', 'remove'])

const code = ref('')

function onSubmit() {
  emit('apply', code.value)
  code.value = ''
}
</script>

<template>
  <div class="promo">
    <div v-if="applied" class="promo__applied">
      <span>Промокод <b>{{ applied }}</b></span>
      <button type="button" class="promo__remove" @click="emit('remove')">Прибрати</button>
    </div>

    <form v-else class="promo__form" @submit.prevent="onSubmit">
      <label class="visually-hidden" for="promo">Промокод</label>
      <input
        id="promo"
        v-model="code"
        class="input promo__input"
        type="text"
        placeholder="Промокод"
        autocomplete="off"
        :aria-invalid="error ? 'true' : undefined"
        aria-describedby="promo-message"
      >
      <button type="submit" class="btn btn--ghost btn--small">Застосувати</button>
    </form>

    <p
      v-if="error || message"
      id="promo-message"
      class="promo__message"
      :class="{ 'promo__message--error': error }"
      role="status"
    >
      {{ error || message }}
    </p>
  </div>
</template>
