import { createRouter, createWebHistory } from 'vue-router'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: () => import('@/views/HomeView.vue'),
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
    },
    {
      path: '/register',
      name: 'register',
      component: () => import('@/views/RegisterView.vue'),
    },
    {
      path: '/auctions/:id',
      name: 'auction-detail',
      component: () => import('@/views/AuctionDetailView.vue'),
    },
    {
      path: '/my-auctions',
      name: 'my-auctions',
      component: () => import('@/views/SellerDashboardView.vue'),
    },
    {
      path: '/bids',
      name: 'my-bids',
      component: () => import('@/views/MyBidsView.vue'),
    },
    {
      path: '/profile',
      name: 'profile',
      component: () => import('@/views/ProfileView.vue'),
    },
  ],
})

// route guard buat halaman-halaman yang butuh login
router.beforeEach(async (to) => {
  const { useAuthStore } = await import('@/stores/authStore')
  const authStore = useAuthStore()

  const token = localStorage.getItem('token')

  // 1. ada token tapi user belum keload (misal abis refresh halaman)
  if (token && !authStore.user) {
    try {
      await authStore.fetchUser()
    } catch (e) {
      // token-nya gak valid, biarin guard bawah yang redirect
    }
  }

  // 2. belum login? redirect ke /login dulu
  const requiresAuth = ['/my-auctions', '/bids', '/profile'].includes(to.path)
  if (requiresAuth && !token) {
    return '/login'
  }

  // 3. udah login? jangan bisa balik ke halaman login/register
  if (token && ['/login', '/register'].includes(to.path)) {
    return '/'
  }
})

export default router