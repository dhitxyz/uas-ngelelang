<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { AlertCircle, Eye, EyeOff } from '@lucide/vue'

const authStore = useAuthStore()
const router = useRouter()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const errorMessage = ref('')
const loading = ref(false)

const handleLogin = async () => {
    errorMessage.value = ''
    if (!email.value || !password.value) {
        errorMessage.value = 'Email dan Password wajib diisi!'
        return
    }

    loading.value = true
    try {
        await authStore.login({
            email: email.value,
            password: password.value,
        })
        router.push('/')
    } catch (err: any) {
        errorMessage.value = err
    } finally {
        loading.value = false
    }
}

const handleGoogleLogin = async () => {
    errorMessage.value = ''
    loading.value = true
    try {
        await authStore.loginWithGoogle()
        router.push('/')
    } catch (err: any) {
        errorMessage.value = err.response?.data?.message || err.message || 'Gagal masuk menggunakan Google'
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <div class="bg-white min-h-[calc(100vh-70px)] pb-[60px]">
        <div class="max-w-[1088px] mx-auto px-5 py-10">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-lg max-w-[450px] mx-auto my-16 p-10">
            <h1 class="text-[1.85rem] font-bold mb-6 text-center text-slate-900">Login</h1>

            <form @submit.prevent="handleLogin">
                <div class="mb-5">
                    <label class="block text-xs font-semibold text-slate-600 mb-2 uppercase tracking-wider">Alamat Email</label>
                    <input
                        v-model="email"
                        type="email"
                        class="w-full bg-slate-50 border border-slate-200 rounded-lg text-slate-900 font-sans text-sm px-4 py-3 transition-all duration-250 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-600/15"
                        placeholder="nama@email.com"
                        required
                    />
                </div>

                <div class="mb-5">
                    <label class="block text-xs font-semibold text-slate-600 mb-2 uppercase tracking-wider">Password</label>
                    <div class="relative flex items-center w-full">
                        <input
                            v-model="password"
                            :type="showPassword ? 'text' : 'password'"
                            class="w-full bg-slate-50 border border-slate-200 rounded-lg text-slate-900 font-sans text-sm px-4 py-3 transition-all duration-250 focus:outline-none focus:border-blue-600 focus:ring-4 focus:ring-blue-600/15 pr-11"
                            placeholder="••••••••"
                            required
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 bg-transparent border-none cursor-pointer text-slate-400 hover:text-slate-600 flex items-center justify-center p-1 focus:outline-none"
                            title="Tampilkan/Sembunyikan password"
                        >
                            <Eye v-if="!showPassword" :size="18" />
                            <EyeOff v-else :size="18" />
                        </button>
                    </div>
                </div>

                <div v-if="errorMessage" class="text-red-500 text-xs mt-1.5 flex items-center gap-1.5" style="margin-bottom: 20px;">
                    <AlertCircle :size="16" />
                    <span>{{ errorMessage }}</span>
                </div>

                <button
                    type="submit"
                    class="w-full flex items-center justify-center rounded-lg font-sans text-sm font-semibold px-6 py-3 cursor-pointer transition-all duration-250 border-none no-underline active:translate-y-0 bg-primary text-white shadow-md shadow-blue-600/30 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-blue-600/45 hover:bg-primary-hover disabled:opacity-60 disabled:cursor-not-allowed"
                    :disabled="loading"
                >
                    {{ loading ? 'Memproses...' : 'Masuk' }}
                </button>
            </form>

            <div class="flex items-center my-5 text-slate-500 text-[0.85rem] font-medium before:content-[''] before:flex-1 before:border-b before:border-slate-200 after:content-[''] after:flex-1 after:border-b after:border-slate-200">
                <span class="px-3">atau</span>
            </div>

            <button
                type="button"
                class="w-full flex items-center justify-center gap-2.5 bg-white border border-slate-300 text-slate-700 rounded-xl py-[11px] px-4 text-[0.95rem] font-bold cursor-pointer transition-all duration-200 enabled:hover:bg-slate-50 enabled:hover:border-slate-400 enabled:hover:shadow-sm disabled:opacity-60 disabled:cursor-not-allowed"
                @click="handleGoogleLogin"
                :disabled="loading"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v3.9h6.69a5.72 5.72 0 0 1-2.49 3.76v3.12h4.02c2.36-2.17 3.73-5.37 3.73-9.1c0-.41-.03-.83-.09-1.22z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.97-1.08 7.96-2.91l-4.02-3.12c-1.12.75-2.55 1.19-3.94 1.19c-3.04 0-5.62-2.05-6.54-4.82H1.31v3.23A12 12 0 0 0 12 24z"/>
                    <path fill="#FBBC05" d="M5.46 14.34a7.16 7.16 0 0 1 0-4.68V6.43H1.31a12 12 0 0 0 0 11.14l4.15-3.23z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.31 6.43l4.15 3.23c.92-2.77 3.5-4.82 6.54-4.82z"/>
                </svg>
                <span>{{ loading ? 'Menghubungkan...' : 'Masuk dengan Google' }}</span>
            </button>

            <p style="text-align: center; margin-top: 24px; color: var(--text-secondary); font-size: 0.9rem;">
                Belum punya akun?
                <RouterLink to="/register" style="color: var(--color-primary); text-decoration: none; font-weight: 600;">Daftar di sini</RouterLink>
            </p>
            </div>
        </div>
    </div>
</template>
