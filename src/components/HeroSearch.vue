<script setup>
import { ref, computed, watch } from 'vue'
import { useIntervalFn, usePreferredReducedMotion } from '@vueuse/core'
import { categoryIcon } from '@/data/categories'
import { formatPrice, pluralize } from '@/utils/format'

// великий пошук на головній (як на OLX): поле, вибір міста, кнопка
// і живі підказки з каталогу. Товари й міста — через props,
// пошук і вибір підказки — подіями search / open
const props = defineProps({
  products: { type: Array, default: () => [] },
  cities: { type: Array, default: () => [] },
  examples: {
    type: Array,
    default: () => ['велосипед', 'навушники', 'крісло-мішок', 'гітара', 'намет', 'кросівки'],
  },
})

const emit = defineEmits(['search', 'open'])

const MAX_SUGGESTIONS = 5

const query = ref('')
const city = ref('')
// чи показувати список підказок (закривається Esc і при виході з поля)
const open = ref(false)
// підсвічений рядок списку для клавіатури (-1 — жоден)
const active = ref(-1)

// ===== ПІДКАЗКА, ЩО ЗМІНЮЄТЬСЯ =====
// поки поле порожнє, приклади запитів по черзі «виїжджають» знизу
const motion = usePreferredReducedMotion()
const exampleIndex = ref(0)
useIntervalFn(() => {
  if (query.value || motion.value === 'reduce') return
  exampleIndex.value = (exampleIndex.value + 1) % props.examples.length
}, 2600)

// ===== ЖИВІ ПІДКАЗКИ =====
const needle = computed(() => query.value.trim().toLowerCase())

const matches = computed(() => {
  if (!needle.value) return []
  return props.products.filter(
    (p) => (!city.value || p.city === city.value) && p.title.toLowerCase().includes(needle.value),
  )
})

const shown = computed(() => matches.value.slice(0, MAX_SUGGESTIONS))
// останній рядок «Показати всі…» теж доступний з клавіатури
const optionCount = computed(() => (shown.value.length ? shown.value.length + 1 : 0))
const isOpen = computed(() => open.value && needle.value.length > 0)

const showAllText = computed(() =>
  matches.value.length === 1
    ? 'Відкрити в магазині'
    : `Показати всі ${pluralize(matches.value.length, {
        one: 'результат',
        few: 'результати',
        many: 'результатів',
      })}`,
)

const activeId = computed(() => {
  if (!isOpen.value || active.value < 0) return undefined
  return active.value < shown.value.length ? `search-option-${active.value}` : 'search-option-all'
})

watch([query, city], () => {
  active.value = -1
  open.value = true
})

// назва, розбита на частини: до збігу, збіг (виділяється), після
function splitTitle(title) {
  const start = title.toLowerCase().indexOf(needle.value)
  if (start < 0) return [title, '', '']
  const end = start + needle.value.length
  return [title.slice(0, start), title.slice(start, end), title.slice(end)]
}

function choose(product) {
  open.value = false
  emit('open', product)
}

function submit() {
  open.value = false
  emit('search', { q: query.value.trim(), city: city.value })
}

// клавіатура: ↑ ↓ — рух по списку, Enter — вибір, Esc — закрити
function onKeydown(event) {
  switch (event.key) {
    case 'ArrowDown':
      event.preventDefault()
      if (!isOpen.value) open.value = true
      else if (optionCount.value) active.value = (active.value + 1) % optionCount.value
      break
    case 'ArrowUp':
      event.preventDefault()
      if (optionCount.value) {
        active.value = active.value <= 0 ? optionCount.value - 1 : active.value - 1
      }
      break
    case 'Enter':
      // на підказці — відкриваємо товар; інакше форма відправляється як звичайно
      if (isOpen.value && active.value >= 0 && active.value < shown.value.length) {
        event.preventDefault()
        choose(shown.value[active.value])
      }
      break
    case 'Escape':
      if (isOpen.value) open.value = false
      else query.value = ''
      active.value = -1
      break
  }
}
</script>

<template>
  <!-- ===== ПОШУК ===== -->
  <form class="search" role="search" @submit.prevent="submit">
    <div class="search__field">
      <svg class="search__icon" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.2" />
        <path d="M20 20l-4-4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
      </svg>
      <input
        v-model="query"
        class="search__input"
        type="text"
        role="combobox"
        aria-label="Що шукаєте?"
        aria-autocomplete="list"
        aria-controls="search-list"
        :aria-expanded="isOpen"
        :aria-activedescendant="activeId"
        autocomplete="off"
        enterkeyhint="search"
        @focus="open = true"
        @blur="open = false"
        @keydown="onKeydown"
      >
      <!-- власна підказка замість placeholder: приклад запиту змінюється з анімацією -->
      <span v-if="!query" class="search__placeholder" aria-hidden="true">
        Що шукаєте?
        <Transition name="search-example" mode="out-in">
          <span :key="exampleIndex" class="search__example">{{ examples[exampleIndex] }}</span>
        </Transition>
      </span>
    </div>

    <span class="search__divider" aria-hidden="true" />

    <select v-model="city" class="search__city" aria-label="Місто">
      <option value="">Вся Україна</option>
      <option v-for="name in cities" :key="name" :value="name">{{ name }}</option>
    </select>

    <button type="submit" class="btn btn--primary search__btn">Пошук</button>

    <!-- ===== ПІДКАЗКИ ===== -->
    <ul v-show="isOpen" id="search-list" class="suggest" role="listbox" aria-label="Підказки">
      <li
        v-for="(product, i) in shown"
        :id="`search-option-${i}`"
        :key="product.id"
        class="suggest__item"
        :class="{ 'suggest__item--active': i === active }"
        role="option"
        :aria-selected="i === active"
        @mousedown.prevent="choose(product)"
        @mousemove="active = i"
      >
        <span class="suggest__thumb">
          <img
            v-if="product.image"
            :src="product.imageSmall || product.image"
            alt=""
            width="48"
            height="36"
          >
          <span v-else>{{ categoryIcon(product.category) }}</span>
        </span>
        <span class="suggest__info">
          <span class="suggest__title">
            <template v-for="(part, k) in splitTitle(product.title)" :key="k">
              <mark v-if="k === 1" class="suggest__mark">{{ part }}</mark>
              <template v-else>{{ part }}</template>
            </template>
          </span>
          <span class="suggest__meta">{{ product.category }} · {{ product.city }}</span>
        </span>
        <span class="suggest__price">{{ formatPrice(product.price) }}</span>
      </li>

      <li
        v-if="shown.length"
        id="search-option-all"
        class="suggest__item suggest__item--all"
        :class="{ 'suggest__item--active': active === shown.length }"
        role="option"
        :aria-selected="active === shown.length"
        @mousedown.prevent="submit"
        @mousemove="active = shown.length"
      >
        {{ showAllText }} →
      </li>

      <li v-else class="suggest__item suggest__item--empty" role="option" aria-disabled="true">
        Нічого не знайдено за «{{ query.trim() }}»{{ city ? ` у місті ${city}` : '' }}
      </li>
    </ul>
  </form>
</template>
