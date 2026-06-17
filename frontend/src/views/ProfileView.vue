<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { User, Lock, Volume2, VolumeX, Eye, EyeOff, CheckCircle2, AlertCircle, KeyRound, ChevronRight, LogOut } from '@lucide/vue'
import { playSound } from '@/utils/sound'

const authStore = useAuthStore()
const router = useRouter()

const handleLogout = async () => {
    const confirmed = await authStore.showConfirm({
        title: 'Keluar dari Akun',
        message: 'Apakah Anda yakin ingin keluar dari akun ini?',
        confirmText: 'Ya, Keluar',
        cancelText: 'Batal',
        type: 'danger'
    })
    if (!confirmed) return
    await authStore.logout()
    router.push('/login')
}

const name = ref('')
const isProfileLoading = ref(false)
const profileSuccess = ref('')
const profileError = ref('')

const currentPassword = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const showCurrentPassword = ref(false)
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const isPasswordLoading = ref(false)
const passwordSuccess = ref('')
const passwordError = ref('')

const soundEnabled = ref(true)

onMounted(() => {
    if (authStore.user) name.value = authStore.user.name
    soundEnabled.value = localStorage.getItem('settings_sound_enabled') !== 'false'
})

const isGoogleAccount = computed(() => authStore.loginMethod === 'google')


const handleUpdateProfile = async () => {
    profileSuccess.value = ''
    profileError.value = ''
    if (!name.value.trim()) { profileError.value = 'Nama tidak boleh kosong!'; return }
    isProfileLoading.value = true
    try {
        await authStore.updateProfile({ name: name.value })
        profileSuccess.value = 'Profil berhasil diperbarui!'
        setTimeout(() => { profileSuccess.value = '' }, 4000)
    } catch (err: any) {
        profileError.value = err
    } finally {
        isProfileLoading.value = false
    }
}

const handleUpdatePassword = async () => {
    passwordSuccess.value = ''
    passwordError.value = ''
    if (!isGoogleAccount.value && !currentPassword.value) { passwordError.value = 'Password lama wajib diisi!'; return }
    if (!password.value || password.value.length < 8) { passwordError.value = 'Password baru minimal 8 karakter!'; return }
    if (password.value !== passwordConfirmation.value) { passwordError.value = 'Konfirmasi password tidak cocok!'; return }
    isPasswordLoading.value = true
    try {
        await authStore.updatePassword({
            current_password: isGoogleAccount.value ? undefined : currentPassword.value,
            password: password.value,
            password_confirmation: passwordConfirmation.value
        })
        passwordSuccess.value = 'Kata sandi berhasil diubah!'
        currentPassword.value = ''; password.value = ''; passwordConfirmation.value = ''
        setTimeout(() => { passwordSuccess.value = '' }, 4000)
    } catch (err: any) {
        passwordError.value = err
    } finally {
        isPasswordLoading.value = false
    }
}

const handleSoundToggle = () => {
    localStorage.setItem('settings_sound_enabled', soundEnabled.value ? 'true' : 'false')
    if (soundEnabled.value) playSound('bid')
}
</script>

