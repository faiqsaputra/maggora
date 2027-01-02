<script setup lang="ts">
definePageMeta({
  middleware: ['auth', 'role'],
  role: 'restaurant',
})

interface HostCapacity {
  is_available: boolean
  status?: string
  total_capacity_kg: number
  committed_capacity_kg: number
  available_capacity_kg: number
  requested_weekly_kg: number
  shortage_kg: number
}

interface PackageCapacity {
  daily_waste_kg: number
  requested_weekly_kg: number
  plan_capacity_kg: number | null
  host: HostCapacity | null
}

interface PlanAvailability {
  available?: boolean
  is_available: boolean
  code: string
  message: string
  capacity?: PackageCapacity
  zone?: { id: number; name: string }
  host_site?: { id: number; name: string }
}

interface Plan {
  id: number
  code: string
  name: string
  description: string
  service_mode: string
  weekly_capacity_kg: number | string | null
  price: number | null
  billing_period: string
  requires_pickup: boolean
  includes_output_rights: boolean
  includes_impact_report: boolean
  dedicated_colony: boolean
  is_available: boolean
  availability: PlanAvailability
}

interface CatalogResponse {
  success: boolean
  available: boolean
  code: string
  message: string
  requirements?: {
    daily_waste_kg: number
    weekly_waste_kg: number
    service_area_status: string
  }
  host_capacity?: HostCapacity | null
  available_package_count?: number
  total_package_count?: number
  packages: Plan[]
}

interface CapacityCheckResponse {
  success: boolean
  available?: boolean
  is_available: boolean
  code: string
  message: string
  capacity?: PackageCapacity
  zone?: PlanAvailability['zone']
  host_site?: PlanAvailability['host_site']
}

interface SubscriptionResponse {
  success: boolean
  message?: string
  subscription?: {
    id: number
    subscription_code: string
    status: string
  }
}

const api = useApi()

// State katalog
const loading = ref(true)
const refreshing = ref(false)
const errorMessage = ref('')
const catalogMessage = ref('')
const packages = ref<Plan[]>([])
const requirements = ref<CatalogResponse['requirements']>()
const hostCapacity = ref<HostCapacity | null>(null)

// State pemeriksaan
const checkingPlanId = ref<number | null>(null)
const checkMessages = ref<Record<number, string>>({})
const checkTimes = ref<Record<number, string>>({})

// State pengajuan
const selectedPlan = ref<Plan | null>(null)
const termsAccepted = ref(false)
const submittingRequest = ref(false)
const requestError = ref('')

// Ringkasan
const availableCount = computed(() =>
  packages.value.filter((plan) => plan.is_available).length
)
const totalPackages = computed(() => packages.value.length)
const demand = computed(() =>
  Number(requirements.value?.weekly_waste_kg ?? 0)
)
const capacityCoverage = computed(() => {
  if (!hostCapacity.value || demand.value <= 0) return 0

  return Math.min(
    100,
    (hostCapacity.value.available_capacity_kg / demand.value) * 100
  )
})
const capacityInsufficient = computed(() =>
  hostCapacity.value !== null && !hostCapacity.value.is_available
)
const hasCatalogData = computed(() =>
  requirements.value !== undefined || packages.value.length > 0
)

// Format angka
const formatNumber = (value: number | string | null | undefined) => {
  if (value === null || value === undefined || value === '') return '—'
  const number = Number(value)
  if (!Number.isFinite(number)) return '—'

  return new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 2,
  }).format(number)
}

const formatPrice = (price: number | null) => {
  if (price === null) return 'Harga belum ditetapkan'

  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(price)
}

const formatCapacity = (capacity: number | string | null) => {
  if (capacity === null) return 'Belum dikonfigurasi'
  return `${formatNumber(capacity)} kg/minggu`
}

const formatCheckTime = () => new Intl.DateTimeFormat('id-ID', {
  hour: '2-digit',
  minute: '2-digit',
  second: '2-digit',
}).format(new Date())

const getErrorMessage = (error: any, fallback: string) => {
  const validationMessage = Object.values(error?.data?.errors ?? {}).flat()[0]

  if (typeof validationMessage === 'string') return validationMessage
  return error?.data?.message || error?.message || fallback
}

