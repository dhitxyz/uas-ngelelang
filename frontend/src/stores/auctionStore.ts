import { defineStore } from 'pinia'
import api from '@/api/axios'

export interface Auction {
    id: number
    user_id: number
    user_name?: string
    seller_name?: string
    title: string
    description?: string
    image_urls: string[]
    starting_price: number
    current_price: number
    bid_increment: number
    buy_now_price?: number
    starts_at: string
    ends_at: string
    status: 'scheduled' | 'active' | 'ended'
    bids_count?: number
    category?: string
    winner_id?: number
    winner_name?: string
    is_archived?: boolean
}

export interface Bid {
    id: number
    user_id: number
    bidder_name: string
    amount: number
    created_at: string
}

export const useAuctionStore = defineStore('auction', {
    state: () => ({
        auctions: [] as Auction[],
        currentAuction: null as Auction | null,
        bids: [] as Bid[],
        loadingList: false,
        loadingDetail: false,
    }),

    actions: {
        async fetchAuctions() {
            this.loadingList = true
            try {
                const response = await api.get('/api/auctions')
                this.auctions = response.data
            } catch (error) {
                console.error('Failed to fetch auctions:', error)
            } finally {
                this.loadingList = false
            }
        },

        async fetchAuction(id: string | number) {
            this.loadingDetail = true
            try {
                const response = await api.get(`/api/auctions/${id}`)
                this.currentAuction = response.data
            } catch (error) {
                console.error('Failed to fetch auction:', error)
                throw error
            } finally {
                this.loadingDetail = false
            }
        },

        async fetchBids(auctionId: string | number) {
            try {
                const response = await api.get(`/api/auctions/${auctionId}/bids`)
                this.bids = response.data
            } catch (error) {
                console.error('Failed to fetch bids:', error)
            }
        },

        updateCurrentPrice(amount: number, endsAt?: string) {
            if (this.currentAuction) {
                this.currentAuction.current_price = amount
                if (endsAt) {
                    this.currentAuction.ends_at = endsAt
                }
            }
        },

        markAuctionEnded(auctionId: number, winner?: { user_id: number; name: string; amount: number } | null) {
            if (this.currentAuction?.id === auctionId) {
                this.currentAuction.status = 'ended'
                if (winner) {
                    this.currentAuction.winner_id = winner.user_id
                    this.currentAuction.winner_name = winner.name
                }
            }
            const auction = this.auctions.find((a) => a.id === auctionId)
            if (auction) {
                auction.status = 'ended'
            }
        },

        markAuctionActive(auctionId: number) {
            const auction = this.auctions.find((a) => a.id === auctionId)
            if (auction) {
                auction.status = 'active'
            }
        },

        clearCurrentAuction() {
            this.currentAuction = null
            this.bids = []
        },
    },
})
