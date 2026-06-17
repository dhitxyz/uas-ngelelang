export const playSound = (type: 'outbid' | 'bid') => {
    // default suara aktif, off cuma kalau user sengaja matiin
    const soundEnabled = localStorage.getItem('settings_sound_enabled') !== 'false'
    if (!soundEnabled) return

    try {
        const AudioContextClass = window.AudioContext || (window as any).webkitAudioContext
        if (!AudioContextClass) return
        const ctx = new AudioContextClass()
        const now = ctx.currentTime

        if (type === 'outbid') {
            // suara tersalip: dua nada A4 → F5, kedengarannya alert tapi gak berisik
            const osc1 = ctx.createOscillator()
            const gain1 = ctx.createGain()
            osc1.connect(gain1)
            gain1.connect(ctx.destination)
            osc1.type = 'triangle'
            osc1.frequency.setValueAtTime(440, now) // A4
            gain1.gain.setValueAtTime(0, now)
            gain1.gain.linearRampToValueAtTime(0.15, now + 0.05)
            gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.25)
            osc1.start(now)
            osc1.stop(now + 0.3)

            const osc2 = ctx.createOscillator()
            const gain2 = ctx.createGain()
            osc2.connect(gain2)
            gain2.connect(ctx.destination)
            osc2.type = 'triangle'
            osc2.frequency.setValueAtTime(698.46, now + 0.12) // F5
            gain2.gain.setValueAtTime(0, now + 0.12)
            gain2.gain.linearRampToValueAtTime(0.15, now + 0.17)
            gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.4)
            osc2.start(now + 0.12)
            osc2.stop(now + 0.45)

            // TTS: bacain notif tersalip biar kedengeran walaupun layar lagi gelap
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel()
                const utterance = new SpeechSynthesisUtterance('Tawaran Anda tersalip!')
                utterance.lang = 'id-ID'
                utterance.rate = 1.05
                utterance.pitch = 1.0
                window.speechSynthesis.speak(utterance)
            }
        } else {
            // suara bid masuk: nada koin nyaring naik dari A5 ke A6
            const osc = ctx.createOscillator()
            const gain = ctx.createGain()
            osc.connect(gain)
            gain.connect(ctx.destination)

            osc.type = 'sine'
            osc.frequency.setValueAtTime(880, now) // A5
            osc.frequency.exponentialRampToValueAtTime(1760, now + 0.08) // A6

            gain.gain.setValueAtTime(0, now)
            gain.gain.linearRampToValueAtTime(0.15, now + 0.02)
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35)

            osc.start(now)
            osc.stop(now + 0.4)
        }
    } catch (err) {
        console.error('Audio synthesis failed:', err)
    }
}
