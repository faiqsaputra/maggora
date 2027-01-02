<script setup lang="ts">
definePageMeta({
  middleware: ['auth', 'role'],
  role: 'restaurant',
})

interface Subscription {
  id: number
  subscription_code: string
  status: 'requested' | 'approved' | 'active' | 'rejected' | 'cancelled'
  payment_status: string
  daily_waste_kg: number | string
  weekly_waste_kg: number | string
  reserved_weekly_capacity_kg: number | string
  price_snapshot: number | null
  currency: string
  billing_period: string
  service_mode: string
  requested_at: string | null
  approved_at: string | null
  rejected_at: string | null
  cancelled_at: string | null
  review_notes: string | null
  plan_snapshot: {
    code: string
    name: string
    description: string
  } | null
  plan: {
    name: string
    code: string
  } | null
  host_site: {
    name: string
  } | null
  service_zone: {
    name: string
  } | null
}

const api = useApi()

const loading = ref(true)
const cancelling = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const subscription = ref<Subscription | null>(null)
const showCancelDialog = ref(false)

const planName = computed(() =>
  subscription.value?.plan_snapshot?.name ||
  subscription.value?.plan?.name ||
  'Paket MAGGORA'
)

const statusInfo = computed(() => {
  const status = subscription.value?.status

  const labels: Record<string, { title: string; description: string }> = {
    requested: {
      title: 'Menunggu persetujuan',
      description: 'Pengajuan telah diterima dan menunggu pemeriksaan operator MAGGORA.',
    },
    approved: {
      title: 'Pengajuan disetujui',
      description: 'Pengajuan telah disetujui. Ketentuan harga dan aktivasi layanan perlu diselesaikan.',
    },
    active: {
      title: 'Layanan aktif',
      description: 'Langganan telah aktif dan layanan dapat dijalankan sesuai ketentuan.',
    },
    rejected: {
      title: 'Pengajuan ditolak',
      description: 'Pengajuan belum dapat diterima oleh MAGGORA. Periksa catatan operator.',
    },
    cancelled: {
      title: 'Pengajuan dibatalkan',
      description: 'Pengajuan telah dibatalkan dan kapasitas yang dipesan telah dikembalikan.',
    },
  }

  return labels[status || ''] || {
    title: 'Belum tersedia',
    description: 'Status pengajuan belum dapat ditentukan.',
  }
})

const formatNumber = (value: number | string | null) =>
  value === null
    ? '—'
    : new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 2,
      }).format(Number(value))

const formatDate = (value: string | null) => {
  if (!value) return '—'

  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'long',
    timeStyle: 'short',
  }).format(new Date(value))
}

const formatPrice = (value: number | null) => {
  if (value === null) return 'Menunggu konfirmasi harga'

  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(value)
}

const statusClass = computed(() => {
  const classes: Record<string, string> = {
    requested: 'status-pending',
    approved: 'status-approved',
    active: 'status-active',
    rejected: 'status-rejected',
    cancelled: 'status-cancelled',
  }

  return classes[subscription.value?.status || ''] || 'status-pending'
})

// Ambil Pengajuan
const loadSubscription = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await api<{
      success: boolean
      subscription: Subscription | null
    }>('/api/restaurant/subscription')

    subscription.value = response.subscription
  } catch (error: any) {
    errorMessage.value =
      error.data?.message || 'Gagal mengambil status pengajuan.'
  } finally {
    loading.value = false
  }
}

// Batalkan Pengajuan
const cancelSubscription = async () => {
  if (!subscription.value) return

  cancelling.value = true
  errorMessage.value = ''

  try {
    const response = await api<any>(
      `/api/restaurant/subscription/${subscription.value.id}/cancel`,
      {
        method: 'POST',
      }
    )

    subscription.value = response.subscription
    successMessage.value = response.message
    showCancelDialog.value = false
  } catch (error: any) {
    errorMessage.value =
      error.data?.message || 'Pengajuan tidak dapat dibatalkan.'
  } finally {
    cancelling.value = false
  }
}

onMounted(loadSubscription)
</script>

