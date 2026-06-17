<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/api/axios'
import { useAuthStore } from '@/stores/authStore'
import echo from '@/api/echo'
import { 
    Filter,
    ArrowUpDown, 
    Download, 
    Plus, 
    Table, 
    ChevronLeft, 
    ChevronRight, 
    ChevronsLeft, 
    ChevronsRight, 
    Edit2, 
    Trash2, 
    X,
    ExternalLink,
    ChevronDown,
    RotateCcw,
    Image
} from '@lucide/vue'

const authStore = useAuthStore()

const auctions = ref<any[]>([])
const loading = ref(true)
const showModal = ref(false)
const isEditMode = ref(false)
const currentAuctionId = ref<number | null>(null)
const submitting = ref(false)

const showStats = ref(true)
const activeView = ref('table')
const statusFilter = ref('all')
const categoryFilter = ref('all')
const sortBy = ref('newest')
const searchVal = ref('')

const selectedIds = ref<number[]>([])

const currentPage = ref(1)
const itemsPerPage = ref(10)

const getMinDateTime = computed(() => {
    const d = new Date()
    const pad = (n: number) => String(n).padStart(2, '0')
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
})

const form = ref({
    title: '',
    description: '',
    starting_price: null as number | null,
    bid_increment: null as number | null,
    buy_now_price: null as number | null,
    starts_at: '',
    ends_at: '',
    category: '',
})
const imageFiles = ref<File[]>([])
const fileInput = ref<HTMLInputElement | null>(null)

const fetchMyAuctions = async () => {
    loading.value = true
    try {
        const response = await api.get('/api/my-auctions')
        auctions.value = response.data
    } catch (error) {
        console.error('Failed to fetch my auctions:', error)
        authStore.showAlert('Gagal mengambil data lelang Anda.', 'danger')
    } finally {
        loading.value = false
    }
}

const totalRevenue = computed(() => {
    return auctions.value
        .filter(a => a.status === 'ended' && a.winner)
        .reduce((sum, a) => sum + Number(a.current_price), 0)
})

const auctionsSold = computed(() => {
    return auctions.value.filter(a => a.status === 'ended' && a.winner).length
})

const avgAuctionPrice = computed(() => {
    const sold = auctions.value.filter(a => a.status === 'ended' && a.winner)
    if (sold.length === 0) return 0
    return Math.round(totalRevenue.value / sold.length)
})

const activeAuctionsCount = computed(() => {
    return auctions.value.filter(a => a.status === 'active' && !a.is_archived).length
})

const scheduledAuctionsCount = computed(() => {
    return auctions.value.filter(a => a.status === 'scheduled' && !a.is_archived).length
})

const endedAuctionsCount = computed(() => {
    return auctions.value.filter(a => a.status === 'ended').length
})

const sellThroughRate = computed(() => {
    const ended = auctions.value.filter(a => a.status === 'ended').length
    if (ended === 0) return 0
    return Math.round((auctionsSold.value / ended) * 100)
})

const avgStartingPrice = computed(() => {
    if (auctions.value.length === 0) return 0
    const sum = auctions.value.reduce((s, a) => s + Number(a.starting_price), 0)
    return Math.round(sum / auctions.value.length)
})

const formatMoneyShort = (amount: number) => {
    if (amount >= 1e12) {
        return 'Rp ' + (amount / 1e12).toFixed(2).replace(/\.00$/, '') + ' T'
    }
    if (amount >= 1e9) {
        return 'Rp ' + (amount / 1e9).toFixed(2).replace(/\.00$/, '') + ' M'
    }
    if (amount >= 1e6) {
        return 'Rp ' + (amount / 1e6).toFixed(2).replace(/\.00$/, '') + ' Jt'
    }
    return 'Rp ' + amount.toLocaleString('id-ID')
}

// filter + cari + urutkan lelang milik penjual
const filteredAuctions = computed(() => {
    let result = [...auctions.value]

    if (searchVal.value.trim()) {
        const q = searchVal.value.toLowerCase()
        result = result.filter(a =>
            a.title.toLowerCase().includes(q) ||
            (a.description && a.description.toLowerCase().includes(q)) ||
            String(a.id).includes(q)
        )
    }

    if (statusFilter.value === 'archived') {
        result = result.filter(a => a.is_archived)
    } else {
        result = result.filter(a => !a.is_archived)
        if (statusFilter.value !== 'all') {
            result = result.filter(a => a.status === statusFilter.value)
        }
    }

    if (categoryFilter.value !== 'all') {
        result = result.filter(a => a.category === categoryFilter.value)
    }

    if (sortBy.value === 'newest') {
        result.sort((a, b) => new Date(b.starts_at).getTime() - new Date(a.starts_at).getTime())
    } else if (sortBy.value === 'oldest') {
        result.sort((a, b) => new Date(a.starts_at).getTime() - new Date(b.starts_at).getTime())
    } else if (sortBy.value === 'price_asc') {
        result.sort((a, b) => Number(a.current_price) - Number(b.current_price))
    } else if (sortBy.value === 'price_desc') {
        result.sort((a, b) => Number(b.current_price) - Number(a.current_price))
    } else if (sortBy.value === 'bids_desc') {
        result.sort((a, b) => (b.winner ? 1 : 0) - (a.winner ? 1 : 0))
    }
    
    return result
})

const totalPages = computed(() => {
    return Math.ceil(filteredAuctions.value.length / itemsPerPage.value) || 1
})

const paginatedAuctions = computed(() => {
    const start = (currentPage.value - 1) * itemsPerPage.value
    const end = start + itemsPerPage.value
    return filteredAuctions.value.slice(start, end)
})

const paginationStartRange = computed(() => {
    if (filteredAuctions.value.length === 0) return 0
    return (currentPage.value - 1) * itemsPerPage.value + 1
})

const paginationEndRange = computed(() => {
    return Math.min(currentPage.value * itemsPerPage.value, filteredAuctions.value.length)
})

const isAllSelected = computed(() => {
    const visibleIds = paginatedAuctions.value.map(a => a.id)
    if (visibleIds.length === 0) return false
    return visibleIds.every(id => selectedIds.value.includes(id))
})

