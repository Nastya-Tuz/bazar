<script setup>
import { onMounted } from 'vue'
import { useCatalogStore } from '@/stores/catalog'
import { CATEGORY_NAMES } from '@/data/categories'
import { formatPrice } from '@/utils/format'

const catalog = useCatalogStore()

onMounted(() => catalog.load())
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

    <!-- стан: завантаження -->
    <div v-if="catalog.isLoading" class="state" role="status">
      <div class="state__spinner" aria-hidden="true" />
      <p class="state__text">Завантажуємо оголошення…</p>
    </div>

    <!-- стан: помилка -->
    <div v-else-if="catalog.isError" class="state state--error" role="alert">
      <div class="state__icon" aria-hidden="true">⚠️</div>
      <h2 class="state__title">Щось пішло не так</h2>
      <p class="state__text">{{ catalog.error }}</p>
      <button type="button" class="btn btn--primary" @click="catalog.load({ force: true })">
        Спробувати ще раз
      </button>
    </div>

    <!-- сітка карток -->
    <section v-else class="grid">
      <article v-for="product in catalog.products" :key="product.id" class="card">
        <div class="card__img">
          <img :src="product.imageSmall" :alt="product.alt" loading="lazy">
        </div>
        <div class="card__body">
          <span class="card__tag">{{ product.category }}</span>
          <h3 class="card__title">{{ product.title }}</h3>
          <p class="card__meta">{{ product.city }}</p>
          <div class="card__footer">
            <span class="card__price">{{ formatPrice(product.price) }}</span>
          </div>
        </div>
      </article>
    </section>
  </div>
</template>
