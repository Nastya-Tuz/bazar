<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { flyToCart } from '@/composables/flyToCart'
import { useRouter } from 'vue-router'
import { useCatalogStore } from '@/stores/catalog'
import { useCartStore } from '@/stores/cart'
import { categoryIcon } from '@/data/categories'
import { formatPrice, CONDITION_LABELS } from '@/utils/format'
import AddToCartButton from '@/components/AddToCartButton.vue'
import ProductCard from '@/components/ProductCard.vue'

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

// додали в кошик — велике фото товару летить до значка кошика
const imageBox = ref(null)
watch(
  () => cart.quantityOf(props.id),
  (now, before) => {
    if (now <= before || !imageBox.value) return
    flyToCart(imageBox.value.querySelector('img') ?? imageBox.value)
  },
)

onMounted(() => catalog.load())

// ===== СХОЖІ ОГОЛОШЕННЯ =====
// GET /api/products/:id/related; це лише доповнення, тому якщо запит не вдався —
// блок просто не показується
const related = ref([])
watch(
  () => product.value && !product.value.own && product.value.id,
  async (id) => {
    related.value = []
    if (!id) return
    const list = await catalog.loadRelated(id).catch(() => [])
    // поки чекали відповідь, могли відкрити інший товар
    if (props.id === id) related.value = list
  },
  { immediate: true },
)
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
      <div ref="imageBox" class="product__img">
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
          <AddToCartButton
            v-if="!product.own"
            :label="cart.quantityOf(product.id) ? 'Додати ще одну' : 'Додати в кошик'"
            done-label="Додано в кошик"
            @add="cart.add(product)"
          />
          <RouterLink v-if="cart.quantityOf(product.id)" to="/cart" class="btn btn--ghost">
            У кошику: {{ cart.quantityOf(product.id) }} — перейти
          </RouterLink>
          <button v-if="product.own" type="button" class="btn btn--danger" @click="removeOwn">
            Зняти з публікації
          </button>
        </div>
      </div>
    </article>

    <section v-if="related.length" class="related">
      <h2 class="section__title">Схожі оголошення</h2>
      <div class="grid">
        <ProductCard
          v-for="item in related"
          :key="item.id"
          :product="item"
          :in-cart="cart.quantityOf(item.id)"
          @add="cart.add"
        />
      </div>
    </section>
  </div>
</template>
