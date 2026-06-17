<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed, nextTick, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/axios'
import { useAuthStore } from '@/stores/authStore'
import { useAuctionStore } from '@/stores/auctionStore'
import echo from '@/api/echo'
import {
    MessageSquare,
    UserPlus,
    UserMinus,
    Bell,
    Eye,
    Crown
} from '@lucide/vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const auctionStore = useAuctionStore()
const { currentAuction: auction, bids, loadingDetail: loading } = storeToRefs(auctionStore)

const auctionId = route.params.id as string
const bidAmount = ref<number | null>(null)
const MAX_BID = 9_999_999_999
const formattedBidAmount = computed({
    get() {
        if (bidAmount.value === null || bidAmount.value === undefined) return ''
        return 'Rp ' + Number(bidAmount.value).toLocaleString('id-ID')
    },
    set(value: string) {
        const cleanValue = value.replace(/[^0-9]/g, '')
        bidAmount.value = cleanValue ? Number(cleanValue) : null
    }
})
const submitting = ref(false)
const onlineViewersCount = ref(1)
const activeImageIndex = ref(0)

const now = ref(new Date().getTime())
let timerId: any = null
const showBidModal = ref(false)
const isChatOpen = ref(false)

const chatMessages = ref<any[]>([])

const formatToTimeOnly = (dateStr: string) => {
    if (!dateStr) return ''
    const date = new Date(dateStr)
    return [
        date.getHours().toString().padStart(2, '0'),
        date.getMinutes().toString().padStart(2, '0'),
        date.getSeconds().toString().padStart(2, '0')
    ].join(':')
}

// fetch riwayat chat + bid dari DB, digabung terus diurutin kronologis
const fetchChatHistory = async () => {
    try {
        const [chatRes, bidsRes] = await Promise.all([
            api.get(`/api/auctions/${auctionId}/chat`),
            api.get(`/api/auctions/${auctionId}/bids`)
        ])
        
        const combined: any[] = []
        
        chatRes.data.forEach((msg: any) => {
            combined.push({
                system: false,
                type: 'chat',
                user_name: msg.sender_name,
                message: msg.message,
                raw_time: new Date(msg.created_at).getTime(),
                created_at: formatToTimeOnly(msg.created_at)
            })
        })
        
        // API-nya kasih data terbaru duluan, dibalik biar kronologis
        const sortedBids = [...bidsRes.data].reverse()
        sortedBids.forEach((bid: any) => {
            const rawTime = new Date(bid.created_at).getTime()
            const formattedTime = formatToTimeOnly(bid.created_at)
            
            combined.push({
                system: true,
                type: 'bid',
                user_name: bid.bidder_name,
                amount: bid.amount,
                message: `${bid.bidder_name} menawar Rp ${Number(bid.amount).toLocaleString('id-ID')}`,
                raw_time: rawTime,
                created_at: formattedTime
            })
            
            combined.push({
                system: true,
                type: 'highest_bid',
                user_name: bid.bidder_name,
                message: `${bid.bidder_name} memimpin lelang`,
                amount: bid.amount,
                raw_time: rawTime + 1, // +1ms biar kartu highest_bid muncul tepat setelah kartu bid
                created_at: formattedTime
            })
        })
        
        combined.sort((a, b) => a.raw_time - b.raw_time)
        
        chatMessages.value = combined
        
        nextTick(() => {
            if (chatContainerRef.value) {
                chatContainerRef.value.scrollTop = chatContainerRef.value.scrollHeight
            }
        })
    } catch (error) {
        console.error('Failed to load live chat history:', error)
    }
}

// batasin pesan di memory max 300, biar gak numpuk di lelang yang panjang
watch(chatMessages, (newVal) => {
    if (newVal.length > 300) {
        chatMessages.value = newVal.slice(-300)
    }
}, { deep: true })

watch(isChatOpen, (newVal) => {
    if (newVal) {
        nextTick(() => {
            if (chatContainerRef.value) {
                chatContainerRef.value.scrollTop = chatContainerRef.value.scrollHeight
            }
        })
    }
})

const getFormattedTime = () => {
    const d = new Date()
    return [
        d.getHours().toString().padStart(2, '0'),
        d.getMinutes().toString().padStart(2, '0'),
        d.getSeconds().toString().padStart(2, '0')
    ].join(':')
}

const chatInput = ref('')
const chatContainerRef = ref<HTMLElement | null>(null)
const floatingReactions = ref<any[]>([])

const reactionsList = ['👍', '❤️', '🔥', '😮', '🚀', '😂', '👏', '🎉']

const isSoundMuted = computed(() => localStorage.getItem('settings_sound_enabled') === 'false')

const playGavelSound = () => {
    if (isSoundMuted.value) return
    try {
        const AudioContext = window.AudioContext || (window as any).webkitAudioContext
        if (!AudioContext) return
        const ctx = new AudioContext()
        
        const osc = ctx.createOscillator()
        const gain = ctx.createGain()
        
        osc.type = 'triangle'
        osc.frequency.setValueAtTime(120, ctx.currentTime)
        osc.frequency.exponentialRampToValueAtTime(10, ctx.currentTime + 0.15)
        
        gain.gain.setValueAtTime(0.8, ctx.currentTime)
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.15)
        
        osc.connect(gain)
        gain.connect(ctx.destination)
        
        osc.start()
        osc.stop(ctx.currentTime + 0.2)
    } catch (e) {
        console.error('Failed to play gavel sound:', e)
    }
}

const playCashRegisterSound = () => {
    if (isSoundMuted.value) return
    try {
        const AudioContext = window.AudioContext || (window as any).webkitAudioContext
        if (!AudioContext) return
        const ctx = new AudioContext()
        
        const now = ctx.currentTime
        const osc1 = ctx.createOscillator()
        const osc2 = ctx.createOscillator()
        const gain = ctx.createGain()
        
        osc1.type = 'sine'
        osc1.frequency.setValueAtTime(1200, now)
        
        osc2.type = 'sine'
        osc2.frequency.setValueAtTime(1500, now)
        
        gain.gain.setValueAtTime(0.4, now)
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.8)
        
        osc1.connect(gain)
        osc2.connect(gain)
        gain.connect(ctx.destination)
        
        osc1.start()
        osc2.start()
        
        osc1.stop(now + 0.9)
        osc2.stop(now + 0.9)
    } catch (e) {
        console.error('Failed to play bell sound:', e)
    }
}

const speakOutbidNotification = (bidderName: string) => {
    if (isSoundMuted.value) return
    try {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel()
            const utterance = new SpeechSynthesisUtterance(`Tawaran Anda tersalip oleh ${bidderName}!`)
            utterance.lang = 'id-ID'
            utterance.rate = 1.05
            utterance.pitch = 1.0
            window.speechSynthesis.speak(utterance)
        }
    } catch (e) {
        console.error('Speech synthesis failed:', e)
    }
}

const currentUserId = computed(() => {
    const id = localStorage.getItem('user_id')
    return id ? Number(id) : null
})

