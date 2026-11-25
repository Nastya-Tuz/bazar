import { ref, computed } from 'vue'
import { defineStore } from 'pinia'

// найбільша кількість одного товару в кошику
export const MAX_QTY = 10

// ===== КОШИК =====
// позиція кошика зберігає копію потрібних полів товару, щоб кошик
// показувався одразу, ще до завантаження каталогу
export const useCartStore = defineStore('cart', () => {
  const items = ref([])

  // кількість товарів (з урахуванням штук) — для лічильника в шапці
  const count = computed(() => items.value.reduce((sum, item) => sum + item.qty, 0))
  // сума без знижки
  const subtotal = computed(() =>
    items.value.reduce((sum, item) => sum + item.price * item.qty, 0),
  )
  const isEmpty = computed(() => items.value.length === 0)

  function find(id) {
    return items.value.find((item) => item.id === id)
  }

  function quantityOf(id) {
    return find(id)?.qty ?? 0
  }

  function add(product, qty = 1) {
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

  function clear() {
    items.value = []
  }

  return {
    items,
    count,
    subtotal,
    isEmpty,
    quantityOf,
    add,
    increment,
    decrement,
    remove,
    clear,
  }
})
