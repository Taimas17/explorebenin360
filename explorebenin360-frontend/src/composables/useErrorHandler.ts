import { ref, computed } from 'vue'

export interface ErrorState {
  message: string | null
  code: string | null
  details: any
  timestamp: number
  context?: string
}

export function useErrorHandler() {
  const error = ref<ErrorState>({ 
    message: null, 
    code: null, 
    details: null,
    timestamp: 0
  })
  
  const hasError = computed(() => !!error.value.message)
  const errorMessage = computed(() => error.value.message)
  const errorCode = computed(() => error.value.code)

  const handleError = (err: any, context?: string): ErrorState => {
    console.error(`Error in ${context || 'unknown context'}:`, err)
    
    let message = 'An unexpected error occurred'
    let code = 'UNKNOWN_ERROR'
    let details = null

    // Handle API errors
    if (err?.response) {
      const status = err.response.status
      const data = err.response.data
      
      switch (status) {
        case 400:
          message = data?.message || 'Invalid request data'
          code = 'VALIDATION_ERROR'
          details = data?.errors || null
          break
        case 401:
          message = 'Authentication required'
          code = 'UNAUTHORIZED'
          break
        case 403:
          message = 'Access denied'
          code = 'FORBIDDEN'
          break
        case 404:
          message = 'Resource not found'
          code = 'NOT_FOUND'
          break
        case 422:
          message = data?.message || 'Validation failed'
          code = 'VALIDATION_ERROR'
          details = data?.errors || null
          break
        case 429:
          message = 'Too many requests. Please try again later.'
          code = 'RATE_LIMITED'
          break
        case 500:
          message = 'Server error. Please try again later.'
          code = 'SERVER_ERROR'
          break
        default:
          message = data?.message || `Request failed with status ${status}`
          code = `HTTP_${status}`
      }
    } 
    // Handle network errors
    else if (err?.code === 'NETWORK_ERROR' || err?.message?.includes('Network Error')) {
      message = 'Network connection error. Please check your internet connection.'
      code = 'NETWORK_ERROR'
    }
    // Handle timeout errors
    else if (err?.code === 'ECONNABORTED' || err?.message?.includes('timeout')) {
      message = 'Request timed out. Please try again.'
      code = 'TIMEOUT_ERROR'
    }
    // Handle JavaScript errors
    else if (err instanceof Error) {
      message = err.message
      code = 'JAVASCRIPT_ERROR'
      details = {
        stack: err.stack,
        name: err.name
      }
    }
    // Handle custom error objects
    else if (typeof err === 'object' && err?.message) {
      message = err.message
      code = err.code || 'CUSTOM_ERROR'
      details = err.details || null
    }

    error.value = {
      message,
      code,
      details,
      timestamp: Date.now(),
      context
    }

    return error.value
  }

  const clearError = () => {
    error.value = {
      message: null,
      code: null,
      details: null,
      timestamp: 0
    }
  }

  const retry = async (asyncFn: () => Promise<any>, retryContext?: string) => {
    clearError()
    try {
      return await asyncFn()
    } catch (err) {
      return handleError(err, retryContext || 'retry')
    }
  }

  // User-friendly error messages in French
  const getUserFriendlyMessage = computed(() => {
    if (!error.value.message) return null
    
    const codeMessages: Record<string, string> = {
      'VALIDATION_ERROR': 'Les données fournies ne sont pas valides.',
      'UNAUTHORIZED': 'Veuillez vous connecter pour continuer.',
      'FORBIDDEN': 'Vous n\'avez pas la permission d\'effectuer cette action.',
      'NOT_FOUND': 'La ressource demandée n\'existe pas.',
      'RATE_LIMITED': 'Trop de tentatives. Veuillez réessayer plus tard.',
      'NETWORK_ERROR': 'Erreur de connexion. Vérifiez votre accès à internet.',
      'TIMEOUT_ERROR': 'La demande a expiré. Veuillez réessayer.',
      'SERVER_ERROR': 'Une erreur serveur est survenue. Veuillez réessayer plus tard.',
    }

    return codeMessages[error.value.code!] || error.value.message
  })

  return {
    error,
    hasError,
    errorMessage,
    errorCode,
    getUserFriendlyMessage,
    handleError,
    clearError,
    retry
  }
}