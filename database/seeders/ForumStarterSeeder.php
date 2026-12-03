<?php

namespace Database\Seeders;

use App\Models\ForumCategory;
use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\User;
use Illuminate\Database\Seeder;

class ForumStarterSeeder extends Seeder
{
    /**
     * Isi thread pembuka bila forum masih kosong agar halaman komunitas
     * langsung hidup saat pertama kali dibuka (lokal maupun Vercel).
     */
    public function run(): void
    {
        if (ForumThread::query()->exists()) {
            return;
        }

        $admin = User::query()->where('username', 'admin')->first() ?? User::query()->first();
        if (! $admin) {
            return;
        }

        $cats = ForumCategory::query()->pluck('id', 'name');
        $generalId = $cats['General'] ?? $cats->first();
        $recId = $cats['Recommendations'] ?? $generalId;
        $mangaId = $cats['Manga'] ?? $generalId;

        if (! $generalId) {
            return;
        }

        $starters = [
            [
                'category_id' => $generalId,
                'title' => 'Selamat Datang di Forum Otaku Track — Kenalan & Share Watchlist Kamu!',
                'body' => "Halo semuanya! Selamat datang di ruang diskusi komunitas Otaku Track.\n\nYuk perkenalkan diri dan tulis 3 anime atau manga favorit kamu sepanjang masa di kolom balasan. Jangan lupa juga cek fitur My List di halaman detail untuk melacak episode terbaru!",
                'media_type' => null,
                'external_id' => null,
                'reply' => 'Halo! Saya suka Attack on Titan, Frieren, dan Vinland Saga. Senang bisa diskusi bareng di sini!',
            ],
            [
                'category_id' => $recId,
                'title' => 'Rekomendasi Anime Terbaik yang Wajib Ditonton Tahun Ini?',
                'body' => "Lagi cari tontonan baru dengan cerita kuat dan animasi memukau.\n\nKalau suka fantasi yang tenang tapi emosional, Frieren: Beyond Journey's End wajib banget masuk daftar. Menurut kalian anime apa lagi yang paling worth it buat marathon weekend ini?",
                'media_type' => 'anime',
                'external_id' => 52991,
                'reply' => 'Setuju banget sama Frieren! Coba juga tonton Dandadan atau Orb: On the Movements of the Earth kalau suka cerita unik.',
            ],
            [
                'category_id' => $mangaId,
                'title' => 'Diskusi Manga & Manhwa Ongoing Favorit Kalian Saat Ini',
                'body' => "Selain nonton anime, manga atau manhwa apa yang paling kalian tunggu rilis chapter barunya setiap minggu?\n\nShare judul dan alasan kenapa serial tersebut seru diikuti tanpa spoiler berat ya!",
                'media_type' => 'manga',
                'external_id' => 2,
                'reply' => null,
            ],
        ];

        foreach ($starters as $item) {
            $thread = ForumThread::create([
                'category_id' => $item['category_id'],
                'user_id' => $admin->id,
                'title' => $item['title'],
                'body' => $item['body'],
                'media_type' => $item['media_type'],
                'external_id' => $item['external_id'],
            ]);

            if (! empty($item['reply'])) {
                ForumReply::create([
                    'thread_id' => $thread->id,
                    'user_id' => $admin->id,
                    'body' => $item['reply'],
                ]);
            }
        }
    }
}
