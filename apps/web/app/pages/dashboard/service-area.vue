<script setup lang="ts">
definePageMeta({
  middleware: ['auth', 'role'],
  role: 'restaurant'
})

interface ProfileResponse {
  success: boolean
  has_profile: boolean
  profile: {
    business_name: string
    pickup_address: string
  } | null
}

interface ServiceAreaResponse {
  success: boolean
  status: 'within_zone' | 'outside_zone' | 'needs_review' | 'not_configured'
  message: string
  location: {
    latitude: number
    longitude: number
    display_name: string
  } | null
  zone: {
    id: number
    name: string
    city: string
    radius_km: number
    distance_km: number
  } | null
}

const api = useApi()
const auth = useAuth()

const loading = ref(true)
const checking = ref(false)
const errorMessage = ref('')
const profile = ref<ProfileResponse['profile']>(null)
const result = ref<ServiceAreaResponse | null>(null)

// Peta Lokasi
const mapUrl = computed(() => {
  if (!result.value?.location) return null

  const { latitude, longitude } = result.value.location

  return `https://www.openstreetmap.org/?mlat=${latitude}&mlon=${longitude}#map=16/${latitude}/${longitude}`
})

// Format Jarak
const formatDistance = (distance: number) => {
  return new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 2
  }).format(distance)
}

// Pesan Status
const statusDetails = computed(() => {
  switch (result.value?.status) {
    case 'within_zone':
      return {
        title: 'Area usahamu terjangkau!',
        description: 'Lokasi penjemputan berada dalam radius salah satu zona layanan MAGGORA.',
        label: 'DALAM ZONA LAYANAN',
        style: 'success'
      }

    case 'outside_zone':
      return {
        title: 'Area belum terjangkau.',
        description: 'Lokasi usahamu berada di luar radius zona layanan aktif MAGGORA saat ini.',
        label: 'DI LUAR ZONA',
        style: 'warning'
      }

    case 'needs_review':
      return {
        title: 'Lokasi perlu diperiksa.',
        description: 'Alamat belum berhasil dikenali. Lengkapi alamat dengan nama jalan, kelurahan, kecamatan, dan kota.',
        label: 'PERLU PEMERIKSAAN',
        style: 'warning'
      }

    case 'not_configured':
      return {
        title: 'Zona layanan belum tersedia.',
        description: 'Data zona operasional MAGGORA belum dikonfigurasi. Hasil pemeriksaan belum dapat ditentukan.',
        label: 'MENUNGGU KONFIGURASI',
        style: 'neutral'
      }

    default:
      return null
  }
})

// Ambil Profil
const fetchProfile = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await api<ProfileResponse>(
      '/api/restaurant/profile'
    )

    profile.value = response.profile

    if (!response.has_profile || !response.profile) {
      await navigateTo('/dashboard/profile', {
        replace: true
      })
    }
  } catch (error: any) {
    const status = error.statusCode || error.response?.status || error.status

    if (status === 401 || status === 419) {
      auth.clearUser()
      await navigateTo('/login', { replace: true })
      return
    }

    errorMessage.value = error.data?.message || 'Gagal memuat profil usaha.'
  } finally {
    loading.value = false
  }
}

// Periksa Zona
const checkServiceArea = async () => {
  if (checking.value) return

  checking.value = true
  errorMessage.value = ''
  result.value = null

  try {
    result.value = await api<ServiceAreaResponse>(
      '/api/restaurant/service-area/check',
      {
        method: 'POST'
      }
    )
  } catch (error: any) {
    const status = error.statusCode || error.response?.status || error.status

    if (status === 401 || status === 419) {
      auth.clearUser()
      await navigateTo('/login', { replace: true })
      return
    }

    if (status === 422) {
      errorMessage.value = 'Lengkapi profil usaha sebelum melakukan pemeriksaan.'
      return
    }

    if (status === 403) {
      errorMessage.value = 'Akunmu tidak memiliki akses ke fitur ini.'
      return
    }

    errorMessage.value =
      error.data?.message ||
      'Pemeriksaan gagal. Periksa koneksi dan coba kembali.'
  } finally {
    checking.value = false
  }
}

onMounted(() => {
  fetchProfile()
})
</script>