const minimumBidRequired = computed(() => {
    if (!auction.value) return 0
    return Number(auction.value.current_price) + Number(auction.value.bid_increment)
})

watch(minimumBidRequired, (newMin) => {
    if (bidAmount.value === null || bidAmount.value < newMin) {
        bidAmount.value = newMin
    }
}, { immediate: true })

const incrementBid = () => {
    const inc = Number(auction.value?.bid_increment) || 100000
    if (bidAmount.value === null || bidAmount.value === undefined) {
        bidAmount.value = minimumBidRequired.value
    }
    bidAmount.value = Math.min(bidAmount.value + inc, MAX_BID)
}

const decrementBid = () => {
    const inc = Number(auction.value?.bid_increment) || 100000
    if (bidAmount.value === null || bidAmount.value === undefined) {
        bidAmount.value = minimumBidRequired.value
    }
    if (bidAmount.value - inc >= minimumBidRequired.value) {
        bidAmount.value -= inc
    }
}

const isOwner = computed(() => {
    return auction.value && auction.value.user_id === currentUserId.value
})

const showBuyNow = computed(() => {
    if (!auction.value || !auction.value.buy_now_price) return false
    return Number(auction.value.current_price) < Number(auction.value.buy_now_price)
})

const fetchAuctionDetails = async () => {
    try {
        await auctionStore.fetchAuction(auctionId)
    } catch (error) {
        console.error('Failed to fetch auction details:', error)
        authStore.showAlert('Lelang tidak ditemukan!', 'danger')
        router.push('/')
    }
}

const fetchBidHistory = async () => {
    await auctionStore.fetchBids(auctionId)
}

const placeBid = async () => {
    if (!authStore.isAuthenticated) {
        authStore.showAlert('Silakan login terlebih dahulu untuk menawar!', 'warning')
        router.push('/login')
        return
    }

    if (isOwner.value) {
        authStore.showAlert('Tidak dapat menawar lelang milik sendiri!', 'danger')
        return
    }

    if (!bidAmount.value || bidAmount.value < minimumBidRequired.value) {
        authStore.showAlert(`Bid minimal adalah Rp ${minimumBidRequired.value.toLocaleString('id-ID')}`, 'danger')
        return
    }

    if (bidAmount.value > MAX_BID) {
        authStore.showAlert(`Jumlah tawaran terlalu besar. Maksimal Rp ${MAX_BID.toLocaleString('id-ID')}`, 'danger')
        return
    }

    submitting.value = true
    try {
        await api.post(`/api/auctions/${auctionId}/bid`, {
            amount: bidAmount.value
        })
        authStore.showAlert('Bid Anda berhasil ditempatkan!', 'success')
        triggerConfetti()
        playGavelSound()
        bidAmount.value = null
        showBidModal.value = false
        await Promise.all([fetchAuctionDetails(), fetchBidHistory()])
    } catch (error: any) {
        const raw = error.response?.data?.message || ''
        const isTechnical = !raw || raw.includes('22003') || raw.toLowerCase().includes('sqlstate') || raw.toLowerCase().includes('http status code') || raw.toLowerCase().includes('server error')
        const msg = isTechnical ? 'Terjadi kesalahan pada server. Pastikan jumlah tawaran wajar dan coba lagi.' : raw
        authStore.showAlert(msg, 'danger')
    } finally {
        submitting.value = false
    }
}

const buyNow = async () => {
    if (!authStore.isAuthenticated) {
        authStore.showAlert('Silakan login terlebih dahulu untuk membeli!', 'warning')
        router.push('/login')
        return
    }

    if (isOwner.value) {
        authStore.showAlert('Tidak dapat membeli lelang milik sendiri!', 'danger')
        return
    }

    const confirmed = await authStore.showConfirm({
        title: 'Beli Sekarang',
        message: `Apakah Anda yakin ingin membeli barang ini langsung seharga Rp ${Number(auction.value?.buy_now_price).toLocaleString('id-ID')}?`,
        confirmText: 'Ya, Beli',
        cancelText: 'Batal',
        type: 'success'
    })
    if (!confirmed) {
        return
    }

    submitting.value = true
    try {
        await api.post(`/api/auctions/${auctionId}/buy-now`, {})
        authStore.showAlert('Pembelian langsung berhasil!', 'success')
        triggerConfetti()
        playCashRegisterSound()
        await Promise.all([fetchAuctionDetails(), fetchBidHistory()])
    } catch (error: any) {
        const msg = error.response?.data?.message || 'Gagal melakukan pembelian langsung'
        authStore.showAlert(msg, 'danger')
    } finally {
        submitting.value = false
    }
}

const endAuction = async () => {
    if (!isOwner.value) return

    const confirmed = await authStore.showConfirm({
        title: 'Akhiri Lelang',
        message: 'Apakah Anda yakin ingin mengakhiri lelang ini secara manual? Pemenang akan ditentukan dari penawaran tertinggi saat ini.',
        confirmText: 'Ya, Akhiri',
        cancelText: 'Batal',
        type: 'danger'
    })
    if (!confirmed) {
        return
    }

    submitting.value = true
    try {
        await api.post(`/api/auctions/${auctionId}/end`, {})
        authStore.showAlert('Lelang berhasil diakhiri secara manual!', 'success')
        await Promise.all([fetchAuctionDetails(), fetchBidHistory()])
    } catch (error: any) {
        const msg = error.response?.data?.message || 'Gagal mengakhiri lelang'
        authStore.showAlert(msg, 'danger')
    } finally {
        submitting.value = false
    }
}

const sendChat = async () => {
    if (!authStore.isAuthenticated) {
        authStore.showAlert('Silakan login terlebih dahulu untuk mengirim pesan!', 'warning')
        router.push('/login')
        return
    }

    if (!chatInput.value.trim()) return

    try {
        await api.post(`/api/auctions/${auctionId}/chat`, {
            message: chatInput.value
        })
        chatInput.value = ''
    } catch (error: any) {
        console.error('Failed to send chat message:', error)
        authStore.showAlert('Gagal mengirim pesan chat.', 'danger')
    }
}

