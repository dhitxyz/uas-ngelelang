<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = withDefaults(defineProps<{
    endsAt: string
    startsAt?: string
    short?: boolean
    mode?: 'text' | 'blocks' | 'card-blocks'
}>(), {
    short: false,
    mode: 'text'
})

const now = ref(new Date().getTime())
let timer: number | null = null

onMounted(() => {
    timer = window.setInterval(() => {
        now.value = new Date().getTime()
    }, 1000)
})

onUnmounted(() => {
    if (timer) clearInterval(timer)
})

const targetTime = computed(() => {
    if (props.startsAt) {
        const start = new Date(props.startsAt).getTime()
        if (start > now.value) {
            return start
        }
    }
    return new Date(props.endsAt).getTime()
})

const diff = computed(() => {
    return targetTime.value - now.value
})

const isEnded = computed(() => diff.value <= 0)

const days = computed(() => {
    if (isEnded.value) return 0
    return Math.floor(diff.value / (1000 * 60 * 60 * 24))
})

const hours = computed(() => {
    if (isEnded.value) return 0
    return Math.floor((diff.value / (1000 * 60 * 60)) % 24)
})

const minutes = computed(() => {
    if (isEnded.value) return 0
    return Math.floor((diff.value / (1000 * 60)) % 60)
})

const seconds = computed(() => {
    if (isEnded.value) return 0
    return Math.floor((diff.value / 1000) % 60)
})

const timeLeft = computed(() => {
    if (isEnded.value) {
        return 'Selesai'
    }

    if (props.short) {
        if (days.value > 0) {
            return `${days.value}h ${hours.value}j`
        }
        return `${hours.value}j ${minutes.value}m ${seconds.value}d`
    }

    return `${days.value} hari ${hours.value} jam ${minutes.value} menit ${seconds.value} detik`
})
</script>

<template>
    <div v-if="mode === 'card-blocks'" class="flex items-center gap-0.5 sm:gap-1.5 bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-full px-2 sm:px-4 py-1 sm:py-1.5 shadow-[0_4px_15px_rgba(0,0,0,0.08)] justify-center w-fit max-w-[95%] mx-auto" :class="{ 'bg-slate-100 border-slate-200': isEnded }">
        <template v-if="!isEnded">
            <div class="flex flex-col items-center min-w-[22px] sm:min-w-[38px]" v-if="days > 0">
                <span class="text-[11px] sm:text-sm font-extrabold text-slate-900 leading-tight font-sans">{{ days }}</span>
                <span class="text-[8px] sm:text-[10px] font-semibold text-slate-500 mt-px">Hari</span>
            </div>
            <span class="text-xs sm:text-base font-bold text-slate-300 mb-1.5 select-none" v-if="days > 0">:</span>

            <div class="flex flex-col items-center min-w-[22px] sm:min-w-[38px]">
                <span class="text-[11px] sm:text-sm font-extrabold text-slate-900 leading-tight font-sans">{{ String(hours).padStart(2, '0') }}</span>
                <span class="text-[8px] sm:text-[10px] font-semibold text-slate-500 mt-px">Jam</span>
            </div>
            <span class="text-xs sm:text-base font-bold text-slate-300 mb-1.5 select-none">:</span>

            <div class="flex flex-col items-center min-w-[22px] sm:min-w-[38px]">
                <span class="text-[11px] sm:text-sm font-extrabold text-slate-900 leading-tight font-sans">{{ String(minutes).padStart(2, '0') }}</span>
                <span class="text-[8px] sm:text-[10px] font-semibold text-slate-500 mt-px">Menit</span>
            </div>
            <span class="text-xs sm:text-base font-bold text-slate-300 mb-1.5 select-none">:</span>

            <div class="flex flex-col items-center min-w-[22px] sm:min-w-[38px]">
                <span class="text-[11px] sm:text-sm font-extrabold text-slate-900 leading-tight font-sans">{{ String(seconds).padStart(2, '0') }}</span>
                <span class="text-[8px] sm:text-[10px] font-semibold text-slate-500 mt-px">Detik</span>
            </div>
        </template>
        <template v-else>
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Lelang Selesai</span>
        </template>
    </div>

    <div v-else-if="mode === 'blocks'" class="flex gap-1.5 justify-center items-center w-full" :class="{ 'bg-slate-100 p-2 rounded-lg text-center': isEnded }">
        <template v-if="!isEnded">
            <div class="bg-[#232323] text-white rounded-md p-1 px-2 flex flex-col items-center min-w-[40px] shadow-[0_2px_4px_rgba(0,0,0,0.1)]" v-if="days > 0">
                <span class="text-[0.95rem] font-extrabold leading-tight font-mono">{{ days }}</span>
                <span class="text-[8px] font-bold uppercase text-slate-400 mt-0.5 tracking-wider">Hari</span>
            </div>
            <div class="bg-[#232323] text-white rounded-md p-1 px-2 flex flex-col items-center min-w-[40px] shadow-[0_2px_4px_rgba(0,0,0,0.1)]">
                <span class="text-[0.95rem] font-extrabold leading-tight font-mono">{{ String(hours).padStart(2, '0') }}</span>
                <span class="text-[8px] font-bold uppercase text-slate-400 mt-0.5 tracking-wider">Jam</span>
            </div>
            <div class="bg-[#232323] text-white rounded-md p-1 px-2 flex flex-col items-center min-w-[40px] shadow-[0_2px_4px_rgba(0,0,0,0.1)]">
                <span class="text-[0.95rem] font-extrabold leading-tight font-mono">{{ String(minutes).padStart(2, '0') }}</span>
                <span class="text-[8px] font-bold uppercase text-slate-400 mt-0.5 tracking-wider">Menit</span>
            </div>
            <div class="bg-[#232323] text-white rounded-md p-1 px-2 flex flex-col items-center min-w-[40px] shadow-[0_2px_4px_rgba(0,0,0,0.1)]">
                <span class="text-[0.95rem] font-extrabold leading-tight font-mono">{{ String(seconds).padStart(2, '0') }}</span>
                <span class="text-[8px] font-bold uppercase text-slate-400 mt-0.5 tracking-wider">Detik</span>
            </div>
        </template>
        <template v-else>
            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Selesai</span>
        </template>
    </div>

    <span v-else class="tabular-nums">{{ timeLeft }}</span>
</template>