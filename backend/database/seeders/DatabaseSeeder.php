<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Auction;
use App\Models\Bid;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

    {
        $galeriUbud = User::firstOrCreate(
            ['email' => 'galeri.ubud@demo.com'],
            ['name' => 'Galeri Seni Ubud', 'password' => bcrypt('password')]
        );
        $maestro = User::firstOrCreate(
            ['email' => 'maestro.bali@demo.com'],
            ['name' => 'I Wayan Suartha', 'password' => bcrypt('password')]
        );
        $perakCeluk = User::firstOrCreate(
            ['email' => 'perak.celuk@demo.com'],
            ['name' => 'Sanggar Perak Celuk', 'password' => bcrypt('password')]
        );
        $ukiranMas = User::firstOrCreate(
            ['email' => 'ukiran.mas@demo.com'],
            ['name' => 'Studio Ukiran Mas', 'password' => bcrypt('password')]
        );
        $kolektor1 = User::firstOrCreate(
            ['email' => 'kolektor1@demo.com'],
            ['name' => 'Nyoman Artha', 'password' => bcrypt('password')]
        );
        $kolektor2 = User::firstOrCreate(
            ['email' => 'kolektor2@demo.com'],
            ['name' => 'Kadek Wijaya', 'password' => bcrypt('password')]
        );
        // gambar pool per tema
        $imgLukisan = [
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682514/image_v9hi8s.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682578/image_f9wacp.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682589/image_vcvbn6.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682599/image_s8ediu.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682607/image_ks5iwk.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682629/image_orbrfw.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682637/image_mqbgzv.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682646/image_q0iifr.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682657/image_zyeaim.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682666/image_rcqiln.jpg',
        ];
        $imgPatung = [
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682918/image_j6bh63.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682977/image_lxyqjw.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781682988/image_hkghf0.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683031/image_ufp2mu.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683051/image_rksync.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683072/image_xjyueg.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683098/image_ighv6z.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683153/image_nzzuuc.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683199/image_sibfcx.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683219/image_w1sjzt.jpg',
        ];
        $imgAntik = [
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683393/image_nupnbx.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683450/image_r5vrv1.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683510/image_cmqwtc.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683626/image_lchqbb.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683669/image_pzw1da.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683692/image_k2bbwe.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683701/image_zhj5i3.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683709/image_hhiitq.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683716/image_upoagc.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683722/image_yl6zr3.jpg',
        ];
        $imgTekstil = [
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683956/image_pag0uo.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781683981/image_n7v9vy.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684057/image_r3fhuu.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684094/image_aussl9.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684103/image_thjuqo.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684111/image_mur5kf.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684120/image_pxtdla.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684129/image_fadrwb.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684144/image_epmwd4.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684155/image_gtsjyz.jpg',
        ];
        $imgKerajinan = [
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684366/image_yqgncf.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684422/image_te7mvy.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684507/image_ymaodd.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684831/image_l7hnra.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684932/image_fyotpu.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684967/image_kvddxd.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684973/image_odha6y.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684983/image_e2jzkm.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781684994/image_cq5oid.jpg',
            'https://res.cloudinary.com/dkq1vn2tg/image/upload/v1781685004/image_ey5rfy.jpg',
        ];

        $img = fn(array $pool, int $offset, int $count = 4) => array_map(
            fn($url) => ['public_id' => null, 'url' => $url],
            array_slice($pool, $offset % count($pool), $count)
        );

        $auctions = [

            // ============================================================
            // KATEGORI 1: LUKISAN (10 item)
            // ============================================================
            [
                'user_id' => $galeriUbud->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Kamasan "Mahabharata — Bharatayuda"',
                'description' => 'Lukisan tradisional Kamasan dari Klungkung menggunakan pigmen alami (jelaga, tanah liat, daun suji) di atas kain kanvas 100×60cm. Dibuat oleh maestro Kamasan I Nyoman Mandra, menggambarkan adegan klimaks perang Bharatayuda. Dilengkapi sertifikat keaslian dari Dinas Kebudayaan Klungkung.',
                'images' => $img($imgLukisan, 0, 5), 'starting_price' => 4500000, 'current_price' => 6000000, 'bid_increment' => 500000, 'buy_now_price' => 20000000,
                'starts_at' => Carbon::create(2026, 6, 21,  8, 0), 'ends_at' => Carbon::create(2026, 7, 21, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Ubud "Panen Padi di Tegallalang"',
                'description' => 'Lukisan bergaya Ubud klasik karya I Wayan Suartha, seniman generasi ketiga aliran Pita Maha. Cat minyak di atas kanvas 80×120cm. Menampilkan suasana panen di sawah terasering Tegallalang, kaya warna dan detail figur petani Bali. Tahun pembuatan 2019.',
                'images' => $img($imgLukisan, 1, 4), 'starting_price' => 3000000, 'current_price' => 3000000, 'bid_increment' => 300000, 'buy_now_price' => 15000000,
                'starts_at' => Carbon::create(2026, 7,  1,  9, 0), 'ends_at' => Carbon::create(2026, 8,  1, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Batuan "Kecak di Tebing Uluwatu"',
                'description' => 'Lukisan bergaya Batuan karya Sanggar Dewata, Gianyar. Tempera di atas kertas daluang 70×90cm. Ratusan penari Kecak di tebing Pura Uluwatu saat matahari terbenam, dengan siluet laut Selatan yang dramatis.',
                'images' => $img($imgLukisan, 2, 4), 'starting_price' => 2500000, 'current_price' => 3500000, 'bid_increment' => 250000, 'buy_now_price' => 12000000,
                'starts_at' => Carbon::create(2026, 6, 22,  9, 0), 'ends_at' => Carbon::create(2026, 7, 22, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Modern "Legong di Atas Panggung"',
                'description' => 'Lukisan akrilik kontemporer bergaya ekspresionis oleh Ida Bagus Anom Putra, ISI Denpasar. 90×130cm. Gerak dinamis penari Legong Keraton dalam nuansa emas, merah, dan hitam. Pernah dipamerkan di Neka Art Museum Ubud.',
                'images' => $img($imgLukisan, 3, 5), 'starting_price' => 5000000, 'current_price' => 5000000, 'bid_increment' => 500000, 'buy_now_price' => 25000000,
                'starts_at' => Carbon::create(2026, 7,  1, 14, 0), 'ends_at' => Carbon::create(2026, 8,  1, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Kamasan "Ramayana — Penculikan Sita"',
                'description' => 'Lukisan gaya Kamasan abad ke-20, pigmen alami di atas kain mori, 90×55cm. Menggambarkan adegan Rahwana menculik Dewi Sita disaksikan burung Jatayu. Koleksi almarhum kolektor senior Gianyar, kondisi sangat baik.',
                'images' => $img($imgLukisan, 4, 4), 'starting_price' => 3500000, 'current_price' => 5000000, 'bid_increment' => 500000, 'buy_now_price' => 18000000,
                'starts_at' => Carbon::create(2026, 6, 22, 14, 0), 'ends_at' => Carbon::create(2026, 7, 22, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Cat Air "Pagi di Pura Besakih"',
                'description' => 'Lukisan cat air di atas kertas 300gsm, 60×80cm, karya Ni Made Rini Dewi. Menampilkan suasana subuh di Pura Besakih dengan semburat cahaya matahari pagi menyinari atap meru berlapis. Bingkai kayu hitam disertakan.',
                'images' => $img($imgLukisan, 5, 4), 'starting_price' => 1800000, 'current_price' => 1800000, 'bid_increment' => 200000, 'buy_now_price' => 8000000,
                'starts_at' => Carbon::create(2026, 7,  2, 10, 0), 'ends_at' => Carbon::create(2026, 8,  2, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Batuan "Topeng Rangda dalam Ritual"',
                'description' => 'Lukisan bergaya Batuan hitam-putih, tinta India di atas kertas daluang 80×100cm. Menggambarkan Rangda (ratu leak) dalam ritual Calonarang yang sakral dan misterius. Dikoleksi dari keluarga seniman Batuan tiga generasi.',
                'images' => $img($imgLukisan, 6, 4), 'starting_price' => 2000000, 'current_price' => 3000000, 'bid_increment' => 250000, 'buy_now_price' => 10000000,
                'starts_at' => Carbon::create(2026, 6, 23,  8, 0), 'ends_at' => Carbon::create(2026, 7, 23, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Ekspresionisme "Pemain Jegog Jembrana"',
                'description' => 'Lukisan akrilik 100×80cm bergaya ekspresionisme modern oleh I Kadek Nara, dosen ISI Denpasar. Menangkap semangat pemain gamelan bambu Jegog khas Jembrana dalam sapuan warna tebal dan spontan. Tahun 2022.',
                'images' => $img($imgLukisan, 7, 5), 'starting_price' => 3500000, 'current_price' => 3500000, 'bid_increment' => 350000, 'buy_now_price' => 14000000,
                'starts_at' => Carbon::create(2026, 7,  2, 16, 0), 'ends_at' => Carbon::create(2026, 8,  2, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Ubud "Pemandangan Sungai Ayung"',
                'description' => 'Lukisan bergaya Ubud naturalis, cat minyak di atas kanvas 70×100cm, karya I Made Sukadana. Sungai Ayung di lembah hutan Ubud dengan cahaya dramatis menembus kanopi pohon. Pernah dipamerkan di ARMA Ubud 2021.',
                'images' => $img($imgLukisan, 8, 4), 'starting_price' => 2500000, 'current_price' => 4000000, 'bid_increment' => 300000, 'buy_now_price' => 13000000,
                'starts_at' => Carbon::create(2026, 6, 23, 13, 0), 'ends_at' => Carbon::create(2026, 7, 23, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Lukisan',
                'title'   => 'Lukisan Abstrak "Semangat Ogoh-Ogoh"',
                'description' => 'Lukisan akrilik abstrak 120×90cm karya Putu Gde Karma, seniman muda Denpasar. Terinspirasi dari parade Ogoh-Ogoh malam Pengerupukan menjelang Nyepi, dengan permainan warna api yang kuat. Juara 2 Pameran Seni Denpasar 2023.',
                'images' => $img($imgLukisan, 9, 4), 'starting_price' => 4000000, 'current_price' => 4000000, 'bid_increment' => 400000, 'buy_now_price' => 16000000,
                'starts_at' => Carbon::create(2026, 7,  3,  8, 0), 'ends_at' => Carbon::create(2026, 8,  3, 21, 0), 'status' => 'scheduled',
            ],

            // ============================================================
            // KATEGORI 2: PATUNG & UKIRAN (10 item)
            // ============================================================
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Patung Garuda Wisnu Kayu Pule',
                'description' => 'Patung Garuda Wisnu dari kayu pule berusia 80 tahun, karya I Made Regug dari Desa Mas, Ubud. Tinggi 75cm, difinishing dengan cat prada emas dan hitam. Motif sulur dikerjakan dengan teknik tatah halus selama 4 bulan.',
                'images' => $img($imgPatung, 0, 4), 'starting_price' => 3500000, 'current_price' => 5000000, 'bid_increment' => 500000, 'buy_now_price' => 18000000,
                'starts_at' => Carbon::create(2026, 6, 23,  9, 0), 'ends_at' => Carbon::create(2026, 7, 23, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Topeng Barong Ket Kayu Kapur Antik',
                'description' => 'Topeng Barong Ket sakral dari kayu kapur, dibuat oleh undagi Desa Singapadu, Gianyar. Berusia ±50 tahun, pernah dipakai dalam upacara Ngaben. Dihiasi kaca cermin dan bulu kuda asli. Tinggi 45cm.',
                'images' => $img($imgPatung, 1, 4), 'starting_price' => 6000000, 'current_price' => 6000000, 'bid_increment' => 500000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 7,  3, 13, 0), 'ends_at' => Carbon::create(2026, 8,  3, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Relief Batu Paras "Cerita Ramayana" 80×40cm',
                'description' => 'Panel relief batu paras Bali 80×40×8cm, adegan penculikan Dewi Sita oleh Rahwana. Diukir tangan oleh pemahat Batubulan, Gianyar. Ideal untuk dekorasi dinding atau taman tropis. Berat ±35kg.',
                'images' => $img($imgPatung, 2, 4), 'starting_price' => 2000000, 'current_price' => 2800000, 'bid_increment' => 200000, 'buy_now_price' => 8000000,
                'starts_at' => Carbon::create(2026, 6, 24, 10, 0), 'ends_at' => Carbon::create(2026, 7, 24, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Patung Dewi Saraswati Kayu Cempaka',
                'description' => 'Patung Dewi Saraswati (dewi ilmu pengetahuan) dari kayu cempaka, tinggi 60cm, karya I Ketut Mandra dari Desa Singapadu. Dipahat selama 2 bulan, finishing natural oil. Bermotif detail lotus dan veena (kecapi) yang sangat halus.',
                'images' => $img($imgPatung, 3, 5), 'starting_price' => 2800000, 'current_price' => 2800000, 'bid_increment' => 300000, 'buy_now_price' => 11000000,
                'starts_at' => Carbon::create(2026, 7,  3,  9, 0), 'ends_at' => Carbon::create(2026, 8,  3, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Pintu Ukir Kayu Jati "Motif Karang Boma"',
                'description' => 'Sepasang daun pintu ukir kayu jati tua, 200×80cm per daun. Motif Karang Boma (wajah raksasa penjaga) di bagian tengah, dikelilingi sulur lotus. Pengerjaan tangan oleh tim ukir Desa Mas selama 6 bulan. Cocok untuk vila atau kediaman mewah.',
                'images' => $img($imgPatung, 4, 4), 'starting_price' => 8000000, 'current_price' => 11000000, 'bid_increment' => 1000000, 'buy_now_price' => 35000000,
                'starts_at' => Carbon::create(2026, 6, 24, 15, 0), 'ends_at' => Carbon::create(2026, 7, 24, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Topeng Rangda Antik Kayu Pule Langka',
                'description' => 'Topeng Rangda dari kayu pule berusia ±70 tahun, berasal dari pura keluarga di Tabanan. Bermata menonjol dengan tatahan tangan yang sangat detail, rambut dari serat ijuk asli. Sudah dipensiunkan dari ritual, kondisi koleksi terawat.',
                'images' => $img($imgPatung, 5, 4), 'starting_price' => 9000000, 'current_price' => 9000000, 'bid_increment' => 1000000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 7,  4, 15, 0), 'ends_at' => Carbon::create(2026, 8,  4, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Patung Ganesha Kayu Eboni "Pemahat Tegallalang"',
                'description' => 'Patung Ganesha dari kayu eboni (hitam alami), tinggi 50cm, berat 8kg. Dibuat oleh Ketut Sadha, pemahat senior Tegallalang. Detail belalai meliuk ke kanan (simbol keberuntungan) dan empat tangan memegang aksesori sacred. Finish poles natural.',
                'images' => $img($imgPatung, 6, 4), 'starting_price' => 4500000, 'current_price' => 6000000, 'bid_increment' => 500000, 'buy_now_price' => 20000000,
                'starts_at' => Carbon::create(2026, 6, 25,  8, 0), 'ends_at' => Carbon::create(2026, 7, 25, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Panel Ukiran Kayu "Wayang Arjuna Wiwaha"',
                'description' => 'Panel ukiran kayu suar 120×60×5cm, menampilkan rangkaian adegan Arjuna Wiwaha (pernikahan Arjuna dengan bidadari) dalam gaya wayang Bali. Dikerjakan tangan selama 3 bulan oleh seniman Desa Mas. Sudah terpasang gantungan di belakang.',
                'images' => $img($imgPatung, 7, 5), 'starting_price' => 3000000, 'current_price' => 3000000, 'bid_increment' => 300000, 'buy_now_price' => 12000000,
                'starts_at' => Carbon::create(2026, 7,  4, 10, 0), 'ends_at' => Carbon::create(2026, 8,  4, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Patung Wisnu Bergaruda Batu Hitam Andesit',
                'description' => 'Patung Dewa Wisnu sedang menunggangi Garuda, batu andesit hitam, tinggi 80cm. Dipahat oleh tim pematung dari Desa Batubulan. Detail sayap Garuda dan hiasan mahkota Wisnu dikerjakan sangat teliti. Berat ±120kg, tersedia jasa pengiriman khusus.',
                'images' => $img($imgPatung, 8, 4), 'starting_price' => 12000000, 'current_price' => 16000000, 'bid_increment' => 1000000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 6, 25, 14, 0), 'ends_at' => Carbon::create(2026, 7, 25, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Patung & Ukiran',
                'title'   => 'Patung Naga Melingkar Batu Padas Putih',
                'description' => 'Patung naga melingkar dari batu padas putih Bali, diameter 60cm, tinggi 40cm. Cocok sebagai ornamen taman atau kolam. Dibuat oleh pemahat Batubulan dengan teknik pahatan tradisional. Padas putih Bali memiliki tekstur halus dan warna alami yang khas.',
                'images' => $img($imgPatung, 9, 4), 'starting_price' => 3500000, 'current_price' => 3500000, 'bid_increment' => 350000, 'buy_now_price' => 14000000,
                'starts_at' => Carbon::create(2026, 7,  5, 18, 0), 'ends_at' => Carbon::create(2026, 8,  5, 21, 0), 'status' => 'scheduled',
            ],

            // ============================================================
            // KATEGORI 3: BARANG ANTIK (10 item)
            // ============================================================
            [
                'user_id' => $perakCeluk->id, 'category' => 'Barang Antik',
                'title'   => 'Pratima Perak Ganesha Antik Abad XIX',
                'description' => 'Arca Ganesha perak murni 99%, berusia ±80 tahun, dibuat oleh undagi perak Desa Kamasan. Tinggi 22cm, berat 1,2kg. Dulu merupakan pratima dalam pura keluarga di Klungkung. Dipindahtangankan resmi dengan persetujuan pemangku.',
                'images' => $img($imgAntik, 0, 4), 'starting_price' => 10000000, 'current_price' => 13500000, 'bid_increment' => 1000000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 6, 21, 10, 0), 'ends_at' => Carbon::create(2026, 7, 21, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Barang Antik',
                'title'   => 'Lontar Kuno "Usada Bali" Abad XVIII',
                'description' => 'Naskah lontar asli berisikan Usada (ilmu pengobatan tradisional Bali) bertuliskan aksara Bali kuno, abad XVIII. 42 lembar lontar dalam kondisi baik, disimpan dalam kotak kayu cendana. Didokumentasikan Pusat Dokumentasi Budaya Bali.',
                'images' => $img($imgAntik, 1, 4), 'starting_price' => 15000000, 'current_price' => 15000000, 'bid_increment' => 1500000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 7,  1, 11, 0), 'ends_at' => Carbon::create(2026, 8,  1, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Barang Antik',
                'title'   => 'Keris Bali Luk 9 Pamor Ngulit Semangka',
                'description' => 'Keris Bali luk 9 dengan pamor Ngulit Semangka, diperkirakan buatan empu Bali abad XVIII. Warangka kayu cendana motif bebadungan, mendak perak. Ukuran panjang 42cm. Tersertifikasi oleh Komunitas Tosan Aji Bali.',
                'images' => $img($imgAntik, 2, 5), 'starting_price' => 7000000, 'current_price' => 9500000, 'bid_increment' => 500000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 6, 22,  8, 0), 'ends_at' => Carbon::create(2026, 7, 22, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $perakCeluk->id, 'category' => 'Barang Antik',
                'title'   => 'Koin Kepeng Pis Bolong Antik Koleksi 500 Keping',
                'description' => 'Koleksi 500 keping uang kepeng (pis bolong) dari berbagai era, termasuk kepeng Tiongkok dinasti Song, Ming, dan Qing yang banyak beredar di Bali era perdagangan. Disimpan dalam kotak kayu bersekat. Dulu dipakai sebagai sarana upakara.',
                'images' => $img($imgAntik, 3, 4), 'starting_price' => 3000000, 'current_price' => 3000000, 'bid_increment' => 300000, 'buy_now_price' => 10000000,
                'starts_at' => Carbon::create(2026, 7,  1, 17, 0), 'ends_at' => Carbon::create(2026, 8,  1, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Barang Antik',
                'title'   => 'Arca Perunggu Siwa Nataraja Gaya Bali Kuno',
                'description' => 'Arca perunggu Siwa Nataraja (Siwa menari di atas api) gaya ikonografi Bali kuno, berusia ±100 tahun. Tinggi 28cm, berat 3,2kg. Ditemukan di wilayah Pejeng, pusat peradaban Bali Kuno. Perunggu asli dengan patina alami hijau kehitaman.',
                'images' => $img($imgAntik, 4, 4), 'starting_price' => 20000000, 'current_price' => 26000000, 'bid_increment' => 2000000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 6, 22, 15, 0), 'ends_at' => Carbon::create(2026, 7, 22, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $perakCeluk->id, 'category' => 'Barang Antik',
                'title'   => 'Kalung Emas Antik "Badong" Kerajaan Klungkung',
                'description' => 'Kalung Badong (perhiasan dada penari sakral) dari emas 22 karat warisan era Kerajaan Klungkung abad XVIII. 21 keping lempengan emas bermotif kepala Kala, dihubungkan rantai emas tiga lapis. Panjang 52cm, berat 68 gram.',
                'images' => $img($imgAntik, 5, 5), 'starting_price' => 12000000, 'current_price' => 15000000, 'bid_increment' => 1000000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 6, 21, 14, 0), 'ends_at' => Carbon::create(2026, 7, 21, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Barang Antik',
                'title'   => 'Lontar Pawukon "Prarambaning Wariga" Abad XIX',
                'description' => 'Lontar ilmu Pawukon (sistem penanggalan Bali) abad XIX, 56 lembar aksara Bali kuno dengan ilustrasi tangan karakter wuku dan dewa-dewanya. Kondisi sangat baik, disimpan dalam ikat bambu tradisional. Sudah difoto digital sepenuhnya.',
                'images' => $img($imgAntik, 6, 4), 'starting_price' => 8000000, 'current_price' => 8000000, 'bid_increment' => 800000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 7,  2,  9, 0), 'ends_at' => Carbon::create(2026, 8,  2, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Barang Antik',
                'title'   => 'Lampu Minyak Perunggu "Dipa" Antik 4 Sumbu',
                'description' => 'Lampu minyak perunggu tradisional Bali (dipa) empat sumbu berusia ±80 tahun. Tinggi 35cm dengan tatakan lotus dan hiasan kepala naga. Masih berfungsi, biasa digunakan dalam upacara piodalan. Patina alami emas-hijau yang indah.',
                'images' => $img($imgAntik, 7, 4), 'starting_price' => 4500000, 'current_price' => 6000000, 'bid_increment' => 500000, 'buy_now_price' => 20000000,
                'starts_at' => Carbon::create(2026, 6, 23, 10, 0), 'ends_at' => Carbon::create(2026, 7, 23, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $perakCeluk->id, 'category' => 'Barang Antik',
                'title'   => 'Tempayan Tanah Liat Antik Era Bali Aga',
                'description' => 'Tempayan tanah liat berglasir abu alami, berukuran tinggi 45cm diameter 35cm, diperkirakan era Bali Aga (pra-Majapahit). Ditemukan di wilayah Desa Trunyan, Kintamani. Uji termoluminesensi menunjukkan usia 400–600 tahun.',
                'images' => $img($imgAntik, 8, 4), 'starting_price' => 6000000, 'current_price' => 6000000, 'bid_increment' => 600000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 7,  2, 14, 0), 'ends_at' => Carbon::create(2026, 8,  2, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Barang Antik',
                'title'   => 'Gamelan Gangsa Pelawah Perunggu Antik 1 Set',
                'description' => 'Satu set instrumen gangsa pelawah (bilah perunggu gamelan Bali) berusia 60 tahun dari Desa Blahbatuh, Gianyar. 10 bilah perunggu dengan resonator bambu asli. Nada masih sempurna, telah ditaleni ulang. Cocok untuk kolektor atau studio seni.',
                'images' => $img($imgAntik, 9, 5), 'starting_price' => 7500000, 'current_price' => 9000000, 'bid_increment' => 750000, 'buy_now_price' => 30000000,
                'starts_at' => Carbon::create(2026, 6, 24,  9, 0), 'ends_at' => Carbon::create(2026, 7, 24, 21, 0), 'status' => 'active',
            ],

            // ============================================================
            // KATEGORI 4: TEKSTIL & TENUN (10 item)
            // ============================================================
            [
                'user_id' => $galeriUbud->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Kain Gringsing "Wayang Kebo" Tenganan Langka',
                'description' => 'Kain tenun double ikat Gringsing motif Wayang Kebo dari Tenganan Pegringsingan, Karangasem — satu-satunya di Asia yang memproduksi double ikat. Proses pembuatan 2–5 tahun. 50×180cm. Digunakan dalam upacara adat penting.',
                'images' => $img($imgTekstil, 0, 4), 'starting_price' => 8000000, 'current_price' => 10500000, 'bid_increment' => 500000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 6, 23, 14, 0), 'ends_at' => Carbon::create(2026, 7, 23, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Kain Endek Sutra "Barong Landung" Prada Klungkung',
                'description' => 'Kain Endek sutra ATBM dari Klungkung, motif Barong Landung dengan prada (lembaran emas tipis) pada ornamen. Ukuran 2,5 meter, warna dasar merah tua. Cocok untuk busana upacara atau koleksi. UD Sutra Bali, Klungkung.',
                'images' => $img($imgTekstil, 1, 4), 'starting_price' => 3500000, 'current_price' => 3500000, 'bid_increment' => 350000, 'buy_now_price' => 15000000,
                'starts_at' => Carbon::create(2026, 7,  3, 10, 0), 'ends_at' => Carbon::create(2026, 8,  3, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Songket Bali "Motif Bintang Perada" Emas Asli',
                'description' => 'Songket tangan Bali dengan benang emas (perada) asli bermotif Bintang, ukuran 2×0,85m. Dikerjakan oleh penenun Sidemen, Karangasem selama 3 bulan. Setiap helai benang emas dianyam satu per satu. Cocok untuk busana pernikahan adat Bali.',
                'images' => $img($imgTekstil, 2, 5), 'starting_price' => 5000000, 'current_price' => 7000000, 'bid_increment' => 500000, 'buy_now_price' => 22000000,
                'starts_at' => Carbon::create(2026, 6, 22, 10, 0), 'ends_at' => Carbon::create(2026, 7, 22, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Kain Gringsing "Cemplong" Koleksi Langka',
                'description' => 'Kain Gringsing motif Cemplong dari Tenganan, ukuran 35×150cm. Salah satu motif paling langka dalam tradisi Gringsing. Warna alami dari indigo dan mengkudu tanpa bahan kimia. Usia kain diperkirakan 25–30 tahun.',
                'images' => $img($imgTekstil, 3, 4), 'starting_price' => 12000000, 'current_price' => 12000000, 'bid_increment' => 1000000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 7,  3, 16, 0), 'ends_at' => Carbon::create(2026, 8,  3, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Selendang Prada "Motif Cili Dewi Sri"',
                'description' => 'Selendang upacara berbahan sutra 100% berukuran 3×0,5m, dengan lukisan prada motif Cili (simbol Dewi Sri, dewi kesuburan) di setiap ujungnya. Dibuat tangan di Ubud, digunakan untuk melengkapi pakaian adat wanita Bali dalam upacara.',
                'images' => $img($imgTekstil, 4, 4), 'starting_price' => 2000000, 'current_price' => 2800000, 'bid_increment' => 200000, 'buy_now_price' => 9000000,
                'starts_at' => Carbon::create(2026, 6, 24,  8, 0), 'ends_at' => Carbon::create(2026, 7, 24, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Kain Poleng Antik dari Pura Abad XX Awal',
                'description' => 'Kain Poleng (hitam-putih kotak-kotak) berusia ±80 tahun yang pernah digunakan sebagai selimut arca di salah satu pura di Tabanan. Ukuran 2×1m. Kain poleng dipercaya sebagai penyeimbang alam semesta. Kondisi cukup baik dengan sedikit keroposan alami di tepi.',
                'images' => $img($imgTekstil, 5, 4), 'starting_price' => 4000000, 'current_price' => 4000000, 'bid_increment' => 400000, 'buy_now_price' => null,
                'starts_at' => Carbon::create(2026, 7,  4,  8, 0), 'ends_at' => Carbon::create(2026, 8,  4, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Songket Klungkung "Bulan Bintang" Benang Emas Murni',
                'description' => 'Songket prestisius dari Klungkung, motif Bulan Bintang dengan benang emas 24 karat asli. Ukuran 220×80cm. Dikerjakan oleh penenun senior Ni Wayan Suci selama 4 bulan. Biasa digunakan oleh keluarga puri (bangsawan Bali) dalam upacara besar.',
                'images' => $img($imgTekstil, 6, 5), 'starting_price' => 7000000, 'current_price' => 9500000, 'bid_increment' => 500000, 'buy_now_price' => 30000000,
                'starts_at' => Carbon::create(2026, 6, 25,  9, 0), 'ends_at' => Carbon::create(2026, 7, 25, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Kain Tenun Ikat Bali Kuno "Motif Ulap-Ulap"',
                'description' => 'Kain tenun ikat tradisional Bali berukuran 2×0,9m dengan motif Ulap-Ulap (motif geometris kuno). Dibuat dengan teknik ikat benang tangan menggunakan pewarna alami (kesumba, indigo). Berasal dari koleksi keluarga bangsawan Gianyar.',
                'images' => $img($imgTekstil, 7, 4), 'starting_price' => 3000000, 'current_price' => 4500000, 'bid_increment' => 300000, 'buy_now_price' => 15000000,
                'starts_at' => Carbon::create(2026, 6, 24, 14, 0), 'ends_at' => Carbon::create(2026, 7, 24, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $maestro->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Selendang Tenun Sidemen "Motif Naga Bersayap"',
                'description' => 'Selendang tenun sutra ATBM dari Sidemen, Karangasem. Motif Naga Bersayap (Garuda-naga) dalam kombinasi benang emas dan perak. Ukuran 250×55cm. Penenun: I Nengah Suardi, peraih penghargaan Kriya Nusantara 2020.',
                'images' => $img($imgTekstil, 8, 4), 'starting_price' => 4500000, 'current_price' => 4500000, 'bid_increment' => 450000, 'buy_now_price' => 18000000,
                'starts_at' => Carbon::create(2026, 7,  4, 13, 0), 'ends_at' => Carbon::create(2026, 8,  4, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $galeriUbud->id, 'category' => 'Tekstil & Tenun',
                'title'   => 'Set Busana Adat Bali Lengkap "Payas Agung"',
                'description' => 'Set busana adat Bali Payas Agung (busana pengantin tertinggi) lengkap: udeng emas, baju songket, saput poleng, sabuk perada, dan selendang. Sewa set ini untuk koleksi atau pameran budaya. Ukuran M–L. Pernah digunakan dalam pameran budaya internasional.',
                'images' => $img($imgTekstil, 9, 5), 'starting_price' => 6000000, 'current_price' => 8000000, 'bid_increment' => 500000, 'buy_now_price' => 25000000,
                'starts_at' => Carbon::create(2026, 6, 23, 11, 0), 'ends_at' => Carbon::create(2026, 7, 23, 21, 0), 'status' => 'active',
            ],

            // ============================================================
            // KATEGORI 5: KERAJINAN TANGAN (10 item)
            // ============================================================
            [
                'user_id' => $perakCeluk->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Gelang Perak Filigri "Motif Bunga Jepun" Sepasang',
                'description' => 'Sepasang gelang perak 925 filigri dari Celuk, Gianyar. Motif bunga jepun (kamboja) khas Bali, benang perak tipis 0,3mm dipilin tangan. Berat 28 gram per gelang, lebar 3cm. Tersedia ukuran S dan M.',
                'images' => $img($imgKerajinan, 0, 4), 'starting_price' => 1200000, 'current_price' => 1700000, 'bid_increment' => 100000, 'buy_now_price' => 6000000,
                'starts_at' => Carbon::create(2026, 6, 22, 13, 0), 'ends_at' => Carbon::create(2026, 7, 22, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $perakCeluk->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Miniatur Pura Tanah Lot dari Perak Murni',
                'description' => 'Miniatur Pura Tanah Lot dari perak 925, ukuran 15×10×18cm, berat 320 gram. Detail meru bertingkat tujuh, pagar batu, dan ombak laut dikerjakan dengan teknik tuang dan tatah tangan di Celuk. Dilengkapi alas kayu jati.',
                'images' => $img($imgKerajinan, 1, 5), 'starting_price' => 3500000, 'current_price' => 3500000, 'bid_increment' => 350000, 'buy_now_price' => 12000000,
                'starts_at' => Carbon::create(2026, 7,  5,  9, 0), 'ends_at' => Carbon::create(2026, 8,  5, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Kipas Upacara "Pontang" dari Bulu Angsa dan Prada',
                'description' => 'Kipas pontang untuk tari sakral Bali, terbuat dari bulu angsa putih yang dilapisi prada emas pada gagangnya. Panjang 60cm. Dibuat oleh pengrajin kipas upacara Blahbatuh, Gianyar. Biasa digunakan penari Rejang dan Legong dalam piodalan.',
                'images' => $img($imgKerajinan, 2, 4), 'starting_price' => 1500000, 'current_price' => 2000000, 'bid_increment' => 150000, 'buy_now_price' => 7000000,
                'starts_at' => Carbon::create(2026, 6, 23, 15, 0), 'ends_at' => Carbon::create(2026, 7, 23, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Anyaman Bambu Antik "Tempeh" Motif Swastika',
                'description' => 'Tempeh (wadah sesajen) anyaman bambu halus motif Swastika Bali (simbol kemakmuran), berukuran diameter 40cm, berusia ±50 tahun. Dikerjakan dengan teknik anyaman jalin enam oleh penganyam senior Bali. Kondisi sangat baik.',
                'images' => $img($imgKerajinan, 3, 4), 'starting_price' => 800000, 'current_price' => 800000, 'bid_increment' => 100000, 'buy_now_price' => 3500000,
                'starts_at' => Carbon::create(2026, 7,  5, 15, 0), 'ends_at' => Carbon::create(2026, 8,  5, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $perakCeluk->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Set Bokor Perak Ukir untuk Upacara',
                'description' => 'Set bokor (wadah sesajen) perak 925 terdiri dari 3 ukuran (besar, sedang, kecil). Setiap bokor bermotif ukiran lotus dan kepala Kala. Dibuat tangan oleh pengrajin perak Celuk. Total berat ±350 gram. Sudah digunakan dalam upacara keluarga bangsawan Klungkung.',
                'images' => $img($imgKerajinan, 4, 4), 'starting_price' => 4500000, 'current_price' => 6000000, 'bid_increment' => 500000, 'buy_now_price' => 20000000,
                'starts_at' => Carbon::create(2026, 6, 24, 11, 0), 'ends_at' => Carbon::create(2026, 7, 24, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Payung Bali Handmade Kain Sutra "Motif Rangda"',
                'description' => 'Payung upacara Bali berdiameter 80cm berbahan kain sutra hand-painted motif Rangda dalam warna hitam-putih-merah khas. Rangka bambu dan kayu jati. Dibuat oleh pengrajin payung Blahbatuh. Cocok untuk dekorasi interior atau koleksi.',
                'images' => $img($imgKerajinan, 5, 4), 'starting_price' => 2000000, 'current_price' => 2000000, 'bid_increment' => 200000, 'buy_now_price' => 8000000,
                'starts_at' => Carbon::create(2026, 7,  1, 13, 0), 'ends_at' => Carbon::create(2026, 8,  1, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $perakCeluk->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Tas Clutch Perak "Motif Naga Celuk" Handmade',
                'description' => 'Tas clutch dari lempengan perak 925 bermotif Naga Bali yang diukir tangan, ukuran 22×12cm. Pengerjaan ±2 bulan oleh pengrajin tas perak Celuk. Dilengkapi kancing magnet dan lapisan dalam kain sutra. Sering dijadikan hadiah premium wisatawan mancanegara.',
                'images' => $img($imgKerajinan, 6, 4), 'starting_price' => 2800000, 'current_price' => 4000000, 'bid_increment' => 300000, 'buy_now_price' => 14000000,
                'starts_at' => Carbon::create(2026, 6, 25, 10, 0), 'ends_at' => Carbon::create(2026, 7, 25, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Cermin Kayu Ukir Motif Barong Mas Ubud',
                'description' => 'Cermin oval dengan bingkai kayu suar ukiran motif Barong, ukuran total 80×60cm (cermin 50×35cm). Ukiran tangan oleh seniman Desa Mas, finishing prada emas pada detail ukiran. Cocok untuk interior bertema Bali atau villa resort.',
                'images' => $img($imgKerajinan, 7, 5), 'starting_price' => 1800000, 'current_price' => 1800000, 'bid_increment' => 200000, 'buy_now_price' => 7000000,
                'starts_at' => Carbon::create(2026, 7,  2, 18, 0), 'ends_at' => Carbon::create(2026, 8,  2, 21, 0), 'status' => 'scheduled',
            ],
            [
                'user_id' => $perakCeluk->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Keben Antik Anyaman Pandan Motif Wayang',
                'description' => 'Keben (wadah sesajen persegi) anyaman daun pandan dengan motif wayang Bali pada tiap sisi, berusia ±40 tahun. Ukuran 25×25×20cm. Merupakan produk kerajinan langka dari Bali Utara (Buleleng) yang mulai jarang diproduksi.',
                'images' => $img($imgKerajinan, 8, 4), 'starting_price' => 1200000, 'current_price' => 1800000, 'bid_increment' => 100000, 'buy_now_price' => 6000000,
                'starts_at' => Carbon::create(2026, 6, 21, 16, 0), 'ends_at' => Carbon::create(2026, 7, 21, 21, 0), 'status' => 'active',
            ],
            [
                'user_id' => $ukiranMas->id, 'category' => 'Kerajinan Tangan',
                'title'   => 'Lamak Prada Handmade "Motif Dewata Nawa Sanga"',
                'description' => 'Lamak (hiasan vertikal penjuru pura) dari daun lontar yang dianyam dan dilapisi prada emas. Ukuran 200×35cm. Motif Dewata Nawa Sanga (9 dewa penjuru mata angin). Dibuat tangan oleh pengrajin lamak Klungkung. Masih sangat langka di pasaran.',
                'images' => $img($imgKerajinan, 9, 4), 'starting_price' => 900000, 'current_price' => 900000, 'bid_increment' => 100000, 'buy_now_price' => 4000000,
                'starts_at' => Carbon::create(2026, 7,  5, 12, 0), 'ends_at' => Carbon::create(2026, 8,  5, 21, 0), 'status' => 'scheduled',
            ],
        ];

        foreach ($auctions as $data) {
            $auction = Auction::create($data);

            if ($auction->status === 'active' && $auction->current_price > $auction->starting_price) {
                $diff    = $auction->current_price - $auction->starting_price;
                $steps   = (int) round($diff / $auction->bid_increment);
                $steps   = max(1, min($steps, 6));
                $bidders = [$kolektor1, $kolektor2];
                $price   = $auction->starting_price;

                for ($i = 0; $i < $steps; $i++) {
                    $price += $auction->bid_increment;
                    Bid::create([
                        'auction_id' => $auction->id,
                        'user_id'    => $bidders[$i % 2]->id,
                        'amount'     => $price,
                        'created_at' => Carbon::now()->subMinutes(($steps - $i) * 15),
                        'updated_at' => Carbon::now()->subMinutes(($steps - $i) * 15),
                    ]);
                }
            }
        }
    }
    }
}
