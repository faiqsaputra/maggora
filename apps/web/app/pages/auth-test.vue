<script setup lang="ts">
const api = useApi()
const csrf = useCsrf()

const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'restaurant'
})

const loading = ref(false)
const message = ref('')
const errorMessage = ref('')
const user = ref<Record<string, unknown> | null>(null)

const register = async () => {
  loading.value = true
  message.value = ''
  errorMessage.value = ''
  user.value = null

  try {
    await csrf.initialize()

    const response = await api<{
      success: boolean
      message: string
      user: Record<string, unknown>
    }>('/api/register', {
      method: 'POST',
      body: form
    })

    message.value = response.message

    const profile = await api<{
      success: boolean
      user: Record<string, unknown>
    }>('/api/user')

    user.value = profile.user
    message.value += ' Session berhasil dibuat.'
  } catch (error: any) {
    errorMessage.value =
      error.data?.message ||
      error.data?.errors
        ? JSON.stringify(error.data.errors || error.data.message)
        : error.message || 'Registrasi gagal.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="mx-auto max-w-lg p-6">
    <h1 class="mb-6 text-2xl font-bold">Pengujian Registrasi MAGGORA</h1>

    <form class="space-y-4" @submit.prevent="register">
      <div>
        <label class="mb-1 block">Nama</label>
        <input v-model="form.name" type="text" required class="w-full rounded border p-2">
      </div>

      <div>
        <label class="mb-1 block">Email</label>
        <input v-model="form.email" type="email" required class="w-full rounded border p-2">
      </div>

      <div>
        <label class="mb-1 block">Password</label>
        <input v-model="form.password" type="password" required minlength="8" class="w-full rounded border p-2">
      </div>

      <div>
        <label class="mb-1 block">Konfirmasi Password</label>
        <input v-model="form.password_confirmation" type="password" required minlength="8" class="w-full rounded border p-2">
      </div>

      <div>
        <label class="mb-1 block">Role</label>
        <select v-model="form.role" class="w-full rounded border p-2">
          <option value="restaurant">Restaurant</option>
          <option value="collector">Collector</option>
          <option value="host">Host</option>
          <option value="offtaker">Offtaker</option>
        </select>
      </div>

      <button type="submit" :disabled="loading" class="w-full rounded bg-green-700 p-3 text-white disabled:opacity-50">
        {{ loading ? 'Memproses...' : 'Daftar' }}
      </button>
    </form>

    <div v-if="message" class="mt-5 rounded bg-green-100 p-3 text-green-800">
      {{ message }}
    </div>

    <div v-if="errorMessage" class="mt-5 rounded bg-red-100 p-3 text-red-800">
      {{ errorMessage }}
    </div>

    <section v-if="user" class="mt-5 rounded border p-4">
      <h2 class="mb-2 font-bold">Data Pengguna Terautentikasi</h2>
      <pre class="overflow-auto text-sm">{{ JSON.stringify(user, null, 2) }}</pre>
    </section>
  </main>
</template>