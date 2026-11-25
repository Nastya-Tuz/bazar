<script setup>
import { computed } from 'vue'
import NumberFlow from '@number-flow/vue'
import { formatPrice } from '@/utils/format'

// число, що «прокручується» до нового значення замість стрибка (NumberFlow);
// формат — український (1 200), за замовчуванням із ₴.
// Якщо в системі ввімкнено «зменшити рух», NumberFlow змінює число миттєво
const props = defineProps({
  value: { type: Number, required: true },
  currency: { type: Boolean, default: true },
  prefix: { type: String, default: '' },
})

const FORMAT = { maximumFractionDigits: 0 }

// NumberFlow малює кожну цифру окремо — екранний читач прочитав би «1 2 0 0»,
// тому анімацію ховаємо від нього, а поруч кладемо звичайний текст
const text = computed(
  () => props.prefix + (props.currency ? formatPrice(props.value) : String(props.value)),
)
</script>

<template>
  <span class="rolling-number">
    <NumberFlow
      aria-hidden="true"
      :value="value"
      locales="uk-UA"
      :format="FORMAT"
      :prefix="prefix"
      :suffix="currency ? ' ₴' : ''"
      :spin-timing="{ duration: 650, easing: 'cubic-bezier(0.2, 0.8, 0.3, 1)' }"
    />
    <span class="visually-hidden">{{ text }}</span>
  </span>
</template>

<style>
/* ===== ЧИСЛА, ЩО ПРОКРУЧУЮТЬСЯ ===== */
.rolling-number {
  position: relative;
  white-space: nowrap;
}
</style>
