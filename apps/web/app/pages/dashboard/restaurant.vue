<script setup lang="ts">
import type { MaggoraUser } from '~/composables/useAuth'

// Hak Akses Restaurant
definePageMeta({
    middleware: ['auth', 'role'],
    role: 'restaurant'
})

interface RestaurantDashboardResponse {
    success: boolean
    message: string
    role: 'restaurant'
    user: Pick<MaggoraUser, 'id' | 'name' | 'email' | 'role'>
}

interface RestaurantProfile {
    id: number
    business_name: string
    business_type: string
    phone: string
    business_address: string
    pickup_address: string
    estimated_daily_waste_kg: number
}

interface ProfileResponse {
    success: boolean
    has_profile: boolean
    profile: RestaurantProfile | null
}

interface ToastMessage {
    type: 'success' | 'error' | 'info'
    title: string
    message: string
}

const api = useApi()
const auth = useAuth()
const route = useRoute()
const router = useRouter()

const dashboard = ref<RestaurantDashboardResponse | null>(null)
const profile = ref<RestaurantProfile | null>(null)

const loading = ref(true)
const refreshing = ref(false)
const dashboardError = ref('')
const profileError = ref('')

const showLogoutDialog = ref(false)
const loggingOut = ref(false)
const logoutError = ref('')

const toast = ref<ToastMessage | null>(null)

let toastTimer: ReturnType<typeof setTimeout> | undefined
let revealObserver: IntersectionObserver | undefined

// Format Angka
const formatNumber = (value: number | string | null | undefined) => {
    if (value === null || value === undefined || value === '') return '—'

    return new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 2
    }).format(Number(value))
}

// Jenis Usaha
const businessTypes: Record<string, string> = {
    restaurant: 'Restoran',
    catering: 'Katering',
    cafe: 'Kafe',
    warung: 'Warung makan',
    hotel: 'Hotel',
    umkm_kuliner: 'UMKM kuliner',
    lainnya: 'Lainnya'
}

const businessTypeLabel = computed(() => {
    if (!profile.value) return 'Belum diatur'

    return businessTypes[profile.value.business_type] || 'Lainnya'
})

// Status Profil
const profileComplete = computed(() => profile.value !== null)

const businessInitial = computed(() => {
    const name = profile.value?.business_name || dashboard.value?.user.name || 'M'

    return name.charAt(0).toUpperCase()
})

const pickupAddress = computed(() => {
    if (!profile.value) return 'Alamat belum tersedia'

    return profile.value.pickup_address || 'Alamat belum tersedia'
})

// Pesan Kesalahan
const getErrorStatus = (error: any): number | undefined => {
    return error.statusCode ||
        error.response?.status ||
        error.status
}

const getErrorMessage = (error: any, fallback: string) => {
    const status = getErrorStatus(error)

    if (status === 403) {
        return 'Akun ini tidak memiliki hak akses Restaurant. Hubungi pengelola MAGGORA.'
    }

    if (status === 401 || status === 419) {
        return 'Sesi telah berakhir. Silakan masuk kembali.'
    }

    if (status && status >= 500) {
        return 'Server MAGGORA sedang mengalami kendala. Coba beberapa saat lagi.'
    }

    if (!status) {
        return 'Tidak dapat terhubung ke server. Periksa koneksi internetmu.'
    }

    return error.data?.message || error.message || fallback
}

// Notifikasi
const showToast = (
    type: ToastMessage['type'],
    title: string,
    message: string
) => {
    if (toastTimer) clearTimeout(toastTimer)

    toast.value = {
        type,
        title,
        message
    }

    toastTimer = setTimeout(() => {
        toast.value = null
    }, 3500)
}

const closeToast = () => {
    if (toastTimer) clearTimeout(toastTimer)
    toast.value = null
}