// Label layanan
const serviceModeLabel = (mode: string) => {
  const labels: Record<string, string> = {
    self_drop_off: 'Pengantaran mandiri',
    scheduled_pickup: 'Penjemputan terjadwal',
    dedicated_service: 'Layanan khusus',
  }

  return labels[mode] || 'Layanan MAGGORA'
}

// Label ketersediaan
const availabilityLabel = (plan: Plan) => {
  if (plan.is_available) return 'Memenuhi syarat'

  const labels: Record<string, string> = {
    host_inactive: 'Host belum aktif',
    capacity_not_configured: 'Kapasitas belum dikonfigurasi',
    insufficient_capacity: 'Kapasitas tidak mencukupi',
    service_zone_unavailable: 'Zona layanan tidak tersedia',
    waste_estimate_required: 'Estimasi limbah belum tersedia',
    plan_capacity_not_configured: 'Kapasitas paket belum dikonfigurasi',
    plan_capacity_exceeded: 'Melebihi kapasitas paket',
    plan_inactive: 'Paket belum aktif',
    outside_zone: 'Di luar zona layanan',
  }

  return labels[plan.availability.code] || 'Belum tersedia'
}

// Normalisasi data katalog dari API
const normalizePlan = (item: any): Plan => {
  const availability = item?.availability ?? {}
  const isAvailable = Boolean(
    item?.is_available ?? availability?.is_available ?? availability?.available
  )

  return {
    ...item,
    is_available: isAvailable,
    availability: {
      ...availability,
      is_available: isAvailable,
      code: availability.code || (isAvailable ? 'available' : 'unavailable'),
      message: availability.message || item?.message || 'Status kelayakan belum tersedia.',
    },
  } as Plan
}

// Ambil katalog
const loadCatalog = async (isRefresh = false) => {
  if (isRefresh) refreshing.value = true
  else loading.value = true

  errorMessage.value = ''

  try {
    const raw = await api<CatalogResponse>('/api/restaurant/plans')
    const response = ((raw as any)?.data?.packages
      ? (raw as any).data
      : raw) as CatalogResponse

    if (!response || !Array.isArray(response.packages)) {
      throw new Error('Format respons katalog tidak sesuai. Periksa endpoint API Restaurant.')
    }

    packages.value = response.packages.map(normalizePlan)
    catalogMessage.value = response.message || ''
    requirements.value = response.requirements

    const firstPackage = packages.value[0]
    hostCapacity.value = response.host_capacity ?? firstPackage?.availability?.capacity?.host ?? null

    // Fallback kebutuhan dari data kelayakan paket
    if (!requirements.value && firstPackage?.availability?.capacity) {
      const capacity = firstPackage.availability.capacity
      requirements.value = {
        daily_waste_kg: capacity.daily_waste_kg,
        weekly_waste_kg: capacity.requested_weekly_kg,
        service_area_status: 'within_zone',
      }
    }

    checkMessages.value = {}
    checkTimes.value = {}
  } catch (error: any) {
    errorMessage.value = getErrorMessage(error, 'Gagal mengambil katalog paket MAGGORA.')
  } finally {
    loading.value = false
    refreshing.value = false
  }
}

// Pemeriksaan kapasitas
const checkCapacity = async (plan: Plan) => {
  if (checkingPlanId.value !== null || submittingRequest.value) return

  checkingPlanId.value = plan.id
  checkMessages.value[plan.id] = ''

  try {
    const response = await api<CapacityCheckResponse>(
      '/api/restaurant/capacity/check',
      {
        method: 'POST',
        body: { plan_id: plan.id },
      }
    )

    const isAvailable = Boolean(response.is_available ?? response.available)
    const selected = packages.value.find((item) => item.id === plan.id)

    if (selected) {
      selected.is_available = isAvailable
      selected.availability = {
        ...selected.availability,
        is_available: isAvailable,
        code: response.code,
        message: response.message,
        capacity: response.capacity ?? selected.availability.capacity,
        zone: response.zone ?? selected.availability.zone,
        host_site: response.host_site ?? selected.availability.host_site,
      }
    }

    if (response.capacity?.host) {
      hostCapacity.value = response.capacity.host
    }

    checkMessages.value[plan.id] = response.message || 'Pemeriksaan selesai.'
    checkTimes.value[plan.id] = formatCheckTime()
  } catch (error: any) {
    checkMessages.value[plan.id] = getErrorMessage(
      error,
      'Pemeriksaan kapasitas gagal. Silakan coba kembali.'
    )
    checkTimes.value[plan.id] = formatCheckTime()
  } finally {
    checkingPlanId.value = null
  }
}

