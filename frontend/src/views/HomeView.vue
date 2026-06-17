<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute } from 'vue-router'
import CountdownTimer from '@/components/CountdownTimer.vue'
import echo from '@/api/echo'
import { useAuthStore } from '@/stores/authStore'
import { useAuctionStore } from '@/stores/auctionStore'
import { LayoutGrid, Image, Box, History, Scissors, Palette, Search, SlidersHorizontal, Check } from '@lucide/vue'

const route = useRoute()
const authStore = useAuthStore()
const auctionStore = useAuctionStore()
const { auctions, loadingList: loading } = storeToRefs(auctionStore)
const statusFilter = ref('all')
const sortBy = ref('ending-soon')
const showFilterPanel = ref(false)
const filterBtnRef = ref<HTMLElement | null>(null)
const filterPanelStyle = ref<Record<string, string>>({})

const toggleFilterPanel = () => {
    if (!showFilterPanel.value && filterBtnRef.value) {
        const rect = filterBtnRef.value.getBoundingClientRect()
        filterPanelStyle.value = {
            top: `${rect.bottom + 8}px`,
            right: `${window.innerWidth - rect.right}px`,
        }
    }
    showFilterPanel.value = !showFilterPanel.value
}

const sortOptions = [
    { value: 'newest',    label: 'Terbaru' },
    { value: 'price-asc', label: 'Harga Terendah' },
    { value: 'price-desc', label: 'Harga Tertinggi' },
]

const statusOptions = [
    { value: 'all',       label: 'Semua Status' },
    { value: 'active',    label: 'Aktif' },
    { value: 'scheduled', label: 'Akan Datang' },
]

const activeFilterCount = computed(() => {
    let count = 0
    if (sortBy.value !== 'ending-soon') count++
    if (statusFilter.value !== 'all') count++
    return count
})

const selectedCategory = ref('Semua')
const categories = [
    {
        name: 'Semua',
        icon: LayoutGrid,
        keywords: []
    },
    {
        name: 'Lukisan',
        icon: Image,
        keywords: ['lukis', 'paint', 'kanvas', 'canvas', 'acrylic', 'minyak', 'ubud', 'gambar']
    },
    {
        name: 'Patung & Ukiran',
        icon: Box,
        keywords: ['patung', 'ukir', 'sculpture', 'wood', 'kayu', 'batu', 'padas', 'tulang']
    },
    {
        name: 'Barang Antik',
        icon: History,
        keywords: ['antik', 'kuno', 'keris', 'classic', 'old', 'pusaka', 'koin', 'vintage']
    },
    {
        name: 'Tekstil & Tenun',
        icon: Scissors,
        keywords: ['tenun', 'songket', 'endek', 'ikat', 'kain', 'batik', 'sutra']
    },
    {
        name: 'Kerajinan Tangan',
        icon: Palette,
        keywords: ['kerajinan', 'handicraft', 'anyaman', 'rotan', 'perak', 'silver', 'aksesoris', 'manik']
    },
]

const activeBanner = ref(0)
const banners = [
    {
        imageDesktop: '/images/banner1.png',
        imageMobile: '/images/banner1-mobile.png',
        action: 'Lukisan'
    },
    {
        imageDesktop: '/images/banner2.png',
        imageMobile: '/images/banner2-mobile.png',
        action: 'Patung & Ukiran'
    },
    {
        imageDesktop: '/images/banner3.png',
        imageMobile: '/images/banner3-mobile.png',
        action: 'Tekstil & Tenun'
    }
]

let bannerInterval: number | null = null

const resetBannerInterval = () => {
    if (bannerInterval) clearInterval(bannerInterval)
    bannerInterval = window.setInterval(() => {
        activeBanner.value = (activeBanner.value + 1) % banners.length
    }, 5000)
}

const nextBanner = () => {
    activeBanner.value = (activeBanner.value + 1) % banners.length
    resetBannerInterval()
}

const prevBanner = () => {
    activeBanner.value = (activeBanner.value - 1 + banners.length) % banners.length
    resetBannerInterval()
}

const setBanner = (idx: number) => {
    activeBanner.value = idx
    resetBannerInterval()
}

const filteredAuctions = computed(() => {
    let result = [...auctions.value]

    if (statusFilter.value !== 'all') {
        result = result.filter((a) => a.status === statusFilter.value)
    }

    if (authStore.searchQuery.trim()) {
        const q = authStore.searchQuery.trim().toLowerCase()
        result = result.filter(
            (a) =>
                a.title?.toLowerCase().includes(q) ||
                a.description?.toLowerCase().includes(q)
        )
    }

    if (selectedCategory.value !== 'Semua') {
        result = result.filter((a) => a.category === selectedCategory.value)
    }

    if (sortBy.value === 'price-asc') {
        result.sort((a, b) => Number(a.current_price) - Number(b.current_price))
    } else if (sortBy.value === 'price-desc') {
        result.sort((a, b) => Number(b.current_price) - Number(a.current_price))
    } else if (sortBy.value === 'ending-soon') {
        result.sort(
            (a, b) => new Date(a.ends_at).getTime() - new Date(b.ends_at).getTime()
        )
    }

    return result
})