const toggleSelectAll = () => {
    const visibleIds = paginatedAuctions.value.map(a => a.id)
    const allVisibleSelected = visibleIds.every(id => selectedIds.value.includes(id))
    
    if (allVisibleSelected) {
        selectedIds.value = selectedIds.value.filter(id => !visibleIds.includes(id))
    } else {
        const toAdd = visibleIds.filter(id => !selectedIds.value.includes(id))
        selectedIds.value.push(...toAdd)
    }
}

const toggleSelect = (id: number) => {
    const idx = selectedIds.value.indexOf(id)
    if (idx > -1) {
        selectedIds.value.splice(idx, 1)
    } else {
        selectedIds.value.push(id)
    }
}

const clearSelection = () => {
    selectedIds.value = []
}

// ============ Aksi Massal (Bulk Action) ============
const handleBulkEdit = () => {
    if (selectedIds.value.length !== 1) return
    const id = selectedIds.value[0]
    const auction = auctions.value.find(a => a.id === id)
    if (auction) {
        if (auction.status !== 'scheduled') {
            authStore.showAlert('Hanya lelang Terjadwal (scheduled) yang dapat diedit.', 'danger')
            return
        }
        openEditModal(auction)
    }
}

const selectedAuctions = computed(() => {
    return auctions.value.filter(a => selectedIds.value.includes(a.id))
})
const showBulkDelete = computed(() => {
    return selectedAuctions.value.length > 0 && selectedAuctions.value.every(a => a.status === 'scheduled')
})

const showBulkUnarchive = computed(() => {
    return selectedAuctions.value.length > 0 && selectedAuctions.value.every(a => a.is_archived)
})

const getFilterLabel = computed(() => {
    switch (statusFilter.value) {
        case 'active': return 'Aktif'
        case 'scheduled': return 'Terjadwal'
        case 'ended': return 'Berakhir'
        case 'archived': return 'Arsip'
        default: return 'Filter'
    }
})

const getSortLabel = computed(() => {
    switch (sortBy.value) {
        case 'oldest': return 'Terlama'
        case 'price_desc': return 'Harga Tertinggi'
        case 'price_asc': return 'Harga Terendah'
        case 'bids_desc': return 'Ada Bid Pemenang'
        default: return 'Urutkan'
    }
})

const handleBulkDelete = async () => {
    const toDelete = selectedAuctions.value
    const nonScheduled = toDelete.filter(a => a.status !== 'scheduled')
    
    if (nonScheduled.length > 0) {
        authStore.showAlert('Hanya lelang Terjadwal yang belum dimulai yang dapat dihapus.', 'danger')
        return
    }
    
    const confirmed = await authStore.showConfirm({
        title: 'Hapus Massal',
        message: `Apakah Anda yakin ingin menghapus ${toDelete.length} lelang terpilih?`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        type: 'danger'
    })
    if (!confirmed) {
        return
    }
    
    let successCount = 0
    let failCount = 0

    for (const auction of toDelete) {
        try {
            await api.delete(`/api/auctions/${auction.id}`)
            successCount++
        } catch {
            failCount++
        }
    }
    
    if (successCount > 0) {
        authStore.showAlert(`${successCount} lelang berhasil dihapus!`, 'success')
    }
    if (failCount > 0) {
        authStore.showAlert(`${failCount} lelang gagal dihapus.`, 'danger')
    }
    
    selectedIds.value = []
    fetchMyAuctions()
}


const handleBulkUnarchive = async () => {
    const toRestore = selectedAuctions.value.filter(a => a.is_archived)
    
    if (toRestore.length === 0) return
    
    const confirmed = await authStore.showConfirm({
        title: 'Pulihkan Massal',
        message: `Apakah Anda yakin ingin memulihkan ${toRestore.length} lelang terpilih dari arsip?`,
        confirmText: 'Ya, Pulihkan',
        cancelText: 'Batal',
        type: 'info'
    })
    if (!confirmed) {
        return
    }
    
    let successCount = 0
    let failCount = 0

    for (const auction of toRestore) {
        try {
            await api.post(`/api/auctions/${auction.id}/unarchive`, {})
            successCount++
        } catch {
            failCount++
        }
    }
    
    if (successCount > 0) {
        authStore.showAlert(`${successCount} lelang berhasil dipulihkan dari arsip!`, 'success')
    }
    if (failCount > 0) {
        authStore.showAlert(`${failCount} lelang gagal dipulihkan.`, 'danger')
    }
    
    selectedIds.value = []
    fetchMyAuctions()
}

const handleExport = () => {
    try {
        let csvContent = 'data:text/csv;charset=utf-8,ID,Judul Barang,Harga Awal,Harga Sekarang,Kelipatan Bid,Harga Beli Langsung,Dimulai,Berakhir,Status,Kategori,Pemenang,Pemenang Bid\n'
        auctions.value.forEach(a => {
            const winnerName = a.winner ? a.winner.name : '-'
            const winnerBid = a.winner ? a.winner.amount : '-'
            csvContent += `${a.id},"${a.title.replace(/"/g, '""')}",${a.starting_price},${a.current_price},${a.bid_increment},${a.buy_now_price || '-'},"${a.starts_at}","${a.ends_at}","${a.status}","${a.category || ''}","${winnerName}",${winnerBid}\n`
        })
        const encodedUri = encodeURI(csvContent)
        const link = document.createElement('a')
        link.setAttribute('href', encodedUri)
        link.setAttribute('download', `dashboard_lelang_${Date.now()}.csv`)
        document.body.appendChild(link)
        link.click()
        document.body.removeChild(link)
        authStore.showAlert('Data lelang berhasil diekspor ke format CSV!', 'success')
    } catch {
        authStore.showAlert('Gagal mengekspor data lelang.', 'danger')
    }
}

// ============ Fungsi Modal Buat/Edit Lelang ============
const handleFilesChange = (event: Event) => {
    const target = event.target as HTMLInputElement
    if (target.files) {
        const files = Array.from(target.files)
        const limitBytes = 2 * 1024 * 1024
        const oversizedFiles = files.filter(file => file.size > limitBytes)
        if (oversizedFiles.length > 0) {
            authStore.showAlert('Ukuran berkas gambar tidak boleh melebihi 2MB!', 'danger')
            target.value = ''
            imageFiles.value = []
            return
        }
        imageFiles.value = files
    }
}

