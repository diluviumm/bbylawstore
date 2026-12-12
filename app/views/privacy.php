<?php
/**
 * Kebijakan Privasi - halaman publik.
 * Ditulis sesuai perilaku aplikasi yang sebenarnya (UU PDP: pemberitahuan,
 * tujuan, retensi, hak subjek data). Bukan nasihat hukum.
 */
declare(strict_types=1);

$adminWa = setting('admin_whatsapp', '6282318613826');
$storeName = setting('store_name', 'Bbylaa Store');
$waLink = 'https://wa.me/' . e($adminWa);
?>
<main id="main" class="mx-auto w-full max-w-3xl flex-1 px-3.5 py-8 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-black ink">Kebijakan Privasi</h1>
    <p class="ink-muted mt-1 text-xs">Berlaku untuk <?= e($storeName) ?> · diperbarui 13 Desember 2026</p>

    <div class="card mt-5 space-y-5 p-5 text-sm leading-relaxed ink-muted sm:p-7">
        <section>
            <h2 class="mb-1 text-sm font-black ink">1. Data yang kami kumpulkan</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong class="ink">Data pesanan:</strong> nama, nomor WhatsApp, isi keranjang, total harga, metode pembayaran, dan catatan yang Anda tulis saat checkout (termasuk ID game / username bila diminta produk).</li>
                <li><strong class="ink">Data teknis:</strong> alamat IP diproses sementara oleh server dan CDN untuk keamanan (pembatasan percobaan berulang) dan dicatat dalam bentuk hash pada log audit.</li>
                <li><strong class="ink">Tidak ada</strong> akun pembeli, pelacak iklan pihak ketiga, atau cookie pemasaran. Keranjang disimpan di sesi server sampai Anda menutup browser/kedaluwarsa.</li>
            </ul>
        </section>

        <section>
            <h2 class="mb-1 text-sm font-black ink">2. Untuk apa data dipakai</h2>
            <ul class="list-disc space-y-1 pl-5">
                <li>Memproses pesanan dan mengirim produk melalui WhatsApp.</li>
                <li>Menjawab pertanyaan, klaim garansi, dan dukungan setelah pembelian.</li>
                <li>Mencegah penyalahgunaan (spam, percobaan berulang) dan menjaga keamanan layanan.</li>
            </ul>
        </section>

        <section>
            <h2 class="mb-1 text-sm font-black ink">3. Dasar pemrosesan &amp; penyimpanan</h2>
            <p>Data diproses atas dasar pelaksanaan pesanan yang Anda minta dan persetujuan Anda saat mengirim data di checkout. Database disimpan di server milik pengelola toko sendiri; tidak dijual dan tidak dibagikan ke pihak lain, kecuali layanan yang diperlukan untuk menjalankan situs (CDN/jaringan) dan proses pembayaran yang Anda pilih.</p>
        </section>

        <section>
            <h2 class="mb-1 text-sm font-black ink">4. Berapa lama disimpan</h2>
            <p>Data pesanan disimpan untuk keperluan riwayat transaksi, garansi, dan pembukuan. Salinan cadangan (backup) harian disimpan maksimal 14 hari. Setelah tidak diperlukan, data dapat dihapus atas permintaan.</p>
        </section>

        <section>
            <h2 class="mb-1 text-sm font-black ink">5. Hak Anda</h2>
            <p>Sesuai UU No. 27/2022 (UU PDP), Anda berhak mengakses, memperbaiki, dan meminta penghapusan data pribadi Anda, serta menarik persetujuan. Kirim permintaan ke admin via WhatsApp dengan menyebutkan kode pesanan Anda:</p>
            <p class="mt-2"><a class="btn-primary px-3 py-1.5 text-xs" href="<?= $waLink ?>" target="_blank" rel="noopener noreferrer"><i data-lucide="message-circle" class="h-3.5 w-3.5"></i> Hubungi admin</a></p>
        </section>

        <section>
            <h2 class="mb-1 text-sm font-black ink">6. Keamanan</h2>
            <p>Situs memakai HTTPS seluruhnya, password admin disimpan dengan hashing kuat, dan akses admin dibatasi. Bila terjadi kegagalan pelindungan data pribadi, pengelola akan memberitahukannya sesuai ketentuan yang berlaku.</p>
        </section>

        <section>
            <h2 class="mb-1 text-sm font-black ink">7. Perubahan</h2>
            <p>Kebijakan ini dapat diperbarui; versi terbaru selalu tampil di halaman ini.</p>
        </section>
    </div>
</main>