// Dialog pengajuan
const openRequest = (plan: Plan) => {
  if (!plan.is_available || submittingRequest.value) return
  selectedPlan.value = plan
  termsAccepted.value = false
  requestError.value = ''
}

const closeRequest = () => {
  if (submittingRequest.value) return
  selectedPlan.value = null
  termsAccepted.value = false
  requestError.value = ''
}

// Kirim pengajuan
const submitRequest = async () => {
  if (!selectedPlan.value || !termsAccepted.value || submittingRequest.value) return

  submittingRequest.value = true
  requestError.value = ''

  try {
    const response = await api<SubscriptionResponse>(
      '/api/restaurant/subscription',
      {
        method: 'POST',
        body: {
          plan_id: selectedPlan.value.id,
          terms_accepted: true,
        },
      }
    )

    if (!response.success || !response.subscription) {
      throw new Error(response.message || 'Pengajuan tidak berhasil.')
    }

    await navigateTo('/dashboard/subscription')
  } catch (error: any) {
    requestError.value = getErrorMessage(error, 'Pengajuan paket gagal. Silakan coba kembali.')
  } finally {
    submittingRequest.value = false
  }
}

const refreshCatalog = () => loadCatalog(true)

const handleEscape = (event: KeyboardEvent) => {
  if (event.key === 'Escape') closeRequest()
}

onMounted(() => {
  loadCatalog()
  window.addEventListener('keydown', handleEscape)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleEscape)
})
</script>

