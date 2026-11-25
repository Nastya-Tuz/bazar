<script setup>
import { pluralize } from '@/utils/format'

// підсумок замовлення: лише показує числа, які рахує сховище кошика
defineProps({
  title: { type: String, default: 'Разом' },
  count: { type: Number, required: true },
  subtotal: { type: Number, required: true },
  discount: { type: Number, default: 0 },
  promoCode: { type: String, default: '' },
  total: { type: Number, required: true },
})
</script>

<template>
  <aside class="summary">
    <h2 class="summary__title">{{ title }}</h2>

    <!-- місце для переліку товарів (на сторінці оформлення) -->
    <slot name="items" />

    <dl class="summary__rows">
      <div class="summary__row">
        <dt>{{ pluralize(count, { one: 'товар', few: 'товари', many: 'товарів' }) }}</dt>
        <dd><RollingNumber :value="subtotal" /></dd>
      </div>
      <div v-if="discount" class="summary__row summary__row--discount">
        <dt>Знижка{{ promoCode ? ` (${promoCode})` : '' }}</dt>
        <dd><RollingNumber :value="discount" prefix="−" /></dd>
      </div>
      <div class="summary__row summary__row--note">
        <dt>Доставка</dt>
        <dd>за тарифом перевізника</dd>
      </div>
      <div class="summary__row summary__row--total">
        <dt>До сплати</dt>
        <dd><RollingNumber :value="total" /></dd>
      </div>
    </dl>

    <!-- кнопки дії та промокод — зі сторінки -->
    <slot />
  </aside>
</template>
