<script setup>
import { computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useCatalogStore } from '@/stores/catalog'
import { useCartStore } from '@/stores/cart'
import { CATEGORIES, categoryIcon } from '@/data/categories'
import { formatPrice, pluralize, pluralWord } from '@/utils/format'
import HeroSearch from '@/components/HeroSearch.vue'
import ProductCard from '@/components/ProductCard.vue'

const catalog = useCatalogStore()
const cart = useCartStore()
const router = useRouter()

onMounted(() => catalog.load())

// ===== ГЕРОЙ =====
// швидкі запити під полем пошуку
const POPULAR = ['велосипед', 'навушники', 'гітара', 'кросівки', 'намет']

// пошук → магазин із застосованими назвою та містом
function onSearch({ q, city }) {
  const query = {}
  if (q) query.q = q
  if (city) query.city = city
  router.push({ path: '/shop', query })
}

function openProduct(product) {
  router.push({ name: 'product', params: { id: product.id } })
}

// «жива» стопка праворуч: три найсвіжіші оголошення (без фото — емодзі категорії)
const heroCards = computed(() =>
  [...catalog.products].sort((a, b) => b.createdAt.localeCompare(a.createdAt)).slice(0, 3),
)

const listingsWord = computed(() =>
  pluralWord(catalog.products.length, { one: 'оголошення', few: 'оголошення', many: 'оголошень' }),
)
const citiesWord = computed(() =>
  pluralWord(catalog.cities.length, { one: 'місто', few: 'міста', many: 'міст' }),
)

// ===== КАТЕГОРІЇ =====
// кількість оголошень у кожній категорії (власні оголошення теж рахуються)
const categoryCounts = computed(() =>
  catalog.products.reduce((acc, p) => {
    acc[p.category] = (acc[p.category] ?? 0) + 1
    return acc
  }, {}),
)

function countText(name) {
  // поки каталог вантажиться — нерозривний пробіл, щоб рядок не «стрибав»
  if (catalog.status !== 'ready') return ' '
  const n = categoryCounts.value[name] ?? 0
  if (!n) return 'поки порожньо'
  return pluralize(n, { one: 'оголошення', few: 'оголошення', many: 'оголошень' })
}

// ===== СВІЖІ ОГОЛОШЕННЯ =====
// вісім найновіших (власні оголошення з форми теж потрапляють сюди)
const freshProducts = computed(() =>
  [...catalog.products].sort((a, b) => b.createdAt.localeCompare(a.createdAt)).slice(0, 8),
)

const steps = [
  {
    title: 'Створіть оголошення',
    text: 'Додайте фото, опис і ціну в простій формі — це займає кілька хвилин.',
  },
  {
    title: 'Покупці знайдуть вас',
    text: 'Ваш товар з’явиться у магазині поруч з іншими пропозиціями.',
  },
  {
    title: 'Домовтесь про угоду',
    text: 'Покупець напише або зателефонує, і ви обираєте зручний спосіб передачі.',
  },
]
</script>

