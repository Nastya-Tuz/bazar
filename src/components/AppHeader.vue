<script setup>
import { ref, watch } from 'vue'
import { useCartStore } from '@/stores/cart'
import { cartLanded } from '@/composables/flyToCart'

const cart = useCartStore()

// фото товару «приземлилося» в кошик — значок і лічильник підстрибують
const cartLink = ref(null)
watch(cartLanded, () => {
  const el = cartLink.value?.$el
  if (!el) return
  el.querySelector('.cart-link__icon')?.animate(
    [
      { transform: 'scale(1) rotate(0)' },
      { transform: 'scale(1.35) rotate(-12deg)' },
      { transform: 'scale(0.9) rotate(6deg)' },
      { transform: 'scale(1) rotate(0)' },
    ],
    { duration: 450, easing: 'ease-out' },
  )
  el.querySelector('.cart-link__count')?.animate(
    [
      { transform: 'translateY(0) scale(1)' },
      { transform: 'translateY(-6px) scale(1.25)' },
      { transform: 'translateY(0) scale(1)' },
    ],
    { duration: 400, easing: 'ease-out' },
  )
})

// пункти меню — ті самі три сторінки, що й у першій лабі
const links = [
  { to: '/', label: 'Головна' },
  { to: '/shop', label: 'Магазин' },
  { to: '/create', label: 'Оголошення' },
]
</script>

<template>
  <!-- ===== ШАПКА З НАВІГАЦІЄЮ ===== -->
  <header class="header">
    <div class="container header__inner">
      <RouterLink to="/" class="logo">
        <span class="logo__mark">Б</span>
        Базар
      </RouterLink>
      <nav class="nav">
        <RouterLink
          v-for="link in links"
          :key="link.to"
          :to="link.to"
          class="nav__link"
          exact-active-class="nav__link--active"
        >
          {{ link.label }}
        </RouterLink>
      </nav>

      <!-- кошик із лічильником: число оновлюється одразу після кожної дії;
           окремо від меню, щоб на телефоні стояти в одному рядку з логотипом -->
      <RouterLink
        ref="cartLink"
        to="/cart"
        class="nav__link cart-link"
        exact-active-class="nav__link--active"
        :aria-label="`Кошик, товарів: ${cart.count}`"
      >
        <svg class="cart-link__icon" viewBox="0 0 24 24" aria-hidden="true" data-fly-target>
          <path
            d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 8H6.2"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
          />
          <circle cx="10" cy="20" r="1.5" fill="currentColor" />
          <circle cx="17" cy="20" r="1.5" fill="currentColor" />
        </svg>
        <span class="cart-link__label">Кошик</span>
        <!-- число в лічильнику прокручується до нового значення -->
        <span v-if="cart.count" class="cart-link__count">
          <RollingNumber :value="cart.count" :currency="false" />
        </span>
      </RouterLink>
    </div>
  </header>
</template>
