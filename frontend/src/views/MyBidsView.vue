<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/api/axios'
import { useAuthStore } from '@/stores/authStore'
import echo from '@/api/echo'
import { 
    ChevronRight,
    Gavel,
    Image
} from '@lucide/vue'

const authStore = useAuthStore()

const bids = ref<any[]>([])
const loading = ref(true)
const now = ref(new Date().getTime())
let timerId: any = null

const formatMoney = (amount: number) => {
    if (amount >= 1_000_000_000_000) return `Rp ${(amount / 1_000_000_000_000).toFixed(1)}T`
    if (amount >= 1_000_000_000) return `Rp ${(amount / 1_000_000_000).toFixed(1)}M`
    if (amount >= 1_000_000) return `Rp ${(amount / 1_000_000).toFixed(1)}jt`
    return `Rp ${amount.toLocaleString('id-ID')}`
}

const fetchMyBids = async () => {
    try {
        const response = await api.get('/api/my-bids')
        bids.value = response.data
    } catch (error) {
        console.error('Failed to fetch my bids:', error)
        authStore.showAlert('Gagal mengambil data penawaran Anda.', 'danger')
    } finally {
        loading.value = false
    }
}

const getTimeRemaining = (endsAt: string) => {
    const end = new Date(endsAt).getTime()
    const diff = end - now.value
    if (diff <= 0) return 'Telah Berakhir'
    
    const days = Math.floor(diff / (1000 * 60 * 60 * 24))
    const hours = Math.floor((diff / (1000 * 60 * 60)) % 24)
    const minutes = Math.floor((diff / (1000 * 60)) % 60)
    const seconds = Math.floor((diff / 1000) % 60)
    
    if (days > 0) return `${days} Hari ${hours} Jam`
    if (hours > 0) return `${hours} Jam ${minutes} Menit`
    if (minutes > 0) return `${minutes} Menit ${seconds} Detik`
    return `${seconds} Detik`
}

const isEndingSoon = (endsAt: string) => {
    const end = new Date(endsAt).getTime()
    const diff = end - now.value
    return diff > 0 && diff < 1000 * 60 * 60 // kurang dari 1 jam
}

onMounted(() => {
    fetchMyBids()

    timerId = setInterval(() => {
        now.value = new Date().getTime()
    }, 1000)

    // Channel lelang global
    echo.channel('auctions')
        .listen('.auction.started', () => {
            fetchMyBids()
        })
        .listen('.auction.ended', () => {
            fetchMyBids()
        })

    // Channel user privat
    if (authStore.user?.id) {
        echo.private(`user.${authStore.user.id}`)
            .listen('.user.outbid', () => {
                fetchMyBids()
            })
            .listen('.user.notification', () => {
                fetchMyBids()
            })
    }
})

onUnmounted(() => {
    echo.leave('auctions')
    if (authStore.user?.id) {
        echo.leave(`user.${authStore.user.id}`)
    }
    if (timerId) {
        clearInterval(timerId)
    }
})
</script>

