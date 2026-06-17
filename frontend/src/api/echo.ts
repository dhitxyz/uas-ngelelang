import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

declare global {
    interface Window {
        Pusher: typeof Pusher
    }
}

window.Pusher = Pusher

let echoInstance: Echo<any> | null = null

export function getEcho(): Echo<any> {
    if (!echoInstance) {
        const token = localStorage.getItem('token')
        const isProd = import.meta.env.PROD;
        const host = import.meta.env.VITE_REVERB_HOST || (isProd ? window.location.hostname : '127.0.0.1');
        const defaultPort = isProd ? 443 : 8080;
        const port = import.meta.env.VITE_REVERB_PORT ? Number(import.meta.env.VITE_REVERB_PORT) : defaultPort;
        const scheme = import.meta.env.VITE_REVERB_SCHEME || (isProd ? 'https' : 'http');
        const defaultApi = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000';

        echoInstance = new Echo({
            broadcaster: 'reverb',
            key: import.meta.env.VITE_REVERB_KEY || '4izj854angz7wvff1oes',
            wsHost: host,
            wsPort: port,
            wssPort: port,
            forceTLS: scheme === 'https',
            enabledTransports: ['ws', 'wss'],
            authEndpoint: `${import.meta.env.VITE_API_URL || defaultApi}/broadcasting/auth`,
            auth: {
                headers: {
                    Authorization: `Bearer ${token}`,
                    Accept: 'application/json',
                },
            },
        })
    }
    return echoInstance
}

export function disconnectEcho() {
    if (echoInstance) {
        echoInstance.disconnect()
        echoInstance = null
    }
}

// Proxy ke instance Echo yang aktif saat ini.
// Biar file lain bisa import echo langsung tanpa harus panggil getEcho(),
// sekaligus kita bisa reset koneksinya tiap kali user login/logout.
const echoProxy = new Proxy({} as Echo<any>, {
    get(_target, prop) {
        const instance = getEcho()
        const value = (instance as any)[prop]
        if (typeof value === 'function') {
            return value.bind(instance)
        }
        return value
    }
})

export default echoProxy
