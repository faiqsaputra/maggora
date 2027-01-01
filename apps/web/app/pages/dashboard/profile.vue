<script setup lang="ts">
import type { UserRole } from '~/composables/useAuth'

// Hak Akses Restaurant
definePageMeta({
    middleware: ['auth', 'role'],
    role: 'restaurant'
})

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

const api = useApi()
const auth = useAuth()

const loading = ref(true)
const saving = ref(false)
const hasProfile = ref(false)
const sameAddress = ref(true)

const errorMessage = ref('')
const successMessage = ref('')

const fieldErrors = reactive<Record<string, string>>({})

const form = reactive({
    business_name: '',
    business_type: 'restaurant',
    phone: '',
    business_address: '',
    pickup_address: '',
    estimated_daily_waste_kg: null as number | null
})

// Pilihan Jenis Usaha
const businessTypes = [
    { value: 'restaurant', label: 'Restoran', description: 'Rumah makan dan restoran' },
    { value: 'catering', label: 'Katering', description: 'Penyedia makanan' },
    { value: 'cafe', label: 'Kafe', description: 'Kedai kopi dan minuman' },
    { value: 'warung', label: 'Warung makan', description: 'Warung dan usaha kecil' },
    { value: 'hotel', label: 'Hotel', description: 'Hotel dan penginapan' },
    { value: 'umkm_kuliner', label: 'UMKM kuliner', description: 'Usaha kuliner lainnya' },
    { value: 'lainnya', label: 'Lainnya', description: 'Kategori usaha lainnya' }
]

// Ringkasan Formulir
const wastePreview = computed(() => {
    const value = Number(form.estimated_daily_waste_kg)

    if (!value || value <= 0) return 'Belum diisi'

    return `${new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 2
    }).format(value)} kg/hari`
})

const businessTypeLabel = computed(() => {
    return businessTypes.find(
        item => item.value === form.business_type
    )?.label || 'Belum dipilih'
})

// Samakan Alamat
watch(sameAddress, (value) => {
    if (value) {
        form.pickup_address = form.business_address
    }
})

watch(() => form.business_address, (value) => {
    if (sameAddress.value) {
        form.pickup_address = value
    }
})

// Bersihkan Kesalahan Field
const clearFieldError = (field: string) => {
    delete fieldErrors[field]
    errorMessage.value = ''
}

// Ambil Pesan Kesalahan
const handleError = (error: any) => {
    const errors = error.data?.errors as Record<string, string[]> | undefined

    if (errors) {
        Object.entries(errors).forEach(([field, messages]) => {
            fieldErrors[field] = messages[0] || 'Input tidak valid.'
        })

        errorMessage.value = 'Periksa kembali informasi yang kamu masukkan.'
        return
    }

    errorMessage.value =
        error.data?.message ||
        error.message ||
        'Terjadi kesalahan. Silakan coba kembali.'
}

// Ambil Profil
const fetchProfile = async () => {
    loading.value = true
    errorMessage.value = ''

    try {
        const response = await api<ProfileResponse>(
            '/api/restaurant/profile'
        )

        hasProfile.value = response.has_profile

        if (response.profile) {
            const profile = response.profile

            // Hindari perubahan alamat otomatis saat memuat data
            sameAddress.value = false

            form.business_name = profile.business_name
            form.business_type = profile.business_type
            form.phone = profile.phone
            form.business_address = profile.business_address
            form.pickup_address = profile.pickup_address
            form.estimated_daily_waste_kg = Number(
                profile.estimated_daily_waste_kg
            )

            sameAddress.value =
                profile.business_address === profile.pickup_address
        }
    } catch (error: any) {
        const status =
            error.statusCode ||
            error.response?.status ||
            error.status

        if (status === 401 || status === 419) {
            auth.clearUser()

            await navigateTo('/login', {
                replace: true
            })

            return
        }

        errorMessage.value = 'Profil usaha gagal dimuat.'
    } finally {
        loading.value = false
    }
}

