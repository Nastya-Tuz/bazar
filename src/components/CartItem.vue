<script setup>
import { computed } from 'vue'
import { categoryIcon } from '@/data/categories'
import { formatPrice } from '@/utils/format'
import { MAX_QTY } from '@/stores/cart'
import QtyStepper from './QtyStepper.vue'

// рядок кошика: позиція — через props, дії користувача — подіями вгору
const props = defineProps({
  item: { type: Object, required: true },
})

const emit = defineEmits(['increment', 'decrement', 'remove'])

const lineTotal = computed(() => props.item.price * props.item.qty)
const link = computed(() => ({ name: 'product', params: { id: props.item.id } }))
</script>

<template>
  <li class="cart-item">
    <RouterLink :to="link" class="cart-item__img" tabindex="-1" aria-hidden="true">
      <img v-if="item.image" :src="item.image" alt="" width="400" height="300">
      <span v-else>{{ categoryIcon(item.category) }}</span>
    </RouterLink>

    <div class="cart-item__info">
      <RouterLink :to="link" class="cart-item__title">{{ item.title }}</RouterLink>
      <p class="cart-item__meta">{{ item.category }} · {{ item.city }}</p>
      <p class="cart-item__price">{{ formatPrice(item.price) }} / шт.</p>
    </div>

    <div class="cart-item__controls">
      <QtyStepper
        :value="item.qty"
        :max="MAX_QTY"
        :label="item.title"
        @increment="emit('increment', item.id)"
        @decrement="emit('decrement', item.id)"
      />
      <p class="cart-item__total"><RollingNumber :value="lineTotal" /></p>
      <button
        type="button"
        class="cart-item__remove"
        :aria-label="`Видалити з кошика: ${item.title}`"
        @click="emit('remove', item.id)"
      >
        Видалити
      </button>
    </div>
  </li>
</template>
