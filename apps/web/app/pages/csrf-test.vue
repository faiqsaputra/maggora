<script setup lang="ts">
const api = useApi()

const status = ref('Belum diuji')
const loading = ref(false)
const result = ref<Record<string, unknown> | null>(null)
const errorMessage = ref('')

const testCsrf = async () => {
  loading.value = true
  status.value = 'Mengirim request...'
  result.value = null
  errorMessage.value = ''

  try {
    const response = await api('/api/csrf-check', {
      method: 'POST'
    })

    result.value = response as Record<string, unknown>
    status.value = 'Validasi CSRF berhasil'
  } catch (error: any) {
    status.value = 'Pengujian gagal'
    errorMessage.value = error?.data?.message || error?.message || 'Terjadi kesalahan'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="min-h-screen p-8">
    <h1 class="text-2xl font-bold">Pengujian Integrasi CSRF</h1>

    <p class="mt-4">Status: {{ status }}</p>

    <button
      class="mt-4 rounded bg-green-600 px-4 py-2 text-white"
      :disabled="loading"
      @click="testCsrf"
    >
      {{ loading ? 'Memproses...' : 'Uji POST CSRF' }}
    </button>

    <pre v-if="result" class="mt-6 rounded bg-gray-100 p-4">{{ result }}</pre>

    <p v-if="errorMessage" class="mt-4 text-red-600">
      {{ errorMessage }}
    </p>
  </main>
</template>