// Simpan Profil
const saveProfile = async () => {
    if (saving.value) return

    saving.value = true
    errorMessage.value = ''
    successMessage.value = ''

    Object.keys(fieldErrors).forEach((field) => {
        delete fieldErrors[field]
    })

    // Identifikasi penyimpanan pertama
    const isFirstSave = !hasProfile.value

    try {
        if (sameAddress.value) {
            form.pickup_address = form.business_address
        }

        const response = await api<ProfileResponse>(
            '/api/restaurant/profile',
            {
                method: 'PUT',
                body: form
            }
        )

        hasProfile.value = response.has_profile

        await navigateTo({
            path: '/dashboard/restaurant',
            query: {
                onboarding: isFirstSave
                    ? 'profil-selesai'
                    : 'profil-diperbarui'
            }
        }, {
            replace: true
        })

        return
        // Pembaruan profil
        successMessage.value = 'Perubahan profil berhasil disimpan.'
    } catch (error: any) {
        const status =
            error.statusCode ||
            error.response?.status ||
            error.status

        if (status === 401 || status === 419) {
            auth.clearUser()

            await navigateTo('/login', {
                replace: true
            })

            return
        }

        if (status === 403) {
            errorMessage.value = 'Kamu tidak memiliki akses untuk mengubah profil ini.'
            return
        }

        handleError(error)
    } finally {
        saving.value = false
    }
}

// Muat Profil
onMounted(() => {
    fetchProfile()
})
</script>

