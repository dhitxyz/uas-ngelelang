<script setup lang="ts">
import { ref, onMounted, watch, onUnmounted, computed } from 'vue'
import { RouterView, RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import echo from '@/api/echo'
import { ShoppingCart, Bell, Home, User, Store, CheckCircle2, AlertCircle, AlertTriangle, Info, X } from '@lucide/vue'
import { playSound } from '@/utils/sound'

const authStore = useAuthStore()
const router = useRouter()

const isNotifOpen = ref(false)
const isMobileSearchOpen = ref(false)
let notifCloseTimer: ReturnType<typeof setTimeout> | null = null

const openNotif = () => {
    if (notifCloseTimer) clearTimeout(notifCloseTimer)
    isNotifOpen.value = true
}
const closeNotif = () => {
    notifCloseTimer = setTimeout(() => { isNotifOpen.value = false }, 150)
}

const notifications = ref<any[]>([])
const unreadCount = computed(() => {
    return notifications.value.filter((n) => !n.read).length
})

const markAllAsRead = () => {
    notifications.value.forEach((n) => (n.read = true))
}

const clearAllNotifications = () => {
    notifications.value = []
}

// load notifikasi dari localStorage tiap kali user ganti (login/logout)
watch(
    () => authStore.user,
    (newUser) => {
        if (newUser) {
            const savedNotifs = localStorage.getItem(`user_notifications_${newUser.id}`)
            if (savedNotifs) {
                try {
                    notifications.value = JSON.parse(savedNotifs)
                } catch (e) {
                    console.error('Failed to parse notifications:', e)
                    notifications.value = []
                }
            } else {
                notifications.value = []
            }
        } else {
            notifications.value = []
        }
    },
    { immediate: true }
)

// simpan notif ke localStorage tiap ada perubahan biar gak ilang pas refresh
watch(
    notifications,
    (newVal) => {
        if (authStore.user) {
            localStorage.setItem(`user_notifications_${authStore.user.id}`, JSON.stringify(newVal))
        }
    },
    { deep: true }
)

let privateChannel: any = null

const subscribeToPrivateChannel = (userId: number) => {
    if (privateChannel) {
        privateChannel.stopListening('.user.outbid')
        privateChannel.stopListening('.user.notification')
    }
    privateChannel = echo.private(`user.${userId}`)
    .listen('.user.outbid', (event: any) => {
        const message = `${event.message}! Lelang: "${event.auction_title}" | Tawaran Baru: Rp ${Number(event.new_amount).toLocaleString('id-ID')}`
        authStore.showAlert(message, 'warning')
        playSound('outbid')
        notifications.value.unshift({
            id: Date.now() + Math.random(),
            title: 'Tawaran Tersalip!',
            message: `${event.message} pada lelang "${event.auction_title}".`,
            type: 'warning',
            time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }),
            read: false
        })
    })
    .listen('.user.notification', (event: any) => {
        let alertType: 'warning' | 'success' | 'info' | 'danger' = 'info'
        
        if (event.type === 'auction_won') {
            alertType = 'success'
        } else if (event.type === 'auction_ended_seller') {
            alertType = 'success'
        } else if (event.type === 'auction_lost') {
            alertType = 'warning'
        }
        
        authStore.showAlert(`${event.title}: ${event.message}`, alertType)
        notifications.value.unshift({
            id: Date.now() + Math.random(),
            title: event.title,
            message: event.message,
            type: alertType,
            time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }),
            read: false
        })
    })
}

const unsubscribeFromPrivateChannel = () => {
    if (privateChannel) {
        privateChannel.stopListening('.user.outbid')
        privateChannel.stopListening('.user.notification')
        privateChannel = null
    }
}

watch(
    () => authStore.user,
    (newUser) => {
        if (newUser) {
            subscribeToPrivateChannel(newUser.id)
        } else {
            unsubscribeFromPrivateChannel()
        }
    },
    { immediate: true }
)

onMounted(async () => {
    if (authStore.token) {
        await authStore.fetchUser()
    }
})

onUnmounted(() => {
    unsubscribeFromPrivateChannel()
})

