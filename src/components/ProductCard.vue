<script setup>
import { computed } from 'vue'
import { categoryIcon } from '@/data/categories'
import { formatPrice, CONDITION_LABELS } from '@/utils/format'

// картка товару: дані приходять через props
const props = defineProps({
  product: { type: Object, required: true },
})

const link = computed(() => ({ name: 'product', params: { id: props.product.id } }))

// два розміри фото: браузер сам обере 400 чи 800 px залежно від ширини картки
const srcset = computed(() =>
  props.product.imageSmall
    ? `${props.product.imageSmall} 400w, ${props.product.image} 800w`
    : undefined,
)
</script>

<template>
  <article class="card">
    <!-- блок із зображенням; без фото — емодзі категорії, як у першій лабі -->
    <RouterLink :to="link" class="card__img" tabindex="-1" aria-hidden="true">
      <img
        v-if="product.image"
        :src="product.image"
        :srcset="srcset"
        sizes="(max-width: 640px) 100vw, (max-width: 960px) 50vw, 270px"
        :alt="product.alt || product.title"
        width="800"
        height="600"
        loading="lazy"
      >
      <span v-else>{{ categoryIcon(product.category) }}</span>
      <span v-if="product.condition === 'new'" class="card__badge">Новий</span>
    </RouterLink>

    <div class="card__body">
      <span class="card__tag">{{ product.category }}</span>
      <h3 class="card__title">
        <RouterLink :to="link" class="card__link">{{ product.title }}</RouterLink>
      </h3>
      <p class="card__meta">{{ product.city }} · {{ CONDITION_LABELS[product.condition] }}</p>
      <div class="card__footer">
        <span class="card__price">{{ formatPrice(product.price) }}</span>
        <RouterLink :to="link" class="btn btn--primary btn--small">Детальніше</RouterLink>
      </div>
    </div>
  </article>
</template>