<template>
    <main class="min-h-screen bg-[#FAF7F1] text-text">

        <!-- Navigasi -->
        <header class="sticky top-0 z-30 border-b border-border bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 md:px-8">
                <NuxtLink to="/dashboard/restaurant" class="flex items-center gap-3 no-underline">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-primary text-accent">
                        <span class="font-heading text-xl font-extrabold">M</span>
                    </span>

                    <span class="font-heading text-lg font-extrabold tracking-tight text-primary">
                        MAGGORA<span class="text-accent">.</span>
                    </span>
                </NuxtLink>

                <div class="flex items-center gap-4">
                    <span class="hidden text-xs font-medium text-muted sm:block">
                        {{ auth.user.value?.name }}
                    </span>

                    <NuxtLink to="/dashboard/restaurant"
                        class="rounded-lg border border-border px-4 py-2 text-xs font-semibold text-muted transition hover:border-primary hover:text-primary">
                        Dashboard
                    </NuxtLink>
                </div>
            </div>
        </header>

        <div class="mx-auto max-w-7xl px-5 py-9 md:px-8 md:py-12">

            <!-- Pengantar -->
            <section class="mb-9">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-muted">
                    <NuxtLink to="/dashboard/restaurant" class="transition hover:text-primary">
                        Dashboard
                    </NuxtLink>
                    <span>/</span>
                    <span class="text-primary">Profil Usaha</span>
                </div>

                <div class="mt-7 flex flex-col justify-between gap-5 md:flex-row md:items-end">
                    <div class="max-w-2xl">
                        <span
                            class="inline-flex items-center gap-2 rounded-full bg-accent-light px-3 py-1.5 text-[10px] font-extrabold tracking-wider text-accent-dark">
                            <span class="size-1.5 rounded-full bg-accent"></span>
                            LANGKAH 01 · PERSIAPAN LAYANAN
                        </span>

                        <h1 class="mt-4 font-heading text-3xl font-extrabold tracking-tight text-primary md:text-4xl">
                            {{ hasProfile ? 'Informasi Usaha' : 'Kenali Usahamu' }}<span class="text-accent">.</span>
                        </h1>

                        <p class="mt-3 max-w-xl text-sm leading-7 text-muted">
                            Ceritakan sedikit tentang usahamu. Informasi ini membantu MAGGORA
                            memahami kebutuhan pengolahan limbah dan menyiapkan layanan koloni.
                        </p>
                    </div>

                    <div class="rounded-xl border border-border bg-white px-5 py-3">
                        <span class="block text-[10px] font-bold tracking-wider text-muted">
                            STATUS PROFIL
                        </span>

                        <span class="mt-1 flex items-center gap-2 text-xs font-bold text-primary">
                            <span :class="hasProfile ? 'bg-green-500' : 'bg-accent'" class="size-2 rounded-full"></span>
                            {{ hasProfile ? 'Sudah dilengkapi' : 'Belum dilengkapi' }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Progres -->
            <section class="mb-9 rounded-2xl border border-border bg-white p-5 md:p-7">
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h2 class="font-heading text-sm font-bold text-primary">Persiapan layanan MAGGORA</h2>
                        <p class="mt-1 text-xs text-muted">Ikuti tiga langkah sederhana untuk memulai.</p>
                    </div>

                    <span class="text-xs font-bold text-accent-dark">01 / 03</span>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-bold text-white">1</span>
                            <span class="hidden text-xs font-bold text-primary sm:block">Profil Usaha</span>
                        </div>
                        <div class="mt-3 h-1.5 rounded-full bg-accent"></div>
                        <span class="mt-2 block text-[10px] font-semibold text-accent-dark">Sedang dikerjakan</span>
                    </div>

                    <div>
                        <div class="flex items-center gap-2">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#EEE9F0] text-xs font-bold text-primary">2</span>
                            <span class="hidden text-xs font-bold text-muted sm:block">Cek Area Layanan</span>
                        </div>
                        <div class="mt-3 h-1.5 rounded-full bg-[#EEE9F0]"></div>
                        <span class="mt-2 block text-[10px] font-medium text-muted">Berikutnya</span>
                    </div>

                    <div>
                        <div class="flex items-center gap-2">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#EEE9F0] text-xs font-bold text-primary">3</span>
                            <span class="hidden text-xs font-bold text-muted sm:block">Pilih Paket Koloni</span>
                        </div>
                        <div class="mt-3 h-1.5 rounded-full bg-[#EEE9F0]"></div>
                        <span class="mt-2 block text-[10px] font-medium text-muted">Berikutnya</span>
                    </div>
                </div>
            </section>

            <!-- Memuat -->
            <div v-if="loading"
                class="flex min-h-80 items-center justify-center rounded-2xl border border-border bg-white">
                <div class="text-center">
                    <span
                        class="mx-auto block size-8 animate-spin rounded-full border-2 border-border border-t-primary"></span>
                    <p class="mt-4 text-sm font-medium text-muted">Menyiapkan informasi usahamu...</p>
                </div>
            </div>

            <form v-else class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_310px]"
                @submit.prevent="saveProfile">

                <!-- Formulir -->
                <div class="space-y-6">

                    <!-- Identitas Usaha -->
                    <section class="rounded-2xl border border-border bg-white p-5 md:p-8">
                        <div class="mb-7 flex items-start gap-4">
                            <span
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-light font-heading text-sm font-extrabold text-primary">
                                01
                            </span>

                            <div>
                                <h2 class="font-heading text-lg font-bold text-primary">Identitas usaha</h2>
                                <p class="mt-1 text-xs leading-5 text-muted">
                                    Informasi dasar bisnis yang menggunakan layanan MAGGORA.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-5">
                            <div>
                                <label for="business_name" class="mb-2 block text-sm font-semibold">
                                    Nama usaha <span class="text-accent">*</span>
                                </label>

                                <input id="business_name" v-model.trim="form.business_name" type="text" minlength="2"
                                    maxlength="255" placeholder="Contoh: Restoran Sejahtera" required
                                    :class="{ 'border-red-400': fieldErrors.business_name }"
                                    class="w-full rounded-xl border border-border bg-[#FAF7F1]/40 px-4 py-3.5 text-sm outline-none transition placeholder:text-gray-400 focus:border-accent focus:bg-white focus:ring-2 focus:ring-accent/10"
                                    @input="clearFieldError('business_name')" />

                                <p v-if="fieldErrors.business_name" class="mt-2 text-xs text-red-600">
                                    {{ fieldErrors.business_name }}
                                </p>
                            </div>

                            <div>
                                <label for="business_type" class="mb-2 block text-sm font-semibold">
                                    Jenis usaha <span class="text-accent">*</span>
                                </label>

                                <select id="business_type" v-model="form.business_type" required
                                    class="w-full rounded-xl border border-border bg-[#FAF7F1]/40 px-4 py-3.5 text-sm outline-none transition focus:border-accent focus:bg-white focus:ring-2 focus:ring-accent/10">
                                    <option v-for="type in businessTypes" :key="type.value" :value="type.value">
                                        {{ type.label }}
                                    </option>
                                </select>

                                <p class="mt-2 text-xs text-muted">
                                    Pilih kategori yang paling sesuai dengan kegiatan usahamu.
                                </p>
                            </div>

                            <div>
                                <label for="phone" class="mb-2 block text-sm font-semibold">
                                    Nomor telepon aktif <span class="text-accent">*</span>
                                </label>

                                <input id="phone" v-model.trim="form.phone" type="tel" maxlength="20"
                                    placeholder="Contoh: 081234567890" autocomplete="tel" required
                                    :class="{ 'border-red-400': fieldErrors.phone }"
                                    class="w-full rounded-xl border border-border bg-[#FAF7F1]/40 px-4 py-3.5 text-sm outline-none transition placeholder:text-gray-400 focus:border-accent focus:bg-white focus:ring-2 focus:ring-accent/10"
                                    @input="clearFieldError('phone')" />

                                <p class="mt-2 text-xs text-muted">
                                    Digunakan untuk koordinasi layanan dan penjemputan.
                                </p>

                                <p v-if="fieldErrors.phone" class="mt-2 text-xs text-red-600">
                                    {{ fieldErrors.phone }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Lokasi Usaha -->
                    <section class="rounded-2xl border border-border bg-white p-5 md:p-8">
                        <div class="mb-7 flex items-start gap-4">
                            <span
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-light font-heading text-sm font-extrabold text-primary">
                                02
                            </span>

                            <div>
                                <h2 class="font-heading text-lg font-bold text-primary">Lokasi operasional</h2>
                                <p class="mt-1 text-xs leading-5 text-muted">
                                    Lokasi digunakan untuk menentukan jangkauan layanan dan pengumpulan limbah.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-5">
                            <div>
                                <label for="business_address" class="mb-2 block text-sm font-semibold">
                                    Alamat usaha <span class="text-accent">*</span>
                                </label>

                                <textarea id="business_address" v-model.trim="form.business_address" rows="3"
                                    minlength="5" maxlength="2000"
                                    placeholder="Nama jalan, nomor bangunan, kelurahan, kecamatan, kota..." required
                                    :class="{ 'border-red-400': fieldErrors.business_address }"
                                    class="w-full resize-y rounded-xl border border-border bg-[#FAF7F1]/40 px-4 py-3.5 text-sm leading-6 outline-none transition placeholder:text-gray-400 focus:border-accent focus:bg-white focus:ring-2 focus:ring-accent/10"
                                    @input="clearFieldError('business_address')"></textarea>

                                <p v-if="fieldErrors.business_address" class="mt-2 text-xs text-red-600">
                                    {{ fieldErrors.business_address }}
                                </p>
                            </div>

                            <label
                                class="flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-[#FAF7F1]/50 p-4 transition hover:border-accent">
                                <input v-model="sameAddress" type="checkbox" class="mt-0.5 size-4 accent-[#44354D]" />

                                <span>
                                    <span class="block text-sm font-semibold text-primary">
                                        Lokasi penjemputan sama dengan alamat usaha
                                    </span>
                                    <span class="mt-1 block text-xs leading-5 text-muted">
                                        Gunakan alamat usaha sebagai titik pengambilan limbah.
                                    </span>
                                </span>
                            </label>

                            <div v-if="!sameAddress">
                                <label for="pickup_address" class="mb-2 block text-sm font-semibold">
                                    Alamat penjemputan <span class="text-accent">*</span>
                                </label>

                                <textarea id="pickup_address" v-model.trim="form.pickup_address" rows="3" minlength="5"
                                    maxlength="2000" placeholder="Masukkan alamat pengambilan limbah..." required
                                    :class="{ 'border-red-400': fieldErrors.pickup_address }"
                                    class="w-full resize-y rounded-xl border border-border bg-[#FAF7F1]/40 px-4 py-3.5 text-sm leading-6 outline-none transition placeholder:text-gray-400 focus:border-accent focus:bg-white focus:ring-2 focus:ring-accent/10"
                                    @input="clearFieldError('pickup_address')"></textarea>

                                <p v-if="fieldErrors.pickup_address" class="mt-2 text-xs text-red-600">
                                    {{ fieldErrors.pickup_address }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- Estimasi Limbah -->
                    <section class="rounded-2xl border border-border bg-white p-5 md:p-8">
                        <div class="mb-7 flex items-start gap-4">
                            <span
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-light font-heading text-sm font-extrabold text-primary">
                                03
                            </span>

                            <div>
                                <h2 class="font-heading text-lg font-bold text-primary">Kebutuhan pengelolaan</h2>
                                <p class="mt-1 text-xs leading-5 text-muted">
                                    Bantu kami memahami volume limbah organik dari usahamu.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="estimated_daily_waste_kg" class="mb-2 block text-sm font-semibold">
                                Rata-rata limbah organik per hari <span class="text-accent">*</span>
                            </label>

                            <div class="relative">
                                <input id="estimated_daily_waste_kg" v-model.number="form.estimated_daily_waste_kg"
                                    type="number" min="0.01" max="99999999.99" step="0.01" placeholder="Contoh: 12.5"
                                    required :class="{ 'border-red-400': fieldErrors.estimated_daily_waste_kg }"
                                    class="w-full rounded-xl border border-border bg-[#FAF7F1]/40 px-4 py-4 pr-16 text-lg font-bold text-primary outline-none transition placeholder:text-gray-400 focus:border-accent focus:bg-white focus:ring-2 focus:ring-accent/10"
                                    @input="clearFieldError('estimated_daily_waste_kg')" />

                                <span
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-muted">
                                    kg
                                </span>
                            </div>

                            <p v-if="fieldErrors.estimated_daily_waste_kg" class="mt-2 text-xs text-red-600">
                                {{ fieldErrors.estimated_daily_waste_kg }}
                            </p>

                            <p class="mt-3 text-xs leading-5 text-muted">
                                Masukkan perkiraan rata-rata limbah organik yang dihasilkan setiap hari. Data ini
                                membantu memperkirakan kapasitas layanan yang sesuai.
                            </p>
                        </div>
                    </section>

                    <!-- Pesan Kesalahan -->
                    <div v-if="errorMessage"
                        class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-700"
                        role="alert">
                        {{ errorMessage }}
                    </div>

                    <!-- Pesan Berhasil -->
                    <div v-if="successMessage"
                        class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800"
                        role="status">
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-full bg-green-600 text-xs font-bold text-white">✓</span>
                        <div>
                            <p class="font-bold">Perubahan berhasil disimpan.</p>
                            <p class="mt-1 text-xs text-green-700">{{ successMessage }}</p>
                        </div>
                    </div>

                    <!-- Tombol Simpan -->
                    <div class="flex flex-col-reverse justify-between gap-3 sm:flex-row sm:items-center">
                        <NuxtLink to="/dashboard/restaurant"
                            class="rounded-xl border border-border bg-white px-6 py-3.5 text-center text-sm font-semibold text-muted transition hover:border-primary hover:text-primary">
                            Kembali
                        </NuxtLink>

                        <button type="submit" :disabled="saving"
                            class="inline-flex items-center justify-center gap-3 rounded-xl bg-primary px-7 py-4 text-sm font-bold text-white shadow-lg shadow-primary/10 transition hover:bg-primary-dark hover:shadow-xl disabled:cursor-not-allowed disabled:opacity-60">
                            <span v-if="saving"
                                class="size-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                            {{ saving ? 'Menyimpan profil...' : hasProfile ? 'Simpan Perubahan' : 'Simpan dan Lanjutkan' }}
                            <span v-if="!saving">↗</span>
                        </button>
                    </div>
                </div>

                <!-- Ringkasan dan Bantuan -->
                <aside class="space-y-5 lg:sticky lg:top-24">

                    <section class="overflow-hidden rounded-2xl bg-primary p-6 text-white">
                        <span class="text-[10px] font-bold tracking-[1.5px] text-accent">
                            RINGKASAN USAHA
                        </span>

                        <h2 class="mt-4 font-heading text-xl font-extrabold">
                            {{ form.business_name || 'Nama usahamu' }}
                        </h2>

                        <p class="mt-2 text-xs text-white/60">
                            {{ businessTypeLabel }}
                        </p>

                        <div class="my-6 h-px bg-white/15"></div>

                        <div>
                            <span class="text-xs text-white/60">Estimasi limbah harian</span>
                            <p class="mt-2 font-heading text-3xl font-extrabold text-accent">
                                {{ wastePreview }}
                            </p>
                        </div>

                        <div class="mt-5 rounded-xl bg-white/10 p-4">
                            <span class="text-[10px] font-bold tracking-wider text-white/60">
                                LOKASI PENJEMPUTAN
                            </span>
                            <p class="mt-2 text-xs leading-5 text-white/90">
                                {{ sameAddress ? (form.business_address || 'Mengikuti alamat usaha') : (form.pickup_address || 'Belum diisi') }}
                            </p>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-border bg-white p-6">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex size-9 items-center justify-center rounded-xl bg-accent-light text-lg text-accent-dark">i</span>
                            <h3 class="font-heading text-sm font-bold text-primary">Mengapa data ini diperlukan?</h3>
                        </div>

                        <div class="mt-5 space-y-4">
                            <div class="flex gap-3">
                                <span class="mt-1 size-2 shrink-0 rounded-full bg-accent"></span>
                                <p class="text-xs leading-6 text-muted">
                                    <strong class="text-primary">Jenis usaha</strong> membantu memahami karakter limbah
                                    organik yang dihasilkan.
                                </p>
                            </div>

                            <div class="flex gap-3">
                                <span class="mt-1 size-2 shrink-0 rounded-full bg-accent"></span>
                                <p class="text-xs leading-6 text-muted">
                                    <strong class="text-primary">Alamat usaha</strong> membantu pemeriksaan jangkauan
                                    klaster layanan MAGGORA.
                                </p>
                            </div>

                            <div class="flex gap-3">
                                <span class="mt-1 size-2 shrink-0 rounded-full bg-accent"></span>
                                <p class="text-xs leading-6 text-muted">
                                    <strong class="text-primary">Estimasi limbah</strong> membantu menentukan kebutuhan
                                    kapasitas pengolahan.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-accent/20 bg-accent-light/50 p-5">
                        <p class="text-xs font-bold text-accent-dark">SETELAH PROFIL LENGKAP</p>
                        <h3 class="mt-2 font-heading text-base font-bold text-primary">
                            Temukan layanan yang sesuai.
                        </h3>
                        <p class="mt-2 text-xs leading-6 text-muted">
                            Selanjutnya, MAGGORA akan memeriksa ketersediaan layanan di area usahamu sebelum kamu
                            memilih paket penyewaan koloni.
                        </p>
                    </section>
                </aside>
            </form>
        </div>

        <!-- Footer -->
        <footer class="border-t border-border bg-white px-5 py-6 md:px-8">
            <div class="mx-auto flex max-w-7xl flex-col justify-between gap-2 text-xs text-muted sm:flex-row">
                <span>MAGGORA © 2027</span>
                <span>From Organic Waste to Shared Value.</span>
            </div>
        </footer>
    </main>
</template>