<template>
  <main class="min-h-screen bg-[#FAF7F1] text-[#44354D]">
    <header class="border-b border-[#EAE4DC] bg-white">
      <div class="mx-auto flex h-[68px] max-w-5xl items-center justify-between px-5 sm:px-8">
        <NuxtLink to="/dashboard" class="text-xl font-extrabold tracking-tight">
          MAGGORA<span class="text-[#D98262]">.</span>
        </NuxtLink>

        <NuxtLink to="/dashboard" class="text-xs font-semibold text-[#766E79] sm:text-sm">
          ← Dashboard
        </NuxtLink>
      </div>
    </header>

    <div class="mx-auto max-w-5xl px-5 py-9 sm:px-8">
      <div class="mb-8">
        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#B8755F]">
          Layanan Restaurant
        </p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">
          Pengajuan paket.
        </h1>
        <p class="mt-2 text-sm leading-6 text-[#827984]">
          Pantau perkembangan permohonan layanan MAGGORA.
        </p>
      </div>

      <div v-if="loading" class="rounded-2xl border border-[#EAE4DC] bg-white p-12 text-center">
        <div class="mx-auto h-8 w-8 animate-spin rounded-full border-[3px] border-[#EAE4DC] border-t-[#44354D]"></div>
        <p class="mt-4 text-sm text-[#827984]">Mengambil status pengajuan...</p>
      </div>

      <div v-else-if="errorMessage" class="rounded-2xl border border-red-200 bg-white p-6">
        <p class="text-sm leading-6 text-red-700">{{ errorMessage }}</p>
        <button type="button" class="mt-4 rounded-xl bg-[#44354D] px-5 py-3 text-xs font-bold text-white" @click="loadSubscription">
          Coba lagi
        </button>
      </div>

      <div v-else-if="!subscription" class="rounded-2xl border border-[#EAE4DC] bg-white px-6 py-14 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F1EBF2] text-2xl">+</div>
        <h2 class="mt-5 text-lg font-bold">Belum ada pengajuan layanan.</h2>
        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#827984]">
          Pilih paket MAGGORA yang memenuhi kebutuhan dan kapasitas layanan usaha.
        </p>
        <NuxtLink to="/dashboard/packages" class="mt-6 inline-flex rounded-xl bg-[#44354D] px-6 py-3 text-xs font-bold text-white">
          Lihat katalog paket ↗
        </NuxtLink>
      </div>

      <template v-else>
        <section class="overflow-hidden rounded-[22px] bg-[#44354D] p-6 text-white sm:p-8">
          <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-start">
            <div>
              <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#D98262]">
                {{ subscription.subscription_code }}
              </p>
              <h2 class="mt-3 text-2xl font-bold">{{ planName }}</h2>
              <p class="mt-2 max-w-lg text-xs leading-6 text-white/65">
                {{ statusInfo.description }}
              </p>
            </div>

            <span class="w-fit rounded-full px-4 py-2 text-[10px] font-bold" :class="statusClass">
              {{ statusInfo.title }}
            </span>
          </div>
        </section>

        <div class="mt-6 grid gap-5 lg:grid-cols-[1.2fr_0.8fr]">
          <section class="rounded-2xl border border-[#EAE4DC] bg-white p-6">
            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#B8755F]">
              Detail pengajuan
            </p>

            <div class="mt-6 divide-y divide-[#F0EBE5]">
              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Paket layanan</span>
                <strong class="text-right text-xs">{{ planName }}</strong>
              </div>

              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Estimasi harian</span>
                <strong class="text-xs">{{ formatNumber(subscription.daily_waste_kg) }} kg</strong>
              </div>

              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Estimasi mingguan</span>
                <strong class="text-xs">{{ formatNumber(subscription.weekly_waste_kg) }} kg</strong>
              </div>

              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Kapasitas dialokasikan</span>
                <strong class="text-xs">{{ formatNumber(subscription.reserved_weekly_capacity_kg) }} kg/minggu</strong>
              </div>

              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Metode layanan</span>
                <strong class="text-right text-xs">{{ subscription.service_mode }}</strong>
              </div>

              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Harga</span>
                <strong class="text-right text-xs">{{ formatPrice(subscription.price_snapshot) }}</strong>
              </div>

              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Fasilitas Host</span>
                <strong class="text-right text-xs">{{ subscription.host_site?.name || '—' }}</strong>
              </div>

              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Zona layanan</span>
                <strong class="text-right text-xs">{{ subscription.service_zone?.name || '—' }}</strong>
              </div>

              <div class="flex justify-between gap-4 py-4">
                <span class="text-xs text-[#827984]">Tanggal pengajuan</span>
                <strong class="text-right text-xs">{{ formatDate(subscription.requested_at) }}</strong>
              </div>
            </div>
          </section>

          <aside class="space-y-5">
            <section class="rounded-2xl border border-[#EAE4DC] bg-white p-6">
              <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#B8755F]">
                Tahapan layanan
              </p>

              <div class="mt-6 space-y-5">
                <div class="flex gap-3">
                  <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-green-100 text-[10px] font-bold text-green-700">✓</span>
                  <div>
                    <p class="text-xs font-bold">Pengajuan diterima</p>
                    <p class="mt-1 text-[10px] text-[#827984]">{{ formatDate(subscription.requested_at) }}</p>
                  </div>
                </div>

                <div class="flex gap-3">
                  <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full" :class="['approved', 'active'].includes(subscription.status) ? 'bg-green-100 text-green-700' : 'bg-[#F1EBF2] text-[#66536C]'">
                    {{ ['approved', 'active'].includes(subscription.status) ? '✓' : '02' }}
                  </span>
                  <div>
                    <p class="text-xs font-bold">Pemeriksaan operator</p>
                    <p class="mt-1 text-[10px] text-[#827984]">
                      {{ subscription.approved_at ? formatDate(subscription.approved_at) : 'Menunggu persetujuan' }}
                    </p>
                  </div>
                </div>

                <div class="flex gap-3">
                  <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full" :class="subscription.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-[#F1EBF2] text-[#66536C]'">
                    {{ subscription.status === 'active' ? '✓' : '03' }}
                  </span>
                  <div>
                    <p class="text-xs font-bold">Aktivasi layanan</p>
                    <p class="mt-1 text-[10px] text-[#827984]">
                      {{ subscription.status === 'active' ? 'Layanan aktif' : 'Belum diaktifkan' }}
                    </p>
                  </div>
                </div>
              </div>
            </section>

            <section v-if="subscription.payment_status === 'not_configured'" class="rounded-2xl border border-[#F0E1D9] bg-[#FFF8F4] p-5">
              <p class="text-xs font-bold text-[#A65F4B]">Harga belum dikonfigurasi</p>
              <p class="mt-2 text-[11px] leading-5 text-[#827984]">
                Operator akan mengonfirmasi harga sebelum pembayaran. Tidak ada pembayaran yang diproses saat ini.
              </p>
            </section>

            <section v-if="subscription.review_notes" class="rounded-2xl border border-[#EAE4DC] bg-white p-5">
              <p class="text-xs font-bold">Catatan operator</p>
              <p class="mt-2 text-xs leading-6 text-[#827984]">
                {{ subscription.review_notes }}
              </p>
            </section>

            <button
              v-if="subscription.status === 'requested'"
              type="button"
              class="w-full rounded-xl border border-red-200 bg-white px-4 py-3 text-xs font-bold text-red-700 transition hover:bg-red-50"
              @click="showCancelDialog = true"
            >
              Batalkan pengajuan
            </button>
          </aside>
        </div>

        <div v-if="successMessage" class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4 text-xs text-green-800">
          {{ successMessage }}
        </div>
      </template>
    </div>

    <!-- Dialog Pembatalan -->
    <Teleport to="body">
      <div v-if="showCancelDialog" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 p-5" @click.self="showCancelDialog = false">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6">
          <h2 class="text-lg font-bold">Batalkan pengajuan?</h2>
          <p class="mt-2 text-xs leading-6 text-[#827984]">
            Pengajuan akan dibatalkan dan kapasitas yang telah dialokasikan akan dikembalikan kepada Host.
          </p>

          <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" class="rounded-xl border border-[#EAE4DC] px-4 py-3 text-xs font-bold" @click="showCancelDialog = false">
              Kembali
            </button>
            <button type="button" :disabled="cancelling" class="rounded-xl bg-red-700 px-4 py-3 text-xs font-bold text-white disabled:opacity-50" @click="cancelSubscription">
              {{ cancelling ? 'Membatalkan...' : 'Ya, batalkan' }}
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </main>
</template>

<style scoped>
.status-pending {
  background: #f9ece6;
  color: #a65f4b;
}

.status-approved {
  background: #eaf3ec;
  color: #497253;
}

.status-active {
  background: #eaf3ec;
  color: #397447;
}

.status-rejected {
  background: #fbe9e8;
  color: #a33e3e;
}

.status-cancelled {
  background: #f0edf0;
  color: #716875;
}
</style>