const fetchActiveAuctions = () => auctionStore.fetchAuctions()

onMounted(() => {
    if (route.query.category) {
        selectedCategory.value = decodeURIComponent(route.query.category as string)
    }
    fetchActiveAuctions()

    echo.channel('auctions')
        .listen('.auction.started', () => fetchActiveAuctions())
        .listen('.auction.ended', () => fetchActiveAuctions())

    bannerInterval = window.setInterval(() => {
        activeBanner.value = (activeBanner.value + 1) % banners.length
    }, 5000)
})

onUnmounted(() => {
    echo.leave('auctions')
    if (bannerInterval) clearInterval(bannerInterval)
})
</script>

<template>
    <div class="bg-white min-h-[calc(100vh-70px)] pb-[60px]">
        <div class="max-w-[1088px] mx-auto px-5 py-10">

            <div class="relative group mb-10 w-full">
                <div class="relative h-[383px] rounded-[18px] overflow-hidden">
                    <div
                        v-for="(banner, idx) in banners"
                        :key="idx"
                        class="absolute inset-0 opacity-0 transition-opacity duration-500 ease-in-out cursor-pointer flex items-center rounded-[18px] bg-slate-100"
                        :class="{ 'opacity-100 z-10': activeBanner === idx }"
                        @click="selectedCategory = banner.action"
                    >
                        <img
                            v-if="banner.imageDesktop"
                            :src="banner.imageDesktop"
                            class="absolute inset-0 w-full h-full object-cover rounded-[18px] hidden sm:block"
                            alt="Banner"
                        />
                        <img
                            v-if="banner.imageMobile"
                            :src="banner.imageMobile"
                            class="absolute inset-0 w-full h-full object-cover rounded-[18px] block sm:hidden"
                            alt="Banner"
                        />
                    </div>

                    <div class="absolute bottom-5 left-1/2 -translate-x-1/2 flex gap-2 z-20">
                        <span
                            v-for="(_, idx) in banners"
                            :key="idx"
                            class="w-2.5 h-2.5 rounded-full bg-white/40 cursor-pointer transition-all duration-250 hover:bg-white hover:scale-120"
                            :class="{ 'bg-white! w-6': activeBanner === idx }"
                            @click.stop="setBanner(idx)"
                        ></span>
                    </div>
                </div>

                <button class="absolute top-1/2 -translate-y-1/2 left-[-15px] w-9 h-9 rounded-full bg-white/90 border border-slate-200 text-slate-800 flex items-center justify-center cursor-pointer opacity-0 scale-90 transition-all duration-250 group-hover:opacity-100 group-hover:scale-100 hover:text-primary hover:bg-white hover:scale-110 z-20" @click.stop="prevBanner" aria-label="Slide sebelumnya" type="button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <button class="absolute top-1/2 -translate-y-1/2 right-[-15px] w-9 h-9 rounded-full bg-white/90 border border-slate-200 text-slate-800 flex items-center justify-center cursor-pointer opacity-0 scale-90 transition-all duration-250 group-hover:opacity-100 group-hover:scale-100 hover:text-primary hover:bg-white hover:scale-110 z-20" @click.stop="nextBanner" aria-label="Slide berikutnya" type="button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>

            <div class="flex gap-2.5 mb-7.5 w-full pb-3 overflow-x-auto scrollbar-hide sm:overflow-visible">
                <button
                    v-for="cat in categories"
                    :key="cat.name"
                    class="shrink-0 sm:shrink sm:flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 border border-slate-200 rounded-[10px] bg-white text-slate-600 font-bold text-xs cursor-pointer transition-all duration-250 hover:bg-slate-50 hover:text-slate-900"
                    :class="{ 'border-primary! text-primary! bg-blue-50/40 shadow-[0_4px_12px_rgba(30,58,138,0.06)]': selectedCategory === cat.name }"
                    @click="selectedCategory = cat.name"
                >
                    <component :is="cat.icon" class="shrink-0" :size="16" />
                    <span class="whitespace-nowrap">{{ cat.name }}</span>
                </button>

                <!-- Tombol Filter -->
                <div class="relative shrink-0">
                    <button
                        ref="filterBtnRef"
                        @click="toggleFilterPanel"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 px-4 py-3 border rounded-[10px] bg-white font-bold text-xs cursor-pointer transition-all duration-250 hover:bg-slate-50 whitespace-nowrap"
                        :class="activeFilterCount > 0
                            ? 'border-primary text-primary bg-blue-50/40'
                            : 'border-slate-200 text-slate-600 hover:text-slate-900'"
                    >
                        <SlidersHorizontal :size="15" class="shrink-0" />
                        <span>Filter</span>
                        <span
                            v-if="activeFilterCount > 0"
                            class="w-4 h-4 rounded-full bg-primary text-white text-[10px] font-extrabold flex items-center justify-center leading-none"
                        >{{ activeFilterCount }}</span>
                    </button>

                    <!-- Dropdown & overlay diteleport ke body agar tidak ter-clip overflow -->
                    <Teleport to="body">
                        <Transition name="filter-drop">
                            <div
                                v-if="showFilterPanel"
                                class="fixed w-56 bg-white border border-slate-200 rounded-2xl shadow-xl shadow-slate-200/60 z-9999 p-4 flex flex-col gap-4"
                                :style="filterPanelStyle"
                            >
                                <!-- Urutkan -->
                                <div>
                                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider mb-2">Urutkan</p>
                                    <div class="flex flex-col gap-1">
                                        <button
                                            v-for="opt in sortOptions"
                                            :key="opt.value"
                                            @click="sortBy = opt.value"
                                            type="button"
                                            class="flex items-center justify-between w-full px-3 py-2 rounded-lg text-[12px] font-semibold cursor-pointer transition-colors duration-150"
                                            :class="sortBy === opt.value
                                                ? 'bg-blue-50 text-primary'
                                                : 'text-slate-600 hover:bg-slate-50'"
                                        >
                                            {{ opt.label }}
                                            <Check v-if="sortBy === opt.value" :size="13" class="text-primary shrink-0" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Divider -->
                                <div class="h-px bg-slate-100"></div>

                                <!-- Status -->
                                <div>
                                    <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider mb-2">Status</p>
                                    <div class="flex flex-col gap-1">
                                        <button
                                            v-for="opt in statusOptions"
                                            :key="opt.value"
                                            @click="statusFilter = opt.value"
                                            type="button"
                                            class="flex items-center justify-between w-full px-3 py-2 rounded-lg text-[12px] font-semibold cursor-pointer transition-colors duration-150"
                                            :class="statusFilter === opt.value
                                                ? 'bg-blue-50 text-primary'
                                                : 'text-slate-600 hover:bg-slate-50'"
                                        >
                                            {{ opt.label }}
                                            <Check v-if="statusFilter === opt.value" :size="13" class="text-primary shrink-0" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Reset -->
                                <button
                                    v-if="activeFilterCount > 0"
                                    @click="sortBy = 'ending-soon'; statusFilter = 'all'"
                                    type="button"
                                    class="w-full py-2 text-[11px] font-bold text-slate-500 hover:text-red-500 border border-slate-200 hover:border-red-200 rounded-lg transition-colors duration-150"
                                >
                                    Reset Filter
                                </button>
                            </div>
                        </Transition>

                        <div
                            v-if="showFilterPanel"
                            class="fixed inset-0 z-9998"
                            @click="showFilterPanel = false"
                        ></div>
                    </Teleport>
                </div>
            </div>


            <div class="flex gap-8 items-start">
                <div class="flex-1 min-w-0">

                    <div v-if="loading" class="flex flex-col items-center justify-center py-20 text-slate-400 gap-4">
                        <div class="w-10 h-10 border-4 border-slate-200 border-t-blue-600 rounded-full animate-spin"></div>
                        <p class="text-sm font-semibold">Memuat lelang aktif...</p>
                    </div>

                    <div v-else-if="filteredAuctions.length === 0" class="text-center py-16 bg-white border border-slate-200 rounded-2xl p-10 w-full shadow-sm flex flex-col items-center gap-2">
                        <Search :size="48" class="text-slate-400 mb-2" />
                        <p class="text-lg font-bold text-slate-900">Tidak ada lelang yang sesuai</p>
                        <p class="text-sm text-slate-500 mb-4">Coba ubah kata kunci atau filter Anda</p>
                    </div>

                    <div v-else class="grid grid-cols-2 sm:grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-3 sm:gap-5">
                        <RouterLink
                            v-for="auction in filteredAuctions"
                            :key="auction.id"
                            :to="`/auctions/${auction.id}`"
                            class="group/card bg-white border border-slate-200 rounded-2xl overflow-hidden transition-all duration-250 flex flex-col relative"
                        >
                            <div class="relative w-full pt-[100%] bg-slate-100 overflow-hidden">
                                 <img
                                     v-if="auction.image_urls && auction.image_urls.length > 0"
                                     :src="auction.image_urls[0]"
                                     class="absolute inset-0 w-full h-full object-cover transition-transform duration-400 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover/card:scale-105 will-change-transform"
                                     alt="Foto Barang"
                                     loading="lazy"
                                     decoding="async"
                                 />
                                <div v-else class="absolute inset-0 flex items-center justify-center text-slate-300">
                                    <Image :size="36" class="text-slate-400" />
                                </div>
                                <span class="absolute top-3.5 left-3.5 px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider z-10 flex items-center gap-1 shadow-[0_2px_8px_rgba(0,0,0,0.1)] text-white" :class="auction.status === 'active' ? 'bg-emerald-500' : auction.status === 'scheduled' ? 'bg-amber-500' : 'bg-slate-400'">
                                    <template v-if="auction.status === 'active'">
                                        Aktif
                                    </template>
                                    <template v-else-if="auction.status === 'scheduled'">
                                        Akan Datang
                                    </template>
                                    <template v-else>
                                        Berakhir
                                    </template>
                                </span>
                                <div class="absolute bottom-3 inset-x-0 z-10" v-if="auction.status !== 'ended'">
                                    <CountdownTimer 
                                        :ends-at="auction.ends_at" 
                                        :starts-at="auction.status === 'scheduled' ? auction.starts_at : undefined"
                                        mode="card-blocks" 
                                    />
                                </div>
                            </div>

                             <div class="p-2 sm:p-3.5 flex flex-col grow">
                                 <div class="flex items-center gap-1 mb-1 sm:mb-1.5 text-[9px] sm:text-[10px] text-slate-400 font-bold uppercase tracking-wide truncate">
                                     <span class="truncate">{{ auction.category || 'Karya Seni' }}</span>
                                     <span class="text-slate-300 shrink-0">•</span>
                                     <span class="text-slate-500 font-semibold normal-case truncate">{{ auction.user_name || 'Penjual' }}</span>
                                 </div>

                                 <div class="mb-1.5 sm:mb-2">
                                     <h3 class="text-[0.8rem] sm:text-[0.95rem] font-bold text-slate-900 truncate" :title="auction.title">{{ auction.title }}</h3>
                                 </div>

                                 <div class="mb-1.5 sm:mb-3">
                                     <span class="text-[10px] sm:text-[12px] text-slate-400 font-semibold block mb-0.5">
                                         {{ (auction.bids_count ?? 0) > 0 ? 'Penawaran:' : 'Harga awal:' }}
                                     </span>
                                     <span class="text-[0.85rem] sm:text-[1.1rem] font-extrabold text-slate-900 block truncate">
                                         Rp {{ Number((auction.bids_count ?? 0) > 0 ? auction.current_price : auction.starting_price).toLocaleString('id-ID') }}
                                     </span>
                                 </div>

                                 <div class="hidden sm:flex flex-col gap-1 pt-2.5 mb-3">
                                     <div class="flex justify-between text-[12px] text-slate-500">
                                         <span class="font-semibold text-slate-400">Kelipatan:</span>
                                         <span class="font-bold text-slate-700">Rp {{ Number(auction.bid_increment).toLocaleString('id-ID') }}</span>
                                     </div>
                                     <div class="flex justify-between text-[12px] text-slate-500" v-if="auction.buy_now_price">
                                         <span class="font-semibold text-slate-400">Harga Beli:</span>
                                         <span class="font-bold text-slate-900">Rp {{ Number(auction.buy_now_price).toLocaleString('id-ID') }}</span>
                                     </div>
                                 </div>

                                  <div class="mt-auto pt-1.5 sm:pt-2">
                                      <button
                                          class="w-full py-2 sm:py-2.5 font-bold text-[11px] sm:text-xs rounded-xl border-none cursor-pointer transition-colors duration-250 text-center"
                                          :class="auction.status === 'scheduled' ? 'bg-amber-500 hover:bg-amber-600 text-white' : 'bg-primary group-hover/card:bg-primary-hover text-white'"
                                          type="button"
                                      >
                                          {{ auction.status === 'scheduled' ? 'Belum Dimulai' : 'Tawar Sekarang' }}
                                      </button>
                                  </div>
                             </div>
                        </RouterLink>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.filter-drop-enter-active,
.filter-drop-leave-active {
    transition: opacity 0.15s ease, transform 0.15s ease;
}
.filter-drop-enter-from,
.filter-drop-leave-to {
    opacity: 0;
    transform: translateY(-6px) scale(0.98);
}
</style>