<template>
  <!-- ===== ГЕРОЙ: великий пошук ===== -->
  <section class="hero">
    <div class="container hero__inner">
      <div class="hero__content">
        <h1 class="hero__title">Знайдіть потрібне поруч із вами</h1>
        <p class="hero__text">
          Речі від людей з усієї України за чесною ціною — без комісій і складної реєстрації.
        </p>

        <HeroSearch
          :products="catalog.products"
          :cities="catalog.cities"
          @search="onSearch"
          @open="openProduct"
        />

        <div class="hero__chips">
          <span class="hero__chips-label">Популярне:</span>
          <RouterLink
            v-for="q in POPULAR"
            :key="q"
            :to="{ path: '/shop', query: { q } }"
            class="chip"
          >
            {{ q }}
          </RouterLink>
        </div>

        <!-- жива статистика: числа прокручуються, щойно завантажиться каталог -->
        <p class="hero__stat">
          <RollingNumber :value="catalog.products.length" :currency="false" />
          {{ listingsWord }} ·
          <RollingNumber :value="catalog.cities.length" :currency="false" />
          {{ citiesWord }}
        </p>
      </div>

      <!-- стопка карток: найсвіжіші оголошення, що м'яко «плавають» -->
      <div class="hero__stack">
        <RouterLink
          v-for="card in heroCards"
          :key="card.id"
          :to="{ name: 'product', params: { id: card.id } }"
          class="mini-card"
        >
          <div class="mini-card__icon">
            <img
              v-if="card.image"
              :src="card.imageSmall || card.image"
              alt=""
              width="56"
              height="56"
            >
            <template v-else>{{ categoryIcon(card.category) }}</template>
          </div>
          <div>
            <p class="mini-card__title">{{ card.title }}</p>
            <p class="mini-card__price">{{ formatPrice(card.price) }}</p>
          </div>
        </RouterLink>
      </div>
    </div>
  </section>

  <!-- ===== ЩО МОЖНА ЗНАЙТИ: кольорові кружечки категорій ===== -->
  <section class="section section--white">
    <div class="container">
      <h2 class="section__title">Що можна знайти на Базарі</h2>
      <p class="section__lead">Від техніки до одягу — оберіть категорію, яка вам до душі.</p>

      <!-- кожна категорія веде в магазин з уже вибраним фільтром -->
      <div class="categories">
        <RouterLink
          v-for="cat in CATEGORIES"
          :key="cat.name"
          :to="{ path: '/shop', query: { category: cat.name } }"
          class="category"
        >
          <span class="category__icon" :style="{ '--tint': cat.tint }" aria-hidden="true">
            {{ cat.icon }}
          </span>
          <span class="category__name">{{ cat.name }}</span>
          <span class="category__count">{{ countText(cat.name) }}</span>
        </RouterLink>
      </div>
    </div>
  </section>

  <!-- ===== СВІЖІ ОГОЛОШЕННЯ ===== -->
  <section class="section">
    <div class="container">
      <div class="section__head">
        <h2 class="section__title">Свіжі оголошення</h2>
        <RouterLink to="/shop" class="section__more">Дивитись усі →</RouterLink>
      </div>

      <div v-if="catalog.isLoading" class="state" role="status">
        <div class="state__spinner" aria-hidden="true" />
        <p class="state__text">Завантажуємо оголошення…</p>
      </div>

      <div v-else-if="catalog.isError" class="state state--error" role="alert">
        <div class="state__icon" aria-hidden="true">⚠️</div>
        <p class="state__text">{{ catalog.error }}</p>
        <button type="button" class="btn btn--primary" @click="catalog.load({ force: true })">
          Спробувати ще раз
        </button>
      </div>

      <!-- ті самі картки, що й у магазині: кошик, політ фото, стани кнопки -->
      <div v-else class="grid grid--home">
        <ProductCard
          v-for="product in freshProducts"
          :key="product.id"
          :product="product"
          :in-cart="cart.quantityOf(product.id)"
          @add="cart.add"
        />
      </div>
    </div>
  </section>

  <!-- ===== ЯК ЦЕ ПРАЦЮЄ ===== -->
  <section class="section section--white">
    <div class="container">
      <h2 class="section__title">Як це працює</h2>
      <p class="section__lead">Від ідеї до першої угоди — три простих кроки.</p>

      <div class="steps">
        <div v-for="(step, i) in steps" :key="step.title" class="step">
          <div class="step__num">{{ i + 1 }}</div>
          <h3 class="step__title">{{ step.title }}</h3>
          <p class="step__text">{{ step.text }}</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== ЗАКЛИК ДО ДІЇ ===== -->
  <section class="section">
    <div class="container">
      <div class="cta">
        <h2 class="cta__title">Є річ, якою ви вже не користуєтесь?</h2>
        <p class="cta__text">Дайте їй друге життя — розмістіть оголошення безкоштовно.</p>
        <RouterLink to="/create" class="btn btn--primary">Створити оголошення</RouterLink>
      </div>
    </div>
  </section>
</template>
