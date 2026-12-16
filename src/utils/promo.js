// ===== ПРОМОКОДИ =====
// percent — знижка у відсотках, fixed — фіксована сума в гривнях;
// minTotal — мінімальна сума замовлення, від якої діє код
export const PROMO_CODES = {
  BAZAR10: { type: 'percent', value: 10, label: '−10% на все замовлення' },
  KPI2026: { type: 'percent', value: 15, minTotal: 1000, label: '−15% від 1 000 ₴' },
  MINUS300: { type: 'fixed', value: 300, minTotal: 2000, label: '−300 ₴ від 2 000 ₴' },
}

// розмір знижки для суми subtotal (0, якщо код не діє)
export function calcDiscount(promo, subtotal) {
  if (!promo || subtotal < (promo.minTotal ?? 0)) return 0
  if (promo.type === 'percent') return Math.round((subtotal * promo.value) / 100)
  return Math.min(promo.value, subtotal)
}