const sendReaction = async (emoji: string) => {
    if (!authStore.isAuthenticated) {
        authStore.showAlert('Silakan login terlebih dahulu untuk memberikan reaksi!', 'warning')
        router.push('/login')
        return
    }

    triggerFloatingReaction(emoji)

    try {
        await api.post(`/api/auctions/${auctionId}/reaction`, {
            reaction: emoji
        })
    } catch (error: any) {
        console.error('Failed to send reaction:', error)
    }
}
const triggerFloatingReaction = (emoji: string) => {
    const id = Date.now() + Math.random()
    const leftOffset = Math.random() * 80 + 10
    const rotation = Math.random() * 40 - 20
    const duration = Math.random() * 1.5 + 1.5

    const style = {
        left: `${leftOffset}%`,
        transform: `rotate(${rotation}deg)`,
        animationDuration: `${duration}s`
    }

    floatingReactions.value.push({ id, emoji, style })

    setTimeout(() => {
        floatingReactions.value = floatingReactions.value.filter((r) => r.id !== id)
    }, duration * 1000)
}
const triggerConfetti = () => {
    const canvas = document.createElement('canvas')
    canvas.style.position = 'fixed'
    canvas.style.top = '0'
    canvas.style.left = '0'
    canvas.style.width = '100%'
    canvas.style.height = '100%'
    canvas.style.pointerEvents = 'none'
    canvas.style.zIndex = '99999'
    document.body.appendChild(canvas)

    const ctx = canvas.getContext('2d')
    if (!ctx) return

    const width = (canvas.width = window.innerWidth)
    const height = (canvas.height = window.innerHeight)

    const colors = ['#6366f1', '#a855f7', '#ec4899', '#3b82f6', '#10b981', '#f59e0b', '#ef4444']
    const particles: any[] = []

    const createParticle = (x: number, y: number, angle: number) => {
        const velocity = Math.random() * 15 + 10
        const angleRad = (angle * Math.PI) / 180
        return {
            x,
            y,
            vx: Math.cos(angleRad) * velocity + (Math.random() - 0.5) * 4,
            vy: Math.sin(angleRad) * velocity + (Math.random() - 0.5) * 4,
            r: Math.random() * 5 + 3,
            color: colors[Math.floor(Math.random() * colors.length)],
            opacity: 1,
            rotation: Math.random() * 360,
            rotationSpeed: (Math.random() - 0.5) * 10,
            gravity: 0.4,
            drag: 0.98
        }
    }

    for (let i = 0; i < 60; i++) {
        particles.push(createParticle(0, height, -Math.random() * 45 - 15))
        particles.push(createParticle(width, height, -Math.random() * 45 - 120))
    }

    let animationFrameId: number
    const draw = () => {
        ctx.clearRect(0, 0, width, height)
        let active = false

        particles.forEach((p) => {
            p.vx *= p.drag
            p.vy *= p.drag
            p.vy += p.gravity
            p.x += p.vx
            p.y += p.vy
            p.rotation += p.rotationSpeed
            p.opacity -= 0.008

            if (p.opacity > 0 && p.y < height + 50 && p.x > -50 && p.x < width + 50) {
                active = true
                ctx.save()
                ctx.translate(p.x, p.y)
                ctx.rotate((p.rotation * Math.PI) / 180)
                ctx.fillStyle = p.color
                ctx.globalAlpha = p.opacity
                ctx.fillRect(-p.r, -p.r / 2, p.r * 2, p.r)
                ctx.restore()
            }
        })

        if (active) {
            animationFrameId = requestAnimationFrame(draw)
        } else {
            cancelAnimationFrame(animationFrameId)
            if (document.body.contains(canvas)) {
                document.body.removeChild(canvas)
            }
        }
    }

    draw()
}

let presenceChannel: any = null

const ensureEndedChatMessage = () => {
    if (auction.value && auction.value.status === 'ended') {
        const hasEndedMsg = chatMessages.value.some(msg => msg.type === 'auction_ended')
        if (!hasEndedMsg) {
            const winner = bids.value[0]
            chatMessages.value.push({
                system: true,
                type: 'auction_ended',
                winner_name: winner ? winner.bidder_name : null,
                amount: winner ? winner.amount : null,
                created_at: getFormattedTime()
            })
            nextTick(() => {
                if (chatContainerRef.value) {
                    chatContainerRef.value.scrollTop = chatContainerRef.value.scrollHeight
                }
            })
        }
    }
}

onMounted(async () => {
    loading.value = true
    await Promise.all([fetchAuctionDetails(), fetchBidHistory(), fetchChatHistory()])
    ensureEndedChatMessage()
    loading.value = false

    timerId = window.setInterval(() => {
        now.value = new Date().getTime()
    }, 1000)

    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission()
    }

    echo.channel(`auction.${auctionId}`)
        .listen('.bid.placed', (event: any) => {

            const previousHighestBid = bids.value[0]
            const isOutbid = previousHighestBid &&
                             Number(previousHighestBid.user_id) === Number(currentUserId.value) &&
                             Number(event.user_id) !== Number(currentUserId.value)
            const isOwnBid = Number(event.user_id) === Number(currentUserId.value)

            if (auction.value) {
                auction.value.current_price = event.amount
                if (event.ends_at) {
                    auction.value.ends_at = event.ends_at
                }
            }
            fetchBidHistory()

            if (isOutbid) {
                triggerConfetti()
                speakOutbidNotification(event.bidder_name)
                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification('Tawaran Anda Tersalip!', {
                        body: `Seseorang baru saja menawar Rp ${Number(event.amount).toLocaleString('id-ID')} pada barang "${auction.value?.title}".`,
                        icon: '/favicon.ico'
                    })
                }
            } else if (!isOwnBid) {
                triggerConfetti()
                playGavelSound()
            }

            chatMessages.value.push({
                system: true,
                type: 'bid',
                user_name: event.bidder_name,
                amount: event.amount,
                message: `${event.bidder_name} menawar Rp ${Number(event.amount).toLocaleString('id-ID')}`,
                created_at: getFormattedTime()
            })
            chatMessages.value.push({
                system: true,
                type: 'highest_bid',
                user_name: event.bidder_name,
                message: `${event.bidder_name} memimpin lelang`,
                amount: event.amount,
                created_at: getFormattedTime()
            })
            nextTick(() => {
                if (chatContainerRef.value) {
                    chatContainerRef.value.scrollTop = chatContainerRef.value.scrollHeight
                }
            })
        })
        .listen('.auction.ended', (event: any) => {
            if (auction.value) {
                auction.value.status = 'ended'
            }
            fetchAuctionDetails()
            fetchBidHistory()
            triggerConfetti()
            playCashRegisterSound()
            
            chatMessages.value.push({
                system: true,
                type: 'auction_ended',
                winner_name: event.winner ? event.winner.name : null,
                amount: event.winner ? event.winner.amount : null,
                created_at: getFormattedTime()
            })
            nextTick(() => {
                if (chatContainerRef.value) {
                    chatContainerRef.value.scrollTop = chatContainerRef.value.scrollHeight
                }
            })

            if (event.winner) {
                authStore.showAlert(`Lelang telah berakhir! Pemenang: ${event.winner.name} dengan bid Rp ${Number(event.winner.amount).toLocaleString('id-ID')}`, 'success')
                
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel()
                    const winUtterance = new SpeechSynthesisUtterance(`Lelang berakhir. Pemenangnya adalah ${event.winner.name}!`)
                    winUtterance.lang = 'id-ID'
                    window.speechSynthesis.speak(winUtterance)
                }
            } else {
                authStore.showAlert('Lelang berakhir tanpa ada pemenang.', 'info')
            }
        })
        .listen('.chat.message', (event: any) => {
            chatMessages.value.push({
                system: false,
                type: 'chat',
                user_name: event.user_name,
                message: event.message,
                created_at: event.created_at || getFormattedTime()
            })
            nextTick(() => {
                if (chatContainerRef.value) {
                    chatContainerRef.value.scrollTop = chatContainerRef.value.scrollHeight
                }
            })
        })
        .listen('.auction.reaction', (event: any) => {
            triggerFloatingReaction(event.reaction)
        })

    if (authStore.isAuthenticated) {
        presenceChannel = echo.join(`presence-auction.${auctionId}`)
            .here((users: any[]) => {
                onlineViewersCount.value = users.length
            })
            .joining((user: any) => {
                onlineViewersCount.value++
                chatMessages.value.push({
                    system: true,
                    type: 'join',
                    user_name: user.name,
                    message: `${user.name} bergabung ke lelang`,
                    created_at: getFormattedTime()
                })
                nextTick(() => {
                    if (chatContainerRef.value) {
                        chatContainerRef.value.scrollTop = chatContainerRef.value.scrollHeight
                    }
                })
            })
            .leaving((user: any) => {
                onlineViewersCount.value--
                chatMessages.value.push({
                    system: true,
                    type: 'leave',
                    user_name: user.name,
                    message: `${user.name} meninggalkan lelang`,
                    created_at: getFormattedTime()
                })
                nextTick(() => {
                    if (chatContainerRef.value) {
                        chatContainerRef.value.scrollTop = chatContainerRef.value.scrollHeight
                    }
                })
            })
    }
})

