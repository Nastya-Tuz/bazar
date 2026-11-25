<script setup>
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
    </div>
  </header>
</template>
