# Modern Library Polish — Design

## Intent

Memperbarui pengalaman panel perpustakaan dan katalog tanpa mengubah arsitektur PHP MVC, route, model, atau skema database. Pengguna harus lebih cepat memahami kondisi dashboard, melakukan aksi utama, dan menerima umpan balik yang jelas pada layar desktop maupun mobile.

## Goals

- Memperjelas hierarki dashboard dan status prioritas.
- Menjadikan sidebar, modal, form, tabel, dan notifikasi terasa konsisten serta mudah diakses.
- Menambahkan interaksi ringan: fokus keyboard yang benar, modal yang tidak membuat fokus lolos, toast yang dapat ditutup, dan filter tabel dengan empty state.
- Menjaga kompatibilitas PHP native, browser modern, dan tanpa dependensi baru.

## Non-goals

- Tidak mengubah autentikasi, data, aturan peminjaman, atau route.
- Tidak mengganti aplikasi menjadi framework atau SPA.
- Tidak memakai aset gambar eksternal selain font yang sudah digunakan.

## Approaches

1. Poles modern pada sistem desain yang sudah ada: dipilih karena paling rendah risiko dan menjaga alur kerja petugas.
2. Redesain dashboard penuh: tidak dipilih karena akan memperluas perubahan view dan meningkatkan risiko regresi.
3. Fokus katalog saja: tidak dipilih karena panel operasional juga membutuhkan peningkatan kejelasan dan aksesibilitas.

## Design Calls

- Tetap memakai palet hijau-teal sebagai identitas, dengan kontras dan state fokus yang lebih jelas.
- Gunakan ikon karakter yang ada agar tidak menambah library ikon.
- Pesan flash diperlakukan sebagai toast yang dapat ditutup dan tidak menghilang saat sedang difokuskan.
- Modal mendukung Escape, klik area luar, penguncian scroll, dan pengembalian fokus ke pemicu.

