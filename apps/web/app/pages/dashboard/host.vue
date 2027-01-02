<script setup lang="ts">
definePageMeta({
  middleware: ['auth', 'role'],
  role: 'host',
})

interface HostSite {
  id: number
  user_id: number
  name: string
  facility_address: string
  city: string
  province: string
  latitude: string | number | null
  longitude: string | number | null
  weekly_capacity_kg: string | number
  committed_weekly_capacity_kg: string | number
  is_active: boolean
}

interface HostSiteResponse {
  success: boolean
  message?: string
  site: HostSite | null
  location?: {
    latitude: number
    longitude: number
    display_name: string
  }
}

interface HostForm {
  name: string
  facility_address: string
  city: string
  province: string
  weekly_capacity_kg: string
}

const api = useApi()
const auth = useAuth()
const router = useRouter()

const loading = ref(true)
const saving = ref(false)
const logoutLoading = ref(false)

const site = ref<HostSite | null>(null)
const location = ref<HostSiteResponse['location']>()

const errorMessage = ref('')
const successMessage = ref('')
const toastMessage = ref('')
const toastType = ref<'success' | 'error'>('success')

const isFormOpen = ref(false)
const showLogoutDialog = ref(false)

const toastTimer = ref<ReturnType<typeof setTimeout> | null>(null)

const form = reactive<HostForm>({
  name: '',
  facility_address: '',
  city: '',
  province: '',
  weekly_capacity_kg: '',
})

// Data Kapasitas
const totalCapacity = computed(() =>
  Number(site.value?.weekly_capacity_kg ?? 0)
)

const committedCapacity = computed(() =>
  Number(site.value?.committed_weekly_capacity_kg ?? 0)
)

const availableCapacity = computed(() =>
  Math.max(0, totalCapacity.value - committedCapacity.value)
)

const capacityPercentage = computed(() => {
  if (totalCapacity.value <= 0) return 0

  return Math.min(
    100,
    (committedCapacity.value / totalCapacity.value) * 100
  )
})

// Status Fasilitas
const hasSite = computed(() => site.value !== null)

const hasCoordinates = computed(() =>
  site.value?.latitude !== null &&
  site.value?.latitude !== undefined &&
  site.value?.longitude !== null &&
  site.value?.longitude !== undefined
)

const facilityStatus = computed(() => {
  if (!site.value) return 'Belum terdaftar'
  if (site.value.is_active) return 'Aktif'
  return 'Menunggu verifikasi'
})

const facilityStatusDescription = computed(() => {
  if (!site.value) {
    return 'Daftarkan fasilitas pengolahan untuk memulai operasional.'
  }

  if (!hasCoordinates.value) {
    return 'Koordinat fasilitas belum berhasil ditemukan.'
  }

  if (site.value.is_active) {
    return 'Fasilitas telah diaktifkan oleh operator MAGGORA.'
  }

  return 'Lokasi berhasil ditemukan. Fasilitas menunggu verifikasi operator.'
})

const mapUrl = computed(() => {
  if (!hasCoordinates.value) return ''

  const latitude = site.value?.latitude
  const longitude = site.value?.longitude

  return `https://www.openstreetmap.org/?mlat=${latitude}&mlon=${longitude}#map=16/${latitude}/${longitude}`
})

// Format Angka
const formatKg = (value: number | string) => {
  return new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 2,
  }).format(Number(value))
}

// Notifikasi
const showToast = (
  message: string,
  type: 'success' | 'error' = 'success'
) => {
  toastMessage.value = message
  toastType.value = type

  if (toastTimer.value) {
    clearTimeout(toastTimer.value)
  }

  toastTimer.value = setTimeout(() => {
    toastMessage.value = ''
  }, 3500)
}

// Isi Form
const fillForm = (data: HostSite | null) => {
  form.name = data?.name ?? ''
  form.facility_address = data?.facility_address ?? ''
  form.city = data?.city ?? ''
  form.province = data?.province ?? ''
  form.weekly_capacity_kg = data
    ? String(data.weekly_capacity_kg)
    : ''
}