<template>
  <main class="min-h-screen bg-[#FAF7F1] text-[#29232D]">

    <!-- Navigasi -->
    <header class="sticky top-0 z-30 border-b border-[#44354D]/10 bg-white/95 backdrop-blur">
      <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5 md:px-8">
        <NuxtLink to="/dashboard/restaurant" class="font-heading text-lg font-extrabold text-[#44354D]">
          MAGGORA<span class="text-[#D98262]">.</span>
        </NuxtLink>

        <NuxtLink to="/dashboard/restaurant" class="text-xs font-semibold text-[#78717C] transition hover:text-[#44354D]">
          Kembali ke Dashboard
        </NuxtLink>
      </div>
    </header>

    <div class="mx-auto max-w-6xl px-5 py-10 md:px-8 md:py-14">

      <!-- Pengantar -->
      <section class="max-w-2xl">
        <div class="flex items-center gap-2 text-xs font-semibold text-[#78717C]">
          <NuxtLink to="/dashboard/restaurant">Dashboard</NuxtLink>
          <span>/</span>
          <span class="text-[#44354D]">Jangkauan Layanan</span>
        </div>

        <span class="mt-7 inline-flex rounded-full bg-[#F3E4DC] px-3 py-1.5 text-[10px] font-extrabold tracking-wider text-[#A85E4C]">
          LANGKAH 02 · PEMERIKSAAN AREA
        </span>

        <h1 class="mt-4 font-heading text-3xl font-extrabold leading-tight text-[#44354D] md:text-5xl">
          Apakah MAGGORA<br>
          <span class="text-[#D98262]">menjangkau usahamu?</span>
        </h1>

        <p class="mt-4 text-sm leading-7 text-[#78717C] md:text-base">
          Kami akan mencocokkan lokasi penjemputan dengan zona operasional
          MAGGORA untuk menentukan apakah layanan tersedia di area usahamu.
        </p>
      </section>

      <!-- Memuat -->
      <div v-if="loading" class="mt-9 flex min-h-56 items-center justify-center rounded-2xl border border-[#44354D]/10 bg-white">
        <div class="text-center">
          <span class="mx-auto block size-7 animate-spin rounded-full border-2 border-[#44354D]/15 border-t-[#44354D]"></span>
          <p class="mt-4 text-xs text-[#78717C]">Memuat alamat usaha...</p>
        </div>
      </div>

      <div v-else-if="profile" class="mt-9 grid gap-6 lg:grid-cols-[1fr_340px]">

        <!-- Pemeriksaan -->
        <section class="rounded-3xl border border-[#44354D]/10 bg-white p-6 md:p-8">
          <span class="text-[10px] font-extrabold tracking-[1.5px] text-[#A85E4C]">
            LOKASI PENJEMPUTAN
          </span>

          <h2 class="mt-3 font-heading text-xl font-extrabold text-[#44354D]">
            {{ profile.business_name }}
          </h2>

          <div class="mt-5 flex gap-3 rounded-2xl bg-[#FAF7F1] p-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#EEE9F0] text-lg text-[#44354D]">
              ⌖
            </span>

            <div>
              <p class="text-[10px] font-bold tracking-wider text-[#78717C]">ALAMAT PENJEMPUTAN</p>
              <p class="mt-2 text-sm leading-6 text-[#44354D]">{{ profile.pickup_address }}</p>
            </div>
          </div>

          <div class="mt-7">
            <button type="button" :disabled="checking" class="flex w-full items-center justify-center gap-3 rounded-xl bg-[#44354D] px-6 py-4 text-sm font-bold text-white transition hover:-translate-y-0.5 hover:bg-[#35283D] active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60" @click="checkServiceArea">
              <span v-if="checking" class="size-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
              {{ checking ? 'Memeriksa lokasi...' : 'Periksa Jangkauan Layanan' }}
              <span v-if="!checking">↗</span>
            </button>

            <p class="mt-3 text-center text-[11px] text-[#78717C]">
              Pemeriksaan menggunakan alamat penjemputan yang tersimpan pada profil.
            </p>
          </div>

          <div v-if="errorMessage" class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-xs leading-6 text-red-700" role="alert">
            {{ errorMessage }}

            <NuxtLink to="/dashboard/profile" class="mt-2 block font-bold underline">
              Periksa dan perbarui alamat
            </NuxtLink>
          </div>

          <!-- Hasil -->
          <Transition name="result">
            <section v-if="result && statusDetails" class="mt-7 rounded-2xl border p-5" :class="{
              'border-green-200 bg-green-50': statusDetails.style === 'success',
              'border-amber-200 bg-amber-50': statusDetails.style === 'warning',
              'border-[#44354D]/10 bg-[#FAF7F1]': statusDetails.style === 'neutral'
            }">
              <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="text-[10px] font-extrabold tracking-wider" :class="{
                  'text-green-800': statusDetails.style === 'success',
                  'text-amber-800': statusDetails.style === 'warning',
                  'text-[#44354D]': statusDetails.style === 'neutral'
                }">
                  {{ statusDetails.label }}
                </span>

                <span class="text-xs font-bold" :class="{
                  'text-green-700': statusDetails.style === 'success',
                  'text-amber-700': statusDetails.style === 'warning',
                  'text-[#44354D]': statusDetails.style === 'neutral'
                }">
                  {{ result.status === 'within_zone' ? '✓' : '!' }}
                </span>
              </div>

              <h3 class="mt-4 font-heading text-xl font-extrabold text-[#44354D]">
                {{ statusDetails.title }}
              </h3>

              <p class="mt-2 text-xs leading-6 text-[#5D5661]">
                {{ result.message }}
              </p>

              <div v-if="result.zone" class="mt-5 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-white/80 p-4">
                  <span class="text-[9px] font-bold tracking-wider text-[#78717C]">ZONA TERDEKAT</span>
                  <p class="mt-2 text-sm font-bold text-[#44354D]">{{ result.zone.name }}</p>
                </div>

                <div class="rounded-xl bg-white/80 p-4">
                  <span class="text-[9px] font-bold tracking-wider text-[#78717C]">JARAK DARI PUSAT</span>
                  <p class="mt-2 text-sm font-bold text-[#44354D]">{{ formatDistance(result.zone.distance_km) }} km</p>
                </div>
              </div>

              <a v-if="result.location" :href="mapUrl || '#'" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex text-xs font-bold text-[#A85E4C] underline underline-offset-4 transition hover:text-[#44354D]">
                Lihat lokasi di OpenStreetMap ↗
              </a>

              <p v-if="result.status === 'within_zone'" class="mt-5 rounded-xl bg-white/80 p-4 text-xs leading-6 text-[#5D5661]">
                Lokasi masuk dalam zona geografis. Ketersediaan paket dan kapasitas Host tetap perlu dikonfirmasi pada tahap berikutnya.
              </p>

              <p v-if="result.status === 'not_configured'" class="mt-5 rounded-xl bg-white/80 p-4 text-xs leading-6 text-[#5D5661]">
                Tim MAGGORA perlu menetapkan lokasi fasilitas Host, batas jangkauan, dan status operasional klaster sebelum layanan dapat dinyatakan tersedia.
              </p>
            </section>
          </Transition>
        </section>

        <!-- Informasi -->
        <aside class="space-y-5">
          <section class="rounded-3xl bg-[#44354D] p-6 text-white">
            <span class="text-[10px] font-bold tracking-wider text-[#E4B19C]">MENGAPA DIPERIKSA?</span>

            <h2 class="mt-4 font-heading text-xl font-extrabold">
              Layanan harus benar-benar bisa menjangkau usahamu.
            </h2>

            <p class="mt-3 text-xs leading-6 text-white/65">
              MAGGORA menggunakan zona klaster agar pengumpulan limbah dan kapasitas pengolahan dapat dikelola secara realistis.
            </p>
          </section>

          <section class="rounded-3xl border border-[#44354D]/10 bg-white p-6">
            <h3 class="font-heading text-sm font-bold text-[#44354D]">
              Setelah lokasi diperiksa
            </h3>

            <div class="mt-5 space-y-4">
              <div class="flex gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#EEE9F0] text-[10px] font-bold text-[#44354D]">01</span>
                <div>
                  <p class="text-xs font-bold text-[#44354D]">Konfirmasi jangkauan</p>
                  <p class="mt-1 text-[11px] leading-5 text-[#78717C]">Lokasi dicocokkan dengan zona aktif.</p>
                </div>
              </div>

              <div class="flex gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#EEE9F0] text-[10px] font-bold text-[#44354D]">02</span>
                <div>
                  <p class="text-xs font-bold text-[#44354D]">Cek kapasitas Host</p>
                  <p class="mt-1 text-[11px] leading-5 text-[#78717C]">Kapasitas pengolahan dikonfirmasi.</p>
                </div>
              </div>

              <div class="flex gap-3">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#F3E4DC] text-[10px] font-bold text-[#A85E4C]">03</span>
                <div>
                  <p class="text-xs font-bold text-[#44354D]">Pilih paket koloni</p>
                  <p class="mt-1 text-[11px] leading-5 text-[#78717C]">Paket yang sesuai area akan ditampilkan.</p>
                </div>
              </div>
            </div>
          </section>
        </aside>
      </div>

      <p class="mt-8 text-center text-[10px] text-[#78717C]">
        Peta dan pencarian lokasi menggunakan data © OpenStreetMap contributors.
      </p>
    </div>
  </main>
</template>

<style scoped>
.result-enter-active,
.result-leave-active {
  transition: opacity 250ms ease, transform 350ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

.result-enter-from,
.result-leave-to {
  opacity: 0;
  transform: translateY(12px);
}

@media (prefers-reduced-motion: reduce) {
  .result-enter-active,
  .result-leave-active {
    transition: none;
  }
}
</style>