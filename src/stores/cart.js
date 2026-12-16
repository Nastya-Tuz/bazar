import { ref, computed, watch } from 'vue'
import { defineStore } from 'pinia'
import { useEventListener } from '@vueuse/core'
import { apiGet } from '@/api'
import { calcDiscount } from '@/utils/promo'
import { formatPrice } from '@/utils/format'

// найбільша кількість одного товару в кошику
export const MAX_QTY = 10

const STORAGE_KEY = 'bazar-cart'

// перевірка однієї позиції: у localStorage може лежати що завгодно
function isValidItem(item) {
  return (
    item &&
    typeof item.id === 'string' &&
    // власні оголошення (id з літери u) купити не можна: сервер про них не знає
    !item.id.startsWith('u') &&
    typeof item.title === 'string' &&
    Number.isFinite(item.price) &&
    Number.isInteger(item.qty) &&
    item.qty >= 1 &&
    item.qty <= MAX_QTY
  )
}

function isValidPromo(promo) {
  return (
    promo &&
    typeof promo.code === 'string' &&
    ['percent', 'fixed'].includes(promo.type) &&
    Number.isFinite(promo.value) &&
    Number.isFinite(promo.minTotal)
  )
}

// читаємо збережений кошик; зіпсовані дані просто ігноруємо
function readSaved() {
  try {
    const data = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? 'null')
    return {
      items: Array.isArray(data?.items) ? data.items.filter(isValidItem) : [],
      promo: isValidPromo(data?.promo) ? data.promo : null,
    }
  } catch {
    return { items: [], promo: null }
  }
}

// ===== КОШИК =====
// позиція кошика зберігає копію потрібних полів товару, щоб кошик
// показувався одразу, ще до завантаження каталогу
export const useCartStore = defineStore('cart', () => {
  const saved = readSaved()
  const items = ref(saved.items)
  // застосований промокод — об'єкт від API (null — немає)
  const promo = ref(saved.promo)

  // ===== ЗБЕРЕЖЕННЯ =====
  // будь-яка зміна кошика (додали, змінили кількість, видалили, ввели промокод)
  // → localStorage; deep: true — щоб спрацьовувало і на зміну qty всередині позиції
  watch(
    [items, promo],
    ([itemsValue, promoValue]) => {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ items: itemsValue, promo: promoValue }))
      } catch {
        // сховище недоступне (приватний режим, переповнення) — кошик працює й без нього
      }
    },
    { deep: true },
  )

  // кошик змінили в іншій вкладці — підтягуємо ті самі дані сюди
  useEventListener(window, 'storage', (event) => {
    if (event.key !== STORAGE_KEY) return
    const fresh = readSaved()
    items.value = fresh.items
    promo.value = fresh.promo
  })

  // кількість товарів (з урахуванням штук) — для лічильника в шапці
  const count = computed(() => items.value.reduce((sum, item) => sum + item.qty, 0))
  // сума без знижки
  const subtotal = computed(() =>
    items.value.reduce((sum, item) => sum + item.price * item.qty, 0),
  )
  const isEmpty = computed(() => items.value.length === 0)

  // ===== ПРОМОКОД =====
  const promoCode = computed(() => promo.value?.code ?? '')
  const discount = computed(() => calcDiscount(promo.value, subtotal.value))
  // підсумок до сплати — оновлюється одразу після будь-якої зміни
  const total = computed(() => subtotal.value - discount.value)
  // код застосовано, але сума замовлення стала меншою за поріг
  const promoWarning = computed(() =>
    promo.value && discount.value === 0 && promo.value.minTotal
      ? `Промокод діє для замовлень від ${formatPrice(promo.value.minTotal)}`
      : '',
  )

  // чи існує код і яка в нього знижка — знає лише сервер
  async function applyPromo(raw) {
    const code = raw.trim().toUpperCase()
    if (!code) return { ok: false, message: 'Введіть промокод' }

    let found
    try {
      found = await apiGet(`/promo-codes/${encodeURIComponent(code)}`)
    } catch (e) {
      return {
        ok: false,
        message: e.status === 404 ? e.message : 'Не вдалося перевірити промокод. Спробуйте ще раз',
      }
    }

    if (subtotal.value < found.minTotal) {
      return {
        ok: false,
        message: `Цей промокод діє для замовлень від ${formatPrice(found.minTotal)}`,
      }
    }
    promo.value = found
    return { ok: true, message: `Промокод ${found.code} застосовано: ${found.label}` }
  }

  function removePromo() {
    promo.value = null
  }

  // ===== ДІЇ З ТОВАРАМИ =====
  function find(id) {
    return items.value.find((item) => item.id === id)
  }

  function quantityOf(id) {
    return find(id)?.qty ?? 0
  }

  function add(product, qty = 1) {
    if (product.own) return
    const item = find(product.id)
    if (item) {
      item.qty = Math.min(item.qty + qty, MAX_QTY)
      return
    }
    items.value.push({
      id: product.id,
      title: product.title,
      price: product.price,
      category: product.category,
      city: product.city,
      image: product.imageSmall || product.image || '',
      qty: Math.min(qty, MAX_QTY),
    })
  }

  function increment(id) {
    const item = find(id)
    if (item && item.qty < MAX_QTY) item.qty++
  }

  // мінімум — 1 штука; щоб прибрати товар, є окрема кнопка «Видалити»
  function decrement(id) {
    const item = find(id)
    if (item && item.qty > 1) item.qty--
  }

  function remove(id) {
    items.value = items.value.filter((item) => item.id !== id)
  }

  // повне очищення (кнопка в кошику або після оформлення замовлення)
  function clear() {
    items.value = []
    promo.value = null
  }

  return {
    items,
    promoCode,
    count,
    subtotal,
    discount,
    total,
    isEmpty,
    promo,
    promoWarning,
    applyPromo,
    removePromo,
    quantityOf,
    add,
    increment,
    decrement,
    remove,
    clear,
  }
})