const openCreateModal = () => {
    isEditMode.value = false
    currentAuctionId.value = null
    imageFiles.value = []
    form.value = {
        title: '',
        description: '',
        starting_price: null,
        bid_increment: null,
        buy_now_price: null,
        starts_at: '',
        ends_at: '',
        category: '',
    }
    showModal.value = true
}

const openEditModal = (auction: any) => {
    isEditMode.value = true
    currentAuctionId.value = auction.id
    imageFiles.value = []
    
    const formatToLocal = (dateStr: string) => {
        const d = new Date(dateStr)
        const pad = (n: number) => String(n).padStart(2, '0')
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
    }

    form.value = {
        title: auction.title,
        description: auction.description || '',
        starting_price: Number(auction.starting_price),
        bid_increment: Number(auction.bid_increment),
        buy_now_price: auction.buy_now_price ? Number(auction.buy_now_price) : null,
        starts_at: formatToLocal(auction.starts_at),
        ends_at: formatToLocal(auction.ends_at),
        category: auction.category || '',
    }
    showModal.value = true
}

const handleSubmit = async () => {
    if (!form.value.title || !form.value.starts_at || !form.value.ends_at) {
        authStore.showAlert('Semua field wajib diisi!', 'danger')
        return
    }

    submitting.value = true
    const formData = new FormData()
    formData.append('title', form.value.title)
    formData.append('description', form.value.description)
    formData.append('category', form.value.category)
    if (imageFiles.value.length > 0) {
        imageFiles.value.forEach((file) => {
            formData.append('images[]', file)
        })
    }
    formData.append('starting_price', String(form.value.starting_price))
    formData.append('bid_increment', String(form.value.bid_increment))
    if (form.value.buy_now_price !== null && form.value.buy_now_price !== undefined) {
        formData.append('buy_now_price', String(form.value.buy_now_price))
    }
    formData.append('starts_at', new Date(form.value.starts_at).toISOString())
    formData.append('ends_at', new Date(form.value.ends_at).toISOString())

    try {
        if (isEditMode.value && currentAuctionId.value) {
            formData.append('_method', 'PUT')
            await api.post(`/api/auctions/${currentAuctionId.value}`, formData)
            authStore.showAlert('Lelang berhasil diperbarui!', 'success')
        } else {
            await api.post('/api/auctions', formData)
            authStore.showAlert('Lelang baru berhasil dibuat!', 'success')
        }
        showModal.value = false
        fetchMyAuctions()
    } catch (error: any) {
        let msg = 'Gagal menyimpan lelang'
        if (error.response?.data?.errors) {
            const errs = error.response.data.errors
            const firstKey = Object.keys(errs)[0]
            if (firstKey && errs[firstKey] && errs[firstKey][0]) {
                msg = errs[firstKey][0]
            }
        } else if (error.response?.data?.message) {
            msg = error.response.data.message
        }
        authStore.showAlert(msg, 'danger')
    } finally {
        submitting.value = false
    }
}

const handleDelete = async (id: number) => {
    const confirmed = await authStore.showConfirm({
        title: 'Hapus Lelang',
        message: 'Apakah Anda yakin ingin menghapus lelang ini?',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        type: 'danger'
    })
    if (!confirmed) return
    
    try {
        await api.delete(`/api/auctions/${id}`)
        authStore.showAlert('Lelang berhasil dihapus!', 'success')
        fetchMyAuctions()
    } catch (error: any) {
        const msg = error.response?.data?.message || 'Gagal menghapus lelang'
        authStore.showAlert(msg, 'danger')
    }
}


const handleUnarchive = async (id: number) => {
    const confirmed = await authStore.showConfirm({
        title: 'Pulihkan Lelang',
        message: 'Apakah Anda yakin ingin memulihkan lelang ini dari arsip?',
        confirmText: 'Ya, Pulihkan',
        cancelText: 'Batal',
        type: 'info'
    })
    if (!confirmed) return
    
    try {
        await api.post(`/api/auctions/${id}/unarchive`, {})
        authStore.showAlert('Lelang berhasil dipulihkan dari arsip!', 'success')
        fetchMyAuctions()
    } catch (error: any) {
        const msg = error.response?.data?.message || 'Gagal memulihkan lelang'
        authStore.showAlert(msg, 'danger')
    }
}

const getFileObjectURL = (file: File) => {
    return URL.createObjectURL(file)
}

const removeFile = (idx: number) => {
    imageFiles.value.splice(idx, 1)
}


onMounted(() => {
    fetchMyAuctions()

    echo.channel('auctions')
        .listen('.auction.started', () => {
            fetchMyAuctions()
        })
        .listen('.auction.ended', () => {
            fetchMyAuctions()
        })
})

onUnmounted(() => {
    echo.leave('auctions')
})
</script>

