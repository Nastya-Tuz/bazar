<script setup>
import { computed, ref, watch } from 'vue'
import { flyToCart } from '@/composables/flyToCart'
import { categoryIcon } from '@/data/categories'
import { formatPrice, CONDITION_LABELS } from '@/utils/format'
import AddToCartButton from './AddToCartButton.vue'

// картка товару: дані приходять через props, а натискання кнопки
// передається батьківській сторінці подією add — сама картка про кошик не знає
const props = defineProps({
  product: { type: Object, required: true },
  // скільки штук уже в кошику (0 — немає)
  inCart: { type: Number, default: 0 },
})

const emit = defineEmits(['add'])

const link = computed(() => ({ name: 'product', params: { id: props.product.id } }))

// два розміри фото: браузер сам обере 400 чи 800 px залежно від ширини картки
const srcset = computed(() =>
  props.product.imageSmall
    ? `${props.product.imageSmall} 400w, ${props.product.image} 800w`
    : undefined,
)

// товар додали в кошик (кількість зросла) — фото летить до значка кошика
const imageBox = ref(null)
watch(
  () => props.inCart,
  (now, before) => {
    if (now <= before || !imageBox.value) return
    const box = imageBox.value.$el
    flyToCart(box.querySelector('img') ?? box)
  },
)
</script>

<template>
  <article class="card">
    <!-- блок із зображенням; без фото — емодзі категорії, як у першій лабі -->
    <RouterLink ref="imageBox" :to="link" class="card__img" tabindex="-1" aria-hidden="true">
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
      <span v-if="product.own" class="card__badge card__badge--own">Ваше</span>
      <span v-else-if="product.condition === 'new'" class="card__badge">Новий</span>
      <span v-if="inCart" class="card__badge card__badge--cart">У кошику: {{ inCart }}</span>
    </RouterLink>

    <div class="card__body">
      <span class="card__tag">{{ product.category }}</span>
      <h3 class="card__title">
        <RouterLink :to="link" class="card__link">{{ product.title }}</RouterLink>
      </h3>
      <p class="card__meta">{{ product.city }} · {{ CONDITION_LABELS[product.condition] }}</p>
      <div class="card__footer">
        <span class="card__price">{{ formatPrice(product.price) }}</span>
        <!-- власне оголошення купити не можна -->
        <RouterLink v-if="product.own" :to="link" class="btn btn--ghost btn--small">
          Відкрити
        </RouterLink>
        <AddToCartButton
          v-else
          small
          :label="inCart ? 'Ще одну' : 'У кошик'"
          :aria-label="`Додати в кошик: ${product.title}`"
          @add="emit('add', product)"
        />
      </div>
    </div>
  </article>
</template>
