// категорії Базару — ті самі, що й на головній сторінці першої лаби;
// використовуються на головній, у фільтрі магазину та у формі оголошення
// tint — пастельний колір кружечка категорії на головній
export const CATEGORIES = [
  { name: 'Електроніка', icon: '💻', tint: '#dbe8ff' },
  { name: 'Одяг і взуття', icon: '👕', tint: '#fde2ef' },
  { name: 'Дім і сад', icon: '🛋️', tint: '#d9f5e3' },
  { name: 'Спорт і відпочинок', icon: '🚲', tint: '#ffe7cf' },
  { name: 'Книги та хобі', icon: '📚', tint: '#ebe4ff' },
  { name: 'Дитячі товари', icon: '🧸', tint: '#fff3c4' },
  { name: 'Авто', icon: '🚗', tint: '#d6f3fa' },
  { name: 'Інше', icon: '🎁', tint: '#ffe0e3' },
]

export const CATEGORY_NAMES = CATEGORIES.map((c) => c.name)

// емодзі категорії — заглушка для оголошень без фото (як у картках першої лаби)
export function categoryIcon(name) {
  return CATEGORIES.find((c) => c.name === name)?.icon ?? '🎁'
}
