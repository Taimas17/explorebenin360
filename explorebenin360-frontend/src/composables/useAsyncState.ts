import { ref, computed, type Ref } from 'vue'

export interface AsyncState<T = any> {
  data: T | null
  loading: boolean
  error: string | null
  success: boolean
  initialized: boolean
  lastUpdated: number | null
}

export function useAsyncState<T = any>(initialData: T | null = null) {
  const state = ref<AsyncState<T>>({
    data: initialData,
    loading: false,
    error: null,
    success: false,
    initialized: false,
    lastUpdated: null
  }) as Ref<AsyncState<T>>

  const isLoading = computed(() => state.value.loading)
  const hasError = computed(() => !!state.value.error)
  const isSuccess = computed(() => state.value.success)
  const isInitialized = computed(() => state.value.initialized)
  const data = computed(() => state.value.data)
  const error = computed(() => state.value.error)

  const execute = async (asyncFn: () => Promise<T>, options?: { 
    silent?: boolean 
    preserveData?: boolean 
  }): Promise<T | null> => {
    if (!options?.silent) {
      state.value.loading = true
    }
    
    if (!options?.preserveData) {
      state.value.error = null
      state.value.success = false
    }

    try {
      const result = await asyncFn()
      
      state.value.data = result
      state.value.success = true
      state.value.initialized = true
      state.value.lastUpdated = Date.now()
      
      return result
    } catch (err: any) {
      state.value.error = err?.message || 'An error occurred'
      state.value.success = false
      throw err
    } finally {
      state.value.loading = false
    }
  }

  const setData = (newData: T) => {
    state.value.data = newData
    state.value.success = true
    state.value.initialized = true
    state.value.lastUpdated = Date.now()
    state.value.error = null
  }

  const setError = (error: string) => {
    state.value.error = error
    state.value.success = false
  }

  const reset = (newInitialData?: T | null) => {
    state.value = {
      data: newInitialData !== undefined ? newInitialData : initialData,
      loading: false,
      error: null,
      success: false,
      initialized: false,
      lastUpdated: null
    }
  }

  const setLoading = (loading: boolean) => {
    state.value.loading = loading
  }

  // Refresh current data using the same async function
  const refresh = async (asyncFn: () => Promise<T>, options?: { silent?: boolean }) => {
    return execute(asyncFn, { ...options, preserveData: true })
  }

  return {
    state,
    isLoading,
    hasError,
    isSuccess,
    isInitialized,
    data,
    error,
    execute,
    setData,
    setError,
    reset,
    setLoading,
    refresh
  }
}