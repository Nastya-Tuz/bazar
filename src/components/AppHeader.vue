<script setup>
import { useCartStore } from '@/stores/cart'

const cart = useCartStore()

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
        to="/cart"
        class="nav__link cart-link"
        exact-active-class="nav__link--active"
        :aria-label="`Кошик, товарів: ${cart.count}`"
      >
        <svg class="cart-link__icon" viewBox="0 0 24 24" aria-hidden="true">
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
        <!-- key змінюється разом із числом → лічильник «підстрибує» -->
        <span v-if="cart.count" :key="cart.count" class="cart-link__count">
          {{ cart.count }}
        </span>
      </RouterLink>
    </div>
  </header>
</template>
