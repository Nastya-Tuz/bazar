// форматування ціни: 1200 → «1 200 ₴» (розділювач тисяч за українськими правилами)
const priceFormat = new Intl.NumberFormat('uk-UA', { maximumFractionDigits: 0 })

export function formatPrice(value) {
  return `${priceFormat.format(Math.round(value))} ₴`
}

export const CONDITION_LABELS = {
  new: 'Новий',
  used: 'Вживаний',
}

// шлях до файлу з public/ з урахуванням base із vite.config.js;
// data:-адреси (фото з форми оголошення) повертаються як є
export function assetUrl(path) {
  if (!path || /^(data:|https?:)/.test(path)) return path
  return import.meta.env.BASE_URL + path.replace(/^\//, '')
}

// українські форми множини: 1 оголошення, 3 оголошення, 5 оголошень
const pluralRules = new Intl.PluralRules('uk-UA')

export function pluralWord(count, forms) {
  return forms[pluralRules.select(count)] ?? forms.many
}

export function pluralize(count, forms) {
  return `${count} ${pluralWord(count, forms)}`
}
