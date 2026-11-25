import { ref } from 'vue'

// ===== ПОЛІТ ТОВАРУ В КОШИК =====
// копія фото злітає дугою від картки до значка кошика в шапці, зменшуючись;
// анімація — на Web Animations API (element.animate), без сторонніх бібліотек

// лічильник «приземлень» — шапка стежить за ним і підстрибує значком кошика
export const cartLanded = ref(0)

const DURATION = 750 // мс
const STEPS = 18 // скільки точок дуги передаємо в keyframes

function prefersReducedMotion() {
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches
}

// плавний розгін і гальмування (easeInOutQuad)
function ease(t) {
  return t < 0.5 ? 2 * t * t : 1 - (-2 * t + 2) ** 2 / 2
}

// source — елемент із фото товару (img або блок з емодзі)
export function flyToCart(source) {
  if (!source || prefersReducedMotion()) return

  const target = document.querySelector('[data-fly-target]')
  if (!target) return

  const from = source.getBoundingClientRect()
  const to = target.getBoundingClientRect()
  // елемент прихований або поза екраном — не летимо
  if (!from.width || !to.width || from.bottom < 0 || from.top > window.innerHeight) return

  const clone = source.cloneNode(true)
  // беремо вже завантажений варіант фото (400 чи 800 px), щоб не качати ще раз
  if (source.currentSrc) clone.src = source.currentSrc
  clone.removeAttribute('srcset')
  clone.setAttribute('aria-hidden', 'true')
  Object.assign(clone.style, {
    position: 'fixed',
    left: `${from.left}px`,
    top: `${from.top}px`,
    width: `${from.width}px`,
    height: `${from.height}px`,
    margin: '0',
    zIndex: '100',
    objectFit: 'cover',
    borderRadius: '24px',
    boxShadow: '0 10px 30px rgba(11, 42, 91, 0.25)',
    pointerEvents: 'none',
    willChange: 'transform, opacity',
  })
  document.body.append(clone)

  // зсув від центру фото до центру значка кошика
  const dx = to.left + to.width / 2 - (from.left + from.width / 2)
  const dy = to.top + to.height / 2 - (from.top + from.height / 2)
  // контрольна точка кривої Безьє: трохи вбік і вище за кошик — виходить дуга
  const cx = dx * 0.25
  const cy = Math.min(dy, 0) - 80
  const endScale = 28 / from.width

  const frames = []
  for (let i = 0; i <= STEPS; i++) {
    const p = i / STEPS
    const t = ease(p)
    const x = 2 * (1 - t) * t * cx + t * t * dx
    const y = 2 * (1 - t) * t * cy + t * t * dy
    // зменшується швидше, ніж летить: уже на півдорозі — маленька «мітка»
    const scale = 1 + (endScale - 1) * (1 - (1 - p) ** 3)
    frames.push({
      transform: `translate(${x}px, ${y}px) scale(${scale})`,
      opacity: i === STEPS ? 0.3 : 1,
      borderRadius: t > 0.5 ? '50%' : '24px',
    })
  }

  const animation = clone.animate(frames, { duration: DURATION, easing: 'linear' })
  animation.onfinish = () => {
    clone.remove()
    cartLanded.value++
  }
  animation.oncancel = () => clone.remove()
}
