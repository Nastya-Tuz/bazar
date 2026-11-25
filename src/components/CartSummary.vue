<script setup>
import { formatPrice, pluralize } from '@/utils/format'

// підсумок кошика: лише показує числа, які рахує сховище
defineProps({
  count: { type: Number, required: true },
  subtotal: { type: Number, required: true },
  total: { type: Number, required: true },
})
</script>

<template>
  <aside class="summary">
    <h2 class="summary__title">Разом</h2>

    <dl class="summary__rows">
      <div class="summary__row">
        <dt>{{ pluralize(count, { one: 'товар', few: 'товари', many: 'товарів' }) }}</dt>
        <dd>{{ formatPrice(subtotal) }}</dd>
      </div>
      <!-- сюди сторінка може додати свої рядки (знижка тощо) -->
      <slot name="rows" />
      <div class="summary__row summary__row--total">
        <dt>До сплати</dt>
        <dd>{{ formatPrice(total) }}</dd>
      </div>
    </dl>

    <!-- кнопки дії — зі сторінки -->
    <slot />
  </aside>
</template>