<template>
  <main class="catalog-page">
    <!-- Navigasi -->
    <header class="catalog-header">
      <div class="catalog-header-inner">
        <NuxtLink to="/dashboard" class="brand">
          MAGGORA<span>.</span>
        </NuxtLink>

        <NuxtLink to="/dashboard" class="back-link">
          <span aria-hidden="true">←</span>
          Kembali ke Dashboard
        </NuxtLink>
      </div>
    </header>

    <!-- Hero -->
    <section class="catalog-hero">
      <div class="hero-overlay"></div>
      <div class="hero-decoration"></div>

      <div class="hero-content">
        <div class="hero-glass-panel">
          <div class="hero-label">
            <span class="hero-label-dot"></span>
            MAGGORA Waste as a Service
          </div>

          <p class="hero-overline">PENGELOLAAN LIMBAH ORGANIK</p>

          <h1>
            Dari sisa organik
            menjadi <em>nilai baru.</em>
          </h1>

          <p class="hero-description">
            Ubah pengelolaan limbah organik menjadi lebih terarah melalui layanan koloni maggot BSF yang disesuaikan dengan kebutuhan usaha Anda.
          </p>

          <a href="#plans" class="hero-cta">
            Temukan paket <span>↗</span>
          </a>

          <div class="hero-bottom">
            <div><span>01</span><p>Kebutuhan usaha</p></div>
            <div><span>02</span><p>Kapasitas Host</p></div>
            <div><span>03</span><p>Pilihan layanan</p></div>
          </div>
        </div>
      </div>

      <div class="hero-caption">
        <span>01 / 03</span>
        <span>Organic waste management</span>
      </div>

      <div class="hero-scroll-indicator">
        <span></span>
        Scroll untuk menjelajahi
      </div>
    </section>

    <!-- Loading -->
    <section v-if="loading" class="state-panel content-width" aria-live="polite">
      <span class="loading-spinner"></span>
      <h2>Memeriksa ketersediaan layanan</h2>
      <p>Data kebutuhan dan kapasitas sedang dimuat.</p>
    </section>

    <!-- Error -->
    <section v-else-if="errorMessage" class="error-panel content-width" role="alert">
      <div class="state-icon error-icon">!</div>
      <div class="error-content">
        <p class="section-eyebrow">TERJADI KESALAHAN</p>
        <h2>Katalog belum dapat dimuat.</h2>
        <p>{{ errorMessage }}</p>
        <button class="button-primary" type="button" @click="loadCatalog()">
          Coba lagi
        </button>
      </div>
    </section>

    <template v-else>
      <!-- Ringkasan Usaha -->
      <section class="summary-section content-width">
        <div class="section-heading">
          <div>
            <p class="section-eyebrow">PROFIL KEBUTUHAN</p>
            <h2>Ringkasan usaha</h2>
            <p class="section-caption">Berdasarkan data profil usaha yang tersimpan.</p>
          </div>

          <NuxtLink to="/dashboard/profile" class="text-link">Ubah profil ↗</NuxtLink>
        </div>

        <div class="summary-strip">
          <article class="summary-metric">
            <div class="metric-icon"><span>01</span></div>
            <div class="metric-content">
              <span class="metric-label">Estimasi limbah harian</span>
              <div class="metric-value">{{ formatNumber(requirements?.daily_waste_kg) }} <small>kg</small></div>
              <span class="metric-description">Berdasarkan profil usaha</span>
            </div>
          </article>

          <div class="summary-divider"></div>

          <article class="summary-metric">
            <div class="metric-icon"><span>02</span></div>
            <div class="metric-content">
              <span class="metric-label">Kebutuhan mingguan</span>
              <div class="metric-value">{{ formatNumber(demand) }} <small>kg</small></div>
              <span class="metric-description">Estimasi selama tujuh hari</span>
            </div>
          </article>

          <div class="summary-divider"></div>

          <article class="summary-metric">
            <div class="metric-icon"><span>03</span></div>
            <div class="metric-content">
              <span class="metric-label">Paket memenuhi syarat</span>
              <div class="metric-value">{{ availableCount }} <small>/ {{ totalPackages }} paket</small></div>
              <span class="metric-description">Dari seluruh paket aktif</span>
            </div>
          </article>
        </div>
      </section>

      <!-- Kapasitas Host -->
      <section v-if="hostCapacity" class="capacity-section content-width">
        <div class="capacity-main">
          <div class="capacity-heading">
            <div>
              <div class="capacity-kicker">
                PEMERIKSAAN KAPASITAS HOST
                <span class="status-pill" :class="capacityInsufficient ? 'status-warning' : 'status-success'">
                  {{ capacityInsufficient ? 'Belum mencukupi' : 'Mencukupi' }}
                </span>
              </div>

              <h2>{{ capacityInsufficient ? 'Kebutuhan melebihi kapasitas Host.' : 'Kapasitas Host tersedia.' }}</h2>
              <p>{{ catalogMessage }}</p>
            </div>

            <button class="refresh-button" type="button" :disabled="refreshing" @click="refreshCatalog">
              <span :class="{ spinning: refreshing }">↻</span>
              {{ refreshing ? 'Memeriksa' : 'Perbarui' }}
            </button>
          </div>

          <div class="capacity-progress">
            <div class="progress-heading">
              <span>Pemenuhan kebutuhan mingguan</span>
              <b>{{ capacityCoverage.toFixed(1) }}%</b>
            </div>

            <div class="progress-track">
              <div class="progress-value" :class="{ 'progress-warning': capacityInsufficient }" :style="{ width: `${capacityCoverage}%` }"></div>
            </div>
          </div>

          <div class="capacity-grid">
            <div class="capacity-stat">
              <span>Kebutuhan mingguan</span>
              <strong>{{ formatNumber(hostCapacity.requested_weekly_kg) }} <small>kg</small></strong>
            </div>
            <div class="capacity-stat">
              <span>Kapasitas tersedia</span>
              <strong>{{ formatNumber(hostCapacity.available_capacity_kg) }} <small>kg</small></strong>
            </div>
            <div class="capacity-stat capacity-shortage">
              <span>Kekurangan kapasitas</span>
              <strong>{{ formatNumber(hostCapacity.shortage_kg) }} <small>kg</small></strong>
            </div>
          </div>
        </div>

        <div class="capacity-footnote" :class="{ 'footnote-success': !capacityInsufficient }">
          <span class="footnote-icon">{{ capacityInsufficient ? '!' : '✓' }}</span>
          <p>
            {{ capacityInsufficient
              ? 'Kapasitas yang tersedia belum memenuhi seluruh kebutuhan mingguan. Paket belum dapat diajukan sampai kapasitas atau alokasi layanan disesuaikan.'
              : 'Kapasitas Host mencukupi berdasarkan estimasi kebutuhan mingguan usaha.' }}
          </p>
        </div>
      </section>

      <section v-else-if="hasCatalogData" class="capacity-missing content-width">
        <p class="section-eyebrow">INFORMASI KAPASITAS</p>
        <h2>Data kapasitas Host belum tersedia.</h2>
        <p>Ketersediaan layanan belum dapat dipastikan. Periksa konfigurasi fasilitas Host.</p>
      </section>

      <!-- Paket Koloni -->
      <section id="plans" class="plans-section content-width">
        <div class="plans-heading">
          <div>
            <p class="section-eyebrow">PILIH LAYANAN ANDA</p>
            <h2>Temukan paket yang tepat.</h2>
            <p class="section-caption">Setiap koloni memiliki kapasitas dan fasilitas yang disesuaikan dengan kebutuhan usaha.</p>
          </div>

          <div class="package-count">
            <strong>{{ totalPackages }}</strong>
            <span>paket aktif</span>
          </div>
        </div>

        <div v-if="packages.length === 0" class="empty-state">
          <div class="empty-illustration">+</div>
          <p class="section-eyebrow">KATALOG LAYANAN</p>
          <h3>{{ hasCatalogData ? 'Belum ada paket yang dipublikasikan.' : 'Data katalog belum diterima.' }}</h3>
          <p>{{ catalogMessage || 'Pastikan backend mengirim daftar paket aktif beserta ringkasan kebutuhan usaha.' }}</p>
          <button class="button-primary" type="button" :disabled="refreshing" @click="refreshCatalog">
            {{ refreshing ? 'Memuat ulang...' : 'Muat ulang katalog' }}
          </button>
          <NuxtLink to="/dashboard/profile" class="text-link">Periksa profil usaha ↗</NuxtLink>
        </div>

        <TransitionGroup v-else name="soft-swipe" tag="div" class="plans-grid">
          <article v-for="(plan, index) in packages" :key="plan.id" class="plan-card">
            <div class="plan-card-accent"></div>

            <div class="plan-card-top">
              <div>
                <p class="plan-index">PAKET 0{{ index + 1 }} <span>/ {{ plan.code }}</span></p>
                <h3>{{ plan.name }}</h3>
              </div>

              <span class="plan-status" :class="plan.is_available ? 'plan-status-success' : 'plan-status-warning'">
                {{ availabilityLabel(plan) }}
              </span>
            </div>

            <p class="plan-description">{{ plan.description }}</p>

            <div class="plan-price">
              <div>
                <span>INVESTASI LAYANAN</span>
                <strong v-if="plan.price !== null">{{ formatPrice(plan.price) }}</strong>
                <strong v-else class="price-pending">Belum ditetapkan</strong>
              </div>
              <small>{{ plan.billing_period === 'yearly' ? '/ tahun' : '/ bulan' }}</small>
            </div>

            <div class="plan-specs">
              <div class="plan-spec">
                <span>KAPASITAS</span>
                <strong>{{ formatCapacity(plan.weekly_capacity_kg) }}</strong>
              </div>
              <div class="plan-spec">
                <span>METODE LAYANAN</span>
                <strong>{{ serviceModeLabel(plan.service_mode) }}</strong>
              </div>
            </div>

            <div class="plan-features">
              <p class="features-heading">FASILITAS PAKET</p>
              <ul>
                <li>{{ plan.requires_pickup ? 'Penjemputan terjadwal' : 'Pengantaran mandiri' }}</li>
                <li v-if="plan.includes_output_rights">Hak mengambil hasil pengolahan</li>
                <li v-if="plan.includes_impact_report">Laporan dampak lingkungan</li>
                <li v-if="plan.dedicated_colony">Koloni khusus</li>
              </ul>
            </div>

            <div class="plan-availability" :class="plan.is_available ? 'availability-success' : 'availability-warning'">
              <span class="availability-dot"></span>
              <div class="availability-content">
                <strong>{{ availabilityLabel(plan) }}</strong>
                <p>{{ plan.availability.message }}</p>
                <p v-if="checkMessages[plan.id]" class="check-feedback" role="status" aria-live="polite">
                  {{ checkMessages[plan.id] }}
                  <small v-if="checkTimes[plan.id]">Pemeriksaan terakhir {{ checkTimes[plan.id] }}</small>
                </p>
              </div>
            </div>

            <div class="plan-action">
              <button
                type="button"
                :disabled="checkingPlanId !== null || submittingRequest"
                :class="plan.is_available ? 'button-primary' : 'button-outline'"
                @click="plan.is_available ? openRequest(plan) : checkCapacity(plan)"
              >
                <span v-if="checkingPlanId === plan.id" class="button-spinner"></span>
                {{ checkingPlanId === plan.id ? 'Memeriksa...' : plan.is_available ? 'Ajukan Paket' : 'Periksa Kelayakan' }}
                <span v-if="checkingPlanId !== plan.id">↗</span>
              </button>
            </div>
          </article>
        </TransitionGroup>
      </section>

      <!-- Informasi -->
      <section class="catalog-note content-width">
        <span class="note-icon">i</span>
        <p>
          Ketersediaan paket merupakan hasil pemeriksaan awal berdasarkan estimasi limbah, zona layanan, dan kapasitas Host. Pemeriksaan kelayakan bukan konfirmasi pengajuan. Pengajuan akan diperiksa oleh operator MAGGORA sebelum aktivasi layanan.
        </p>
      </section>

      <footer class="catalog-footer content-width">
        <span>MAGGORA. Waste as a Service.</span>
        <span>Pengelolaan limbah organik berbasis koloni maggot BSF.</span>
      </footer>
    </template>

    <!-- Dialog konfirmasi -->
    <Teleport to="body">
      <Transition name="request-modal">
        <div v-if="selectedPlan" class="request-overlay" @click.self="closeRequest">
          <section class="request-dialog" role="dialog" aria-modal="true" aria-labelledby="request-title">
            <div class="request-dialog-header">
              <div>
                <p class="request-eyebrow">KONFIRMASI PENGAJUAN</p>
                <h2 id="request-title">{{ selectedPlan.name }}</h2>
                <p>Periksa kembali rincian paket sebelum mengirim pengajuan.</p>
              </div>
              <button type="button" class="modal-close" aria-label="Tutup" :disabled="submittingRequest" @click="closeRequest">
                ×
              </button>
            </div>

            <div class="request-dialog-body">
              <div class="request-details">
                <div><span>Metode layanan</span><strong>{{ serviceModeLabel(selectedPlan.service_mode) }}</strong></div>
                <div><span>Kapasitas paket</span><strong>{{ formatCapacity(selectedPlan.weekly_capacity_kg) }}</strong></div>
                <div><span>Estimasi kebutuhan</span><strong>{{ formatNumber(demand) }} kg/minggu</strong></div>
                <div class="request-price"><span>Harga layanan</span><strong>{{ formatPrice(selectedPlan.price) }}</strong></div>
              </div>

              <div class="request-notice">
                <strong>Pengajuan bukan aktivasi layanan.</strong>
                <p>Operator MAGGORA akan memeriksa pengajuan. Harga yang belum ditetapkan akan dikonfirmasi sebelum pembayaran. Tidak ada pembayaran otomatis pada tahap ini.</p>
              </div>

              <label class="terms-option">
                <input v-model="termsAccepted" type="checkbox">
                <span>Saya menyetujui bahwa pengajuan akan diperiksa oleh operator MAGGORA dan belum merupakan konfirmasi aktivasi layanan.</span>
              </label>

              <p v-if="requestError" class="request-error" role="alert">{{ requestError }}</p>

              <div class="request-actions">
                <button type="button" :disabled="submittingRequest" class="modal-cancel" @click="closeRequest">Kembali</button>
                <button type="button" :disabled="!termsAccepted || submittingRequest" class="modal-submit" @click="submitRequest">
                  {{ submittingRequest ? 'Mengirim...' : 'Kirim Pengajuan' }}
                </button>
              </div>
            </div>
          </section>
        </div>
      </Transition>
    </Teleport>
  </main>
</template>

<style src="~/assets/css/package.css"></style>