onUnmounted(() => {
    echo.leave(`auction.${auctionId}`)

    if (presenceChannel) {
        echo.leave(`presence-auction.${auctionId}`)
    }

    if (timerId) {
        clearInterval(timerId)
    }

    auctionStore.clearCurrentAuction()
})

const targetTime = computed(() => {
    if (!auction.value) return 0
    if (auction.value.status === 'scheduled' && auction.value.starts_at) {
        return new Date(auction.value.starts_at).getTime()
    }
    return new Date(auction.value.ends_at).getTime()
})

const countdownDays = computed(() => {
    if (!auction.value || !targetTime.value || auction.value.status === 'ended') return '00'
    const diff = targetTime.value - now.value
    if (diff <= 0) return '00'
    const days = Math.floor(diff / (1000 * 60 * 60 * 24))
    return days.toString().padStart(2, '0')
})

const countdownHours = computed(() => {
    if (!auction.value || !targetTime.value || auction.value.status === 'ended') return '00'
    const diff = targetTime.value - now.value
    if (diff <= 0) return '00'
    const hours = Math.floor((diff / (1000 * 60 * 60)) % 24)
    return hours.toString().padStart(2, '0')
})

const countdownMinutes = computed(() => {
    if (!auction.value || !targetTime.value || auction.value.status === 'ended') return '00'
    const diff = targetTime.value - now.value
    if (diff <= 0) return '00'
    const minutes = Math.floor((diff / (1000 * 60)) % 60)
    return minutes.toString().padStart(2, '0')
})

const countdownSeconds = computed(() => {
    if (!auction.value || !targetTime.value || auction.value.status === 'ended') return '00'
    const diff = targetTime.value - now.value
    if (diff <= 0) return '00'
    const seconds = Math.floor((diff / 1000) % 60)
    return seconds.toString().padStart(2, '0')
})

const AVATAR_URL = '/avatar.webp'

const getBidderAvatar = () => AVATAR_URL
const getChatUserAvatar = () => AVATAR_URL

const formatRelativeTime = (dateStr: string, currentTimestamp: number) => {
    if (!dateStr) return ''
    try {
        let date: Date
        if (/^\d{2}:\d{2}:\d{2}$/.test(dateStr)) {
            const parts = dateStr.split(':').map(Number)
            const h = parts[0] ?? 0
            const m = parts[1] ?? 0
            const s = parts[2] ?? 0
            date = new Date(currentTimestamp)
            date.setHours(h, m, s, 0)
        } else {
            date = new Date(dateStr)
        }
        
        if (isNaN(date.getTime())) {
            return dateStr
        }

        const diffMs = currentTimestamp - date.getTime()
        const diffSecs = Math.floor(diffMs / 1000)

        if (diffSecs <= 0) return 'baru saja'
        if (diffSecs < 60) return `${diffSecs} detik yang lalu`

        const diffMins = Math.floor(diffSecs / 60)
        if (diffMins < 60) return `${diffMins} menit yang lalu`

        const diffHours = Math.floor(diffMins / 60)
        if (diffHours < 24) return `${diffHours} jam yang lalu`

        const diffDays = Math.floor(diffHours / 24)
        return `${diffDays} hari yang lalu`
    } catch {
        return dateStr
    }
}

const isZooming = ref(false)
const zoomOriginX = ref(50)
const zoomOriginY = ref(50)
const zoomContainerRef = ref<HTMLElement | null>(null)

const onImageMouseMove = (e: MouseEvent) => {
    if (!zoomContainerRef.value) return
    const rect = zoomContainerRef.value.getBoundingClientRect()
    const x = Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100))
    const y = Math.max(0, Math.min(100, ((e.clientY - rect.top) / rect.height) * 100))
    zoomOriginX.value = x
    zoomOriginY.value = y
    isZooming.value = true
}

const onImageMouseLeave = () => {
    isZooming.value = false
}

const isDraggingChat = ref(false)
const chatDragOffsetY = ref(0)
let chatDragStartY = 0

const onChatTouchStart = (e: TouchEvent) => {
    const firstTouch = e.touches[0]
    if (!firstTouch) return
    isDraggingChat.value = true
    chatDragStartY = firstTouch.clientY
    chatDragOffsetY.value = 0
}

const onChatTouchMove = (e: TouchEvent) => {
    if (!isDraggingChat.value) return
    const firstTouch = e.touches[0]
    if (!firstTouch) return
    const currentY = firstTouch.clientY
    const diffY = currentY - chatDragStartY
    
    if (diffY > 0) {
        chatDragOffsetY.value = diffY
        
        if (e.cancelable) {
            e.preventDefault()
        }
    }
}

const onChatTouchEnd = () => {
    if (!isDraggingChat.value) return
    isDraggingChat.value = false

    if (chatDragOffsetY.value > 100) {
        isChatOpen.value = false
    }

    chatDragOffsetY.value = 0
}
</script>

