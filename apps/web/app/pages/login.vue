<script setup lang="ts">
const api = useApi()
const csrf = useCsrf()
const auth = useAuth()

// Data Formulir
const form = reactive({
  email: '',
  password: ''
})

const user = auth.user
const loading = ref(false)
const showPassword = ref(false)
const errorMessage = ref('')
const noticeMessage = ref('')

// Animasi Judul
const headline = 'Yang tersisa,\npunya nilai.'
const displayedHeadline = ref('')
const typingFinished = ref(false)

let typingTimer: ReturnType<typeof setTimeout> | undefined

const typeHeadline = (index = 0) => {
  if (index >= headline.length) {
    typingFinished.value = true
    return
  }

  displayedHeadline.value += headline[index]

  typingTimer = setTimeout(() => {
    typeHeadline(index + 1)
  }, 65)
}

let noticeTimer: ReturnType<typeof setTimeout> | undefined

onMounted(() => {
  typeHeadline()

  const flash = sessionStorage.getItem('maggora:flash')

  if (!flash) return

  sessionStorage.removeItem('maggora:flash')

  try {
    const message = JSON.parse(flash)

    noticeMessage.value =
      message.message || 'Kamu berhasil keluar dari MAGGORA.'

    noticeTimer = setTimeout(() => {
      noticeMessage.value = ''
    }, 3500)
  } catch {
    noticeMessage.value = 'Kamu berhasil keluar dari MAGGORA.'
  }
})

onBeforeUnmount(() => {
  if (typingTimer) clearTimeout(typingTimer)
  if (noticeTimer) clearTimeout(noticeTimer)
})

// Login
const login = async () => {
  if (loading.value) return

  loading.value = true
  errorMessage.value = ''
  noticeMessage.value = ''

  try {
    const token = await csrf.initialize()

    if (!token) {
      throw new Error('Sesi keamanan tidak dapat disiapkan. Coba lagi.')
    }

    await api('/api/login', {
      method: 'POST',
      body: form
    })

    await auth.fetchUser()

    await navigateTo('/dashboard', {
      replace: true
    })
  } catch (error: any) {
    auth.clearUser()

    const errors = error.data?.errors

    errorMessage.value = errors
      ? Object.values(errors).flat().join(' ')
      : error.data?.message || error.message || 'Email atau password tidak sesuai.'
  } finally {
    loading.value = false
  }
}

