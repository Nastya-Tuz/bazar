// категорії Базару — ті самі, що й на головній сторінці першої лаби;
// використовуються на головній, у фільтрі магазину та у формі оголошення
export const CATEGORIES = [
  { name: 'Електроніка', icon: '💻' },
  { name: 'Одяг і взуття', icon: '👕' },
  { name: 'Дім і сад', icon: '🛋️' },
  { name: 'Спорт і відпочинок', icon: '🚲' },
  { name: 'Книги та хобі', icon: '📚' },
  { name: 'Дитячі товари', icon: '🧸' },
  { name: 'Авто', icon: '🚗' },
  { name: 'Інше', icon: '🎁' },
]

export const CATEGORY_NAMES = CATEGORIES.map((c) => c.name)

// емодзі категорії — заглушка для оголошень без фото (як у картках першої лаби)
export function categoryIcon(name) {
  return CATEGORIES.find((c) => c.name === name)?.icon ?? '🎁'
}