// Muat Data Dashboard
const loadDashboard = async (showFeedback = false) => {
    loading.value = true
    dashboardError.value = ''
    profileError.value = ''

    const [dashboardResult, profileResult] = await Promise.allSettled([
        api<RestaurantDashboardResponse>('/api/restaurant/dashboard'),
        api<ProfileResponse>('/api/restaurant/profile')
    ])

    // Data Dashboard
    if (dashboardResult.status === 'fulfilled') {
        const response = dashboardResult.value

        if (
            !response.success ||
            response.role !== 'restaurant' ||
            response.user.role !== 'restaurant'
        ) {
            dashboardError.value = 'Respons dashboard tidak sesuai dengan identitas Restaurant.'
            dashboard.value = null
        } else {
            dashboard.value = response
        }
    } else {
        const status = getErrorStatus(dashboardResult.reason)

        if (status === 401 || status === 419) {
            auth.clearUser()

            await navigateTo('/login', {
                replace: true
            })

            loading.value = false
            return
        }

        dashboardError.value = getErrorMessage(
            dashboardResult.reason,
            'Dashboard Restaurant gagal dimuat.'
        )
    }

    // Data Profil
    if (profileResult.status === 'fulfilled') {
        const response = profileResult.value

        if (response.success) {
            profile.value = response.profile
        } else {
            profileError.value = 'Respons profil usaha tidak valid.'
        }
    } else {
        const status = getErrorStatus(profileResult.reason)

        if (status === 401 || status === 419) {
            auth.clearUser()

            await navigateTo('/login', {
                replace: true
            })

            loading.value = false
            return
        }

        profileError.value = getErrorMessage(
            profileResult.reason,
            'Profil usaha gagal dimuat.'
        )
    }

    loading.value = false

    if (showFeedback && !dashboardError.value && !profileError.value) {
        showToast('success', 'Data diperbarui', 'Informasi dashboard berhasil dimuat kembali.')
    }

    // Pesan dari Proses Profil
    const onboarding = route.query.onboarding

    if (
        onboarding === 'profil-selesai' ||
        onboarding === 'profil-diperbarui'
    ) {
        showToast(
            'success',
            onboarding === 'profil-selesai' ? 'Profil berhasil dilengkapi' : 'Profil berhasil diperbarui',
            onboarding === 'profil-selesai'
                ? 'Selanjutnya, periksa ketersediaan layanan di area usahamu.'
                : 'Informasi usaha terbaru sudah tersimpan.'
        )

        const query = { ...route.query }
        delete query.onboarding

        await router.replace({
            path: route.path,
            query
        })
    }
}

// Muat Ulang
const refreshDashboard = async () => {
    refreshing.value = true

    await loadDashboard(true)

    refreshing.value = false
}

// Animasi Saat Scroll
const initScrollAnimation = () => {
    const elements = document.querySelectorAll('.reveal')

    if (!('IntersectionObserver' in window)) {
        elements.forEach(element => element.classList.add('is-visible'))
        return
    }

    revealObserver?.disconnect()

    revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible')
                revealObserver?.unobserve(entry.target)
            }
        })
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -45px 0px'
    })

    elements.forEach(element => revealObserver?.observe(element))
}

// Logout
const openLogoutDialog = () => {
    logoutError.value = ''
    showLogoutDialog.value = true
}

const confirmLogout = async () => {
    if (loggingOut.value) return

    loggingOut.value = true
    logoutError.value = ''

    try {
        await auth.logout()

        if (import.meta.client) {
            sessionStorage.setItem(
                'maggora:flash',
                JSON.stringify({
                    type: 'success',
                    message: 'Kamu berhasil keluar dari MAGGORA.'
                })
            )
        }

        await navigateTo('/login', {
            replace: true
        })
    } catch (error: any) {
        logoutError.value = getErrorMessage(
            error,
            'Logout gagal. Periksa koneksi dan coba kembali.'
        )
    } finally {
        loggingOut.value = false
    }
}

// Siklus Komponen
onMounted(async () => {
    await loadDashboard()

    await nextTick()
    initScrollAnimation()
})

onBeforeUnmount(() => {
    if (toastTimer) clearTimeout(toastTimer)
    revealObserver?.disconnect()
})
</script>

