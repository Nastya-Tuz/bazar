// ===== ЗНИЖКА ЗА ПРОМОКОДОМ =====
// самі коди лежать у базі, сайт питає про введений код через API.
// type: percent — знижка у відсотках, fixed — сума в гривнях; minTotal — від якої суми діє

// розмір знижки для суми subtotal (0, якщо код не діє);
// у замовленні знижку ще раз рахує сервер — це лише попередній показ
export function calcDiscount(promo, subtotal) {
  if (!promo || subtotal < promo.minTotal) return 0
  if (promo.type === 'percent') return Math.round((subtotal * promo.value) / 100)
  return Math.min(promo.value, subtotal)
}
