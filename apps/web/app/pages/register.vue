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

const auth = useAuth()
const loading = ref(false)
const showPassword = ref(false)
const showConfirmation = ref(false)
const errorMessage = ref('')
const success = ref(false)

const roles = [
  {
    id: 'restaurant',
    name: 'Restaurant',
    description: 'Mengelola dan melaporkan limbah organik.',
    number: '01',
    icon: 'restaurant'
  },
  {
    id: 'collector',
    name: 'Collector',
    description: 'Mengumpulkan dan menimbang limbah.',
    number: '02',
    icon: 'collector'
  },
  {
    id: 'host',
    name: 'Host',
    description: 'Mengelola fasilitas dan koloni maggot.',
    number: '03',
    icon: 'host'
  },
  {
    id: 'offtaker',
    name: 'Offtaker',
    description: 'Memanfaatkan hasil budidaya maggot.',
    number: '04',
    icon: 'offtaker'
  }
]

const passwordStrength = computed(() => {
  const password = form.password

  if (!password) return 0

  let score = 0

  if (password.length >= 8) score++
  if (/[A-Z]/.test(password)) score++
  if (/[0-9]/.test(password)) score++
  if (/[^A-Za-z0-9]/.test(password)) score++

  return score
})

const passwordStrengthLabel = computed(() => {
  const labels = ['', 'Lemah', 'Cukup', 'Baik', 'Kuat']
  return labels[passwordStrength.value]
})

const passwordStrengthWidth = computed(() => {
  return `${passwordStrength.value * 25}%`
})

const passwordMatch = computed(() => {
  if (!form.password_confirmation) return null
  return form.password === form.password_confirmation
})

