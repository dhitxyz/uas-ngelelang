import { defineStore } from 'pinia'
import api from '@/api/axios'
import { disconnectEcho } from '@/api/echo'
import { auth, googleProvider, isFirebaseConfigured } from '@/firebase'
import { signInWithPopup } from 'firebase/auth'

export interface User {
    id: number
    name: string
    email: string
    email_verified_at?: string | null
}

export interface Alert {
    id: string
    message: string
    type: 'info' | 'success' | 'danger' | 'warning'
}

export interface ConfirmOptions {
    title: string
    message: string
    confirmText?: string
    cancelText?: string
    type?: 'info' | 'success' | 'danger' | 'warning'
}

export const useAuthStore = defineStore('auth', {
    state: () => ({
        token: localStorage.getItem('token') as string | null,
        user: null as User | null,
        loading: false,
        alerts: [] as Alert[],
        confirmModal: null as {
            options: ConfirmOptions
            resolve: (value: boolean) => void
        } | null,
        searchQuery: '',
        loginMethod: localStorage.getItem('login_method') as 'google' | 'manual' | null,
    }),
    getters: {
        isAuthenticated: (state) => !!state.token,
    },
    actions: {
        showConfirm(options: ConfirmOptions): Promise<boolean> {
            return new Promise((resolve) => {
                this.confirmModal = {
                    options: {
                        confirmText: 'Ya',
                        cancelText: 'Batal',
                        type: 'warning',
                        ...options
                    },
                    resolve
                }
            })
        },
        showAlert(message: string, type: Alert['type'] = 'info') {
            const id = Math.random().toString(36).substring(2, 9)
            this.alerts.push({ id, message, type })
            setTimeout(() => {
                this.removeAlert(id)
            }, 6000)
        },
        removeAlert(id: string) {
            this.alerts = this.alerts.filter((alert) => alert.id !== id)
        },
        async login(credentials: { email: string; password: string }) {
            this.loading = true
            try {
                const response = await api.post('/api/login', credentials)
                this.token = response.data.token
                this.user = response.data.user
                this.loginMethod = 'manual'
                if (this.token) {
                    localStorage.setItem('token', this.token)
                    localStorage.setItem('user_id', String(this.user?.id))
                    localStorage.setItem('login_method', 'manual')
                }
                disconnectEcho()
                this.showAlert('Login berhasil!', 'success')
                return response.data
            } catch (error: any) {
                const msg = error.response?.data?.message || 'Login gagal'
                this.showAlert(msg, 'danger')
                throw msg
            } finally {
                this.loading = false
            }
        },
        async register(userData: { name: string; email: string; password: string }) {
            this.loading = true
            try {
                const response = await api.post('/api/register', userData)
                this.token = response.data.token
                this.user = response.data.user
                this.loginMethod = 'manual'
                if (this.token) {
                    localStorage.setItem('token', this.token)
                    localStorage.setItem('user_id', String(this.user?.id))
                    localStorage.setItem('login_method', 'manual')
                }
                disconnectEcho()
                this.showAlert('Registrasi berhasil!', 'success')
                return response.data
            } catch (error: any) {
                const msg = error.response?.data?.message || 'Registrasi gagal'
                this.showAlert(msg, 'danger')
                throw msg
            } finally {
                this.loading = false
            }
        },
        async loginWithGoogle() {
            if (!isFirebaseConfigured || !auth) {
                const errorMsg = 'Firebase belum dikonfigurasi di file .env frontend.'
                this.showAlert(errorMsg, 'danger')
                throw new Error(errorMsg)
            }

            this.loading = true
            try {
                // hint email terakhir biar user gak perlu milih akun Google ulang
                const lastEmail = localStorage.getItem('last_google_email')
                if (lastEmail) {
                    googleProvider.setCustomParameters({ login_hint: lastEmail })
                } else {
                    googleProvider.setCustomParameters({})
                }

                // 1. buka popup Google lewat Firebase
                const result = await signInWithPopup(auth, googleProvider)

                // 2. ambil ID token dari hasil login Firebase
                const idToken = await result.user.getIdToken()

                // 3. kirim ke backend buat diverifikasi dan dapet Sanctum token
                const response = await api.post('/api/auth/firebase', {
                    id_token: idToken
                })

                // 4. simpan token + data user ke store & localStorage
                this.token = response.data.token
                this.user = response.data.user
                this.loginMethod = 'google'
                if (this.token) {
                    localStorage.setItem('token', this.token)
                    localStorage.setItem('user_id', String(this.user?.id))
                    localStorage.setItem('login_method', 'google')
                    if (this.user?.email) {
                        localStorage.setItem('last_google_email', this.user.email)
                    }
                }
                disconnectEcho()
                this.showAlert(response.data.message || 'Login via Google berhasil!', 'success')
                return response.data
            } catch (error: any) {
                console.error('Google sign-in error:', error)
                const msg = error.response?.data?.message || error.message || 'Login via Google gagal'
                this.showAlert(msg, 'danger')
                throw error
            } finally {
                this.loading = false
            }
        },
        async logout() {
            this.loading = true
            try {
                await api.post('/api/logout')
            } catch (error) {
                console.error('Logout error:', error)
            } finally {
                this.token = null
                this.user = null
                this.loginMethod = null
                localStorage.removeItem('token')
                localStorage.removeItem('user_id')
                localStorage.removeItem('login_method')
                localStorage.removeItem('last_google_email') // hapus hint email Google pas logout
                disconnectEcho()
                this.showAlert('Anda telah logout.', 'info')
                this.loading = false
            }
        },
        async fetchUser() {
            if (!this.token) return
            try {
                const response = await api.get('/api/me')
                this.user = response.data.user
            } catch (error) {
                console.error('Failed to fetch user:', error)
                this.logout()
            }
        },
        async updateProfile(data: { name: string }) {
            this.loading = true
            try {
                const response = await api.put('/api/profile', data)
                this.user = response.data.user
                this.showAlert('Profil berhasil diperbarui!', 'success')
                return response.data
            } catch (error: any) {
                const msg = error.response?.data?.message || 'Gagal memperbarui profil'
                this.showAlert(msg, 'danger')
                throw msg
            } finally {
                this.loading = false
            }
        },
        async updatePassword(data: { current_password?: string; password: string; password_confirmation: string }) {
            this.loading = true
            try {
                const response = await api.put('/api/profile/password', data)
                this.showAlert('Kata sandi berhasil diperbarui!', 'success')
                return response.data
            } catch (error: any) {
                const msg = error.response?.data?.message || 'Gagal memperbarui kata sandi'
                this.showAlert(msg, 'danger')
                throw msg
            } finally {
                this.loading = false
            }
        },
    },
})
