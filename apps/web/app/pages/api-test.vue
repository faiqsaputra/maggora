<script setup lang="ts">
const api = useApi()

const status = ref('Belum diuji')
const loading = ref(false)
const result = ref<Record<string, unknown> | null>(null)
const errorMessage = ref('')

const testConnection = async () => {
  loading.value = true
  status.value = 'Menghubungkan...'
  errorMessage.value = ''
  result.value = null

  try {
    const response = await api('/api/health')

    result.value = response as Record<string, unknown>
    status.value = 'Terhubung'
  } catch (error: any) {
    status.value = 'Gagal terhubung'
    errorMessage.value = error?.message || 'Terjadi kesalahan'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="min-h-screen p-8">
    <h1 class="text-2xl font-bold">Pengujian API MAGGORA</h1>

    <p class="mt-4">Status: {{ status }}</p>

    <button
      class="mt-4 rounded bg-green-600 px-4 py-2 text-white"
      :disabled="loading"
      @click="testConnection"
    >
      {{ loading ? 'Menghubungkan...' : 'Uji Koneksi API' }}
    </button>

    <pre v-if="result" class="mt-6 rounded bg-gray-100 p-4 text-sm">{{ result }}</pre>

    <p v-if="errorMessage" class="mt-4 text-red-600">
      {{ errorMessage }}
    </p>
  </main>
</template>