// Logout
const logout = async () => {
  if (loading.value) return

  loading.value = true
  errorMessage.value = ''

  try {
    await auth.logout()

    form.password = ''
    noticeMessage.value = 'Kamu berhasil keluar dari MAGGORA.'
  } catch (error: any) {
    errorMessage.value = error.data?.message || 'Logout gagal.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
    <main class="login-page min-h-[100dvh] w-full overflow-hidden bg-background">
        <section class="login-shell">

            <!-- Identitas MAGGORA -->
            <div class="brand-stage">

                <header class="brand-header">
                    <NuxtLink to="/login" class="brand-logo">
                        <span class="logo-mark">
                            <svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                                <path d="M5 25V10C5 5.5 10 4.3 12.5 8.2L16 14L19.5 8.2C22 4.3 27 5.5 27 10V25"
                                    stroke="currentColor" stroke-width="2.3" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </span>

                        <span>MAGGORA<span class="logo-period">.</span></span>
                    </NuxtLink>

                    <div class="brand-meta">
                        <span class="meta-indicator"></span>
                        CIRCULAR ECONOMY PLATFORM
                    </div>
                </header>

                <!-- Headline -->
                <div class="brand-copy">
                    <div class="section-label">
                        <span>01</span>
                        <span class="label-divider"></span>
                        SEBUAH EKOSISTEM BARU
                    </div>

                    <h1>
                        {{ displayedHeadline }}<span v-if="!typingFinished" class="typing-cursor"></span>
                    </h1>

                    <p>
                        Menghubungkan sumber limbah, pengelola koloni,
                        dan pemanfaat hasil dalam satu ekosistem
                        ekonomi sirkular.
                    </p>

                    <div class="brand-caption">
                        <span>FROM ORGANIC WASTE</span>
                        <span class="caption-arrow">↗</span>
                        <span>TO SHARED VALUE</span>
                    </div>
                </div>

                <!-- Diagram Ekosistem -->
                <div class="ecosystem-card">
                    <div class="ecosystem-heading">
                        <span>THE VALUE CYCLE</span>
                        <span>01 — 03</span>
                    </div>

                    <div class="ecosystem-flow">

                        <div class="ecosystem-item">
                            <div class="ecosystem-icon">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M4 7h16M7 7l1 13h8l1-13M9 7V4h6v3" stroke="currentColor" stroke-width="1.6"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M10 11v5m4-5v5" stroke="currentColor" stroke-width="1.6"
                                        stroke-linecap="round" />
                                </svg>
                            </div>

                            <span class="ecosystem-number">01 / INPUT</span>
                            <strong>Limbah Organik</strong>
                        </div>

                        <div class="ecosystem-connector">
                            <span></span>
                        </div>

                        <div class="ecosystem-item">
                            <div class="ecosystem-icon ecosystem-icon-active">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 3c-3 4-6 7-6 11a6 6 0 0 0 12 0c0-4-3-7-6-11Z" stroke="currentColor"
                                        stroke-width="1.6" />
                                    <path d="M9 15c.4 1.3 1.3 2 2.5 2.3" stroke="currentColor" stroke-width="1.6"
                                        stroke-linecap="round" />
                                </svg>
                            </div>

                            <span class="ecosystem-number">02 / PROCESS</span>
                            <strong>Proses Koloni</strong>
                        </div>

                        <div class="ecosystem-connector">
                            <span></span>
                        </div>

                        <div class="ecosystem-item">
                            <div class="ecosystem-icon">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 20V11m0 4c-5 0-7-3-7-8 5 0 8 3 7 8Zm0-1c0-5 3-8 7-8 0 5-2 8-7 8Z"
                                        stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                            </div>

                            <span class="ecosystem-number">03 / OUTPUT</span>
                            <strong>Nilai Baru</strong>
                        </div>

                    </div>

                    <div class="ecosystem-footer">
                        <span>SETIAP SIKLUS MENCIPTAKAN NILAI</span>
                        <span>MAGGORA ECOSYSTEM</span>
                    </div>
                </div>

                <footer class="brand-footer">
                    <span>© 2026 MAGGORA</span>
                    <span>DESIGNED FOR A BETTER CYCLE</span>
                </footer>

                <div class="brand-decoration decoration-one"></div>
                <div class="brand-decoration decoration-two"></div>
            </div>

            <!-- Panel Autentikasi -->
            <aside class="login-panel">

                <Transition name="panel-transition" mode="out-in">

                    <!-- Form Login -->
                    <div v-if="!user" key="login" class="form-content">

                        <div class="panel-topline">
                            <span>ACCOUNT ACCESS</span>
                            <span>01 / 01</span>
                        </div>

                        <div class="form-heading">
                            <div class="form-symbol">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 3 4.5 6v5c0 5 3.2 8.2 7.5 10 4.3-1.8 7.5-5 7.5-10V6L12 3Z"
                                        stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                                    <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.5"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>

                            <span class="form-eyebrow">SELAMAT DATANG KEMBALI</span>

                            <h2>
                                Masuk ke ruang<br>
                                kerjamu<span>.</span>
                            </h2>

                            <p>
                                Kelola aktivitas dan lanjutkan perjalanan
                                bersama ekosistem MAGGORA.
                            </p>
                        </div>

                        <form class="login-form" @submit.prevent="login">

                            <!-- Email -->
                            <div class="field-group">
                                <label for="email">Alamat email</label>

                                <div class="input-box">
                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor"
                                            stroke-width="1.6" />
                                        <path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.6"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>

                                    <input id="email" v-model.trim="form.email" type="email"
                                        placeholder="nama@email.com" autocomplete="username" required />
                                </div>
                            </div>

                            <!-- Password -->
                            <div class="field-group">
                                <label for="password">Password</label>

                                <div class="input-box">
                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor"
                                            stroke-width="1.6" />
                                        <path d="M8 10V7a4 4 0 1 1 8 0v3" stroke="currentColor" stroke-width="1.6"
                                            stroke-linecap="round" />
                                    </svg>

                                    <input id="password" v-model="form.password"
                                        :type="showPassword ? 'text' : 'password'" placeholder="Masukkan password"
                                        autocomplete="current-password" required />

                                    <button type="button" class="password-toggle"
                                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                        @click="showPassword = !showPassword">
                                        {{ showPassword ? 'TUTUP' : 'LIHAT' }}
                                    </button>
                                </div>
                            </div>

                            <!-- Pesan -->
                            <Transition name="message">
                                <div v-if="errorMessage" class="feedback feedback-error" role="alert">
                                    <span class="feedback-icon">!</span>
                                    <span>{{ errorMessage }}</span>
                                </div>
                            </Transition>

                            <Transition name="message">
                                <div v-if="noticeMessage" class="feedback feedback-success" role="status">
                                    <span class="feedback-icon">✓</span>
                                    <span>{{ noticeMessage }}</span>
                                </div>
                            </Transition>

                            <!-- Tombol Login -->
                            <button type="submit" class="submit-button" :disabled="loading">
                                <span class="button-label">
                                    {{ loading ? 'MEMERIKSA AKUN...' : 'MASUK KE MAGGORA' }}
                                </span>

                                <span v-if="loading" class="button-spinner"></span>

                                <span v-else class="button-arrow">
                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.7"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </button>

                            <div class="register-cta">
                                <span>Belum memiliki akun?</span>
                                <NuxtLink to="/register">
                                    Daftar sekarang
                                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.7"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </NuxtLink>
                            </div>
                        </form>

                        <div class="form-bottom">
                            <span></span>
                            <p>
                                Akses akun sesuai dengan peran yang telah
                                terdaftar di MAGGORA.
                            </p>
                        </div>
                    </div>

                    <!-- Kondisi Login Berhasil -->
                    <div v-else key="success" class="success-content">

                        <div class="panel-topline">
                            <span>ACCOUNT CONNECTED</span>
                            <span class="success-status">VERIFIED</span>
                        </div>

                        <div class="success-symbol">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="m5 12 5 5L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </div>

                        <span class="form-eyebrow">AUTENTIKASI BERHASIL</span>

                        <h2>
                            Halo,<br>
                            {{ user.name }}<span>.</span>
                        </h2>

                        <p class="success-description">
                            Akunmu telah terhubung dengan ekosistem MAGGORA.
                        </p>

                        <div class="profile-card">
                            <div class="profile-top">
                                <span>IDENTITAS PENGGUNA</span>
                                <span>ACTIVE</span>
                            </div>

                            <strong>{{ user.name }}</strong>
                            <p>{{ user.email }}</p>

                            <div class="profile-divider"></div>

                            <div class="profile-bottom">
                                <span>ACCOUNT ROLE</span>
                                <span class="role-badge">{{ user.role }}</span>
                            </div>
                        </div>

                        <button type="button" class="submit-button logout-button" :disabled="loading" @click="logout">
                            <span class="button-label">
                                {{ loading ? 'MEMPROSES...' : 'KELUAR DARI AKUN' }}
                            </span>

                            <span class="button-arrow">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M10 17l5-5-5-5m5 5H3m13-9h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-3"
                                        stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                            </span>
                        </button>

                        <Transition name="message">
                            <div v-if="errorMessage" class="feedback feedback-error">
                                {{ errorMessage }}
                            </div>
                        </Transition>
                    </div>

                </Transition>

                <footer class="panel-footer">
                    <span>MAGGORA © 2026</span>
                    <span>BUILT FOR SHARED VALUE</span>
                </footer>
            </aside>
        </section>
    </main>
</template>

<style src="~/assets/css/login.css"></style>