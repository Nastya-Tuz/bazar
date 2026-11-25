<script setup>
import { computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useCatalogStore } from '@/stores/catalog'
import { useCartStore } from '@/stores/cart'
import { categoryIcon } from '@/data/categories'
import { formatPrice, CONDITION_LABELS } from '@/utils/format'

// id товару приходить з адреси #/product/:id (props: true у маршруті)
const props = defineProps({
  id: { type: String, required: true },
})

const catalog = useCatalogStore()
const cart = useCartStore()
const router = useRouter()
const product = computed(() => catalog.getById(props.id))

const published = computed(() =>
  product.value
    ? new Date(product.value.createdAt).toLocaleDateString('uk-UA', {
        day: 'numeric',
        month: 'long',
      })
    : '',
)

// власне оголошення можна зняти з публікації
function removeOwn() {
  cart.remove(props.id)
  catalog.removeListing(props.id)
  router.push('/shop')
}

onMounted(() => catalog.load())
</script>

<template>
  <div class="container">
    <div class="page-head">
      <RouterLink to="/shop" class="back-link">← До магазину</RouterLink>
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

    <div v-else-if="!product" class="state">
      <div class="state__icon" aria-hidden="true">🔍</div>
      <h1 class="state__title">Оголошення не знайдено</h1>
      <p class="state__text">Можливо, товар уже продано або посилання застаріло.</p>
      <RouterLink to="/shop" class="btn btn--primary">Перейти до магазину</RouterLink>
    </div>

    <!-- ===== СТОРІНКА ТОВАРУ ===== -->
    <article v-else class="product">
      <div class="product__img">
        <img
          v-if="product.image"
          :src="product.image"
          :alt="product.alt || product.title"
          width="800"
          height="600"
        >
        <span v-else aria-hidden="true">{{ categoryIcon(product.category) }}</span>
      </div>

      <div class="product__info">
        <span class="card__tag">{{ product.category }}</span>
        <h1 class="product__title">{{ product.title }}</h1>
        <p class="product__price">{{ formatPrice(product.price) }}</p>
        <ul class="product__meta">
          <li><b>Місто:</b> {{ product.city }}</li>
          <li><b>Стан:</b> {{ CONDITION_LABELS[product.condition] }}</li>
          <li><b>Опубліковано:</b> {{ published }}</li>
          <li v-if="product.phone"><b>Телефон:</b> {{ product.phone }}</li>
        </ul>
        <p class="product__text">{{ product.description }}</p>

        <div class="product__actions">
          <button type="button" class="btn btn--primary" @click="cart.add(product)">
            {{ cart.quantityOf(product.id) ? 'Додати ще одну' : 'Додати в кошик' }}
          </button>
          <RouterLink v-if="cart.quantityOf(product.id)" to="/cart" class="btn btn--ghost">
            У кошику: {{ cart.quantityOf(product.id) }} — перейти
          </RouterLink>
          <button v-if="product.own" type="button" class="btn btn--danger" @click="removeOwn">
            Зняти з публікації
          </button>
        </div>
      </div>
    </article>
  </div>
</template>