<template>
    <div class="bg-white min-h-[calc(100vh-70px)] pb-[60px]">
        <div class="max-w-[1088px] mx-auto px-5 py-10">
            <div class="hidden sm:flex items-center justify-between mb-8 text-sm flex-wrap gap-4">
                <div class="flex items-center gap-2">
                    <RouterLink to="/" class="text-slate-400 no-underline hover:text-slate-700 transition-colors duration-150 font-medium">
                        Beranda
                    </RouterLink>
                    <ChevronRight :size="14" class="text-slate-300" />
                    <span class="text-slate-700 font-semibold">Penawaran Saya</span>
                </div>
            </div>

            <div v-if="loading" class="text-center py-20 text-slate-500">
                <div class="border-[3px] border-slate-100 border-t-blue-600 rounded-full w-9 h-9 mx-auto mb-4 animate-spin"></div>
                <h3 class="font-bold text-slate-700">Memuat riwayat penawaran...</h3>
            </div>

            <div v-else-if="bids.length === 0" class="text-center py-16 bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-5">
                    <Gavel :size="28" />
                </div>
                <h2 class="text-xl font-extrabold text-slate-900 mb-2">Belum ada penawaran</h2>
                <p class="text-slate-500 max-w-[420px] mx-auto text-sm mb-6">
                    Anda belum menempatkan penawaran pada lelang mana pun. Jelajahi galeri lelang kami untuk menemukan barang seni impian Anda.
                </p>
                <RouterLink to="/" class="inline-flex items-center justify-center rounded-lg font-sans text-sm font-semibold px-6 py-3 cursor-pointer transition-all duration-250 border-none no-underline active:translate-y-0 bg-primary text-white shadow-md shadow-blue-600/30 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-blue-600/45 hover:bg-primary-hover">
                    Jelajahi Lelang
                </RouterLink>
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div 
                    v-for="item in bids" 
                    :key="item.id"
                    class="group/card bg-white border border-slate-200 rounded-2xl overflow-hidden transition-all duration-250 flex flex-col relative"
                    :class="[
                        item.status === 'active' && item.is_winning ? 'border-emerald-200 shadow-emerald-500/4' : '',
                        item.status === 'active' && !item.is_winning ? 'border-amber-200 shadow-amber-500/4' : '',
                        item.status === 'ended' && item.is_winning ? 'border-blue-200 shadow-blue-500/4' : '',
                        item.status === 'ended' && !item.is_winning ? 'border-slate-200' : ''
                    ]"
                >
                    <div
                        class="px-4 py-2 text-xs font-bold flex items-center justify-between"
                        :class="[
                            item.status === 'active' && isEndingSoon(item.ends_at) ? 'bg-red-50 text-red-600 border-b border-red-100' : 'bg-slate-50 text-slate-600 border-b border-slate-100',
                            item.status === 'ended' ? 'bg-slate-100 text-slate-600 border-b border-slate-200' : ''
                        ]"
                    >
                        <span class="flex items-center gap-1.5">
                            <span v-if="item.status === 'active'">
                                Sisa Waktu: {{ getTimeRemaining(item.ends_at) }}
                            </span>
                            <span v-else>
                                Lelang Selesai
                            </span>
                        </span>
                        
                        <span
                            class="px-2 py-0.5 rounded text-[10px] uppercase font-extrabold tracking-wide"
                            :class="[
                                item.status === 'active' && item.is_winning ? 'bg-emerald-100 text-emerald-700' : '',
                                item.status === 'active' && !item.is_winning ? 'bg-amber-100 text-amber-700' : '',
                                item.status === 'ended' && item.is_winning ? 'bg-blue-100 text-blue-700' : '',
                                item.status === 'ended' && !item.is_winning ? 'bg-slate-200 text-slate-700' : ''
                            ]"
                        >
                            {{ 
                                item.status === 'active' 
                                    ? (item.is_winning ? 'Memimpin' : 'Tersalip') 
                                    : (item.is_winning ? 'Menang lelang' : 'Kalah')
                            }}
                        </span>
                    </div>

                    <div class="p-5 flex gap-4 flex-1">
                        <div class="w-24 h-24 rounded-lg bg-slate-100 overflow-hidden shrink-0 border border-slate-200 flex items-center justify-center">
                            <img 
                                v-if="item.image_urls && item.image_urls.length > 0" 
                                :src="item.image_urls[0]" 
                                class="w-full h-full object-cover transition-transform duration-400 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover/card:scale-105 will-change-transform"
                                alt="Foto Barang"
                            />
                            <Image v-else :size="24" class="text-slate-300" />
                        </div>

                        <div class="flex-1 min-w-0 flex flex-col justify-between">
                            <div>
                                <span class="text-[10px] font-extrabold text-blue-600 uppercase tracking-wider block mb-1">
                                    {{ item.category || 'Barang Seni' }}
                                </span>
                                <h3 class="text-base font-extrabold text-slate-900 leading-snug truncate mb-1">
                                    {{ item.title }}
                                </h3>
                                <p class="text-xs text-slate-500 font-medium truncate">
                                    Oleh {{ item.seller_name }}
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-2 border-t border-slate-100 pt-2.5 mt-2">
                                <div class="min-w-0">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block mb-0.5">Bid Anda</span>
                                    <span
                                        class="text-xs sm:text-sm font-extrabold text-slate-900 truncate block"
                                        :title="`Rp ${Number(item.my_highest_bid).toLocaleString('id-ID')}`"
                                    >
                                        {{ formatMoney(Number(item.my_highest_bid)) }}
                                    </span>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[10px] text-slate-400 font-bold uppercase block mb-0.5">Bid Tertinggi</span>
                                    <span
                                        class="text-xs sm:text-sm font-black truncate block"
                                        :class="item.is_winning ? 'text-emerald-600' : 'text-amber-600'"
                                        :title="`Rp ${Number(item.highest_bid).toLocaleString('id-ID')}`"
                                    >
                                        {{ formatMoney(Number(item.highest_bid)) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="p-4 border-t flex justify-between items-center bg-slate-50/50"
                        :class="[
                            item.status === 'active' && item.is_winning ? 'border-emerald-100' : 'border-slate-100',
                            item.status === 'active' && !item.is_winning ? 'border-amber-100' : '',
                            item.status === 'ended' && item.is_winning ? 'border-blue-100' : ''
                        ]"
                    >
                        <div class="text-xs text-slate-500 font-medium">
                            <span v-if="item.status === 'active' && item.is_winning" class="text-emerald-600 font-semibold flex items-center gap-1">
                                Bid Anda memimpin
                            </span>
                            <span v-else-if="item.status === 'active' && !item.is_winning" class="text-amber-600 font-semibold flex items-center gap-1">
                                Naikkan bid sekarang!
                            </span>
                            <span v-else-if="item.status === 'ended' && item.is_winning" class="text-blue-600 font-semibold flex items-center gap-1">
                                Anda memenangkan lelang
                            </span>
                            <span v-else class="text-slate-500 font-semibold flex items-center gap-1">
                                Anda kalah bid
                            </span>
                        </div>

                        <RouterLink 
                            :to="`/auctions/${item.id}`" 
                            class="px-3 py-1.5 bg-primary group-hover/card:bg-primary-hover text-white rounded-lg font-bold text-xs no-underline flex items-center gap-1 transition-all duration-150"
                        >
                            <span>Lihat Lelang</span>
                        </RouterLink>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