// Registrasi
const register = async () => {
  if (loading.value) return

  errorMessage.value = ''

  if (form.password.length < 8) {
    errorMessage.value = 'Password minimal 8 karakter.'
    return
  }

  if (form.password !== form.password_confirmation) {
    errorMessage.value = 'Konfirmasi password tidak cocok.'
    return
  }

  loading.value = true

  try {
    const token = await csrf.initialize()

    if (!token) {
      throw new Error('Sesi keamanan tidak dapat disiapkan.')
    }

    await api('/api/register', {
      method: 'POST',
      body: form
    })

    await auth.fetchUser()
    await navigateTo('/dashboard', {
      replace: true
    })
    
  } catch (error: any) {
    const errors = error.data?.errors

    errorMessage.value = errors
      ? Object.values(errors).flat().join(' ')
      : error.data?.message || error.message || 'Registrasi gagal.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="register-page">

    <section class="register-shell">

      <!-- Branding -->
      <section class="register-brand">

        <header class="register-header">
          <NuxtLink to="/login" class="register-logo">
            <span class="register-logo-mark">
              <svg viewBox="0 0 32 32" fill="none">
                <path d="M5 25V10C5 5.5 10 4.3 12.5 8.2L16 14L19.5 8.2C22 4.3 27 5.5 27 10V25" stroke="currentColor"
                  stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </span>
            <span>MAGGORA<span class="register-period">.</span></span>
          </NuxtLink>

          <span class="register-meta">JOIN THE ECOSYSTEM</span>
        </header>

        <div class="register-brand-copy">
          <div class="register-label">
            <span>02</span>
            <span></span>
            MULAI BERKOLABORASI
          </div>

          <h1>
            Satu langkah<br>
            menuju nilai<span>.</span>
          </h1>

          <p>
            Jadilah bagian dari ekosistem yang menghubungkan
            limbah organik, budidaya maggot, dan nilai ekonomi
            dalam satu kolaborasi.
          </p>

          <div class="register-benefits">
            <div>
              <span>01</span>
              <p>Kolaborasi</p>
            </div>
            <div>
              <span>02</span>
              <p>Pengelolaan</p>
            </div>
            <div>
              <span>03</span>
              <p>Nilai Bersama</p>
            </div>
          </div>
        </div>

        <footer class="register-brand-footer">
          <span>© 2026 MAGGORA</span>
          <span>FROM ORGANIC WASTE TO SHARED VALUE</span>
        </footer>

        <div class="register-decoration"></div>
      </section>

      <!-- Form Registrasi -->
      <section class="register-panel">

        <Transition name="register-transition" mode="out-in">

          <!-- Form -->
          <div v-if="!success" key="form" class="register-form-content">

            <div class="register-topline">
              <span>CREATE ACCOUNT</span>
              <span>01 / 02</span>
            </div>

            <div class="register-heading">
              <span class="register-eyebrow">SELAMAT DATANG</span>

              <h2>
                Buat akun<br>
                MAGGORA<span>.</span>
              </h2>

              <p>
                Lengkapi informasi berikut untuk bergabung
                dengan ekosistem MAGGORA.
              </p>
            </div>

            <form class="register-form" @submit.prevent="register">

              <!-- Identitas -->
              <div class="register-section-heading">
                <span>01</span>
                INFORMASI AKUN
              </div>

              <div class="register-field">
                <label for="name">Nama lengkap</label>

                <input id="name" v-model.trim="form.name" type="text" placeholder="Masukkan nama lengkap"
                  autocomplete="name" minlength="3" maxlength="255" required />
              </div>

              <div class="register-field">
                <label for="email">Alamat email</label>

                <input id="email" v-model.trim="form.email" type="email" placeholder="nama@email.com"
                  autocomplete="email" required />
              </div>

              <!-- Password -->
              <div class="register-section-heading register-role-heading">
                <span>02</span>
                KEAMANAN AKUN
              </div>

              <div class="register-field">
                <label for="password">Password</label>

                <div class="register-password">
                  <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'"
                    placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required />

                  <button type="button" @click="showPassword = !showPassword">
                    {{ showPassword ? 'TUTUP' : 'LIHAT' }}
                  </button>
                </div>

                <div v-if="form.password" class="password-strength">
                  <div class="strength-track">
                    <span :style="{ width: passwordStrengthWidth }"></span>
                  </div>

                  <span>
                    Kekuatan password:
                    <strong>{{ passwordStrengthLabel }}</strong>
                  </span>
                </div>
              </div>

              <div class="register-field">
                <label for="password_confirmation">
                  Konfirmasi password
                </label>

                <div class="register-password">
                  <input id="password_confirmation" v-model="form.password_confirmation"
                    :type="showConfirmation ? 'text' : 'password'" placeholder="Ulangi password"
                    autocomplete="new-password" required />

                  <button type="button" @click="showConfirmation = !showConfirmation">
                    {{ showConfirmation ? 'TUTUP' : 'LIHAT' }}
                  </button>
                </div>

                <span v-if="passwordMatch !== null" class="password-match"
                  :class="passwordMatch ? 'match-success' : 'match-error'">
                  {{ passwordMatch ? 'Password cocok' : 'Password belum cocok' }}
                </span>
              </div>

              <!-- Role -->
              <div class="register-section-heading register-role-heading">
                <span>03</span>
                PILIH PERANMU
              </div>

              <p class="role-description">
                Pilih satu peran yang sesuai dengan aktivitasmu.
                Peran tidak dapat diganti melalui formulir ini.
              </p>

              <div class="role-grid">
                <button v-for="role in roles" :key="role.id" type="button" class="role-card"
                  :class="{ 'role-selected': form.role === role.id }" :aria-pressed="form.role === role.id"
                  @click="form.role = role.id">
                  <span class="role-card-top">
                    <span>{{ role.number }}</span>

                    <span class="role-check">
                      <svg viewBox="0 0 24 24" fill="none">
                        <path d="m5 12 5 5L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                          stroke-linejoin="round" />
                      </svg>
                    </span>
                  </span>

                  <strong>{{ role.name }}</strong>
                  <span class="role-card-description">
                    {{ role.description }}
                  </span>
                </button>
              </div>

              <!-- Error -->
              <Transition name="register-transition">
                <div v-if="errorMessage" class="register-error" role="alert">
                  <span>!</span>
                  {{ errorMessage }}
                </div>
              </Transition>

              <!-- Submit -->
              <button type="submit" class="register-submit" :disabled="loading">
                <span>
                  {{ loading ? 'MEMBUAT AKUN...' : 'BUAT AKUN MAGGORA' }}
                </span>

                <span v-if="loading" class="register-spinner"></span>

                <svg v-else viewBox="0 0 24 24" fill="none">
                  <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                    stroke-linejoin="round" />
                </svg>
              </button>

            </form>

            <div class="register-login-link">
              <span>Sudah memiliki akun?</span>
              <NuxtLink to="/login">Masuk ke MAGGORA</NuxtLink>
            </div>

          </div>

          <!-- Registrasi Berhasil -->
          <div v-else key="success" class="register-success">

            <div class="register-success-icon">
              <svg viewBox="0 0 24 24" fill="none">
                <path d="m5 12 5 5L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                  stroke-linejoin="round" />
              </svg>
            </div>

            <span class="register-eyebrow">REGISTRASI BERHASIL</span>

            <h2>
              Selamat<br>
              bergabung<span>.</span>
            </h2>

            <p>
              Akun MAGGORA berhasil dibuat dan sesi autentikasi
              telah terbentuk.
            </p>

            <div class="register-success-card">
              <span>PERAN TERDAFTAR</span>
              <strong>{{ roles.find(role => role.id === form.role)?.name }}</strong>
              <p>{{ form.email }}</p>
            </div>

            <NuxtLink to="/login" class="register-submit register-success-link">
              LANJUTKAN KE LOGIN
              <span>→</span>
            </NuxtLink>

            <p class="register-success-note">
              Pendaftaran berhasil. Kamu sudah dapat menggunakan
              akun yang dibuat.
            </p>
          </div>

        </Transition>

        <footer class="register-panel-footer">
          <span>MAGGORA © 2026</span>
          <span>BUILT FOR SHARED VALUE</span>
        </footer>

      </section>
    </section>
  </main>
</template>

<style src="~/assets/css/register.css"></style>