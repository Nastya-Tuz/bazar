// ===== КОНФЕТІ ПІСЛЯ ОФОРМЛЕННЯ ЗАМОВЛЕННЯ =====
// кольори — з палітри сайту: синій, блакитний, темно-синій, світло-блакитний, білий
const COLORS = ['#1e6fff', '#19c3e6', '#0b2a5b', '#e3eeff', '#ffffff']

export async function celebrate() {
  // «зменшити рух» — без конфеті
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return

  // бібліотека потрібна лише тут, тому підвантажуємо її окремим шматком
  const { default: confetti } = await import('canvas-confetti')
  const base = {
    colors: COLORS,
    disableForReducedMotion: true,
    zIndex: 100,
    ticks: 220,
  }

  // два залпи з нижніх кутів назустріч один одному…
  confetti({ ...base, particleCount: 70, angle: 60, spread: 60, origin: { x: 0, y: 0.85 } })
  confetti({ ...base, particleCount: 70, angle: 120, spread: 60, origin: { x: 1, y: 0.85 } })
  // …і ще один по центру трохи згодом
  setTimeout(() => {
    confetti({ ...base, particleCount: 90, spread: 100, startVelocity: 40, origin: { y: 0.6 } })
  }, 250)
}