<template>
    <div class="bg-white min-h-[calc(100vh-70px)] pb-[60px]">
        <div class="max-w-[1088px] mx-auto px-5 py-10">
            
            <div class="hidden sm:flex items-center gap-2 mb-6 text-sm">
                <RouterLink to="/" class="text-slate-400 no-underline hover:text-slate-700 transition-colors duration-150 font-medium">
                    Beranda
                </RouterLink>
                <ChevronRight :size="14" class="text-slate-300" />
                <span class="text-slate-700 font-semibold">Dashboard Penjual</span>
            </div>

            <!-- Control Bar -->
            
            <div class="flex flex-col gap-3 py-2 mb-6 md:flex-row md:items-center md:justify-between md:gap-4">
                
                <div class="flex flex-col gap-3 md:flex-row md:items-center md:gap-3">
                    
                    <div class="flex gap-2 overflow-x-auto scrollbar-hide">
                        <div class="relative flex items-center shrink-0">
                            <Table class="absolute left-3 text-slate-400 pointer-events-none" :size="14" />
                            <select v-model="activeView" class="appearance-none bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-8 py-2.5 text-xs font-bold text-slate-700 outline-none cursor-pointer hover:bg-slate-100 transition-colors">
                                <option value="table">Table View</option>
                                <option value="grid">Grid View</option>
                            </select>
                            <ChevronDown class="absolute right-3 text-slate-400 pointer-events-none" :size="14" />
                        </div>
                        <div class="relative shrink-0 flex items-center bg-slate-50 border border-slate-200 rounded-2xl px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer">
                            <Filter :size="14" class="text-slate-400 mr-2" />
                            <span>{{ getFilterLabel }}</span>
                            <select v-model="statusFilter" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                <option value="all">Filter</option>
                                <option value="active">Aktif</option>
                                <option value="scheduled">Terjadwal</option>
                                <option value="ended">Berakhir</option>
                                <option value="archived">Arsip</option>
                            </select>
                        </div>
                        <div class="relative shrink-0 flex items-center bg-slate-50 border border-slate-200 rounded-2xl px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer">
                            <ArrowUpDown :size="14" class="text-slate-400 mr-2" />
                            <span>{{ getSortLabel }}</span>
                            <select v-model="sortBy" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                <option value="newest">Urutkan</option>
                                <option value="oldest">Terlama</option>
                                <option value="price_desc">Harga Tertinggi</option>
                                <option value="price_asc">Harga Terendah</option>
                                <option value="bids_desc">Ada Bid Pemenang</option>
                            </select>
                        </div>
                    </div>

                    <div class="hidden md:flex items-center gap-2 shrink-0">
                        <span class="text-xs font-bold text-slate-600 select-none">Statistik</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" v-model="showStats" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-between md:justify-end gap-2 shrink-0">
                    
                    <div class="flex md:hidden items-center gap-2">
                        <span class="text-xs font-bold text-slate-600 select-none">Statistik</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" v-model="showStats" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                        </label>
                    </div>
                    <div class="flex items-center gap-2">
                        <button @click="handleExport" class="px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-slate-700 hover:bg-slate-50 cursor-pointer shadow-sm transition-all duration-200 flex items-center gap-2 text-xs font-bold">
                            <Download :size="14" class="text-slate-500" />
                            <span>Export</span>
                        </button>
                        <button @click="openCreateModal" class="bg-primary hover:bg-primary-hover text-white font-bold text-xs rounded-xl px-4 py-2.5 cursor-pointer shadow-md shadow-blue-600/15 hover:shadow-lg hover:shadow-blue-600/25 flex items-center gap-2 transition-all active:translate-y-0">
                            <Plus :size="14" />
                            <span>Tambah Lelang</span>
                        </button>
                    </div>
                </div>
            </div>

            <transition name="expand">
                <div v-show="showStats" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6 mb-8 overflow-hidden">
                    <div class="bg-white border border-slate-200 rounded-2xl p-3 sm:p-6 shadow-[0_4px_16px_rgba(15,23,42,0.02)] flex flex-col justify-between relative group hover:border-slate-300 transition-colors">
                        <div>
                            <div class="flex justify-between items-center mb-2 sm:mb-4">
                                <span class="text-[9px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Lelang Aktif</span>
                            </div>
                            <div class="text-[1.4rem] sm:text-[2.2rem] font-[850] text-slate-900 leading-none mb-2 sm:mb-3 font-sans tracking-tight">
                                {{ activeAuctionsCount }}
                            </div>
                        </div>
                        <div class="text-[9px] sm:text-[11px] text-slate-500 font-medium flex items-center gap-0.5 sm:gap-1 mt-2">
                            <span>{{ scheduledAuctionsCount }} Terjadwal</span>
                            <span class="text-slate-300 mx-0.5 sm:mx-1">•</span>
                            <span>{{ endedAuctionsCount }} Selesai</span>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-3 sm:p-6 shadow-[0_4px_16px_rgba(15,23,42,0.02)] flex flex-col justify-between relative group hover:border-slate-300 transition-colors">
                        <div>
                            <div class="flex justify-between items-center mb-2 sm:mb-4">
                                <span class="text-[9px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Total Pendapatan</span>
                            </div>
                            <div class="text-[1.4rem] sm:text-[2.2rem] font-[850] text-slate-900 leading-none mb-2 sm:mb-3 font-sans tracking-tight">
                                {{ formatMoneyShort(totalRevenue) }}
                            </div>
                        </div>
                        <div class="text-[9px] sm:text-[11px] text-slate-500 font-medium flex items-center gap-1.5 mt-2">
                            <span>Dari {{ auctionsSold }} terjual</span>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-3 sm:p-6 shadow-[0_4px_16px_rgba(15,23,42,0.02)] flex flex-col justify-between relative group hover:border-slate-300 transition-colors">
                        <div>
                            <div class="flex justify-between items-center mb-2 sm:mb-4">
                                <span class="text-[9px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Barang Terjual</span>
                            </div>
                            <div class="text-[1.4rem] sm:text-[2.2rem] font-[850] text-slate-900 leading-none mb-2 sm:mb-3 font-sans tracking-tight">
                                {{ auctionsSold }}
                            </div>
                        </div>
                        <div class="text-[9px] sm:text-[11px] text-slate-500 font-medium flex items-center gap-1 mt-2">
                            <span class="hidden sm:inline">Tingkat sukses penjualan:</span>
                            <span class="sm:hidden">Sukses:</span>
                            <span class="bg-emerald-50 text-emerald-600 font-bold px-2 py-0.5 rounded-full text-[9px] sm:text-[10px]">
                                {{ sellThroughRate }}%
                            </span>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-3 sm:p-6 shadow-[0_4px_16px_rgba(15,23,42,0.02)] flex flex-col justify-between relative group hover:border-slate-300 transition-colors">
                        <div>
                            <div class="flex justify-between items-center mb-2 sm:mb-4">
                                <span class="text-[9px] sm:text-xs font-bold text-slate-400 uppercase tracking-wider">Rata-rata Harga Jual</span>
                            </div>
                            <div class="text-[1.4rem] sm:text-[2.2rem] font-[850] text-slate-900 leading-none mb-2 sm:mb-3 font-sans tracking-tight">
                                {{ formatMoneyShort(avgAuctionPrice) }}
                            </div>
                        </div>
                        <div class="text-[9px] sm:text-[11px] text-slate-500 font-medium flex items-center gap-1 mt-2">
                            <span class="hidden sm:inline">Rata-rata harga awal:</span>
                            <span class="sm:hidden">Harga awal:</span>
                            <span class="bg-blue-50 text-blue-600 font-bold px-2 py-0.5 rounded-full text-[9px] sm:text-[10px]">
                                {{ formatMoneyShort(avgStartingPrice) }}
                            </span>
                        </div>
                    </div>
                </div>
            </transition>

            <div v-if="loading" class="text-center py-20 text-slate-500">
                <div class="border-[3px] border-slate-100 border-t-blue-600 rounded-full w-9 h-9 mx-auto mb-4 animate-spin"></div>
                <h3 class="font-bold text-slate-700">Memuat data lelang Anda...</h3>
            </div>

            <div v-else-if="filteredAuctions.length === 0" class="text-center py-16 bg-white border border-slate-200 rounded-2xl shadow-sm p-8">
                <div class="w-16 h-16 bg-blue-50 text-blue-800 rounded-full flex items-center justify-center mx-auto mb-5">
                    <Table :size="28" />
                </div>
                <h2 class="text-xl font-extrabold text-slate-900 mb-2">Tidak ada lelang ditemukan</h2>
                <p class="text-slate-500 max-w-[420px] mx-auto text-sm mb-6">
                    Mulai daftarkan barang antik, lukisan, atau patung Bali Anda untuk memulai lelang baru sekarang.
                </p>
                <button @click="openCreateModal" class="inline-flex items-center justify-center rounded-lg font-sans text-sm font-semibold px-6 py-3 cursor-pointer transition-all duration-250 border-none no-underline active:translate-y-0 bg-primary text-white shadow-md shadow-blue-600/30 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-blue-600/45 hover:bg-primary-hover" type="button">
                    Buat Lelang Baru
                </button>
            </div>

            <div v-else-if="activeView === 'table'" class="bg-white border border-slate-200 rounded-2xl shadow-[0_4px_20px_rgba(15,23,42,0.02)] overflow-x-auto mb-6">
                <table class="w-full min-w-[860px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200">
                            
                            <th class="px-6 py-4 w-12 text-center select-none">
                                <input 
                                    type="checkbox" 
                                    :checked="isAllSelected"
                                    @change="toggleSelectAll"
                                    class="w-4.5 h-4.5 accent-primary rounded border-slate-300 text-primary focus:ring-primary"
                                />
                            </th>
                            <th class="px-6 py-4 text-xs font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">Gambar</th>
                            <th class="px-6 py-4 text-xs font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">Judul Barang</th>
                            <th class="px-6 py-4 text-xs font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">Waktu Lelang</th>
                            <th class="px-6 py-4 text-xs font-extrabold text-slate-500 uppercase tracking-wider text-center whitespace-nowrap">Status</th>
                            <th class="px-6 py-4 text-xs font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">Harga Tertinggi</th>
                            <th class="px-6 py-4 text-xs font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">Pemenang</th>
                            <th class="px-6 py-4 text-xs font-extrabold text-slate-500 uppercase tracking-wider text-center whitespace-nowrap w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr 
                            v-for="auction in paginatedAuctions" 
                            :key="auction.id"
                            class="transition-colors group hover:bg-slate-50/70"
                            :class="selectedIds.includes(auction.id) ? 'bg-blue-50/10 border-l-4 border-l-primary' : 'border-l-4 border-l-transparent'"
                        >
                            
                            <td class="px-6 py-4 text-center">
                                <input 
                                    type="checkbox" 
                                    :checked="selectedIds.includes(auction.id)"
                                    @change="toggleSelect(auction.id)"
                                    class="w-4.5 h-4.5 accent-primary rounded border-slate-300 text-primary focus:ring-primary cursor-pointer"
                                />
                            </td>

                            <td class="px-6 py-4">
                                <RouterLink :to="`/auctions/${auction.id}`" class="block w-[60px] h-[40px]">
                                    <div class="w-full h-full bg-slate-900 border border-slate-200 rounded-lg overflow-hidden flex items-center justify-center hover:opacity-80 transition-opacity duration-150">
                                        <img
                                            v-if="auction.image_urls && auction.image_urls.length > 0"
                                            :src="auction.image_urls[0]"
                                            class="w-full h-full object-cover"
                                            alt="Thumbnail"
                                        />
                                        <Image v-else :size="16" class="text-slate-400" />
                                    </div>
                                </RouterLink>
                            </td>

                            <td class="px-6 py-4">
                                <div class="min-w-0">
                                    <RouterLink
                                        :to="`/auctions/${auction.id}`"
                                        class="font-extrabold text-slate-900 hover:text-primary transition-colors text-sm truncate block no-underline"
                                    >
                                        {{ auction.title }}
                                    </RouterLink>
                                    <span class="text-[11px] font-semibold text-slate-400 block mt-0.5 font-mono">
                                        {{ auction.category || 'Barang Seni' }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="text-xs font-semibold text-slate-700">
                                    {{ new Date(auction.starts_at).toLocaleString('id-ID') }}
                                </div>
                                <div class="text-xs font-medium text-slate-400 mt-0.5">
                                    {{ new Date(auction.ends_at).toLocaleString('id-ID') }}
                                </div>
                            </td>

                            <td class="px-6 py-4 text-center">
                                <span 
                                    class="inline-flex items-center justify-center font-bold px-2.5 py-1 rounded text-xs tracking-wide border w-[110px]"
                                    :class="{
                                        'bg-emerald-50 text-emerald-700 border-emerald-100': auction.status === 'active',
                                        'bg-amber-50 text-amber-700 border-amber-100': auction.status === 'scheduled',
                                        'bg-slate-100 text-slate-600 border-slate-200': auction.status === 'ended'
                                    }"
                                >
                                    {{ auction.status === 'active' ? 'Aktif' : auction.status === 'scheduled' ? 'Terjadwal' : 'Berakhir' }}
                                </span>
                            </td>

                            <td class="px-6 py-4 font-extrabold text-slate-900">
                                Rp {{ Number(auction.current_price).toLocaleString('id-ID') }}
                            </td>

                            <td class="px-6 py-4">
                                <div v-if="auction.winner" class="text-xs">
                                    <strong class="text-emerald-600 font-extrabold block">{{ auction.winner.name }}</strong>
                                    <span class="text-[10px] text-slate-400 block mt-0.5">Bid: Rp {{ Number(auction.winner.amount).toLocaleString('id-ID') }}</span>
                                </div>
                                <span v-else-if="auction.status === 'ended'" class="text-xs text-slate-400">Tidak ada bid</span>
                                <span v-else class="text-xs text-slate-400">-</span>
                            </td>

                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-2 justify-center">
                                    <button 
                                        v-if="!auction.is_archived"
                                        @click="openEditModal(auction)" 
                                        class="p-1.5 text-slate-400 hover:text-blue-600 bg-transparent border-none cursor-pointer transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                        :disabled="auction.status !== 'scheduled'"
                                        title="Hanya lelang scheduled yang bisa diedit"
                                    >
                                        <Edit2 :size="14" />
                                    </button>
                                    <button 
                                        v-if="!auction.is_archived"
                                        @click="handleDelete(auction.id)" 
                                        class="p-1.5 text-slate-400 hover:text-red-500 bg-transparent border-none cursor-pointer transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                        :disabled="auction.status !== 'scheduled'"
                                        title="Hanya lelang scheduled yang bisa dihapus"
                                    >
                                        <Trash2 :size="14" />
                                    </button>

                                    <button 
                                        v-if="auction.is_archived"
                                        @click="handleUnarchive(auction.id)" 
                                        class="p-1.5 text-slate-400 hover:text-emerald-600 bg-transparent border-none cursor-pointer transition-colors"
                                        title="Pulihkan dari Arsip"
                                    >
                                        <RotateCcw :size="14" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
                <div 
                    v-for="auction in paginatedAuctions" 
                    :key="auction.id"
                    class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200 flex flex-col relative"
                    :class="selectedIds.includes(auction.id) ? 'border-primary ring-2 ring-primary/10' : ''"
                >
                    
                    <div class="absolute top-3 left-3 z-10 bg-white/90 backdrop-blur rounded p-1 flex items-center justify-center shadow-sm">
                        <input 
                            type="checkbox" 
                            :checked="selectedIds.includes(auction.id)"
                            @change="toggleSelect(auction.id)"
                            class="w-4 h-4 accent-primary cursor-pointer"
                        />
                    </div>

                    <div class="relative w-full pt-[55%] bg-slate-900 border-b border-slate-100 overflow-hidden">
                        <img 
                            v-if="auction.image_urls && auction.image_urls.length > 0" 
                            :src="auction.image_urls[0]" 
                            class="absolute top-0 left-0 w-full h-full object-cover"
                            alt="Photo"
                        />
                        <div v-else class="absolute inset-0 flex items-center justify-center text-slate-300">
                            <Image :size="32" class="text-slate-400" />
                        </div>
                        <span 
                            class="absolute top-3 right-3 px-2.5 py-1 rounded text-[10px] uppercase font-black tracking-wider"
                            :class="{
                                'bg-indigo-500 text-white': auction.status === 'active',
                                'bg-amber-500 text-black': auction.status === 'scheduled',
                                'bg-slate-500 text-white': auction.status === 'ended'
                            }"
                        >
                            {{ auction.status }}
                        </span>
                    </div>

                    <div class="p-5 grow flex flex-col justify-between">
                        <div>
                            <div class="mb-2">
                                <span class="text-[10px] font-extrabold text-blue-600 uppercase tracking-wide">
                                    {{ auction.category || 'Barang Seni' }}
                                </span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 truncate mb-1">
                                {{ auction.title }}
                            </h3>
                            <p class="text-xs text-slate-500 line-clamp-2 mb-4">
                                {{ auction.description || 'Tidak ada deskripsi.' }}
                            </p>
                        </div>

                        <div class="border-t border-slate-100 pt-4 mt-auto">
                            <div class="flex justify-between items-center mb-2 sm:mb-4">
                                <div>
                                    <span class="text-[10px] text-slate-400 uppercase font-semibold block mb-0.5">Harga Sekarang</span>
                                    <span class="text-sm font-extrabold text-slate-900">
                                        Rp {{ Number(auction.current_price).toLocaleString('id-ID') }}
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] text-slate-400 uppercase font-semibold block mb-0.5">Status Penjualan</span>
                                    <span v-if="auction.winner" class="text-xs font-bold text-emerald-600">
                                        Terjual ke {{ auction.winner.name }}
                                    </span>
                                    <span v-else class="text-xs font-medium text-slate-500">
                                        Belum terjual
                                    </span>
                                </div>
                            </div>

                            <div class="flex gap-2">
                                <RouterLink 
                                    :to="`/auctions/${auction.id}`"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg text-xs py-2 px-3 font-semibold cursor-pointer transition-all duration-250 bg-slate-100 text-slate-900 border border-slate-200 hover:bg-slate-200 hover:border-slate-300 no-underline"
                                >
                                    <ExternalLink :size="12" /> Lihat Lelang
                                </RouterLink>
                                <button 
                                    v-if="!auction.is_archived"
                                    @click="openEditModal(auction)" 
                                    class="inline-flex items-center justify-center rounded-lg text-xs py-2 px-3 font-semibold cursor-pointer transition-all duration-250 bg-slate-100 text-slate-900 border border-slate-200 hover:bg-slate-200 hover:border-slate-300 disabled:opacity-40"
                                    :disabled="auction.status !== 'scheduled'"
                                >
                                    Edit
                                </button>
                                <button 
                                    v-if="auction.is_archived"
                                    @click="handleUnarchive(auction.id)" 
                                    class="inline-flex items-center justify-center rounded-lg text-xs py-2 px-3 font-semibold cursor-pointer transition-all duration-250 bg-slate-100 text-emerald-600 border border-emerald-200 hover:bg-emerald-50 hover:border-emerald-300"
                                >
                                    Restore
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 bg-white border border-slate-200 rounded-2xl p-4 shadow-[0_2px_12px_rgba(15,23,42,0.02)] mb-16">
                <div class="text-xs font-semibold text-slate-500 flex flex-col sm:flex-row items-center gap-2 sm:gap-3">
                    <span>Menampilkan {{ paginationStartRange }} - {{ paginationEndRange }} dari {{ filteredAuctions.length }} barang</span>
                    <span class="text-slate-200 hidden sm:inline">|</span>
                    <div class="flex items-center gap-1.5">
                        <span class="text-slate-400">Tampilkan:</span>
                        <select
                            v-model="itemsPerPage"
                            @change="currentPage = 1"
                            class="bg-transparent border-none text-xs font-bold text-slate-700 outline-none cursor-pointer focus:ring-0 p-0"
                        >
                            <option :value="10">10</option>
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        @click="currentPage = 1"
                        :disabled="currentPage === 1"
                        class="p-2 border border-slate-200 bg-white rounded-xl cursor-pointer text-slate-600 hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
                        title="Halaman Pertama"
                    >
                        <ChevronsLeft :size="14" />
                    </button>
                    <button
                        @click="currentPage--"
                        :disabled="currentPage === 1"
                        class="p-2 border border-slate-200 bg-white rounded-xl cursor-pointer text-slate-600 hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
                        title="Halaman Sebelumnya"
                    >
                        <ChevronLeft :size="14" />
                    </button>

                    <template v-for="page in totalPages" :key="page">
                        <button
                            v-if="Math.abs(page - currentPage) < 2 || page === 1 || page === totalPages"
                            @click="currentPage = page"
                            class="w-9 h-9 border rounded-xl cursor-pointer text-xs font-bold flex items-center justify-center transition-all duration-200"
                            :class="currentPage === page ? 'bg-primary border-primary text-white shadow-md shadow-blue-600/15 scale-105' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                        >
                            {{ page }}
                        </button>
                        <span v-else-if="page === 2 || page === totalPages - 1" class="px-1 text-slate-300 text-xs font-bold select-none">
                            ...
                        </span>
                    </template>

                    <button
                        @click="currentPage++"
                        :disabled="currentPage === totalPages"
                        class="p-2 border border-slate-200 bg-white rounded-xl cursor-pointer text-slate-600 hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
                        title="Halaman Berikutnya"
                    >
                        <ChevronRight :size="14" />
                    </button>
                    <button
                        @click="currentPage = totalPages"
                        :disabled="currentPage === totalPages"
                        class="p-2 border border-slate-200 bg-white rounded-xl cursor-pointer text-slate-600 hover:bg-slate-50 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
                        title="Halaman Terakhir"
                    >
                        <ChevronsRight :size="14" />
                    </button>
                </div>
            </div>

            <!-- Bulk Action Bar -->
            <transition name="drawer-slide">
                <div 
                    v-if="selectedIds.length > 0"
                    class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-white/95 backdrop-blur-md border border-slate-200/80 rounded-2xl shadow-xl px-5 py-3.5 flex items-center gap-4.5 z-1000 animate-slide-in"
                >
                    <div class="flex items-center gap-2 text-sm font-extrabold text-blue-800 border-r border-slate-200 pr-4">
                        <span class="bg-primary text-white rounded-full w-5 h-5 flex items-center justify-center text-[10px]">
                            {{ selectedIds.length }}
                        </span>
                        <span>Terpilih</span>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button 
                            v-if="showBulkDelete"
                            @click="handleBulkEdit"
                            :disabled="selectedIds.length !== 1"
                            class="px-4 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 flex items-center gap-1.5 cursor-pointer transition-all disabled:opacity-40 disabled:cursor-not-allowed"
                            title="Hanya lelang Terjadwal yang dapat diedit"
                        >
                            <Edit2 :size="14" /> <span>Edit Info</span>
                        </button>
                        
                        <button 
                            v-if="showBulkDelete"
                            @click="handleBulkDelete"
                            class="px-4 py-2 bg-red-50 hover:bg-red-100 border border-red-200 rounded-xl text-xs font-bold text-red-600 flex items-center gap-1.5 cursor-pointer transition-all"
                            title="Hapus lelang yang masih Terjadwal"
                        >
                            <Trash2 :size="14" /> <span>Delete</span>
                        </button>

                        <button 
                            v-if="showBulkUnarchive"
                            @click="handleBulkUnarchive"
                            class="px-4 py-2 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl text-xs font-bold text-emerald-600 flex items-center gap-1.5 cursor-pointer transition-all"
                            title="Pulihkan lelang dari arsip"
                        >
                            <RotateCcw :size="14" /> <span>Restore</span>
                        </button>
                    </div>

                    <button 
                        @click="clearSelection"
                        class="text-slate-400 hover:text-slate-600 bg-transparent border-none cursor-pointer flex items-center justify-center p-1 hover:bg-slate-100 rounded-full transition-colors"
                    >
                        <X :size="16" />
                    </button>
                </div>
            </transition>

            <div v-if="showModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-1000" @click.self="showModal = false">
                <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-[600px] w-[90%] max-h-[90vh] overflow-y-auto p-[35px]">
                    <h2 class="text-xl font-extrabold text-primary mb-6 pb-4 border-b border-slate-100 flex items-center justify-between">
                        <span>{{ isEditMode ? 'Edit Lelang Barang' : 'Buat Lelang Baru' }}</span>
                        <button @click="showModal = false" class="bg-transparent border-none text-[1.5rem] leading-none cursor-pointer text-slate-400 hover:text-slate-800">×</button>
                    </h2>

                    <form @submit.prevent="handleSubmit" class="flex flex-col gap-4">
                        <div class="mb-5">
                            <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Nama / Judul Barang</label>
                            <input 
                                v-model="form.title" 
                                type="text" 
                                class="w-full bg-slate-50/50 border border-slate-200 rounded-xl text-slate-900 font-sans text-sm px-4 py-2.5 transition-all duration-200 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                placeholder="Contoh: Lukisan Barong Ubud Klasik" 
                                required
                            />
                        </div>

                        <div class="mb-5">
                            <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Deskripsi Barang</label>
                            <textarea 
                                v-model="form.description" 
                                class="w-full bg-slate-50/50 border border-slate-200 rounded-xl text-slate-900 font-sans text-sm px-4 py-2.5 transition-all duration-200 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                rows="3" 
                                placeholder="Jelaskan kondisi barang seni, filosofi, maestro pembuat, kelengkapan, dll..."
                            ></textarea>
                        </div>

                        <div class="mb-5">
                            <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Kategori</label>
                            <select 
                                v-model="form.category" 
                                class="w-full bg-slate-50/50 border border-slate-200 rounded-xl text-slate-900 font-sans text-sm px-4 h-[44px] py-0 transition-all duration-200 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                required
                            >
                                <option value="" disabled selected>Pilih Kategori Barang Seni</option>
                                <option value="Lukisan">Lukisan</option>
                                <option value="Patung & Ukiran">Patung & Ukiran</option>
                                <option value="Barang Antik">Barang Antik</option>
                                <option value="Tekstil & Tenun">Tekstil & Tenun</option>
                                <option value="Kerajinan Tangan">Kerajinan Tangan</option>
                            </select>
                        </div>

                        <div class="mb-5">
                            <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Foto Barang</label>
                            <div 
                                class="border-2 border-dashed border-slate-200 hover:border-primary rounded-xl p-6 text-center cursor-pointer transition-all duration-200 bg-slate-50 flex flex-col items-center justify-center gap-1.5 group"
                                @click="fileInput?.click()"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-slate-400 group-hover:text-primary transition-colors duration-200">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                                <span class="text-xs font-bold text-slate-700 group-hover:text-primary transition-colors duration-200">Pilih atau Seret Foto Barang ke Sini</span>
                                <span class="text-[10px] text-slate-400">Format gambar (.jpg, .png, .gif) maks 2MB per berkas</span>
                                <input 
                                    ref="fileInput"
                                    type="file" 
                                    class="hidden" 
                                    @change="handleFilesChange" 
                                    accept="image/*"
                                    multiple
                                />
                            </div>
                            
                            <!-- Pratinjau berkas -->
                            <div v-if="imageFiles.length > 0" class="flex flex-wrap gap-3 mt-3 p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                                <div 
                                    v-for="(file, idx) in imageFiles" 
                                    :key="idx"
                                    class="relative w-16 h-16 rounded-xl border border-slate-200 bg-slate-100 flex items-center justify-center text-lg shadow-sm"
                                >
                                    <img :src="getFileObjectURL(file)" class="w-full h-full object-cover rounded-xl" />
                                    <button 
                                        type="button" 
                                        @click.stop="removeFile(idx)"
                                        class="absolute -top-1.5 -right-1.5 bg-red-500 hover:bg-red-600 text-white rounded-full w-5 h-5 text-[11px] font-bold border-2 border-white cursor-pointer flex items-center justify-center shadow transition-all duration-150 active:scale-90"
                                    >
                                        ×
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="mb-5">
                                <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Harga Awal (Rp)</label>
                                <input
                                    v-model.number="form.starting_price"
                                    type="number"
                                    class="w-full bg-slate-50/50 border border-slate-200 rounded-xl text-slate-900 font-sans text-sm px-4 py-2.5 transition-all duration-200 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                    placeholder="0"
                                    min="0"
                                    required
                                />
                            </div>

                            <div class="mb-5">
                                <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Kelipatan Bid (Rp)</label>
                                <input
                                    v-model.number="form.bid_increment"
                                    type="number"
                                    class="w-full bg-slate-50/50 border border-slate-200 rounded-xl text-slate-900 font-sans text-sm px-4 py-2.5 transition-all duration-200 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                    placeholder="0"
                                    min="0"
                                    required
                                />
                            </div>
                        </div>

                        <div class="mb-5">
                            <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Harga Beli Sekarang (Opsional) (Rp)</label>
                            <input
                                v-model.number="form.buy_now_price"
                                type="number"
                                class="w-full bg-slate-50/50 border border-slate-200 rounded-xl text-slate-900 font-sans text-sm px-4 py-2.5 transition-all duration-200 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                placeholder="0"
                                min="0"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="mb-5">
                                <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Waktu Mulai</label>
                                <input 
                                    v-model="form.starts_at" 
                                    type="datetime-local" 
                                    class="w-full bg-slate-50/50 border border-slate-200 rounded-xl text-slate-900 font-sans text-sm px-4 py-2.5 transition-all duration-200 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                    :min="getMinDateTime"
                                    required
                                />
                            </div>

                            <div class="mb-5">
                                <label class="text-slate-500 font-bold text-[11px] mb-1.5 uppercase tracking-wider block">Waktu Berakhir</label>
                                <input 
                                    v-model="form.ends_at" 
                                    type="datetime-local" 
                                    class="w-full bg-slate-50/50 border border-slate-200 rounded-xl text-slate-900 font-sans text-sm px-4 py-2.5 transition-all duration-200 focus:outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                                    :min="form.starts_at || getMinDateTime"
                                    required
                                />
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-100">
                            <button type="button" @click="showModal = false" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl border-none cursor-pointer transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-primary hover:bg-primary-hover text-white font-bold text-xs rounded-xl border-none cursor-pointer transition-all duration-150 shadow-md shadow-blue-600/15 disabled:opacity-50" :disabled="submitting">
                                {{ submitting ? 'Menyimpan...' : 'Simpan Lelang' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
.expand-enter-active, .expand-leave-active {
  transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
  max-height: 250px;
}
.expand-enter-from, .expand-leave-to {
  opacity: 0;
  max-height: 0;
  margin-bottom: 0;
  transform: translateY(-8px);
}

.peer-checked\:bg-primary:checked ~ div {
  background-color: #1e3a8a;
}

.drawer-slide-enter-active, .drawer-slide-leave-active {
  transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.2s ease-out;
}
.drawer-slide-enter-from, .drawer-slide-leave-to {
  transform: translate(-50%, 100%) scale(0.9);
  opacity: 0;
}
</style>
