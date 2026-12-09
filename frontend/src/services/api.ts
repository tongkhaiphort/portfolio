import axios from 'axios'

const apiBaseUrl =
  import.meta.env.VITE_API_URL ||
  (import.meta.env.DEV ? '/api' : 'https://portfolio-9gjv.onrender.com/api')

const rootOriginUrl = apiBaseUrl.replace(/\/api\/?$/, '')

export const apiClient = axios.create({
  baseURL: apiBaseUrl,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
  withCredentials: true,
  withXSRFToken: true,
})

let unauthorizedHandler: (() => void) | null = null

export function setAuthToken(token: string | null): void {
  if (token) {
    apiClient.defaults.headers.common.Authorization = `Bearer ${token}`
  } else {
    delete apiClient.defaults.headers.common.Authorization
  }
}

export function setUnauthorizedHandler(handler: (() => void) | null): void {
  unauthorizedHandler = handler
}

export async function fetchCsrfCookie(): Promise<void> {
  const csrfUrl = rootOriginUrl ? `${rootOriginUrl}/sanctum/csrf-cookie` : '/sanctum/csrf-cookie'
  await axios.get(csrfUrl, {
    withCredentials: true,
    withXSRFToken: true,
  })
}

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (axios.isAxiosError(error) && error.response?.status === 401) {
      const requestUrl = error.config?.url ?? ''
      const isLoginRequest = requestUrl.endsWith('/login') || requestUrl === 'login'
      if (!isLoginRequest && unauthorizedHandler) {
        unauthorizedHandler()
      }
    }
    return Promise.reject(error)
  },
)
