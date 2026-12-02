@extends('legal.layout')

@section('title', 'Kebijakan Refund')
@section('meta_description', 'Ketentuan pengajuan refund Meoxstore untuk masalah yang terbukti disebabkan kesalahan toko.')

@section('content')
    <p>Kebijakan Refund ini berlaku untuk seluruh pembelian produk digital melalui <strong>Meoxstore</strong>.</p>
    <p>Pengajuan refund akan dipertimbangkan berdasarkan hasil pemeriksaan. Pengembalian dana hanya dapat disetujui apabila terbukti terdapat kesalahan dari pihak Meoxstore atau pengelola toko, dengan tetap memperhatikan hak konsumen berdasarkan hukum yang berlaku.</p>

    <h2>1. Kondisi yang Memenuhi Syarat Refund</h2>
    <p>Refund dapat dipertimbangkan apabila ditemukan salah satu kondisi berikut:</p>
    <ol>
        <li><strong>Pesanan Tidak Dapat Dipenuhi</strong><br>Pembayaran telah berhasil diverifikasi, tetapi pesanan tidak dapat diproses atau diselesaikan akibat kesalahan stok maupun proses internal Meoxstore.</li>
        <li><strong>Produk Tidak Sesuai Pesanan</strong><br>Produk digital yang diterima berbeda secara material dari deskripsi atau detail pesanan akibat kesalahan pencatatan maupun pengiriman dari pihak Meoxstore.</li>
        <li><strong>Pembayaran Ganda</strong><br>Terjadi pembayaran lebih dari satu kali untuk pesanan yang sama dan dapat dibuktikan melalui catatan transaksi.</li>
        <li><strong>Kesalahan Status atau Nominal Pembayaran</strong><br>Terjadi kesalahan pencatatan status atau jumlah pembayaran akibat gangguan sistem maupun kesalahan administrasi Meoxstore.</li>
    </ol>

    <h2>2. Kondisi yang Tidak Memenuhi Syarat Refund</h2>
    <p>Pada umumnya, refund tidak dapat diberikan untuk kondisi berikut:</p>
    <ol>
        <li><strong>Perubahan Pikiran</strong><br>Pembeli berubah pikiran setelah melakukan pembelian atau tidak lagi menginginkan produk yang telah dipesan.</li>
        <li><strong>Kesalahan Pemilihan Pesanan</strong><br>Pembeli salah memilih produk, platform, server, atau detail pesanan lainnya, apabila informasi tersebut telah ditampilkan dengan benar sebelum pembayaran.</li>
        <li><strong>Kesalahan Informasi Penerima</strong><br>Pembeli memberikan username, ID, email, atau informasi penerima lainnya yang tidak benar, tidak lengkap, atau tidak dapat digunakan.</li>
        <li><strong>Masalah dari Pihak Ketiga</strong><br>Gangguan, perubahan kebijakan, pembatasan, atau tindakan dari platform pihak ketiga yang berada di luar kendali Meoxstore, kecuali apabila masalah tersebut disebabkan oleh kesalahan informasi atau tindakan dari pihak Meoxstore.</li>
        <li><strong>Produk Telah Berhasil Dikirim</strong><br>Produk digital telah dikirimkan sesuai dengan detail pesanan dan tidak ditemukan bukti adanya kesalahan dari pihak Meoxstore.</li>
    </ol>
    <p><strong>Catatan:</strong> Ketentuan di atas tidak mengurangi atau mengesampingkan hak konsumen yang dilindungi dan tidak dapat dikesampingkan berdasarkan peraturan perundang-undangan yang berlaku.</p>

    <h2>3. Prosedur Pengajuan Refund</h2>
    <p>Pembeli yang mengalami masalah pada pesanan dapat mengajukan pemeriksaan melalui langkah-langkah berikut:</p>
    <ol>
        <li>Hubungi tim Meoxstore melalui <a href="{{ route('contact') }}">Halaman Kontak</a>.</li>
        <li>Cantumkan informasi berikut:
            <ul>
                <li>Nomor pesanan (Order ID).</li>
                <li>Alamat email yang digunakan saat pembelian.</li>
                <li>Penjelasan mengenai masalah yang dialami.</li>
                <li>Bukti pendukung yang relevan, seperti bukti pembayaran atau tangkapan layar.</li>
            </ul>
        </li>
        <li>Pastikan seluruh informasi yang diberikan benar dan sesuai dengan transaksi.</li>
        <li>Tunggu proses pemeriksaan oleh tim Meoxstore.</li>
    </ol>
    <p>Tim Meoxstore berhak meminta informasi tambahan yang wajar apabila diperlukan untuk memverifikasi laporan.</p>
    <p><strong>Penting:</strong> Jangan pernah mengirimkan kata sandi, PIN, kode OTP, atau informasi keamanan akun kepada siapa pun selama proses pengajuan refund.</p>

    <h2>4. Proses Pemeriksaan dan Keputusan</h2>
    <p>Setiap pengajuan refund akan diperiksa berdasarkan:</p>
    <ul>
        <li>Riwayat dan status transaksi.</li>
        <li>Bukti pembayaran yang tersedia.</li>
        <li>Detail produk dan pesanan.</li>
        <li>Catatan proses pengiriman atau pemenuhan pesanan.</li>
        <li>Bukti pendukung yang disampaikan oleh pembeli.</li>
    </ul>
    <p>Setelah pemeriksaan selesai, Meoxstore akan menentukan penyelesaian yang sesuai.</p>
    <p>Apabila masalah dapat diselesaikan melalui pengiriman ulang atau pemenuhan pesanan yang benar, Meoxstore akan terlebih dahulu membahas opsi penyelesaian tersebut dengan pembeli.</p>
    <p>Refund dapat diproses apabila:</p>
    <ul>
        <li>Kesalahan dari pihak Meoxstore telah terverifikasi.</li>
        <li>Pengembalian dana merupakan penyelesaian yang sesuai.</li>
        <li>Pengajuan telah mendapatkan persetujuan berdasarkan hasil pemeriksaan.</li>
    </ul>

    <h2>5. Metode dan Waktu Pengembalian Dana</h2>
    <p>Apabila refund disetujui, pengembalian dana akan dilakukan dengan ketentuan berikut:</p>
    <ol>
        <li>Dana akan dikembalikan melalui metode pembayaran asal apabila metode tersebut mendukung proses refund.</li>
        <li>Apabila metode pembayaran asal tidak tersedia, Meoxstore akan menginformasikan alternatif pengembalian dana yang memungkinkan.</li>
        <li>Waktu penerimaan dana dapat berbeda-beda, bergantung pada penyedia layanan pembayaran, bank, atau pihak terkait.</li>
        <li>Meoxstore akan menyampaikan hasil pemeriksaan dan informasi mengenai proses pengembalian dana melalui kontak yang diberikan oleh pembeli.</li>
    </ol>

    <h2>6. Ketentuan Penutup</h2>
    <p>Meoxstore berkomitmen untuk menangani setiap laporan dan pengajuan refund secara adil, transparan, dan berdasarkan bukti yang tersedia.</p>
    <p>Kebijakan ini dapat diperbarui sewaktu-waktu apabila diperlukan untuk menyesuaikan perubahan operasional maupun peraturan yang berlaku. Setiap perubahan akan dicantumkan pada halaman kebijakan ini beserta tanggal pembaruan terbaru.</p>
    <p>Dengan melakukan pembelian di Meoxstore, pembeli diharapkan telah membaca dan memahami ketentuan yang tercantum dalam Kebijakan Refund ini.</p>
@endsection