const handleConfirm = (value: boolean) => {
    if (authStore.confirmModal) {
        authStore.confirmModal.resolve(value)
        authStore.confirmModal = null
    }
}

const confirmBgClass = computed(() => {
    if (!authStore.confirmModal) return ''
    const t = authStore.confirmModal.options.type
    if (t === 'danger') return 'bg-red-50'
    if (t === 'success') return 'bg-emerald-50'
    if (t === 'warning') return 'bg-amber-50'
    return 'bg-blue-50'
})

const confirmBtnClass = computed(() => {
    if (!authStore.confirmModal) return ''
    const t = authStore.confirmModal.options.type
    if (t === 'danger') return 'bg-red-500 hover:bg-red-600 shadow-md shadow-red-500/20 active:scale-[0.98]'
    if (t === 'success') return 'bg-emerald-500 hover:bg-emerald-600 shadow-md shadow-emerald-500/20 active:scale-[0.98]'
    if (t === 'warning') return 'bg-amber-500 hover:bg-amber-600 shadow-md shadow-amber-500/20 active:scale-[0.98]'
    return 'bg-primary hover:bg-primary-hover shadow-md shadow-blue-600/20 active:scale-[0.98]'
})
</script>

<template>
    <div>
        <nav class="hidden sm:flex justify-between items-center bg-white/92 backdrop-blur-md border-b border-slate-200 px-10 py-4 sticky top-0 z-50">
            <div class="flex-none">
                <RouterLink to="/" class="text-[1.6rem] font-extrabold text-primary no-underline tracking-tighter">ngelelang</RouterLink>
            </div>
            <div class="flex-1 max-w-[600px] mx-7">
                <div class="relative flex items-center w-full">
                    <svg class="absolute left-3.5 text-slate-400 pointer-events-none" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input v-model="authStore.searchQuery" type="text" placeholder="Cari lukisan, patung, barang antik, atau tenun Bali..." class="w-full bg-slate-50 border border-slate-200 rounded-full px-10 py-2 text-sm font-sans text-slate-900 transition-all duration-250 focus:outline-none focus:border-primary focus:bg-white focus:shadow-[0_4px_20px_rgba(30,58,138,0.08)]" />
                    <button v-if="authStore.searchQuery" @click="authStore.searchQuery = ''" class="absolute right-3 bg-slate-300 hover:bg-slate-400 border-none rounded-full w-[18px] h-[18px] text-xs leading-none text-white cursor-pointer flex items-center justify-center transition-colors duration-150" type="button" title="Hapus pencarian">×</button>
                </div>
            </div>
            <div class="flex-none flex items-center gap-4 justify-end">
                <template v-if="authStore.isAuthenticated">
                    <RouterLink to="/bids" class="text-slate-500 hover:text-primary hover:bg-blue-50/50 p-2 rounded-full cursor-pointer flex items-center justify-center transition-all duration-250 relative" title="Penawaran Saya">
                        <ShoppingCart :size="22" />
                    </RouterLink>
                    <div class="relative inline-block" @mouseenter="openNotif" @mouseleave="closeNotif">
                        <button class="bg-transparent border-none text-slate-500 hover:text-primary hover:bg-blue-50/50 p-2 rounded-full cursor-pointer flex items-center justify-center transition-all duration-250 relative" title="Notifikasi" type="button">
                            <Bell :size="22" />
                            <span v-if="unreadCount > 0" class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[9px] font-bold text-white leading-none">{{ unreadCount }}</span>
                        </button>
                        <div class="absolute top-[calc(100%+8px)] right-0 w-[320px] bg-white border border-slate-200 rounded-xl shadow-lg p-2.5 flex flex-col gap-1.5 z-1000 transition-all duration-250" :class="isNotifOpen ? 'opacity-100 translate-y-0 pointer-events-auto' : 'opacity-0 -translate-y-2 pointer-events-none'">
                            <div class="flex justify-between items-center px-2 py-1">
                                <span class="text-sm font-bold text-slate-900">Notifikasi</span>
                                <div class="flex gap-2">
                                    <button @click="markAllAsRead" class="text-[11px] font-semibold text-primary bg-transparent border-none cursor-pointer hover:underline">Baca Semua</button>
                                    <span class="text-slate-300">|</span>
                                    <button @click="clearAllNotifications" class="text-[11px] font-semibold text-red-500 bg-transparent border-none cursor-pointer hover:underline">Hapus</button>
                                </div>
                            </div>
                            <div class="h-px bg-slate-200 mx-1"></div>
                            <div class="max-h-[260px] overflow-y-auto flex flex-col gap-1.5 pr-0.5">
                                <div v-if="notifications.length === 0" class="text-center py-8 text-slate-400 text-xs">Tidak ada notifikasi.</div>
                                <div v-for="notif in notifications" :key="notif.id" class="p-2.5 rounded-lg border flex flex-col gap-1 transition-colors duration-150 cursor-pointer hover:bg-slate-50" :class="notif.read ? 'bg-white border-slate-100' : 'bg-blue-50/40 border-blue-100'" @click="notif.read = true; isNotifOpen = false; router.push('/bids')">
                                    <div class="flex justify-between items-start">
                                        <span class="text-[12px] font-extrabold text-slate-900">{{ notif.title }}</span>
                                        <span class="text-[10px] text-slate-400 font-mono">{{ notif.time }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 leading-normal">{{ notif.message }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
                <div v-if="authStore.isAuthenticated" class="w-px h-6 bg-slate-200"></div>
                <RouterLink v-if="authStore.isAuthenticated" to="/my-auctions" class="flex items-center gap-2 no-underline text-slate-500 hover:text-primary hover:bg-slate-900/4 p-1 px-2 rounded-full transition-all duration-250" title="Toko Saya">
                    <img src="https://p16-images-comn-sg.tokopedia-static.net/tos-alisg-i-zr7vqa5nfb-sg/img/tokopedia-lite/icons/default_v3-shopnophoto.png~tplv-zr7vqa5nfb-image.image" alt="Toko" class="w-8 h-8 rounded-full object-cover block" />
                    <span class="text-sm font-semibold text-[#212121]">Toko</span>
                </RouterLink>
                <RouterLink v-if="authStore.isAuthenticated" to="/profile" class="flex items-center gap-2 p-1 px-2 rounded-full hover:bg-slate-900/4 no-underline transition-all duration-250 [&.router-link-active]:bg-slate-900/4" title="Akun saya">
                    <img src="/avatar.webp" class="w-8 h-8 rounded-full object-cover shrink-0 shadow-[0_2px_8px_rgba(30,58,138,0.15)]" />
                    <span class="text-sm font-semibold text-[#212121]">{{ authStore.user?.name }}</span>
                </RouterLink>
                <div v-else class="flex items-center gap-2.5">
                    <RouterLink to="/login" class="px-5 py-2 text-sm font-bold border-[1.5px] border-primary hover:border-blue-700 text-primary hover:text-blue-700 bg-white hover:bg-blue-50/50 rounded-lg no-underline text-center cursor-pointer transition-all duration-250">Masuk</RouterLink>
                    <RouterLink to="/register" class="px-5 py-2 text-sm font-bold border-[1.5px] border-primary hover:border-blue-700 text-white bg-primary hover:bg-blue-700 rounded-lg no-underline text-center cursor-pointer shadow-[0_2px_6px_rgba(30,58,138,0.15)] hover:shadow-[0_4px_10px_rgba(30,58,138,0.25)] transition-all duration-250">Daftar</RouterLink>
                </div>
            </div>
        </nav>

        <nav class="sm:hidden sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200">
            <div class="flex items-center justify-between px-4 py-3">
                <button @click="isMobileSearchOpen = !isMobileSearchOpen" class="w-9 h-9 flex items-center justify-center text-slate-500 bg-transparent border-none cursor-pointer rounded-full hover:bg-slate-100" type="button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </button>
                <RouterLink to="/" class="text-[1.4rem] font-extrabold text-primary no-underline tracking-tighter">ngelelang</RouterLink>
                <button @click.stop="isNotifOpen = !isNotifOpen" class="w-9 h-9 flex items-center justify-center text-slate-500 bg-transparent border-none cursor-pointer rounded-full hover:bg-slate-100 relative" type="button">
                    <Bell :size="20" />
                    <span v-if="unreadCount > 0" class="absolute top-1 right-1 flex h-3.5 w-3.5 items-center justify-center rounded-full bg-red-500 text-[8px] font-bold text-white leading-none">{{ unreadCount }}</span>
                </button>
            </div>
            <div v-if="isMobileSearchOpen" class="px-4 pb-3">
                <div class="relative flex items-center w-full">
                    <svg class="absolute left-3.5 text-slate-400 pointer-events-none" xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input v-model="authStore.searchQuery" type="text" placeholder="Cari barang lelang..." autofocus class="w-full bg-slate-50 border border-slate-200 rounded-full px-10 py-2 text-sm font-sans text-slate-900 transition-all duration-250 focus:outline-none focus:border-primary focus:bg-white" />
                    <button v-if="authStore.searchQuery" @click="authStore.searchQuery = ''" class="absolute right-3 bg-slate-300 hover:bg-slate-400 border-none rounded-full w-[18px] h-[18px] text-xs leading-none text-white cursor-pointer flex items-center justify-center" type="button">×</button>
                </div>
            </div>
        </nav>

        <div v-if="isNotifOpen" @click.stop class="sm:hidden fixed top-[57px] inset-x-0 z-40 bg-white border-b border-slate-200 shadow-xl max-h-[70vh] flex flex-col">
            <div class="flex justify-between items-center px-4 py-3">
                <span class="text-sm font-bold text-slate-900">Notifikasi</span>
                <div class="flex gap-3 items-center">
                    <button @click="markAllAsRead" class="text-[11px] font-semibold text-primary bg-transparent border-none cursor-pointer">Baca Semua</button>
                    <span class="text-slate-300">|</span>
                    <button @click="clearAllNotifications" class="text-[11px] font-semibold text-red-500 bg-transparent border-none cursor-pointer">Hapus</button>
                </div>
            </div>
            <div class="h-px bg-slate-200 mx-4"></div>
            <div class="overflow-y-auto flex flex-col gap-2 p-4">
                <div v-if="notifications.length === 0" class="text-center py-8 text-slate-400 text-xs">Tidak ada notifikasi.</div>
                <div v-for="notif in notifications" :key="notif.id" class="p-2.5 rounded-lg border flex flex-col gap-1 cursor-pointer hover:bg-slate-50" :class="notif.read ? 'bg-white border-slate-100' : 'bg-blue-50/40 border-blue-100'" @click="notif.read = true; isNotifOpen = false; router.push('/bids')">
                    <div class="flex justify-between items-start">
                        <span class="text-[12px] font-extrabold text-slate-900">{{ notif.title }}</span>
                        <span class="text-[10px] text-slate-400 font-mono">{{ notif.time }}</span>
                    </div>
                    <p class="text-[11px] text-slate-600 leading-normal">{{ notif.message }}</p>
                </div>
            </div>
        </div>

        <RouterView class="pb-16 sm:pb-0" />

        <nav class="sm:hidden fixed bottom-0 inset-x-0 z-50 bg-white border-t border-slate-200 flex items-stretch h-16 safe-area-inset-bottom">
            <RouterLink to="/" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-slate-400 no-underline transition-colors duration-150 [&.router-link-active]:text-primary">
                <Home :size="22" />
                <span class="text-[10px] font-semibold">Beranda</span>
            </RouterLink>

            <RouterLink to="/bids" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-slate-400 no-underline transition-colors duration-150 [&.router-link-active]:text-primary">
                <ShoppingCart :size="22" />
                <span class="text-[10px] font-semibold">Penawaran</span>
            </RouterLink>

            <RouterLink to="/my-auctions" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-slate-400 no-underline transition-colors duration-150 [&.router-link-active]:text-primary">
                <Store :size="22" />
                <span class="text-[10px] font-semibold">Toko</span>
            </RouterLink>

            <RouterLink to="/profile" class="flex-1 flex flex-col items-center justify-center gap-0.5 text-slate-400 no-underline transition-colors duration-150 [&.router-link-active]:text-primary">
                <img v-if="authStore.isAuthenticated" src="/avatar.webp" class="w-6 h-6 rounded-full object-cover" />
                <User v-else :size="22" />
                <span class="text-[10px] font-semibold">Akun</span>
            </RouterLink>
        </nav>

        <div class="fixed top-6 left-1/2 -translate-x-1/2 z-1000 flex flex-col gap-3 w-full max-w-[420px] px-4 pointer-events-none">
            <div
                v-for="alert in authStore.alerts"
                :key="alert.id"
                class="bg-white border border-slate-200 rounded-xl p-4 shadow-lg text-slate-900 flex items-center justify-between gap-3 pointer-events-auto overflow-hidden relative animate-slide-down-fade"
            >
                <div class="grow flex items-center gap-2.5">
                    <CheckCircle2 v-if="alert.type === 'success'" :size="20" class="text-emerald-500 shrink-0" />
                    <AlertCircle v-else-if="alert.type === 'danger'" :size="20" class="text-red-500 shrink-0" />
                    <AlertTriangle v-else-if="alert.type === 'warning'" :size="20" class="text-amber-500 shrink-0" />
                    <Info v-else :size="20" class="text-blue-600 shrink-0" />

                    <span class="text-sm font-semibold text-slate-800 leading-snug pr-2">{{ alert.message }}</span>
                </div>

                <button
                    @click="authStore.removeAlert(alert.id)"
                    class="text-slate-400 hover:text-slate-600 bg-transparent border-none cursor-pointer transition-colors duration-150 p-0.5 flex items-center justify-center shrink-0"
                    title="Tutup"
                >
                    <X :size="16" />
                </button>

                <!-- progress bar ngecil otomatis 6 detik, sesuai timer di authStore.showAlert -->
                <div
                    class="absolute bottom-0 left-0 h-[3px] animate-shrink-progress"
                    :class="alert.type === 'danger' ? 'bg-red-500' : alert.type === 'success' ? 'bg-emerald-500' : alert.type === 'warning' ? 'bg-amber-500' : 'bg-blue-600'"
                ></div>
            </div>
        </div>

        <!-- confirm modal global, dipanggil via authStore.showConfirm() -->
        <div v-if="authStore.confirmModal" class="fixed inset-0 z-2000 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-[2px] transition-opacity duration-300" @click="handleConfirm(false)"></div>

            <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-[400px] overflow-hidden relative z-10 flex flex-col p-6 items-center text-center animate-modal-scale-in">
                <div class="p-3.5 rounded-full mb-4 inline-flex items-center justify-center shrink-0" :class="confirmBgClass">
                    <AlertCircle v-if="authStore.confirmModal.options.type === 'danger'" :size="28" class="text-red-500" />
                    <CheckCircle2 v-else-if="authStore.confirmModal.options.type === 'success'" :size="28" class="text-emerald-500" />
                    <AlertTriangle v-else-if="authStore.confirmModal.options.type === 'warning'" :size="28" class="text-amber-500" />
                    <Info v-else :size="28" class="text-blue-600" />
                </div>

                <h3 class="text-lg font-bold text-slate-900 leading-tight mb-2">
                    {{ authStore.confirmModal.options.title }}
                </h3>

                <p class="text-sm text-slate-500 leading-relaxed mb-6">
                    {{ authStore.confirmModal.options.message }}
                </p>

                <div class="flex gap-3 w-full mt-auto">
                    <button
                        @click="handleConfirm(false)"
                        class="flex-1 py-3 text-sm font-bold text-slate-500 hover:text-slate-700 bg-slate-100 hover:bg-slate-200/80 rounded-xl border border-slate-200 cursor-pointer transition-all duration-150"
                        type="button"
                    >
                        {{ authStore.confirmModal.options.cancelText }}
                    </button>
                    <button
                        @click="handleConfirm(true)"
                        class="flex-1 py-3 text-sm font-bold text-white rounded-xl border-none cursor-pointer shadow-md transition-all duration-150"
                        :class="confirmBtnClass"
                        type="button"
                    >
                        {{ authStore.confirmModal.options.confirmText }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