<template>
    <div class="bg-white min-h-[calc(100vh-70px)] pb-[60px]">
        <div class="max-w-[1088px] mx-auto px-5 py-10">
            <nav class="hidden sm:flex items-center gap-1.5 mb-6 text-[13px]">
                <RouterLink to="/" class="text-slate-400 no-underline hover:text-slate-700 transition-colors duration-150 font-medium">
                    Beranda
                </RouterLink>
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-slate-300 shrink-0"><polyline points="9 18 15 12 9 6"/></svg>
                <RouterLink v-if="auction?.category" :to="`/?category=${encodeURIComponent(auction.category)}`" class="text-slate-400 no-underline hover:text-slate-700 transition-colors duration-150 font-medium truncate max-w-[140px]">
                    {{ auction.category }}
                </RouterLink>
                <RouterLink v-else to="/" class="text-slate-400 no-underline hover:text-slate-700 transition-colors duration-150 font-medium">
                    Semua
                </RouterLink>
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-slate-300 shrink-0"><polyline points="9 18 15 12 9 6"/></svg>
                <span class="text-slate-700 font-semibold truncate max-w-[260px]">{{ auction?.title ?? '...' }}</span>
            </nav>

            <div v-if="loading" class="text-center py-10 text-slate-500">
                <div class="border-[3px] border-slate-100 border-t-blue-600 rounded-full w-[26px] h-[26px] mx-auto mb-2 animate-spin"></div>
                <h2>Memuat rincian lelang...</h2>
            </div>

            <div v-else-if="!auction" class="text-center py-10 text-slate-500">
                <h2>Lelang tidak ditemukan.</h2>
            </div>

            <template v-else>
                <div>
                    <div class="grid grid-cols-1 lg:grid-cols-[1.2fr_1fr] gap-[28px] lg:gap-[36px] lg:items-start">
                        <div class="flex flex-col gap-3.5 lg:h-auto">
                        <div class="flex flex-col gap-3 relative w-full bg-transparent border-none p-0 lg:flex-row lg:items-start lg:justify-start lg:gap-3">
                            
                            <div v-if="auction.image_urls && auction.image_urls.length > 1" class="flex flex-row justify-center lg:justify-start gap-2 w-full overflow-x-auto py-1 order-2 lg:flex-col lg:w-24 lg:h-[420px] lg:shrink-0 lg:order-1 lg:overflow-y-auto lg:gap-3 scrollbar-none [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                                <div 
                                    v-for="(url, idx) in auction.image_urls" 
                                    :key="idx" 
                                    class="w-[60px] h-[60px] rounded-lg overflow-hidden cursor-pointer border-2 shrink-0 transition-all duration-200 bg-slate-50 lg:w-24 lg:h-24"
                                    :class="idx === activeImageIndex ? 'border-slate-900' : 'border-slate-200'"
                                    @click="activeImageIndex = Number(idx)"
                                >
                                    <img :src="url" class="w-full h-full object-cover" loading="lazy" decoding="async" />
                                </div>
                            </div>

                            <div
                                ref="zoomContainerRef"
                                @mousemove="onImageMouseMove"
                                @mouseleave="onImageMouseLeave"
                                class="rounded-xl w-full aspect-square flex items-center justify-center overflow-hidden relative border border-slate-200 lg:w-[430px] lg:h-[430px] lg:max-w-full lg:ml-0 lg:mr-0 lg:order-2 select-none"
                                :class="isZooming ? 'cursor-grab' : 'cursor-pointer'"
                                style="background: repeating-linear-gradient(90deg, #f8fafc, #f8fafc 24px, #e2e8f0 24px, #e2e8f0 25px);"
                            >
                                <img
                                    v-if="auction.image_urls && auction.image_urls.length > 0"
                                    :src="auction.image_urls[activeImageIndex]"
                                    class="w-full h-full object-cover rounded-xl pointer-events-none"
                                    :style="isZooming
                                        ? { transform: 'scale(2.2)', transformOrigin: `${zoomOriginX}% ${zoomOriginY}%`, transition: 'transform 0s' }
                                        : { transform: 'scale(1)', transformOrigin: 'center center', transition: 'transform 0.25s ease' }"
                                    alt="Foto Barang"
                                />
                                <img
                                    v-else
                                    src="/placeholder-image.png"
                                    class="w-full h-full object-cover rounded-xl pointer-events-none"
                                    alt="Foto Barang"
                                />

                            </div>
                        </div>
                    </div>
                    <div class="info-column">
                        
                        <div class="flex items-center gap-1.5 mb-2.5 text-[11px] text-slate-400 font-bold uppercase tracking-wide">
                            <span>{{ auction.category || 'Karya Seni' }}</span>
                            <span class="text-slate-300">•</span>
                            <span class="text-slate-500 font-semibold normal-case">Oleh {{ auction.user_name || 'Penjual' }}</span>
                        </div>

                        <h1 class="product-title-text-screenshot text-[1.85rem] font-[850] text-black leading-[1.15] mb-1 font-sans tracking-tight">
                            {{ auction.title }}
                        </h1>

                        <p class="product-description-screenshot text-[0.88rem] text-slate-500 leading-normal mb-4 font-normal font-sans">
                            {{ auction.description || 'Barang seni lelang istimewa UAS-Auction. Silakan tempatkan tawaran terbaik Anda.' }}
                        </p>

                        <div class="current-bid-section-screenshot mb-4">
                            <span class="text-[0.8rem] text-slate-500 font-medium block mb-px normal-case">Penawaran saat ini:</span>
                            <div class="text-[2.1rem] font-black text-black font-sans tracking-[-0.03em] leading-none">
                                Rp {{ Number(auction.current_price).toLocaleString('id-ID') }}
                            </div>
                            <div v-if="showBuyNow" class="text-[0.8rem] text-slate-500 font-medium mt-1 font-sans">
                                Harga beli sekarang: 
                                <span class="font-bold text-primary text-[0.9rem] ml-[2px]">
                                    Rp {{ Number(auction.buy_now_price).toLocaleString('id-ID') }}
                                </span>
                            </div>
                        </div>

                        <div class="mb-4">
                            <span class="text-[0.85rem] font-extrabold text-black underline underline-offset-4 inline-block mb-[10px] font-sans">
                                {{ auction?.status === 'scheduled' ? 'Mulai dalam:' : 'Sisa waktu:' }}
                            </span>

                            <div class="timer-countdown-layout flex gap-2 max-w-full">
                                <div class="timer-card-screenshot flex-1 min-w-[55px] bg-white border border-slate-200 rounded-[6px] py-2 px-1 text-center box-border">
                                    <div class="text-[1.4rem] font-[850] text-black leading-none font-sans tracking-[-0.02em]">{{ countdownDays }}</div>
                                    <div class="text-[0.65rem] text-slate-500 font-medium mt-[2px] font-sans">Hari</div>
                                </div>
                                <div class="timer-card-screenshot flex-1 min-w-[55px] bg-white border border-slate-200 rounded-[6px] py-2 px-1 text-center box-border">
                                    <div class="text-[1.4rem] font-[850] text-black leading-none font-sans tracking-[-0.02em]">{{ countdownHours }}</div>
                                    <div class="text-[0.65rem] text-slate-500 font-medium mt-[2px] font-sans">Jam</div>
                                </div>
                                <div class="timer-card-screenshot flex-1 min-w-[55px] bg-white border border-slate-200 rounded-[6px] py-2 px-1 text-center box-border">
                                    <div class="text-[1.4rem] font-[850] text-black leading-none font-sans tracking-[-0.02em]">{{ countdownMinutes }}</div>
                                    <div class="text-[0.65rem] text-slate-500 font-medium mt-[2px] font-sans">Menit</div>
                                </div>
                                <div class="timer-card-screenshot flex-1 min-w-[55px] bg-white border border-slate-200 rounded-[6px] py-2 px-1 text-center box-border">
                                    <div class="text-[1.4rem] font-[850] text-black leading-none font-sans tracking-[-0.02em]">{{ countdownSeconds }}</div>
                                    <div class="text-[0.65rem] text-slate-500 font-medium mt-[2px] font-sans">Detik</div>
                                </div>
                            </div>
                        </div>

                        <div v-if="bids.length > 0" class="text-[0.85rem] text-slate-600 mb-4 font-medium font-sans flex items-center gap-1.5 h-5">
                            <span>{{ auction?.status === 'ended' ? 'Pemenang lelang:' : 'Penawaran tertinggi oleh:' }}</span>
                            <strong class="text-black font-bold">{{ bids[0]?.bidder_name }}</strong>
                            <Crown :size="16" class="text-amber-500 fill-amber-500 inline-block shrink-0" />
                        </div>

                        <div class="mb-4">
                            <div v-if="auction.status === 'active' && !isOwner" class="w-full flex flex-col sm:flex-row gap-2">
                                <div class="flex items-center gap-2 flex-1 w-full sm:w-auto">
                                    <button
                                        @click="incrementBid"
                                        type="button"
                                        title="Naikkan tawaran"
                                        class="w-10 h-10 bg-slate-100 border border-slate-200 rounded-[4px] text-[1.15rem] font-semibold text-slate-900 cursor-pointer flex items-center justify-center transition-colors duration-150 shrink-0 hover:bg-slate-200"
                                    >
                                        +
                                    </button>

                                    <div class="flex-1 h-10 min-w-0">
                                        <input 
                                            type="text" 
                                            v-model="formattedBidAmount" 
                                            class="w-full h-full text-center border border-slate-300 rounded-[4px] text-[0.95rem] font-bold text-black outline-none box-border font-sans px-2"
                                        />
                                    </div>

                                    <button
                                        @click="decrementBid"
                                        type="button"
                                        title="Turunkan tawaran"
                                        :disabled="bidAmount === null || bidAmount <= minimumBidRequired"
                                        class="w-10 h-10 bg-slate-100 border border-slate-200 rounded-[4px] text-[1.15rem] font-semibold text-slate-900 cursor-pointer flex items-center justify-center transition-colors duration-150 shrink-0 hover:bg-slate-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-slate-100"
                                    >
                                        -
                                    </button>
                                </div>

                                <div class="flex gap-2 w-full sm:w-auto">
                                    <button 
                                        @click="placeBid"
                                        type="button"
                                        :disabled="submitting || bidAmount === null || bidAmount < minimumBidRequired"
                                        class="h-10 px-4 bg-primary border-none rounded-[4px] text-[0.85rem] font-bold text-white cursor-pointer transition-colors duration-150 flex items-center justify-center flex-1 sm:flex-initial whitespace-nowrap hover:bg-primary-hover disabled:opacity-60 disabled:cursor-not-allowed"
                                    >
                                        {{ submitting ? '...' : 'Tawar' }}
                                    </button>

                                    <button 
                                        v-if="showBuyNow"
                                        @click="buyNow" 
                                        type="button"
                                        :disabled="submitting || Number(auction.current_price) >= Number(auction.buy_now_price)"
                                        class="h-10 px-4 bg-white border border-primary rounded-[4px] text-[0.85rem] font-bold text-primary cursor-pointer flex items-center justify-center transition-colors duration-150 flex-1 sm:flex-initial whitespace-nowrap hover:bg-primary/5 disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        Beli sekarang
                                    </button>
                                </div>
                            </div>

                            <div v-else-if="isOwner && auction.status === 'active'" class="flex flex-col gap-2 w-full">
                                <button 
                                    @click="endAuction"
                                    type="button"
                                    :disabled="submitting"
                                    class="w-full h-10 bg-red-500 border-none rounded-[4px] text-[0.9rem] font-bold text-white cursor-pointer flex items-center justify-center transition-colors duration-150 hover:bg-red-600 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-red-500"
                                >
                                    Akhiri Lelang Sekarang
                                </button>
                            </div>

                            <div v-else-if="auction.status === 'scheduled'" class="bg-amber-50 border border-amber-200 rounded-[4px] p-3 text-center text-[0.85rem] font-bold text-amber-700 flex items-center justify-center gap-2">
                                Menunggu lelang dimulai (Akan Datang)
                            </div>

                            <div v-else-if="auction.status === 'ended'" class="flex flex-col gap-2 w-full">
                                <div class="bg-slate-100 border border-slate-300 rounded-[4px] p-3 text-center text-[0.85rem] font-bold text-slate-500">
                                    Lelang ini telah berakhir
                                </div>
                            </div>
                        </div>

                        <div class="h-px bg-slate-200 my-4"></div>

                        <div class="bid-history-leaderboard-section">
                            <h3 class="text-[1.05rem] font-extrabold text-black mb-3 font-sans">
                                Riwayat Penawaran ({{ bids.length }})
                            </h3>
                            <div v-if="bids.length === 0" class="text-center py-6 border border-dashed border-slate-300 rounded-[6px] text-slate-500 text-[0.85rem] font-sans">
                                Belum ada penawaran masuk untuk lelang ini.
                            </div>
                            <div v-else class="flex flex-col gap-1.5 max-h-[180px] overflow-y-auto pr-1">
                                <div 
                                    v-for="(bid, idx) in bids" 
                                    :key="bid.id" 
                                    class="leaderboard-row-screenshot flex justify-between items-center px-3 py-1.5 rounded-[6px] border border-slate-200"
                                    :class="idx === 0 ? 'bg-[#f0fdf4] border-[#bbf7d0]' : 'bg-white'"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <div class="text-[1.15rem] font-bold">
                                            <span v-if="idx === 0" class="flex items-center justify-center w-6 h-6 rounded-full bg-amber-100 text-amber-600 text-[0.8rem] font-extrabold font-mono">1</span>
                                            <span v-else-if="idx === 1" class="flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-600 text-[0.8rem] font-extrabold font-mono">2</span>
                                            <span v-else-if="idx === 2" class="flex items-center justify-center w-6 h-6 rounded-full bg-amber-50 text-amber-700 text-[0.8rem] font-extrabold font-mono">3</span>
                                            <span v-else class="flex items-center justify-center w-6 h-6 text-slate-500 text-[0.85rem] font-mono">#{{ idx + 1 }}</span>
                                        </div>
                                        <div class="relative w-6 h-6">
                                            <img :src="getBidderAvatar()" class="w-6 h-6 border border-slate-300 rounded-full" />
                                            <Crown v-if="idx === 0" :size="10" class="absolute top-[-5px] left-1/2 -translate-x-1/2 text-amber-500 fill-amber-500" />
                                        </div>
                                        <span class="text-[0.85rem] font-bold text-slate-800">
                                            {{ bid.bidder_name }}
                                        </span>
                                    </div>
                                    <div class="flex flex-col items-end gap-[2px]">
                                        <span 
                                            class="text-[0.9rem] font-extrabold" 
                                            :class="idx === 0 ? 'text-[#15803d]' : 'text-slate-900'"
                                        >
                                            Rp {{ Number(bid.amount).toLocaleString('id-ID') }}
                                        </span>
                                        <span class="text-[0.68rem] text-slate-500 font-mono">
                                            {{ formatRelativeTime(bid.created_at, now) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="fixed right-6 pointer-events-none z-10005 w-[360px] h-[300px] overflow-hidden transition-[bottom] duration-300 max-sm:right-0 max-sm:w-full" :class="isChatOpen ? 'bottom-[180px] max-sm:bottom-[90px]' : 'bottom-[90px] max-sm:bottom-[20px]'">
                <span 
                    v-for="react in floatingReactions" 
                    :key="react.id" 
                    class="absolute bottom-0 text-[1.2rem] opacity-0 pointer-events-none z-10 animate-float-up-detail flex items-center justify-center" 
                    :style="react.style"
                >
                    {{ react.emoji }}
                </span>
            </div>

            <button @click="isChatOpen = !isChatOpen" class="fixed bottom-6 right-6 max-sm:bottom-[76px] max-sm:right-4 w-14 h-14 rounded-full bg-blue-600 text-white border-none cursor-pointer shadow-lg shadow-blue-600/40 flex items-center justify-center z-10002 transition-all duration-300 hover:scale-110 hover:rotate-6 hover:shadow-xl hover:shadow-blue-600/50 hover:bg-blue-700" :class="{ 'scale-90 -rotate-90 bg-red-500 shadow-lg shadow-red-500/40': isChatOpen, 'max-sm:hidden': isChatOpen }" :title="isChatOpen ? 'Tutup chat' : 'Live Chat Lelang'" type="button">
                <span class="flex items-center justify-center h-full">
                    <MessageSquare :size="24" class="text-white" />
                </span>
                <span v-if="!isChatOpen" class="absolute top-0.5 right-0.5 flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-red-500 border-2 border-white"></span>
                </span>
            </button>

            <div v-if="isChatOpen" class="fixed inset-0 z-10000 max-sm:bg-slate-900/30 sm:z-998" @click="isChatOpen = false"></div>

            <transition name="chat-slide">
                <div 
                    v-if="isChatOpen" 
                    class="fixed bottom-[92px] right-6 w-[360px] h-[500px] bg-white/95 backdrop-blur-md border border-slate-200 rounded-2xl shadow-xl z-1000 flex flex-col overflow-hidden transition-all duration-300 max-sm:bottom-0 max-sm:right-0 max-sm:left-0 max-sm:w-full max-sm:h-[75dvh] max-sm:rounded-t-3xl max-sm:rounded-b-none max-sm:z-10001 max-sm:border-none"
                    :style="isDraggingChat ? { transform: `translateY(${chatDragOffsetY}px)`, transition: 'none' } : {}"
                >
                    <!-- drag handle: geser ke bawah buat tutup panel (mobile) -->
                    <div
                        @touchstart="onChatTouchStart"
                        @touchmove="onChatTouchMove" 
                        @touchend="onChatTouchEnd" 
                        class="hidden max-sm:flex justify-center py-4 shrink-0 bg-slate-50/80 hover:bg-slate-100 cursor-row-resize transition-colors border-b border-slate-100 select-none touch-none" 
                        title="Tarik ke bawah untuk menutup"
                    >
                        <div class="w-10 h-1.5 bg-slate-300 rounded-full"></div>
                    </div>
                    <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex justify-between items-center shrink-0">
                        <div class="flex items-center gap-2">
                            <span class="bg-red-500 text-white text-[11px] font-bold p-1 px-1.5 rounded tracking-widest inline-flex items-center justify-center leading-none uppercase">LIVE</span>
                            <span class="font-extrabold text-slate-900 text-sm">Chat</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-bold text-emerald-500 select-none">
                                {{ onlineViewersCount }} Online
                            </span>
                        </div>
                    </div>

                    <div ref="chatContainerRef" class="flex-1 overflow-y-auto py-4 px-2 flex flex-col gap-1 bg-white/40 scrollbar-thin [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:bg-slate-300 [&::-webkit-scrollbar-thumb]:rounded-md hover:[&::-webkit-scrollbar-thumb]:bg-slate-400">
                        <div v-if="chatMessages.length === 0" class="flex-1 flex flex-col items-center justify-center text-slate-400 px-4 text-center">
                            <span class="text-[0.8rem]">Mulai obrolan baru tentang barang seni ini!</span>
                        </div>
                        <template v-else v-for="(msg, idx) in chatMessages" :key="idx">
                            <!-- kartu bid gaya "super chat" biru tiap ada tawaran baru -->
                            <div v-if="msg.type === 'bid'" class="rounded-lg overflow-hidden my-2 mx-4 shadow-md shadow-blue-500/15 border border-blue-500 shrink-0">
                                <div class="bg-blue-700 text-white p-2.5 px-3 flex justify-between items-center">
                                    <div class="flex items-center gap-2.5">
                                        <img :src="getChatUserAvatar()" class="w-8 h-8 rounded-full object-cover border-[1.5px] border-white bg-white" />
                                        <div class="flex flex-col">
                                            <span class="text-[13px] font-bold">{{ msg.user_name }}</span>
                                            <span class="text-[11.5px] opacity-90 font-semibold tracking-wide inline-flex items-center gap-1">
                                                Tawaran Baru
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-blue-600 text-white p-2.5 px-3">
                                    <div class="text-[1.25rem] font-extrabold tracking-tight">Rp {{ Number(msg.amount).toLocaleString('id-ID') }}</div>
                                </div>
                            </div>

                            <div v-else-if="msg.type === 'highest_bid'" class="rounded-lg overflow-hidden my-2 mx-4 shadow-md shadow-teal-500/15 border border-teal-600 shrink-0">
                                <div class="bg-teal-800 text-white p-2.5 px-3 flex justify-between items-center">
                                    <div class="flex items-center gap-2.5">
                                        <img :src="getChatUserAvatar()" class="w-8 h-8 rounded-full object-cover border-[1.5px] border-white bg-white" />
                                        <div class="flex flex-col">
                                            <span class="text-[13px] font-bold">{{ msg.user_name }}</span>
                                            <span class="text-[11.5px] opacity-90 font-semibold tracking-wide inline-flex items-center gap-1">
                                                Memimpin Lelang
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-teal-700 text-white p-2.5 px-3">
                                    <div class="text-[1.25rem] font-extrabold tracking-tight">
                                        {{ msg.amount ? 'Rp ' + Number(msg.amount).toLocaleString('id-ID') : 'Penawaran Tertinggi!' }}
                                    </div>
                                </div>
                            </div>

                            <div v-else-if="msg.type === 'auction_ended'" class="rounded-lg overflow-hidden my-2 mx-4 shadow-md shadow-amber-600/15 border border-amber-600 shrink-0">
                                <div class="bg-amber-800 text-white p-2.5 px-3 flex justify-between items-center">
                                    <div class="flex items-center gap-2.5">
                                        <img v-if="msg.winner_name" :src="getChatUserAvatar()" class="w-8 h-8 rounded-full object-cover border-[1.5px] border-white bg-white" />
                                        <div class="flex flex-col">
                                            <span class="text-[13px] font-bold">
                                                {{ msg.winner_name ? msg.winner_name : 'Lelang Selesai' }}
                                            </span>
                                            <span class="text-[11.5px] opacity-90 font-semibold tracking-wide inline-flex items-center gap-1">
                                                {{ msg.winner_name ? 'Pemenang Lelang' : 'Selesai Tanpa Pemenang' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div v-if="msg.amount" class="bg-amber-600 text-white p-2.5 px-3">
                                    <div class="text-[1.25rem] font-extrabold tracking-tight">Rp {{ Number(msg.amount).toLocaleString('id-ID') }}</div>
                                </div>
                            </div>

                            <div v-else-if="msg.system" class="flex items-center gap-2 py-1 px-4 my-0.5 text-slate-500 text-[12px] shrink-0">
                                <span class="text-sm shrink-0 inline-flex items-center">
                                    <UserPlus v-if="msg.type === 'join'" :size="14" class="text-emerald-500" />
                                    <UserMinus v-else-if="msg.type === 'leave'" :size="14" class="text-rose-500" />
                                    <Eye v-else-if="msg.type === 'viewer_count'" :size="14" class="text-slate-500" />
                                    <Bell v-else :size="14" class="text-slate-500" />
                                </span>
                                <span class="flex-1">{{ msg.message }}</span>
                            </div>

                            <div v-else class="flex gap-2.5 items-center py-1.5 px-4 my-0.5 transition-colors duration-200 rounded-md shrink-0 hover:bg-slate-100">
                                <img :src="getChatUserAvatar()" class="w-7 h-7 rounded-full object-cover shrink-0 bg-slate-200" />
                                <div class="flex-1 text-[13px] leading-normal wrap-break-word">
                                    <span class="text-[13px] font-bold text-slate-500 mr-1.5">
                                        {{ msg.user_name }}
                                    </span>
                                    <span class="text-[13px] text-slate-800 wrap-break-word">{{ msg.message }}</span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="bg-slate-50/95 border-t border-slate-200 pb-safe">
                        <div v-if="authStore.isAuthenticated" class="p-3.5 flex flex-col gap-2 max-sm:pb-[calc(10px+env(safe-area-inset-bottom,0px))]">
                            <div class="flex items-center w-full p-0.5 bg-transparent">
                                <div class="flex w-full justify-between">
                                    <button
                                        v-for="emoji in reactionsList"
                                        :key="emoji"
                                        @click="sendReaction(emoji)"
                                        class="p-2 cursor-pointer transition-all duration-200 flex items-center justify-center flex-1 hover:scale-125 hover:-translate-y-0.5 text-xl leading-none bg-transparent border-none"
                                        type="button"
                                        :title="emoji"
                                    >
                                        {{ emoji }}
                                    </button>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <input 
                                    v-model="chatInput"
                                    @keyup.enter="sendChat"
                                    type="text" 
                                    placeholder="Ketik pesan..." 
                                    class="flex-1 bg-white border border-slate-200 rounded-full px-4 py-2.5 text-sm outline-none transition-all focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15"
                                    maxlength="255"
                                  />
                                <button @click="sendChat" class="bg-blue-600 text-white border-none rounded-full px-4 py-2.5 text-sm font-bold cursor-pointer transition-colors duration-200 hover:bg-blue-700 flex items-center justify-center shadow-sm" type="button">
                                    Kirim
                                </button>
                            </div>
                        </div>
                        <div v-else class="text-slate-400 text-xs text-center border border-dashed border-slate-200 rounded-lg m-2.5 p-2.5 text-[0.78rem] max-sm:mb-[calc(10px+env(safe-area-inset-bottom,0px))]">
                            Silakan <RouterLink to="/login" class="text-blue-600 font-bold">login</RouterLink> untuk ikut berdiskusi.
                        </div>
                    </div>
                </div>
            </transition>

            <div v-if="showBidModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-9999" @click.self="showBidModal = false">
                <div class="bg-white border border-slate-200 rounded-[18px] p-6 w-[90%] max-w-[400px] shadow-2xl shadow-slate-900/25 relative text-slate-900 text-left">
                    <button class="absolute top-4 right-4 bg-transparent border-none text-[1.35rem] cursor-pointer text-slate-400 transition-colors duration-200 hover:text-slate-950" @click="showBidModal = false" type="button" title="Tutup">×</button>
                    <h3 class="text-[1.25rem] font-extrabold mb-1.5">Tempatkan Tawaran</h3>
                    <p class="text-xs text-slate-500 mb-4">Minimal Bid: <strong class="text-blue-600">Rp {{ minimumBidRequired.toLocaleString('id-ID') }}</strong></p>
                    
                    <form @submit.prevent="placeBid" class="modal-form">
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-500 mb-1.5">Jumlah Bid (Rp)</label>
                            <input 
                                v-model.number="bidAmount" 
                                type="number" 
                                class="w-full bg-slate-50 border border-slate-200 rounded-lg p-2.5 text-[0.95rem] font-semibold text-slate-900 outline-none transition-all duration-200 focus:border-blue-600 focus:bg-white focus:ring-3 focus:ring-blue-600/12" 
                                :placeholder="`Min Rp ${minimumBidRequired}`" 
                                required
                            />
                            <span class="block text-[10px] text-slate-500 mt-1">
                                Kelipatan minimum: Rp {{ Number(auction.bid_increment).toLocaleString('id-ID') }}
                            </span>
                        </div>
                        
                        <div class="flex gap-2.5 justify-end">
                            <button type="button" class="bg-slate-100 text-slate-600 border-none rounded-lg p-2.5 px-4 text-[0.95rem] font-bold cursor-pointer transition-all duration-200 hover:bg-slate-200 hover:text-slate-900" @click="showBidModal = false">Batal</button>
                            <button type="submit" class="bg-blue-600 text-white border-none rounded-lg p-2.5 px-5 text-[0.95rem] font-bold cursor-pointer transition-all duration-200 shadow shadow-blue-600/25 hover:-translate-y-px hover:bg-blue-700 hover:shadow-md hover:shadow-blue-600/30" :disabled="submitting">
                                {{ submitting ? 'Mengirim...' : 'Kirim Bid' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
        </div>
    </div>
</template>
