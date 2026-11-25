<script setup>
import { CATEGORY_NAMES } from '@/data/categories'
</script>

<template>
  <div class="container">
    <!-- заголовок сторінки -->
    <div class="page-head">
      <h1 class="page-head__title">Магазин</h1>
      <p class="page-head__text">Свіжі оголошення від користувачів Базару.</p>
    </div>

    <!-- пошук і фільтр -->
    <div class="toolbar">
      <input
        class="input toolbar__search"
        type="search"
        placeholder="Пошук товару"
        aria-label="Пошук товару"
      >
      <select class="input toolbar__select" aria-label="Категорія">
        <option value="">Усі категорії</option>
        <option v-for="name in CATEGORY_NAMES" :key="name">{{ name }}</option>
      </select>
    </div>
  </div>
</template>