<template>
    <main class="restaurant-page min-h-screen bg-[#FAF7F1] text-[#29232D]">

        <!-- Navigasi -->
        <header
            class="restaurant-header sticky top-0 z-40 border-b border-[#44354D]/10 bg-[#FAF7F1]/95 backdrop-blur-xl">
            <div class="mx-auto flex h-[76px] max-w-[1440px] items-center justify-between px-5 md:px-8 xl:px-12">
                <NuxtLink to="/dashboard/restaurant" class="flex items-center gap-3 no-underline">
                    <span
                        class="flex size-10 items-center justify-center rounded-xl bg-[#44354D] font-heading text-xl font-extrabold text-[#D98262]">
                        M
                    </span>

                    <span class="font-heading text-xl font-extrabold tracking-tight text-[#44354D]">
                        MAGGORA<span class="text-[#D98262]">.</span>
                    </span>
                </NuxtLink>

                <nav class="hidden items-center gap-8 lg:flex">
                    <a href="#beranda" class="nav-link">Beranda</a>
                    <a href="#ringkasan" class="nav-link">Ringkasan</a>
                    <a href="#layanan" class="nav-link">Layanan</a>
                    <NuxtLink to="/dashboard/profile" class="nav-link">Profil Usaha</NuxtLink>
                </nav>

                <div class="flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-bold text-[#44354D]">
                            {{ profile?.business_name || dashboard?.user.name || 'Restaurant' }}
                        </p>
                        <p class="text-[11px] text-[#78717C]">Akun Restaurant</p>
                    </div>

                    <button type="button" class="restaurant-button restaurant-button-secondary !px-3 !py-2.5"
                        aria-label="Keluar dari akun" @click="openLogoutDialog">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true">
                            <path d="M10 17l5-5-5-5m5 5H3m13-9h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-3"
                                stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                        <span class="hidden sm:inline">Keluar</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Konten -->
        <div class="mx-auto max-w-[1440px] px-5 pb-16 md:px-8 xl:px-12">

            <!-- Hero -->
            <section id="beranda"
                class="restaurant-hero relative mt-7 overflow-hidden rounded-[28px] bg-[#44354D] px-6 py-9 text-white md:mt-10 md:px-10 md:py-12 xl:px-14 xl:py-16">
                <div class="hero-decoration hero-decoration-one"></div>
                <div class="hero-decoration hero-decoration-two"></div>
                <div class="hero-decoration hero-decoration-three"></div>

                <div class="relative z-10 grid items-center gap-10 lg:grid-cols-[1.2fr_0.8fr]">

                    <div class="max-w-3xl">
                        <div
                            class="mb-7 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2">
                            <span class="size-2 rounded-full bg-[#D98262]"></span>
                            <span class="text-[10px] font-bold tracking-[1.8px] text-white/80">
                                MAGGOT COLONY SERVICE
                            </span>
                        </div>

                        <p class="text-xs font-semibold tracking-[2px] text-[#E4B19C]">
                            {{ profile?.business_name || 'RESTAURANT WORKSPACE' }}
                        </p>

                        <h1
                            class="mt-4 max-w-3xl font-heading text-4xl font-extrabold leading-[1.08] tracking-tight sm:text-5xl xl:text-6xl">
                            Dari sisa usaha,<br>
                            <span class="text-[#D98262]">tumbuhkan nilai.</span>
                        </h1>

                        <p class="mt-6 max-w-xl text-sm leading-7 text-white/70 md:text-base">
                            Kelola limbah organik melalui layanan penyewaan koloni maggot.
                            Pantau proses pengolahan dan lihat nilai yang dihasilkan dari setiap siklus.
                        </p>

                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <NuxtLink to="/dashboard/profile" class="restaurant-button restaurant-button-primary">
                                {{ profileComplete ? 'Perbarui Profil Usaha' : 'Lengkapi Profil Usaha' }}
                                <svg viewBox="0 0 24 24" fill="none" class="size-4" aria-hidden="true">
                                    <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </NuxtLink>

                            <a href="#ringkasan" class="restaurant-button restaurant-button-hero-secondary">
                                Lihat Ringkasan
                            </a>
                        </div>

                        <div
                            class="mt-9 flex flex-wrap items-center gap-x-6 gap-y-3 text-[11px] font-medium text-white/60">
                            <span class="flex items-center gap-2">
                                <span class="size-1.5 rounded-full bg-[#D98262]"></span>
                                Pengelolaan limbah terlacak
                            </span>
                            <span class="flex items-center gap-2">
                                <span class="size-1.5 rounded-full bg-[#D98262]"></span>
                                Koloni terhubung dengan Host
                            </span>
                        </div>
                    </div>

                    <!-- Kartu Hero -->
                    <div class="hero-feature-card relative mx-auto w-full max-w-[390px] lg:ml-auto">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold tracking-[1.7px] text-white/55">SIKLUS NILAI
                                MAGGORA</span>
                            <span
                                class="rounded-full bg-[#D98262]/15 px-3 py-1 text-[10px] font-bold text-[#F1B99F]">BSF
                                ECOSYSTEM</span>
                        </div>

                        <div class="my-7 flex items-center justify-center">
                            <div
                                class="relative flex size-44 items-center justify-center rounded-full border border-white/15">
                                <div class="absolute inset-3 rounded-full border border-dashed border-[#D98262]/60">
                                </div>
                                <div class="absolute inset-7 rounded-full bg-[#D98262]/10"></div>

                                <svg viewBox="0 0 120 120" fill="none" class="relative z-10 size-28">
                                    <path d="M60 17C47 35 35 47 35 66a25 25 0 0 0 50 0c0-19-12-31-25-49Z" fill="#D98262"
                                        fill-opacity=".16" stroke="#D98262" stroke-width="2" />
                                    <path d="M49 69c2 8 7 12 14 13" stroke="#F1B99F" stroke-width="2"
                                        stroke-linecap="round" />
                                    <path d="M60 42v-9m0 0-7 7m7-7 7 7" stroke="#F1B99F" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>

                                <span
                                    class="absolute -right-2 top-9 flex size-8 items-center justify-center rounded-full bg-[#D98262] text-sm text-[#44354D]">↗</span>
                                <span
                                    class="absolute -bottom-1 left-8 flex size-7 items-center justify-center rounded-full bg-white text-xs text-[#44354D]">✓</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <div class="rounded-xl bg-white/8 p-3 text-center">
                                <span class="block text-[9px] font-bold tracking-wider text-white/45">INPUT</span>
                                <span class="mt-2 block text-xs font-bold">Limbah</span>
                            </div>
                            <div class="rounded-xl bg-[#D98262]/20 p-3 text-center">
                                <span class="block text-[9px] font-bold tracking-wider text-[#EAB39A]">PROCESS</span>
                                <span class="mt-2 block text-xs font-bold">Koloni BSF</span>
                            </div>
                            <div class="rounded-xl bg-white/8 p-3 text-center">
                                <span class="block text-[9px] font-bold tracking-wider text-white/45">OUTPUT</span>
                                <span class="mt-2 block text-xs font-bold">Nilai baru</span>
                            </div>
                        </div>

                        <p class="mt-5 text-center text-[10px] leading-5 text-white/45">
                            Satu ekosistem untuk menghubungkan limbah, budidaya, dan pemanfaatan hasil.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Marquee -->
            <section
                class="marquee-shell reveal my-7 overflow-hidden rounded-2xl border-y border-[#44354D]/10 bg-white py-4"
                aria-label="Layanan MAGGORA">
                <div class="marquee-track">
                    <div class="marquee-content">
                        <span>SEWA KOLONI MAGGOT</span><i>✳</i>
                        <span>PENGELOLAAN LIMBAH ORGANIK</span><i>✳</i>
                        <span>PELACAKAN KOLONI</span><i>✳</i>
                        <span>HASIL BUDIDAYA</span><i>✳</i>
                        <span>DAMPAK TERUKUR</span><i>✳</i>
                    </div>
                    <div class="marquee-content" aria-hidden="true">
                        <span>SEWA KOLONI MAGGOT</span><i>✳</i>
                        <span>PENGELOLAAN LIMBAH ORGANIK</span><i>✳</i>
                        <span>PELACAKAN KOLONI</span><i>✳</i>
                        <span>HASIL BUDIDAYA</span><i>✳</i>
                        <span>DAMPAK TERUKUR</span><i>✳</i>
                    </div>
                </div>
            </section>

            <!-- Error Dashboard -->
            <section v-if="dashboardError" class="reveal mb-7 rounded-2xl border border-red-200 bg-red-50 p-5 md:p-6"
                role="alert">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="flex gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-lg font-bold text-red-700">!</span>
                        <div>
                            <h2 class="text-sm font-bold text-red-900">Dashboard tidak dapat dimuat</h2>
                            <p class="mt-1 text-xs leading-5 text-red-700">{{ dashboardError }}</p>
                        </div>
                    </div>

                    <button type="button" class="restaurant-button restaurant-button-primary !bg-[#44354D]"
                        :disabled="loading" @click="refreshDashboard">
                        Coba Lagi
                    </button>
                </div>
            </section>

            <!-- Konten Dashboard -->
            <template v-if="!loading && dashboard && !dashboardError">

                <!-- Judul Ringkasan -->
                <section id="ringkasan"
                    class="reveal mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <span class="section-eyebrow">OVERVIEW / RESTAURANT</span>
                        <h2 class="mt-2 font-heading text-2xl font-extrabold tracking-tight text-[#44354D] md:text-3xl">
                            Ringkasan usahamu<span class="text-[#D98262]">.</span>
                        </h2>
                        <p class="mt-2 text-sm text-[#78717C]">
                            Informasi layanan dan kebutuhan pengelolaan limbah.
                        </p>
                    </div>

                    <button type="button" class="restaurant-button restaurant-button-secondary !py-2.5"
                        :disabled="refreshing" @click="refreshDashboard">
                        <svg viewBox="0 0 24 24" fill="none" class="size-4" :class="{ 'animate-spin': refreshing }"
                            aria-hidden="true">
                            <path d="M20 11a8 8 0 0 0-14.9-3M4 4v4h4m-4 5a8 8 0 0 0 14.9 3M20 20v-4h-4"
                                stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                        Perbarui Data
                    </button>
                </section>

                <!-- Bento Grid -->
                <section class="bento-grid">

                    <!-- Profil Usaha -->
                    <article class="bento-card bento-profile reveal">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="section-eyebrow">01 / IDENTITAS USAHA</span>
                                <h3 class="mt-3 font-heading text-xl font-extrabold text-[#44354D]">
                                    {{ profile?.business_name || 'Lengkapi profil usahamu' }}
                                </h3>
                                <p class="mt-1 text-xs text-[#78717C]">
                                    {{ profile ? businessTypeLabel : 'Profil dibutuhkan sebelum memilih layanan.' }}
                                </p>
                            </div>

                            <span
                                class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#EEE9F0] font-heading text-lg font-extrabold text-[#44354D]">
                                {{ businessInitial }}
                            </span>
                        </div>

                        <div v-if="profileError" class="mt-6 rounded-xl bg-red-50 p-4 text-xs leading-5 text-red-700">
                            {{ profileError }}
                            <button type="button" class="mt-2 block font-bold underline" @click="refreshDashboard">
                                Muat ulang profil
                            </button>
                        </div>

                        <template v-else>
                            <div class="mt-7 grid gap-4 sm:grid-cols-2">
                                <div class="rounded-xl bg-[#FAF7F1] p-4">
                                    <span class="text-[10px] font-bold tracking-wider text-[#78717C]">NOMOR
                                        KONTAK</span>
                                    <p class="mt-2 break-all text-sm font-semibold text-[#44354D]">
                                        {{ profile?.phone || 'Belum tersedia' }}
                                    </p>
                                </div>

                                <div class="rounded-xl bg-[#FAF7F1] p-4">
                                    <span class="text-[10px] font-bold tracking-wider text-[#78717C]">JENIS USAHA</span>
                                    <p class="mt-2 text-sm font-semibold text-[#44354D]">
                                        {{ businessTypeLabel }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-start justify-between gap-3">
                                <div class="max-w-md">
                                    <span class="text-[10px] font-bold tracking-wider text-[#78717C]">ALAMAT
                                        USAHA</span>
                                    <p class="mt-1 text-xs leading-6 text-[#5D5661]">
                                        {{ profile?.business_address || 'Alamat belum dilengkapi.' }}
                                    </p>
                                </div>

                                <NuxtLink to="/dashboard/profile"
                                    class="text-xs font-bold text-[#A85E4C] transition hover:text-[#44354D]">
                                    {{ profile ? 'Edit Profil ↗' : 'Lengkapi ↗' }}
                                </NuxtLink>
                            </div>
                        </template>
                    </article>

                    <!-- Status Layanan -->
                    <article class="bento-card bento-service reveal">
                        <span class="section-eyebrow">02 / LAYANAN KOLONI</span>

                        <div class="mt-5 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-heading text-2xl font-extrabold text-[#44354D]">
                                    {{ profileComplete ? 'Siap dilanjutkan' : 'Persiapan' }}
                                </p>
                                <p class="mt-2 text-xs leading-5 text-[#78717C]">
                                    {{ profileComplete ? 'Profil usaha sudah tersedia.' : 'Lengkapi data usaha untuk memulai.' }}
                                </p>
                            </div>

                            <span
                                class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-[#EEE9F0] text-xl text-[#44354D]">
                                ↗
                            </span>
                        </div>

                        <div class="mt-6 border-t border-[#44354D]/10 pt-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-[#78717C]">Status langganan</span>
                                <span class="font-bold text-[#A85E4C]">Belum terhubung</span>
                            </div>
                            <p class="mt-2 text-[11px] leading-5 text-[#78717C]">
                                Data paket dan langganan akan tampil setelah modul penyewaan tersedia.
                            </p>
                        </div>
                    </article>

                    <!-- Estimasi Limbah -->
                    <article class="bento-card bento-waste reveal">
                        <span class="section-eyebrow">03 / KEBUTUHAN LIMBAH</span>

                        <div class="mt-5 flex items-end gap-2">
                            <span class="font-heading text-4xl font-extrabold tracking-tight text-[#44354D]">
                                {{ profile ? formatNumber(profile.estimated_daily_waste_kg) : '—' }}
                            </span>
                            <span class="pb-1 text-sm font-semibold text-[#78717C]">kg / hari</span>
                        </div>

                        <p class="mt-3 text-xs leading-5 text-[#78717C]">
                            Estimasi produksi limbah organik dari usahamu.
                        </p>

                        <div class="mt-6 flex items-center justify-between border-t border-[#44354D]/10 pt-4">
                            <span class="text-[10px] font-bold tracking-wider text-[#78717C]">DATA PROFIL</span>
                            <span :class="profile ? 'text-green-700' : 'text-[#A85E4C]'" class="text-xs font-bold">
                                {{ profile ? 'Tercatat' : 'Belum tersedia' }}
                            </span>
                        </div>
                    </article>

                    <!-- Lokasi Penjemputan -->
                    <article class="bento-card bento-location reveal">
                        <span class="section-eyebrow">04 / LOKASI OPERASIONAL</span>

                        <div
                            class="mt-5 flex size-11 items-center justify-center rounded-xl bg-[#F3E4DC] text-xl text-[#A85E4C]">
                            ⌖
                        </div>

                        <h3 class="mt-4 font-heading text-lg font-bold text-[#44354D]">
                            Lokasi Penjemputan
                        </h3>

                        <p class="mt-2 text-xs leading-6 text-[#78717C]">
                            {{ pickupAddress }}
                        </p>

                        <NuxtLink to="/dashboard/profile"
                            class="mt-5 inline-flex text-xs font-bold text-[#A85E4C] transition hover:text-[#44354D]">
                            {{ profile ? 'Perbarui lokasi ↗' : 'Atur lokasi ↗' }}
                        </NuxtLink>
                    </article>

                    <!-- Koloni -->
                    <article class="bento-card bento-colony reveal">
                        <div class="flex items-center justify-between gap-3">
                            <span class="section-eyebrow">05 / KOLONI SAYA</span>
                            <span
                                class="rounded-full bg-[#EEE9F0] px-3 py-1 text-[9px] font-bold tracking-wider text-[#44354D]">
                                TAHAP BERIKUTNYA
                            </span>
                        </div>

                        <div class="mt-6 flex items-center gap-4">
                            <div
                                class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-[#44354D] text-2xl text-[#D98262]">
                                ✳
                            </div>

                            <div>
                                <h3 class="font-heading text-lg font-bold text-[#44354D]">
                                    Koloni maggotmu
                                </h3>
                                <p class="mt-1 text-xs text-[#78717C]">
                                    Belum ada data koloni yang terhubung.
                                </p>
                            </div>
                        </div>

                        <div class="mt-6 border-t border-[#44354D]/10 pt-4">
                            <p class="text-xs leading-6 text-[#78717C]">
                                Setelah memilih paket, sistem akan membuat identitas koloni dan menghubungkannya dengan
                                Host.
                            </p>
                        </div>
                    </article>
                </section>

                <!-- Langkah Berikutnya -->
                <section id="layanan" class="reveal mt-8 grid gap-6 lg:grid-cols-[1fr_0.75fr]">

                    <article class="next-step-card rounded-[24px] bg-[#44354D] p-6 text-white md:p-8">
                        <span class="text-[10px] font-bold tracking-[1.8px] text-[#E4B19C]">
                            LANGKAH BERIKUTNYA
                        </span>

                        <h2 class="mt-4 max-w-lg font-heading text-2xl font-extrabold leading-tight md:text-3xl">
                            Pastikan layanan MAGGORA tersedia di area usahamu.
                        </h2>

                        <p class="mt-3 max-w-lg text-sm leading-6 text-white/65">
                            Setelah profil lengkap, tahap berikutnya adalah pemeriksaan zona layanan. Kamu kemudian
                            dapat melihat paket sesuai kapasitas dan area operasional.
                        </p>

                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            <NuxtLink :to="profileComplete ? '/dashboard/service-area' : '/dashboard/profile'"
                                class="restaurant-button restaurant-button-primary">
                                {{ profileComplete ? 'Periksa Jangkauan Layanan' : 'Lengkapi Profil Dahulu' }}
                                <span>↗</span>
                            </NuxtLink>

                            <NuxtLink to="/dashboard/profile"
                                class="text-xs font-semibold text-white/70 transition hover:text-white">
                                Periksa profil ↗
                            </NuxtLink>
                        </div>
                    </article>

                    <article class="rounded-[24px] border border-[#44354D]/10 bg-white p-6 md:p-8">
                        <span class="section-eyebrow">CARA KERJA MAGGORA</span>

                        <div class="mt-6 space-y-5">
                            <div class="flex gap-4">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#EEE9F0] text-xs font-extrabold text-[#44354D]">01</span>
                                <div>
                                    <h3 class="text-sm font-bold text-[#44354D]">Pilih paket koloni</h3>
                                    <p class="mt-1 text-xs leading-5 text-[#78717C]">Tentukan layanan sesuai kebutuhan
                                        limbah usaha.</p>
                                </div>
                            </div>

                            <div class="flex gap-4">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#F3E4DC] text-xs font-extrabold text-[#A85E4C]">02</span>
                                <div>
                                    <h3 class="text-sm font-bold text-[#44354D]">Kelola limbah organik</h3>
                                    <p class="mt-1 text-xs leading-5 text-[#78717C]">Laporkan, pilah, dan ikuti proses
                                        penjemputan.</p>
                                </div>
                            </div>

                            <div class="flex gap-4">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#EEE9F0] text-xs font-extrabold text-[#44354D]">03</span>
                                <div>
                                    <h3 class="text-sm font-bold text-[#44354D]">Pantau hasil budidaya</h3>
                                    <p class="mt-1 text-xs leading-5 text-[#78717C]">Lacak koloni, hasil olahan, dan
                                        dampaknya.</p>
                                </div>
                            </div>
                        </div>
                    </article>
                </section>

            </template>

            <!-- Memuat Dashboard -->
            <section v-else-if="loading" class="flex min-h-72 items-center justify-center">
                <div class="text-center">
                    <span
                        class="mx-auto block size-8 animate-spin rounded-full border-2 border-[#44354D]/15 border-t-[#44354D]"></span>
                    <p class="mt-4 text-sm font-medium text-[#78717C]">Menyiapkan ruang kerjamu...</p>
                </div>
            </section>

            <!-- Footer -->
            <footer
                class="mt-12 flex flex-col justify-between gap-3 border-t border-[#44354D]/10 py-6 text-[10px] font-medium tracking-wider text-[#78717C] sm:flex-row">
                <span>MAGGORA © 2027</span>
                <span>FROM ORGANIC WASTE TO SHARED VALUE.</span>
            </footer>
        </div>

        <!-- Toast -->
        <Transition name="toast">
            <div v-if="toast" class="toast-container fixed right-5 top-24 z-[80] w-[calc(100%-40px)] max-w-sm"
                role="status" aria-live="polite">
                <div
                    class="overflow-hidden rounded-2xl border border-[#44354D]/10 bg-white shadow-2xl shadow-[#44354D]/15">
                    <div class="flex items-start gap-3 p-4">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl text-sm font-bold"
                            :class="{
                                'bg-green-100 text-green-700': toast.type === 'success',
                                'bg-red-100 text-red-700': toast.type === 'error',
                                'bg-[#EEE9F0] text-[#44354D]': toast.type === 'info'
                            }">
                            {{ toast.type === 'success' ? '✓' : toast.type === 'error' ? '!' : 'i' }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-bold text-[#44354D]">{{ toast.title }}</h3>
                            <p class="mt-1 text-xs leading-5 text-[#78717C]">{{ toast.message }}</p>
                        </div>

                        <button type="button"
                            class="rounded-lg px-2 py-1 text-lg leading-none text-[#78717C] transition hover:bg-[#FAF7F1] hover:text-[#44354D]"
                            aria-label="Tutup notifikasi" @click="closeToast">
                            ×
                        </button>
                    </div>

                    <div class="toast-progress h-1 bg-[#D98262]"></div>
                </div>
            </div>
        </Transition>

        <!-- Konfirmasi Logout -->
        <Transition name="dialog">
            <div v-if="showLogoutDialog"
                class="fixed inset-0 z-[90] flex items-center justify-center bg-[#251E2B]/55 px-5 py-8 backdrop-blur-sm"
                @keydown.esc="showLogoutDialog = false" @click.self="showLogoutDialog = false">
                <section class="w-full max-w-md rounded-[24px] bg-white p-6 shadow-2xl md:p-8" role="dialog"
                    aria-modal="true" aria-labelledby="logout-title">

                    <div
                        class="flex size-12 items-center justify-center rounded-2xl bg-[#F3E4DC] text-xl text-[#A85E4C]">
                        ↗
                    </div>

                    <h2 id="logout-title" class="mt-5 font-heading text-xl font-extrabold text-[#44354D]">
                        Keluar dari MAGGORA?
                    </h2>

                    <p class="mt-2 text-sm leading-6 text-[#78717C]">
                        Sesi akunmu akan diakhiri. Kamu perlu masuk kembali untuk mengakses data usaha dan layanan
                        koloni.
                    </p>

                    <div v-if="logoutError"
                        class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-xs leading-5 text-red-700"
                        role="alert">
                        {{ logoutError }}
                    </div>

                    <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" :disabled="loggingOut"
                            class="restaurant-button restaurant-button-secondary" @click="showLogoutDialog = false">
                            Tetap di sini
                        </button>

                        <button type="button" :disabled="loggingOut" class="restaurant-button restaurant-button-danger"
                            @click="confirmLogout">
                            {{ loggingOut ? 'Mengakhiri sesi...' : 'Ya, keluar' }}
                        </button>
                    </div>
                </section>
            </div>
        </Transition>

    </main>
</template>

<style scoped>
.restaurant-page {
    --warna-utama: #44354D;
    --warna-aksen: #D98262;
    --warna-aksen-gelap: #A85E4C;
    --warna-teks: #29232D;
    --warna-muted: #78717C;
    --warna-batas: rgba(68, 53, 77, 0.11);
    font-family: var(--font-body);
}

.restaurant-page :deep(a),
.restaurant-page button {
    -webkit-tap-highlight-color: transparent;
}

.nav-link {
    color: #78717C;
    font-size: 12px;
    font-weight: 600;
    transition: color 220ms ease;
}

.nav-link:hover {
    color: #44354D;
}

.restaurant-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 44px;
    padding: 12px 19px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 700;
    transition:
        transform 380ms cubic-bezier(0.34, 1.56, 0.64, 1),
        box-shadow 300ms ease,
        background-color 220ms ease,
        border-color 220ms ease,
        color 220ms ease;
}

.restaurant-button:hover:not(:disabled) {
    transform: translateY(-2px) scale(1.015);
}

.restaurant-button:active:not(:disabled) {
    transform: translateY(1px) scale(0.97);
}

.restaurant-button:focus-visible {
    outline: 3px solid rgba(217, 130, 98, 0.55);
    outline-offset: 3px;
}

.restaurant-button:disabled {
    cursor: not-allowed;
}

.restaurant-button-primary {
    background: #D98262;
    color: #251E2B;
    box-shadow: 0 8px 20px rgba(217, 130, 98, 0.16);
}

.restaurant-button-primary:hover:not(:disabled) {
    background: #E69A7A;
    box-shadow: 0 12px 24px rgba(217, 130, 98, 0.24);
}

.restaurant-button-secondary {
    border: 1px solid rgba(68, 53, 77, 0.16);
    background: white;
    color: #44354D;
}

.restaurant-button-secondary:hover:not(:disabled) {
    border-color: #44354D;
    background: #EEE9F0;
}

.restaurant-button-hero-secondary {
    border: 1px solid rgba(255, 255, 255, 0.3);
    background: transparent;
    color: white;
}

.restaurant-button-hero-secondary:hover {
    border-color: white;
    background: rgba(255, 255, 255, 0.1);
}

.restaurant-button-disabled {
    background: rgba(255, 255, 255, 0.12);
    color: rgba(255, 255, 255, 0.48);
}

.restaurant-button-danger {
    background: #9F3D3D;
    color: white;
}

.restaurant-button-danger:hover:not(:disabled) {
    background: #842F2F;
}

.restaurant-hero {
    min-height: 510px;
    isolation: isolate;
}

.hero-decoration {
    position: absolute;
    z-index: -1;
    pointer-events: none;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 9999px;
}

.hero-decoration-one {
    width: 530px;
    height: 530px;
    top: -290px;
    right: -100px;
}

.hero-decoration-two {
    width: 380px;
    height: 380px;
    top: -215px;
    right: -25px;
    border-color: rgba(217, 130, 98, 0.18);
}

.hero-decoration-three {
    width: 210px;
    height: 210px;
    bottom: -150px;
    left: 36%;
    border-color: rgba(255, 255, 255, 0.1);
}

.hero-feature-card {
    padding: 24px;
    border: 1px solid rgba(255, 255, 255, 0.13);
    border-radius: 24px;
    background: rgba(255, 255, 255, 0.065);
    box-shadow: 0 24px 60px rgba(20, 14, 25, 0.13);
    backdrop-filter: blur(12px);
}

.marquee-shell {
    mask-image: linear-gradient(to right, transparent, black 8%, black 92%, transparent);
}

.marquee-track {
    display: flex;
    width: max-content;
    animation: marquee 32s linear infinite;
}

.marquee-shell:hover .marquee-track {
    animation-play-state: paused;
}

.marquee-content {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    gap: 34px;
    padding-right: 34px;
    white-space: nowrap;
}

.marquee-content span {
    color: #44354D;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.7px;
}

.marquee-content i {
    color: #D98262;
    font-size: 15px;
    font-style: normal;
}

@keyframes marquee {
    from {
        transform: translateX(0);
    }

    to {
        transform: translateX(-50%);
    }
}

.section-eyebrow {
    color: #A85E4C;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.55px;
}

.bento-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 16px;
}

.bento-card {
    min-width: 0;
    overflow: hidden;
    border: 1px solid rgba(68, 53, 77, 0.1);
    border-radius: 22px;
    background: white;
    padding: 23px;
    transition:
        transform 350ms cubic-bezier(0.2, 0.8, 0.2, 1),
        box-shadow 300ms ease,
        border-color 300ms ease;
}

.bento-card:hover {
    transform: translateY(-3px);
    border-color: rgba(217, 130, 98, 0.42);
    box-shadow: 0 15px 36px rgba(68, 53, 77, 0.055);
}

.bento-profile {
    grid-column: span 7;
    grid-row: span 2;
}

.bento-service {
    grid-column: span 5;
}

.bento-waste {
    grid-column: span 4;
}

.bento-location {
    grid-column: span 4;
}

.bento-colony {
    grid-column: span 4;
}

.reveal {
    opacity: 0;
    transform: translateY(22px);
    transition:
        opacity 650ms ease,
        transform 700ms cubic-bezier(0.2, 0.8, 0.2, 1);
}

.reveal.is-visible {
    opacity: 1;
    transform: translateY(0);
}

.reveal.is-visible:nth-child(2) {
    transition-delay: 80ms;
}

.reveal.is-visible:nth-child(3) {
    transition-delay: 130ms;
}

.toast-enter-active,
.toast-leave-active {
    transition:
        opacity 260ms ease,
        transform 340ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

.toast-enter-from,
.toast-leave-to {
    opacity: 0;
    transform: translateY(-14px) scale(0.96);
}

.toast-progress {
    transform-origin: left;
    animation: toast-progress 3.5s linear forwards;
}

@keyframes toast-progress {
    from {
        transform: scaleX(1);
    }

    to {
        transform: scaleX(0);
    }
}

.dialog-enter-active,
.dialog-leave-active {
    transition: opacity 200ms ease;
}

.dialog-enter-active section,
.dialog-leave-active section {
    transition: transform 280ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

.dialog-enter-from,
.dialog-leave-to {
    opacity: 0;
}

.dialog-enter-from section,
.dialog-leave-to section {
    transform: translateY(15px) scale(0.97);
}

@media (max-width: 1023px) {
    .restaurant-hero {
        min-height: auto;
    }

    .bento-profile {
        grid-column: span 7;
    }

    .bento-service {
        grid-column: span 5;
    }

    .bento-waste,
    .bento-location,
    .bento-colony {
        grid-column: span 4;
    }
}

@media (max-width: 767px) {
    .restaurant-hero {
        border-radius: 22px;
    }

    .hero-feature-card {
        padding: 18px;
    }

    .bento-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .bento-profile {
        grid-column: span 2;
        grid-row: auto;
    }

    .bento-service {
        grid-column: span 2;
    }

    .bento-waste,
    .bento-location,
    .bento-colony {
        grid-column: span 1;
    }

    .bento-card {
        padding: 17px;
        border-radius: 18px;
    }
}

@media (max-width: 480px) {
    .bento-grid {
        grid-template-columns: 1fr;
    }

    .bento-profile,
    .bento-service,
    .bento-waste,
    .bento-location,
    .bento-colony {
        grid-column: span 1;
    }

    .restaurant-button {
        min-height: 42px;
        padding: 11px 14px;
        font-size: 11px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .marquee-track {
        animation: none;
    }

    .reveal,
    .restaurant-button,
    .bento-card,
    .toast-enter-active,
    .toast-leave-active {
        transition: none;
        transform: none;
    }

    .reveal {
        opacity: 1;
    }

    .toast-progress {
        animation: none;
    }
}
</style>