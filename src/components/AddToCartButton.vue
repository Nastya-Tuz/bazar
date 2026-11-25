<script setup>
import { ref, onBeforeUnmount } from 'vue'

// кнопка «У кошик» зі станами: натискання → коротке завантаження →
// зелене «Додано ✓» → через ~1,5 с знову звичайна кнопка.
// Товар додається одразу (подія add), стани — лише візуальний відгук
defineProps({
  label: { type: String, default: 'У кошик' },
  doneLabel: { type: String, default: 'Додано' },
  small: { type: Boolean, default: false },
})

const emit = defineEmits(['add'])

const LOADING_MS = 450
const DONE_MS = 1500

// idle | loading | done
const state = ref('idle')
let timers = []

function onClick() {
  // поки триває анімація, повторні натискання ігноруємо (захист від подвійного кліку)
  if (state.value !== 'idle') return
  emit('add')

  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  const loading = reduced ? 0 : LOADING_MS
  state.value = reduced ? 'done' : 'loading'
  timers = [
    setTimeout(() => (state.value = 'done'), loading),
    setTimeout(() => (state.value = 'idle'), loading + DONE_MS),
  ]
}

onBeforeUnmount(() => timers.forEach(clearTimeout))
</script>

<template>
  <button
    type="button"
    class="btn btn--primary add-btn"
    :class="[`add-btn--${state}`, { 'btn--small': small }]"
    @click="onClick"
  >
    <!-- усі три написи лежать в одній клітинці сітки: ширина кнопки не стрибає -->
    <span class="add-btn__state add-btn__state--idle" :aria-hidden="state !== 'idle'">
      <svg class="add-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
        <path
          d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 8H6.2"
          fill="none"
          stroke="currentColor"
          stroke-width="2.2"
          stroke-linecap="round"
          stroke-linejoin="round"
        />
      </svg>
      {{ label }}
    </span>
    <span class="add-btn__state add-btn__state--loading" aria-hidden="true">
      <span class="add-btn__spinner" />
    </span>
    <span class="add-btn__state add-btn__state--done" :aria-hidden="state !== 'done'">
      <svg class="add-btn__icon" viewBox="0 0 24 24" aria-hidden="true">
        <path
          d="M5 12.5l4.5 4.5L19 7.5"
          fill="none"
          stroke="currentColor"
          stroke-width="2.6"
          stroke-linecap="round"
          stroke-linejoin="round"
        />
      </svg>
      {{ doneLabel }}
    </span>
  </button>
</template>

<style>
/* ===== КНОПКА «У КОШИК» ЗІ СТАНАМИ ===== */
.add-btn {
  display: inline-grid;
  place-items: center;
  overflow: hidden;
  transition: background 0.25s, color 0.25s, transform 0.15s;
}

/* «вдавлювання» під пальцем */
.add-btn:active,
.add-btn--loading {
  transform: scale(0.95);
}

.add-btn__state {
  grid-area: 1 / 1;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: opacity 0.2s, transform 0.25s;
}

.add-btn__icon {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

/* приховані написи виїжджають униз і зникають */
.add-btn:not(.add-btn--idle) .add-btn__state--idle,
.add-btn:not(.add-btn--loading) .add-btn__state--loading,
.add-btn:not(.add-btn--done) .add-btn__state--done {
  opacity: 0;
  transform: translateY(10px);
}

/* стан «Додано» — зелений */
.add-btn--done,
.add-btn--done:hover {
  background: var(--green);
}

.add-btn--done .add-btn__icon {
  animation: add-btn-check 0.35s ease-out;
}

.add-btn__spinner {
  width: 18px;
  height: 18px;
  border: 2.5px solid rgba(255, 255, 255, 0.35);
  border-top-color: var(--white);
  border-radius: 50%;
  animation: add-btn-spin 0.7s linear infinite;
}

@keyframes add-btn-spin {
  to { transform: rotate(360deg); }
}

@keyframes add-btn-check {
  from { transform: scale(0.4) rotate(-20deg); }
  60% { transform: scale(1.25); }
}

@media (prefers-reduced-motion: reduce) {
  .add-btn,
  .add-btn__state,
  .add-btn--done .add-btn__icon { transition: none; animation: none; }
}
</style>
