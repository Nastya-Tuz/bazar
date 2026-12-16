<script setup>
import { ref } from 'vue'
import { useCartStore } from '@/stores/cart'
import CartItem from '@/components/CartItem.vue'
import CartSummary from '@/components/CartSummary.vue'
import PromoForm from '@/components/PromoForm.vue'
import EmptyState from '@/components/EmptyState.vue'

const cart = useCartStore()

// ===== ПРОМОКОД =====
const promoError = ref('')
const promoMessage = ref('')

async function onApplyPromo(code) {
  const result = await cart.applyPromo(code)
  promoError.value = result.ok ? '' : result.message
  promoMessage.value = result.ok ? result.message : ''
}

function onRemovePromo() {
  cart.removePromo()
  promoError.value = ''
  promoMessage.value = ''
}

// очищення в два кліки, щоб не стерти кошик випадково
const confirmClear = ref(false)

function onClear() {
  if (!confirmClear.value) {
    confirmClear.value = true
    return
  }
  cart.clear()
  confirmClear.value = false
}
</script>

<template>
  <div class="container">
    <div class="page-head">
      <h1 class="page-head__title">Кошик</h1>
      <p class="page-head__text">Перевірте товари перед оформленням замовлення.</p>
    </div>

    <!-- окреме повідомлення для порожнього кошика -->
    <EmptyState
      v-if="cart.isEmpty"
      icon="🛒"
      title="Кошик порожній"
      text="Загляньте в магазин — там багато цікавого від людей поруч із вами."
    >
      <RouterLink to="/shop" class="btn btn--primary">Перейти до магазину</RouterLink>
    </EmptyState>

    <div v-else class="cart">
      <!-- ===== СПИСОК ТОВАРІВ ===== -->
      <TransitionGroup tag="ul" name="list" class="cart__list">
        <CartItem
          v-for="item in cart.items"
          :key="item.id"
          :item="item"
          @increment="cart.increment"
          @decrement="cart.decrement"
          @remove="cart.remove"
        />
      </TransitionGroup>

      <!-- ===== ПІДСУМОК ===== -->
      <CartSummary
        :count="cart.count"
        :subtotal="cart.subtotal"
        :discount="cart.discount"
        :promo-code="cart.promoCode"
        :total="cart.total"
      >
        <PromoForm
          :applied="cart.promoCode"
          :error="promoError || cart.promoWarning"
          :message="promoMessage"
          @apply="onApplyPromo"
          @remove="onRemovePromo"
        />
        <div class="summary__actions">
          <RouterLink to="/checkout" class="btn btn--primary">Оформити замовлення</RouterLink>
          <RouterLink to="/shop" class="btn btn--ghost">Продовжити покупки</RouterLink>
          <button type="button" class="summary__clear" @click="onClear">
            {{ confirmClear ? 'Точно очистити кошик?' : 'Очистити кошик' }}
          </button>
        </div>
      </CartSummary>
    </div>
  </div>
</template>
