// ===== ЗВЕРНЕННЯ ДО БЕКЕНДУ =====
// локально адреса береться з .env.development (http://localhost:8000/api),
// на сервері API лежить на тому самому домені — /api
const API_URL = import.meta.env.VITE_API_URL ?? '/api'

// помилка з кодом відповіді: 404, 422 (data.errors — помилки полів), 500…
export class ApiError extends Error {
  constructor(status, data) {
    super(data?.error ?? `сервер відповів ${status}`)
    this.status = status
    this.data = data
  }
}

async function request(path, options) {
  const response = await fetch(API_URL + path, options)
  const data = await response.json().catch(() => null)
  // fetch не вважає 4xx і 5xx помилкою — перевіряємо самі
  if (!response.ok) throw new ApiError(response.status, data)
  return data
}

export function apiGet(path) {
  return request(path)
}

export function apiPost(path, body) {
  return request(path, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  })
}
