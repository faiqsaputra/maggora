<script setup lang="ts">
definePageMeta({
  middleware: 'auth'
})

const auth = useAuth()
const user = auth.user

const loggingOut = ref(false)
const errorMessage = ref('')

const roleDetails: Record<string, string> = {
  restaurant: 'Pengelola sumber limbah organik',
  collector: 'Pengelola pengumpulan limbah',
  host: 'Pengelola fasilitas dan koloni maggot',
  offtaker: 'Pemanfaat hasil budidaya'
}

const roleDescription = computed(() => {
  if (!user.value) return ''
  return roleDetails[user.value.role] || 'Pengguna MAGGORA'
})

// Logout
const logout = async () => {
  if (loggingOut.value) return

  loggingOut.value = true
  errorMessage.value = ''

  try {
    await auth.logout()

    await navigateTo('/login', {
      replace: true
    })
  } catch (error: any) {
    errorMessage.value = error.data?.message || 'Gagal keluar dari akun.'
  } finally {
    loggingOut.value = false
  }
}
</script>

<template>
  <main class="min-h-screen bg-background text-text">

    <!-- Navigasi -->
    <header class="border-b border-border bg-surface">
      <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5">

        <NuxtLink to="/dashboard" class="flex items-center gap-3 no-underline">
          <span class="flex size-10 items-center justify-center rounded-xl bg-primary text-accent">
            <span class="font-heading text-xl font-extrabold">M</span>
          </span>

          <span class="font-heading text-xl font-extrabold tracking-tight text-primary">
            MAGGORA<span class="text-accent">.</span>
          </span>
        </NuxtLink>

        <button
          type="button"
          :disabled="loggingOut"
          class="rounded-lg border border-border px-4 py-2.5 text-xs font-semibold text-muted transition hover:border-accent hover:text-accent-dark disabled:opacity-50"
          @click="logout"
        >
          {{ loggingOut ? 'Memproses...' : 'Keluar' }}
        </button>

      </div>
    </header>

    <div class="mx-auto max-w-7xl px-6 py-10">

      <!-- Memuat Profil -->
      <div v-if="!user" class="flex min-h-[60vh] items-center justify-center">
        <div class="flex items-center gap-3 text-sm text-muted">
          <span class="size-5 animate-spin rounded-full border-2 border-border border-t-primary"></span>
          Memuat profil pengguna...
        </div>
      </div>

      <!-- Dashboard -->
      <div v-else class="space-y-8">

        <section>
          <span class="text-xs font-bold tracking-[1.5px] text-accent-dark">
            MAGGORA WORKSPACE
          </span>

          <h1 class="mt-3 font-heading text-3xl font-extrabold tracking-tight md:text-4xl">
            Selamat datang, {{ user.name }}.
          </h1>

          <p class="mt-3 max-w-xl text-sm leading-7 text-muted">
            Selamat datang di ekosistem MAGGORA.
            Mulai kelola aktivitas dan kolaborasi dalam satu platform.
          </p>
        </section>

        <!-- Identitas Akun -->
        <section class="grid gap-5 md:grid-cols-2">

          <div class="rounded-2xl border border-border bg-surface p-6">
            <span class="text-xs font-semibold tracking-wider text-muted">
              IDENTITAS PENGGUNA
            </span>

            <div class="mt-5 flex items-center gap-4">
              <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-light font-heading text-lg font-bold text-primary">
                {{ user.name.charAt(0).toUpperCase() }}
              </div>

              <div class="min-w-0">
                <h2 class="truncate font-heading font-bold">
                  {{ user.name }}
                </h2>

                <p class="mt-1 truncate text-xs text-muted">
                  {{ user.email }}
                </p>
              </div>
            </div>
          </div>

          <div class="rounded-2xl border border-border bg-surface p-6">
            <span class="text-xs font-semibold tracking-wider text-muted">
              PERAN PENGGUNA
            </span>

            <div class="mt-5">
              <span class="inline-block rounded-lg bg-accent-light px-4 py-2 text-sm font-bold capitalize text-accent-dark">
                {{ user.role }}
              </span>

              <p class="mt-3 text-xs text-muted">
                {{ roleDescription }}
              </p>
            </div>
          </div>

        </section>

        <!-- Area Pengembangan -->
        <section class="rounded-2xl border border-border bg-surface p-7 md:p-9">
          <div class="flex flex-col justify-between gap-6 md:flex-row md:items-center">

            <div class="max-w-xl">
              <span class="text-xs font-bold tracking-wider text-accent-dark">
                YOUR WORKSPACE
              </span>

              <h2 class="mt-3 font-heading text-2xl font-extrabold">
                Ekosistem MAGGORA
              </h2>

              <p class="mt-3 text-sm leading-7 text-muted">
                Dashboard awal berhasil dimuat. Fitur operasional,
                manajemen koloni, dan aktivitas lainnya akan
                dikembangkan pada tahap berikutnya.
              </p>
            </div>

            <div class="flex size-20 shrink-0 items-center justify-center rounded-2xl bg-primary text-accent">
              <svg viewBox="0 0 32 32" fill="none" class="size-12">
                <path d="M5 25V10C5 5.5 10 4.3 12.5 8.2L16 14L19.5 8.2C22 4.3 27 5.5 27 10V25" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>

          </div>
        </section>

        <div v-if="errorMessage" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
          {{ errorMessage }}
        </div>

      </div>
    </div>
  </main>
</template>