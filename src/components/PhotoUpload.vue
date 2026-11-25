<script setup>
import { ref } from 'vue'
import { resizeImage } from '@/utils/image'

// вибір фото для оголошення: значення (data:-адреса) — через v-model
defineProps({
  modelValue: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue'])

const MAX_SIZE = 10 * 1024 * 1024 // 10 МБ
const error = ref('')
const busy = ref(false)

async function onChange(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  error.value = ''
  if (!file) return

  if (!file.type.startsWith('image/')) {
    error.value = 'Оберіть файл зображення (JPG, PNG, WebP).'
    return
  }
  if (file.size > MAX_SIZE) {
    error.value = 'Файл завеликий — максимум 10 МБ.'
    return
  }

  busy.value = true
  try {
    emit('update:modelValue', await resizeImage(file))
  } catch (e) {
    error.value = e.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <!-- завантаження фото -->
  <div class="upload" :class="{ 'upload--filled': modelValue }">
    <template v-if="modelValue">
      <img :src="modelValue" class="upload__preview" alt="Попередній перегляд фото">
      <button type="button" class="upload__remove" @click="emit('update:modelValue', '')">
        Прибрати фото
      </button>
    </template>
    <template v-else>
      <span>{{ busy ? 'Обробляємо фото…' : 'Додайте фото товару — воно стане обкладинкою' }}</span>
      <input
        type="file"
        name="photo"
        accept="image/*"
        aria-label="Фото товару"
        :disabled="busy"
        @change="onChange"
      >
    </template>
    <p v-if="error" class="field__error">{{ error }}</p>
  </div>
</template>