// Ambil Data Fasilitas
const fetchSite = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await api<HostSiteResponse>(
      '/api/host/site'
    )

    site.value = response.site

    fillForm(response.site)

    isFormOpen.value = !response.site
  } catch (error: any) {
    errorMessage.value =
      error.data?.message ||
      'Data fasilitas belum dapat dimuat.'

    showToast(errorMessage.value, 'error')
  } finally {
    loading.value = false
  }
}

// Simpan Data Fasilitas
const saveSite = async () => {
  saving.value = true
  errorMessage.value = ''
  successMessage.value = ''
  location.value = undefined

  try {
    const response = await api<HostSiteResponse>(
      '/api/host/site',
      {
        method: 'PUT',
        body: {
          name: form.name.trim(),
          facility_address: form.facility_address.trim(),
          city: form.city.trim(),
          province: form.province.trim(),
          weekly_capacity_kg: Number(form.weekly_capacity_kg),
        },
      }
    )

    site.value = response.site
    location.value = response.location

    fillForm(response.site)
    isFormOpen.value = false

    successMessage.value =
      response.message || 'Data fasilitas berhasil diperbarui.'

    showToast('Data fasilitas berhasil disimpan.')
  } catch (error: any) {
    // Backend dapat menyimpan fasilitas meskipun geocoding gagal
    if (error.data?.site) {
      site.value = error.data.site
      fillForm(error.data.site)
    }

    const validationErrors = error.data?.errors
    const firstValidationError = validationErrors
      ? Object.values(validationErrors)[0]
      : null

    errorMessage.value =
      (Array.isArray(firstValidationError)
        ? firstValidationError[0]
        : null) ||
      error.data?.message ||
      'Gagal menyimpan fasilitas.'

    showToast(errorMessage.value, 'error')
  } finally {
    saving.value = false
  }
}

// Logout
const logout = async () => {
  logoutLoading.value = true

  try {
    await auth.logout()
    showLogoutDialog.value = false
    await navigateTo('/login')
  } catch (error: any) {
    showToast(
      error.data?.message || 'Gagal keluar dari akun.',
      'error'
    )
  } finally {
    logoutLoading.value = false
  }
}

// Lifecycle
onMounted(fetchSite)

onBeforeUnmount(() => {
  if (toastTimer.value) {
    clearTimeout(toastTimer.value)
  }
})
</script>

