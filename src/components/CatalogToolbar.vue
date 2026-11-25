<script setup>
import { CATEGORY_NAMES } from '@/data/categories'

// значення фільтрів зберігає сторінка магазину; панель лише показує їх (props)
// і повідомляє про зміни подіями update:* — тож працює звичайний v-model:search тощо
defineProps({
  search: { type: String, default: '' },
  category: { type: String, default: '' },
  sort: { type: String, default: 'new' },
})

const emit = defineEmits(['update:search', 'update:category', 'update:sort'])

const SORT_OPTIONS = [
  { value: 'new', label: 'Спочатку нові' },
  { value: 'price-asc', label: 'Спочатку дешевші' },
  { value: 'price-desc', label: 'Спочатку дорожчі' },
  { value: 'title', label: 'За назвою' },
]
</script>

<template>
  <!-- пошук, фільтр і сортування -->
  <div class="toolbar">
    <input
      class="input toolbar__search"
      type="search"
      placeholder="Пошук товару"
      aria-label="Пошук товару"
      :value="search"
      @input="emit('update:search', $event.target.value)"
    >
    <select
      class="input toolbar__select"
      aria-label="Категорія"
      :value="category"
      @change="emit('update:category', $event.target.value)"
    >
      <option value="">Усі категорії</option>
      <option v-for="name in CATEGORY_NAMES" :key="name" :value="name">{{ name }}</option>
    </select>
    <select
      class="input toolbar__select"
      aria-label="Сортування"
      :value="sort"
      @change="emit('update:sort', $event.target.value)"
    >
      <option v-for="opt in SORT_OPTIONS" :key="opt.value" :value="opt.value">
        {{ opt.label }}
      </option>
    </select>
  </div>
</template>
