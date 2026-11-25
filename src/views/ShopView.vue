<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { refDebounced } from '@vueuse/core'
import { useCatalogStore } from '@/stores/catalog'
import { useCartStore } from '@/stores/cart'
import { pluralize } from '@/utils/format'
import ProductCard from '@/components/ProductCard.vue'
import CatalogToolbar from '@/components/CatalogToolbar.vue'
import EmptyState from '@/components/EmptyState.vue'

const catalog = useCatalogStore()
const cart = useCartStore()
const route = useRoute()
const router = useRouter()

// ===== ФІЛЬТРИ =====
// стартові значення беремо з адреси (#/shop?category=Авто), щоб працювали
// посилання з головної та кнопка «назад»
const search = ref(route.query.q ?? '')
const category = ref(route.query.category ?? '')
const city = ref(route.query.city ?? '')
const sort = ref(route.query.sort ?? 'new')

// пошук спрацьовує через 250 мс після останнього натискання клавіші
const debouncedSearch = refDebounced(search, 250)

// фільтрація за категорією, містом і назвою — лише через computed, без перезавантаження
const filtered = computed(() => {
  const query = debouncedSearch.value.trim().toLowerCase()
  return catalog.products.filter(
    (p) =>
      (!category.value || p.category === category.value) &&
      (!city.value || p.city === city.value) &&
      (!query || p.title.toLowerCase().includes(query)),
  )
})

// сортування — окремий computed поверх відфільтрованого списку
const visible = computed(() => {
  const list = [...filtered.value]
  switch (sort.value) {
    case 'price-asc':
      return list.sort((a, b) => a.price - b.price)
    case 'price-desc':
      return list.sort((a, b) => b.price - a.price)
    case 'title':
      return list.sort((a, b) => a.title.localeCompare(b.title, 'uk'))
    default:
      return list.sort((a, b) => b.createdAt.localeCompare(a.createdAt))
  }
})

const resultsText = computed(
  () =>
    'Знайдено ' +
    pluralize(visible.value.length, { one: 'оголошення', few: 'оголошення', many: 'оголошень' }),
)

const hasFilters = computed(() => Boolean(search.value || category.value || city.value))

function resetFilters() {
  search.value = ''
  category.value = ''
  city.value = ''
}

// фільтри → адреса сторінки (replace, щоб не засмічувати історію)
watch([debouncedSearch, category, city, sort], ([q, cat, c, s]) => {
  const query = {}
  if (q) query.q = q
  if (cat) query.category = cat
  if (c) query.city = c
  if (s !== 'new') query.sort = s
  router.replace({ query })
})

// адреса → фільтри (наприклад, клік по «Магазин» у шапці скидає фільтри)
watch(
  () => route.query,
  (q) => {
    if ((q.q ?? '') !== debouncedSearch.value) search.value = q.q ?? ''
    category.value = q.category ?? ''
    city.value = q.city ?? ''
    sort.value = q.sort ?? 'new'
  },
)

onMounted(() => catalog.load())
</script>

<template>
  <div class="container">
    <!-- заголовок сторінки -->
    <div class="page-head">
      <h1 class="page-head__title">Магазин</h1>
      <p class="page-head__text">Свіжі оголошення від користувачів Базару.</p>
    </div>

    <CatalogToolbar
      v-model:search="search"
      v-model:category="category"
      v-model:city="city"
      v-model:sort="sort"
      :cities="catalog.cities"
    />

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

    <!-- стан: за фільтрами нічого не знайдено -->
    <EmptyState
      v-else-if="visible.length === 0"
      icon="🔍"
      title="Нічого не знайдено"
      text="Спробуйте іншу назву, місто або категорію."
    >
      <button v-if="hasFilters" type="button" class="btn btn--ghost" @click="resetFilters">
        Скинути фільтри
      </button>
    </EmptyState>

    <template v-else>
      <p class="results" aria-live="polite">
        {{ resultsText }}
      </p>

      <!-- сітка карток -->
      <section class="grid">
        <ProductCard
          v-for="product in visible"
          :key="product.id"
          :product="product"
          :in-cart="cart.quantityOf(product.id)"
          @add="cart.add"
        />
      </section>
    </template>
  </div>
</template>