<template>
  <div class="min-h-screen bg-[#FAF7F1] text-[#44354D]">
    <!-- Header -->
    <header class="sticky top-0 z-40 border-b border-[#EAE4DC] bg-white/95 backdrop-blur-md">
      <div class="mx-auto flex h-[76px] max-w-[1400px] items-center justify-between px-5 sm:px-8 lg:px-12">
        <NuxtLink to="/dashboard" class="text-xl font-extrabold tracking-tight">
          MAGGORA<span class="text-[#D98262]">.</span>
        </NuxtLink>

        <div class="flex items-center gap-3 sm:gap-6">
          <div class="hidden text-right sm:block">
            <p class="text-xs text-[#968D96]">Selamat datang,</p>
            <p class="text-sm font-bold">{{ auth.user.value?.name || 'Host MAGGORA' }}</p>
          </div>

          <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full border border-[#EAE4DC] bg-[#FAF7F1] text-sm font-bold transition hover:bg-[#F0E8F0]" @click="showLogoutDialog = true">
            {{ (auth.user.value?.name || 'H').charAt(0).toUpperCase() }}
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-[1400px] px-5 py-8 sm:px-8 sm:py-10 lg:px-12">
      <!-- Loading -->
      <div v-if="loading" class="flex min-h-[60vh] items-center justify-center">
        <div class="text-center">
          <div class="mx-auto h-9 w-9 animate-spin rounded-full border-[3px] border-[#EAE4DC] border-t-[#44354D]"></div>
          <p class="mt-4 text-sm text-[#857C86]">Menyiapkan dashboard Host...</p>
        </div>
      </div>

      <template v-else>
        <!-- Hero -->
        <section class="host-hero relative mb-7 overflow-hidden rounded-[28px] bg-[#44354D] p-7 text-white sm:p-10 lg:p-12">
          <div class="relative z-10 max-w-2xl">
            <div class="mb-7 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2">
              <span class="h-2 w-2 rounded-full" :class="site?.is_active ? 'bg-green-400' : 'bg-[#D98262]'"></span>
              <span class="text-[11px] font-bold uppercase tracking-[0.16em]">
                {{ facilityStatus }}
              </span>
            </div>

            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#D98262]">
              Host Workspace
            </p>

            <h1 class="mt-4 max-w-xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl lg:text-[46px]">
              Kelola fasilitas, optimalkan pengolahan.
            </h1>

            <p class="mt-5 max-w-lg text-sm leading-7 text-white/65 sm:text-base">
              Pantau kesiapan fasilitas, kapasitas pengolahan, dan perkembangan operasional koloni MAGGORA.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
              <button type="button" class="host-button-primary" @click="isFormOpen = true">
                {{ hasSite ? 'Kelola Fasilitas' : 'Daftarkan Fasilitas' }}
                <span>↗</span>
              </button>

              <a v-if="hasCoordinates" :href="mapUrl" target="_blank" rel="noopener noreferrer" class="host-button-secondary">
                Lihat Lokasi
                <span>↗</span>
              </a>
            </div>
          </div>

          <div class="hero-decoration" aria-hidden="true">
            <div class="hero-orbit hero-orbit-one"></div>
            <div class="hero-orbit hero-orbit-two"></div>
            <div class="hero-symbol">M.</div>
          </div>
        </section>

        <!-- Marquee -->
        <div class="host-marquee mb-8 overflow-hidden border-y border-[#E9E1D8] py-4">
          <div class="host-marquee-track">
            <span v-for="item in 2" :key="item" class="host-marquee-content">
              HOST MANAGEMENT <span>✳</span> WASTE PROCESSING <span>✳</span> CIRCULAR ECONOMY <span>✳</span> MAGGOT CULTIVATION <span>✳</span>
            </span>
          </div>
        </div>

        <!-- Error -->
        <div v-if="errorMessage && !site" class="mb-7 flex flex-col gap-4 rounded-2xl border border-red-200 bg-red-50 p-5 sm:flex-row sm:items-center sm:justify-between">
          <p class="text-sm leading-6 text-red-700">{{ errorMessage }}</p>
          <button type="button" class="shrink-0 text-sm font-bold text-red-800 underline underline-offset-4" @click="fetchSite">
            Coba lagi
          </button>
        </div>

        <!-- Success -->
        <div v-if="successMessage" class="mb-7 rounded-2xl border border-green-200 bg-green-50 px-5 py-4 text-sm text-green-800">
          {{ successMessage }}
        </div>

        <!-- Statistik -->
        <section class="mb-7">
          <div class="mb-5 flex items-end justify-between gap-4">
            <div>
              <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#B8755F]">Ringkasan operasional</p>
              <h2 class="mt-2 text-2xl font-bold tracking-tight">Gambaran fasilitas.</h2>
            </div>
            <span class="hidden text-xs text-[#968D96] sm:block">Data berdasarkan fasilitas terdaftar</span>
          </div>

          <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="host-stat-card">
              <div class="host-stat-icon">01</div>
              <p class="host-stat-label">Kapasitas mingguan</p>
              <p class="host-stat-value">{{ hasSite ? formatKg(totalCapacity) : '—' }}</p>
              <p class="host-stat-caption">kg / minggu</p>
            </article>

            <article class="host-stat-card">
              <div class="host-stat-icon">02</div>
              <p class="host-stat-label">Kapasitas dialokasikan</p>
              <p class="host-stat-value">{{ hasSite ? formatKg(committedCapacity) : '—' }}</p>
              <p class="host-stat-caption">kg / minggu</p>
            </article>

            <article class="host-stat-card">
              <div class="host-stat-icon host-stat-icon-coral">03</div>
              <p class="host-stat-label">Kapasitas tersedia</p>
              <p class="host-stat-value">{{ hasSite ? formatKg(availableCapacity) : '—' }}</p>
              <p class="host-stat-caption">kg / minggu</p>
            </article>

            <article class="host-stat-card">
              <div class="host-stat-icon">04</div>
              <p class="host-stat-label">Status fasilitas</p>
              <p class="mt-3 text-xl font-bold tracking-tight" :class="site?.is_active ? 'text-green-700' : 'text-[#B8755F]'">
                {{ facilityStatus }}
              </p>
              <p class="host-stat-caption">{{ hasSite ? 'Status verifikasi operasional' : 'Belum memiliki fasilitas' }}</p>
            </article>
          </div>
        </section>

        <!-- Bento Grid -->
        <section class="grid gap-5 xl:grid-cols-12">
          <!-- Fasilitas -->
          <article class="host-panel xl:col-span-7">
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="host-eyebrow">Informasi fasilitas</p>
                <h2 class="mt-2 text-xl font-bold">Profil pengolahan.</h2>
              </div>

              <button type="button" class="host-icon-button" aria-label="Edit fasilitas" @click="isFormOpen = true">
                ↗
              </button>
            </div>

            <div v-if="site" class="mt-7">
              <div class="rounded-2xl bg-[#FAF7F1] p-5 sm:p-6">
                <p class="text-xs font-bold uppercase tracking-wider text-[#B8755F]">Nama fasilitas</p>
                <h3 class="mt-2 text-xl font-bold">{{ site.name }}</h3>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                  <div>
                    <p class="host-muted-label">Wilayah</p>
                    <p class="mt-1 text-sm font-semibold">{{ site.city }}, {{ site.province }}</p>
                  </div>

                  <div>
                    <p class="host-muted-label">Koordinat</p>
                    <p class="mt-1 text-sm font-semibold">
                      {{ hasCoordinates ? `${site.latitude}, ${site.longitude}` : 'Belum ditemukan' }}
                    </p>
                  </div>
                </div>

                <div class="mt-5 border-t border-[#E8E0D8] pt-5">
                  <p class="host-muted-label">Alamat fasilitas</p>
                  <p class="mt-2 text-sm leading-6 text-[#625A65]">{{ site.facility_address }}</p>
                </div>

                <a v-if="hasCoordinates" :href="mapUrl" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-[#AD6955] hover:text-[#44354D]">
                  Buka peta lokasi <span>↗</span>
                </a>
              </div>
            </div>

            <div v-else class="mt-7 rounded-2xl border border-dashed border-[#DCD2C8] bg-[#FAF7F1] p-7 text-center">
              <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#F0E8F0] text-lg">+</div>
              <h3 class="mt-4 font-bold">Fasilitas belum terdaftar.</h3>
              <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-[#847B86]">
                Tambahkan alamat dan kapasitas fasilitas untuk memulai pengelolaan operasional.
              </p>
              <button type="button" class="mt-5 rounded-xl bg-[#44354D] px-5 py-3 text-sm font-semibold text-white transition hover:-translate-y-0.5" @click="isFormOpen = true">
                Tambahkan Fasilitas
              </button>
            </div>
          </article>

          <!-- Kapasitas -->
          <article class="host-panel xl:col-span-5">
            <p class="host-eyebrow">Manajemen kapasitas</p>
            <h2 class="mt-2 text-xl font-bold">Alokasi pengolahan.</h2>

            <div class="mt-8">
              <div class="flex items-end justify-between gap-3">
                <div>
                  <p class="text-4xl font-bold tracking-tight">{{ hasSite ? formatKg(availableCapacity) : '—' }}</p>
                  <p class="mt-1 text-xs text-[#8B838C]">kg kapasitas tersedia</p>
                </div>
                <p class="text-sm font-bold text-[#B8755F]">
                  {{ hasSite && totalCapacity > 0 ? `${capacityPercentage.toFixed(1)}%` : '—' }}
                </p>
              </div>

              <div class="mt-5 h-3 overflow-hidden rounded-full bg-[#F0EAE4]">
                <div class="h-full rounded-full bg-[#D98262] transition-all duration-700" :style="{ width: `${capacityPercentage}%` }"></div>
              </div>

              <div class="mt-4 flex justify-between text-xs text-[#8B838C]">
                <span>Dialokasikan</span>
                <span>Total kapasitas</span>
              </div>

              <div class="mt-8 grid grid-cols-2 gap-3">
                <div class="rounded-2xl bg-[#FAF7F1] p-4">
                  <p class="text-xs text-[#8B838C]">Dialokasikan</p>
                  <p class="mt-2 text-lg font-bold">{{ hasSite ? formatKg(committedCapacity) : '—' }}</p>
                  <p class="text-[11px] text-[#8B838C]">kg / minggu</p>
                </div>

                <div class="rounded-2xl bg-[#FAF7F1] p-4">
                  <p class="text-xs text-[#8B838C]">Tersedia</p>
                  <p class="mt-2 text-lg font-bold">{{ hasSite ? formatKg(availableCapacity) : '—' }}</p>
                  <p class="text-[11px] text-[#8B838C]">kg / minggu</p>
                </div>
              </div>
            </div>

            <p class="mt-6 text-xs leading-5 text-[#8B838C]">
              Kapasitas tersedia merupakan selisih antara kapasitas fasilitas dan kapasitas yang telah dialokasikan.
            </p>
          </article>

          <!-- Kesiapan -->
          <article class="host-panel xl:col-span-7">
            <p class="host-eyebrow">Kesiapan operasional</p>
            <h2 class="mt-2 text-xl font-bold">Tahapan aktivasi fasilitas.</h2>

            <div class="mt-7 space-y-5">
              <div class="flex items-start gap-4">
                <div class="host-step-icon" :class="hasSite ? 'host-step-done' : ''">
                  {{ hasSite ? '✓' : '01' }}
                </div>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-bold">Pendaftaran fasilitas</p>
                  <p class="mt-1 text-xs leading-5 text-[#8B838C]">
                    {{ hasSite ? 'Data fasilitas telah tersimpan.' : 'Lengkapi identitas dan alamat fasilitas.' }}
                  </p>
                </div>
                <span class="host-step-status">{{ hasSite ? 'Selesai' : 'Belum' }}</span>
              </div>

              <div class="flex items-start gap-4">
                <div class="host-step-icon" :class="hasCoordinates ? 'host-step-done' : ''">
                  {{ hasCoordinates ? '✓' : '02' }}
                </div>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-bold">Pemeriksaan lokasi</p>
                  <p class="mt-1 text-xs leading-5 text-[#8B838C]">
                    {{ hasCoordinates ? 'Koordinat berhasil ditemukan.' : 'Alamat akan diperiksa menggunakan OpenStreetMap.' }}
                  </p>
                </div>
                <span class="host-step-status">{{ hasCoordinates ? 'Selesai' : 'Menunggu' }}</span>
              </div>

              <div class="flex items-start gap-4">
                <div class="host-step-icon" :class="site?.is_active ? 'host-step-done' : ''">
                  {{ site?.is_active ? '✓' : '03' }}
                </div>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-bold">Verifikasi fasilitas</p>
                  <p class="mt-1 text-xs leading-5 text-[#8B838C]">
                    {{ site?.is_active ? 'Fasilitas telah diaktifkan.' : 'Menunggu pemeriksaan dan persetujuan operator MAGGORA.' }}
                  </p>
                </div>
                <span class="host-step-status">{{ site?.is_active ? 'Selesai' : 'Menunggu' }}</span>
              </div>

              <div class="flex items-start gap-4">
                <div class="host-step-icon">04</div>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-bold">Konfigurasi zona layanan</p>
                  <p class="mt-1 text-xs leading-5 text-[#8B838C]">
                    Zona dan radius pengumpulan ditentukan berdasarkan kondisi operasional.
                  </p>
                </div>
                <span class="host-step-status">Operator</span>
              </div>
            </div>
          </article>

          <!-- Informasi Status -->
          <article class="host-panel host-panel-dark xl:col-span-5">
            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#DFA18D]">Informasi layanan</p>
            <h2 class="mt-4 text-2xl font-bold leading-snug text-white">
              Pengolahan yang terukur dimulai dari fasilitas yang siap.
            </h2>

            <p class="mt-4 text-sm leading-7 text-white/65">
              MAGGORA menghubungkan fasilitas Host dengan pelaku usaha untuk mengelola limbah organik dan hasil pengolahannya.
            </p>

            <div class="mt-8 border-t border-white/15 pt-6">
              <p class="text-xs font-semibold text-white/50">STATUS FASILITAS</p>
              <p class="mt-2 text-lg font-bold text-white">{{ facilityStatus }}</p>
              <p class="mt-2 text-xs leading-5 text-white/60">{{ facilityStatusDescription }}</p>
            </div>
          </article>
        </section>

        <!-- Form Fasilitas -->
        <section v-if="isFormOpen" id="facility-form" class="mt-8 scroll-mt-28">
          <div class="overflow-hidden rounded-[28px] border border-[#EAE4DC] bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-4 border-b border-[#F0EBE5] p-6 sm:flex-row sm:items-center sm:p-8">
              <div>
                <p class="host-eyebrow">Pengaturan fasilitas</p>
                <h2 class="mt-2 text-2xl font-bold">
                  {{ hasSite ? 'Perbarui informasi fasilitas.' : 'Daftarkan fasilitas Host.' }}
                </h2>
                <p class="mt-2 text-sm text-[#8B838C]">Pastikan seluruh informasi sesuai kondisi sebenarnya.</p>
              </div>

              <button type="button" class="host-close-button" @click="isFormOpen = false">
                Tutup ×
              </button>
            </div>

            <form class="grid gap-8 p-6 sm:p-8 lg:grid-cols-[1fr_280px]" @submit.prevent="saveSite">
              <div class="space-y-5">
                <div>
                  <label for="facility-name" class="host-label">Nama fasilitas</label>
                  <input id="facility-name" v-model="form.name" type="text" required minlength="2" maxlength="150" placeholder="Nama tempat pengolahan" class="host-input">
                </div>

                <div>
                  <label for="facility-address" class="host-label">Alamat lengkap fasilitas</label>
                  <textarea id="facility-address" v-model="form.facility_address" required minlength="5" maxlength="2000" rows="3" placeholder="Alamat lokasi pengolahan sebenarnya" class="host-input resize-y"></textarea>
                  <p class="mt-2 text-xs leading-5 text-[#8B838C]">Alamat akan digunakan untuk memperoleh koordinat geografis fasilitas.</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                  <div>
                    <label for="facility-city" class="host-label">Kota/Kabupaten</label>
                    <input id="facility-city" v-model="form.city" type="text" required maxlength="100" placeholder="Semarang" class="host-input">
                  </div>

                  <div>
                    <label for="facility-province" class="host-label">Provinsi</label>
                    <input id="facility-province" v-model="form.province" type="text" required maxlength="100" placeholder="Jawa Tengah" class="host-input">
                  </div>
                </div>

                <div>
                  <label for="facility-capacity" class="host-label">Kapasitas pengolahan mingguan</label>
                  <div class="relative">
                    <input id="facility-capacity" v-model="form.weekly_capacity_kg" type="number" required min="0.01" max="99999999.99" step="0.01" placeholder="Kapasitas aktual" class="host-input pr-24">
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs text-[#8B838C]">kg / minggu</span>
                  </div>
                  <p class="mt-2 text-xs leading-5 text-[#8B838C]">Masukkan kapasitas aktual fasilitas, bukan angka target yang belum tervalidasi.</p>
                </div>

                <div v-if="errorMessage" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-700">
                  {{ errorMessage }}
                </div>

                <button type="submit" :disabled="saving" class="host-button-primary w-full justify-center disabled:cursor-not-allowed disabled:opacity-60">
                  {{ saving ? 'Menyimpan dan memeriksa lokasi...' : 'Simpan Informasi Fasilitas' }}
                  <span v-if="!saving">↗</span>
                </button>
              </div>

              <aside class="h-fit rounded-2xl bg-[#FAF7F1] p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-[#B8755F]">Perlu diperhatikan</p>
                <div class="mt-5 space-y-4 text-sm leading-6 text-[#766E79]">
                  <p>01. Gunakan alamat fasilitas pengolahan yang sebenarnya.</p>
                  <p>02. Kapasitas harus sesuai kemampuan operasional mingguan.</p>
                  <p>03. Perubahan data lokasi perlu diverifikasi kembali.</p>
                  <p>04. Aktivasi fasilitas tetap menjadi kewenangan operator.</p>
                </div>
              </aside>
            </form>
          </div>
        </section>

        <!-- Footer -->
        <footer class="mt-10 flex flex-col justify-between gap-3 border-t border-[#E9E1D8] py-7 text-xs text-[#968D96] sm:flex-row sm:items-center">
          <p>MAGGORA. Waste as a Service.</p>
          <p>Host Workspace · {{ new Date().getFullYear() }}</p>
        </footer>
      </template>
    </main>

    <!-- Toast -->
    <Transition name="toast">
      <div v-if="toastMessage" class="fixed bottom-6 right-5 z-[70] flex max-w-[calc(100%-40px)] items-center gap-3 rounded-2xl border border-[#EAE4DC] bg-white px-5 py-4 shadow-xl sm:right-8">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm" :class="toastType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'">
          {{ toastType === 'success' ? '✓' : '!' }}
        </span>
        <p class="text-sm font-semibold">{{ toastMessage }}</p>
      </div>
    </Transition>

    <!-- Dialog Logout -->
    <Transition name="dialog">
      <div v-if="showLogoutDialog" class="fixed inset-0 z-[80] flex items-center justify-center bg-[#28202D]/45 p-5 backdrop-blur-sm" @click.self="showLogoutDialog = false">
        <div class="w-full max-w-sm rounded-3xl bg-white p-7 shadow-2xl">
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#F5EAE6] text-lg text-[#B8755F]">
            ↗
          </div>

          <h2 class="mt-5 text-xl font-bold">Keluar dari MAGGORA?</h2>
          <p class="mt-2 text-sm leading-6 text-[#847B86]">
            Sesi akun Host akan diakhiri. Kamu perlu login kembali untuk mengakses dashboard.
          </p>

          <div class="mt-7 flex gap-3">
            <button type="button" class="flex-1 rounded-xl border border-[#EAE4DC] px-4 py-3 text-sm font-semibold transition hover:bg-[#FAF7F1]" @click="showLogoutDialog = false">
              Batal
            </button>

            <button type="button" :disabled="logoutLoading" class="flex-1 rounded-xl bg-[#44354D] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#564260] disabled:opacity-50" @click="logout">
              {{ logoutLoading ? 'Keluar...' : 'Ya, keluar' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.host-hero {
  isolation: isolate;
}

.hero-decoration {
  position: absolute;
  inset: 0 0 0 auto;
  width: 48%;
  overflow: hidden;
  pointer-events: none;
  z-index: -1;
}

.hero-orbit {
  position: absolute;
  border: 1px solid rgb(255 255 255 / 12%);
  border-radius: 50%;
}

.hero-orbit-one {
  width: 440px;
  height: 440px;
  top: -180px;
  right: -60px;
}

.hero-orbit-two {
  width: 320px;
  height: 320px;
  top: -120px;
  right: 0;
}

.hero-symbol {
  position: absolute;
  right: 13%;
  bottom: -55px;
  font-size: clamp(130px, 20vw, 250px);
  font-weight: 900;
  letter-spacing: -0.12em;
  line-height: 1;
  color: rgb(255 255 255 / 5%);
}

.host-button-primary,
.host-button-secondary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 14px;
  border-radius: 12px;
  padding: 13px 19px;
  font-size: 13px;
  font-weight: 700;
  transition: transform 300ms cubic-bezier(0.2, 0.8, 0.2, 1), background 200ms ease;
}

.host-button-primary {
  background: #FAF7F1;
  color: #44354D;
}

.host-button-primary:hover {
  transform: translateY(-3px);
  background: #FFFFFF;
}

.host-button-secondary {
  border: 1px solid rgb(255 255 255 / 25%);
  color: white;
}

.host-button-secondary:hover {
  transform: translateY(-3px);
  background: rgb(255 255 255 / 10%);
}

.host-marquee-track {
  display: flex;
  width: max-content;
  animation: host-marquee 30s linear infinite;
}

.host-marquee-content {
  display: flex;
  flex-shrink: 0;
  align-items: center;
  gap: 34px;
  padding-right: 34px;
  color: #8C828C;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.18em;
}

.host-marquee-content span {
  color: #D98262;
}

.host-marquee:hover .host-marquee-track {
  animation-play-state: paused;
}

@keyframes host-marquee {
  from {
    transform: translateX(0);
  }

  to {
    transform: translateX(-50%);
  }
}

.host-stat-card {
  position: relative;
  overflow: hidden;
  border: 1px solid #EAE4DC;
  border-radius: 22px;
  background: white;
  padding: 23px;
  transition: transform 300ms cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 300ms ease;
  animation: host-enter 600ms both;
}

.host-stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 14px 35px rgb(68 53 77 / 7%);
}

.host-stat-icon {
  display: flex;
  width: 38px;
  height: 38px;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  background: #F1EBF2;
  color: #44354D;
  font-size: 11px;
  font-weight: 800;
}

.host-stat-icon-coral {
  background: #F7EAE4;
  color: #B8755F;
}

.host-stat-label {
  margin-top: 22px;
  color: #8B838C;
  font-size: 12px;
  font-weight: 600;
}

.host-stat-value {
  margin-top: 7px;
  font-size: 29px;
  font-weight: 800;
  letter-spacing: -0.045em;
}

.host-stat-caption {
  margin-top: 5px;
  color: #A49BA4;
  font-size: 11px;
}

.host-panel {
  border: 1px solid #EAE4DC;
  border-radius: 25px;
  background: white;
  padding: 25px;
  animation: host-enter 700ms both;
}

.host-panel-dark {
  border-color: #44354D;
  background: #44354D;
}

.host-eyebrow {
  color: #B8755F;
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}

.host-muted-label {
  color: #958B95;
  font-size: 11px;
  font-weight: 600;
}

.host-icon-button {
  display: flex;
  width: 38px;
  height: 38px;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  border: 1px solid #EAE4DC;
  border-radius: 12px;
  transition: background 200ms ease, transform 250ms ease;
}

.host-icon-button:hover {
  transform: translateY(-2px);
  background: #FAF7F1;
}

.host-step-icon {
  display: flex;
  width: 35px;
  height: 35px;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: #F5F0F6;
  color: #65566C;
  font-size: 11px;
  font-weight: 800;
}

.host-step-done {
  background: #E9F4EA;
  color: #397447;
}

.host-step-status {
  flex-shrink: 0;
  padding-top: 8px;
  color: #958B95;
  font-size: 10px;
  font-weight: 700;
}

.host-label {
  display: block;
  margin-bottom: 9px;
  font-size: 13px;
  font-weight: 700;
}

.host-input {
  display: block;
  width: 100%;
  border: 1px solid #EAE4DC;
  border-radius: 12px;
  background: #FAF7F1;
  padding: 13px 15px;
  color: #44354D;
  font-size: 13px;
  outline: none;
  transition: border-color 200ms ease, box-shadow 200ms ease;
}

.host-input::placeholder {
  color: #B0A7B0;
}

.host-input:focus {
  border-color: #44354D;
  box-shadow: 0 0 0 3px rgb(68 53 77 / 8%);
}

.host-close-button {
  flex-shrink: 0;
  border: 1px solid #EAE4DC;
  border-radius: 10px;
  padding: 10px 15px;
  font-size: 12px;
  font-weight: 700;
  transition: background 200ms ease;
}

.host-close-button:hover {
  background: #FAF7F1;
}

@keyframes host-enter {
  from {
    opacity: 0;
    transform: translateY(12px);
  }

  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.toast-enter-active,
.toast-leave-active,
.dialog-enter-active,
.dialog-leave-active {
  transition: opacity 200ms ease, transform 200ms ease;
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateY(12px);
}

.dialog-enter-from,
.dialog-leave-to {
  opacity: 0;
}

@media (max-width: 640px) {
  .host-panel {
    padding: 21px;
  }

  .hero-decoration {
    opacity: 0.6;
  }
}

@media (prefers-reduced-motion: reduce) {
  .host-marquee-track {
    animation: none;
  }

  .host-stat-card,
  .host-panel {
    animation: none;
  }

  *,
  *::before,
  *::after {
    scroll-behavior: auto !important;
    transition-duration: 0.01ms !important;
  }
}
</style>