<template>
    <div class="bg-white min-h-[calc(100vh-70px)] pb-[60px]">
        <div class="max-w-[1088px] mx-auto px-5 py-10">

            <div class="hidden sm:flex items-center gap-2 mb-7 text-sm">
                <RouterLink to="/" class="text-slate-400 no-underline hover:text-slate-700 transition-colors duration-150 font-medium">Beranda</RouterLink>
                <ChevronRight :size="14" class="text-slate-300" />
                <span class="text-slate-700 font-semibold">Pengaturan Profil</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">

                <div class="grid grid-cols-1 md:grid-cols-5 divide-y md:divide-y-0 md:divide-x divide-slate-100">

                    <div class="md:col-span-3 p-7 flex flex-col">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-primary flex items-center justify-center shrink-0">
                                <User :size="16" />
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900 leading-tight">Detail Profil</h2>
                            </div>
                        </div>

                        <form @submit.prevent="handleUpdateProfile" class="flex flex-col flex-1 gap-5">
                            <div class="mb-5">
                                <label class="block text-xs font-semibold text-slate-600 mb-2 uppercase tracking-wider">Nama Lengkap / Username</label>
                                <input v-model="name" type="text" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-slate-900 font-sans text-sm px-4 py-3 transition-all duration-250 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-600/15 hover:border-slate-300" placeholder="Masukkan nama lengkap Anda" required />
                            </div>

                            <div class="mb-5">
                                <label class="block text-xs font-semibold text-slate-600 mb-2 uppercase tracking-wider">Alamat Email</label>
                                <div class="flex items-center justify-between bg-slate-100 rounded-lg px-4 py-3 gap-3">
                                    <span class="text-sm text-slate-500 truncate">{{ authStore.user?.email }}</span>
                                    <Lock :size="13" class="text-slate-400 shrink-0" />
                                </div>
                            </div>

                            <div v-if="profileSuccess" class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-xs p-3 rounded-xl flex items-center gap-2">
                                <CheckCircle2 :size="14" class="shrink-0" /><span>{{ profileSuccess }}</span>
                            </div>
                            <div v-if="profileError" class="bg-red-50 border border-red-100 text-red-600 text-xs p-3 rounded-xl flex items-center gap-2">
                                <AlertCircle :size="14" class="shrink-0" /><span>{{ profileError }}</span>
                            </div>

                            <div class="pt-2 border-t border-slate-100 mt-auto md:flex md:justify-end">
                                <button type="submit" class="w-full md:w-auto bg-primary hover:bg-primary-hover text-white font-bold text-sm rounded-xl px-6 py-2.5 cursor-pointer transition-all duration-250 active:scale-95 disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap" :disabled="isProfileLoading">
                                    {{ isProfileLoading ? 'Menyimpan...' : 'Simpan Profil' }}
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="md:col-span-2 p-7 flex flex-col">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-8 h-8 rounded-xl bg-violet-50 text-violet-500 flex items-center justify-center shrink-0">
                                <KeyRound :size="16" />
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-slate-900 leading-tight">Ubah Kata Sandi</h2>
                            </div>
                        </div>

                        <div v-if="isGoogleAccount" class="flex-1 flex flex-col gap-3">
                            <div class="flex-1 flex flex-col items-center justify-center text-center p-6 bg-slate-50 border border-slate-200 rounded-xl gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-amber-500/8 border border-amber-500/15 flex items-center justify-center">
                                    <Lock :size="22" class="text-amber-500" />
                                </div>
                                <div>
                                    <p class="text-sm font-extrabold text-slate-800">Autentikasi Google Aktif</p>
                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">Kata sandi dikelola oleh Google — tidak perlu diatur manual.</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2.5 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" class="shrink-0"><path fill="#FBBC05" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v3.9h6.69a5.72 5.72 0 0 1-2.49 3.76v3.12h4.02c2.36-2.17 3.73-5.37 3.73-9.1c0-.41-.03-.83-.09-1.22z"/><path fill="#34A853" d="M12 24c3.24 0 5.97-1.08 7.96-2.91l-4.02-3.12c-1.12.75-2.55 1.19-3.94 1.19c-3.04 0-5.62-2.05-6.54-4.82H1.31v3.23A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.46 14.34a7.16 7.16 0 0 1 0-4.68V6.43H1.31a12 12 0 0 0 0 11.14l4.15-3.23z"/><path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.31 6.43l4.15 3.23c.92-2.77 3.5-4.82 6.54-4.82z"/></svg>
                                <span class="text-xs font-semibold text-slate-600">Terhubung dengan Google</span>
                                <CheckCircle2 :size="14" class="text-emerald-500 ml-auto shrink-0" />
                            </div>
                        </div>

                        <form v-else @submit.prevent="handleUpdatePassword" class="flex flex-col gap-4 flex-1">
                            <div class="mb-5">
                                <label class="block text-xs font-semibold text-slate-600 mb-2 uppercase tracking-wider">Password Lama</label>
                                <div class="relative flex items-center">
                                    <input v-model="currentPassword" :type="showCurrentPassword ? 'text' : 'password'" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-slate-900 font-sans text-sm px-4 py-3 transition-all duration-250 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-600/15 pr-10 hover:border-slate-300" placeholder="Kata sandi saat ini" required />
                                    <button type="button" @click="showCurrentPassword = !showCurrentPassword" class="absolute right-3 bg-transparent border-none cursor-pointer text-slate-400 hover:text-slate-600 p-1 focus:outline-none">
                                        <Eye v-if="!showCurrentPassword" :size="15" /><EyeOff v-else :size="15" />
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="mb-5">
                                    <label class="block text-xs font-semibold text-slate-600 mb-2 uppercase tracking-wider">Password Baru</label>
                                    <div class="relative flex items-center">
                                        <input v-model="password" :type="showPassword ? 'text' : 'password'" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-slate-900 font-sans text-sm px-4 py-3 transition-all duration-250 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-600/15 pr-10 hover:border-slate-300" placeholder="Min. 8 karakter" required />
                                        <button type="button" @click="showPassword = !showPassword" class="absolute right-3 bg-transparent border-none cursor-pointer text-slate-400 hover:text-slate-600 p-1 focus:outline-none">
                                            <Eye v-if="!showPassword" :size="15" /><EyeOff v-else :size="15" />
                                        </button>
                                    </div>
                                </div>
                                <div class="mb-5">
                                    <label class="block text-xs font-semibold text-slate-600 mb-2 uppercase tracking-wider">Konfirmasi Baru</label>
                                    <div class="relative flex items-center">
                                        <input v-model="passwordConfirmation" :type="showConfirmPassword ? 'text' : 'password'" class="w-full bg-slate-50 border border-slate-200 rounded-lg text-slate-900 font-sans text-sm px-4 py-3 transition-all duration-250 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-600/15 pr-10 hover:border-slate-300" placeholder="Ulangi password" required />
                                        <button type="button" @click="showConfirmPassword = !showConfirmPassword" class="absolute right-3 bg-transparent border-none cursor-pointer text-slate-400 hover:text-slate-600 p-1 focus:outline-none">
                                            <Eye v-if="!showConfirmPassword" :size="15" /><EyeOff v-else :size="15" />
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div v-if="passwordSuccess" class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-xs p-3 rounded-xl flex items-center gap-2">
                                <CheckCircle2 :size="14" class="shrink-0" /><span>{{ passwordSuccess }}</span>
                            </div>
                            <div v-if="passwordError" class="bg-red-50 border border-red-100 text-red-600 text-xs p-3 rounded-xl flex items-center gap-2">
                                <AlertCircle :size="14" class="shrink-0" /><span>{{ passwordError }}</span>
                            </div>

                            <div class="mt-auto pt-2 border-t border-slate-100 md:flex md:justify-end">
                                <button type="submit" class="w-full md:w-auto bg-primary hover:bg-primary-hover text-white font-bold text-sm rounded-xl px-6 py-2.5 cursor-pointer transition-all duration-250 active:scale-95 disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap" :disabled="isPasswordLoading">
                                    {{ isPasswordLoading ? 'Menyimpan...' : 'Ganti Password' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>

            <div class="flex flex-col md:flex-row gap-4 mt-4">
                <div class="flex-1 bg-white border border-slate-200 rounded-2xl px-6 py-5 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 transition-colors" :class="soundEnabled ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400'">
                            <Volume2 v-if="soundEnabled" :size="16" />
                            <VolumeX v-else :size="16" />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800">Efek Suara Lelang</p>
                            <p class="text-xs text-slate-500 mt-0.5">Aktifkan suara bid, outbid, dan notifikasi saat lelang berlangsung secara realtime.</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input v-model="soundEnabled" type="checkbox" class="sr-only peer" @change="handleSoundToggle" />
                        <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                    </label>
                </div>

                <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
                    <button @click="handleLogout" class="w-full h-full flex items-center gap-3 px-6 py-5 text-red-500 hover:bg-red-50 transition-colors duration-200 cursor-pointer bg-transparent border-none text-left whitespace-nowrap">
                        <LogOut :size="18" class="shrink-0" />
                        <span class="text-sm font-bold">Keluar dari Akun</span>
                    </button>
                </div>
            </div>

        </div>
    </div>
</template>
