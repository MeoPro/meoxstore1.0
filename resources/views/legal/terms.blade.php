@extends('legal.layout')

@section('title', 'Syarat & Ketentuan')
@section('meta_description', 'Syarat dan ketentuan penggunaan situs serta pembelian produk digital di Meoxstore.')

@section('content')
    <p>Syarat & Ketentuan ini mengatur penggunaan situs dan transaksi di Meoxstore. Dengan mengakses situs atau membuat pesanan, Anda menyatakan telah membaca dan menyetujui ketentuan ini.</p>

    <h2>Penggunaan Layanan</h2>
    <p>Gunakan situs secara sah dan berikan informasi yang benar saat membuat pesanan. Jika Anda belum cukup umur untuk melakukan transaksi sendiri, mintalah persetujuan dan pendampingan orang tua atau wali.</p>

    <h2>Informasi Produk dan Harga</h2>
    <p>Produk yang ditawarkan dapat berupa akun, item, atau layanan digital. Detail, ketersediaan, dan harga ditampilkan pada halaman produk dan dapat berubah sebelum pembayaran dikonfirmasi. Jika terdapat kekeliruan pada informasi produk, silakan hubungi kami sebelum atau sesegera mungkin setelah transaksi.</p>

    <h2>Pesanan dan Pembayaran</h2>
    <p>Pesanan diproses setelah pembayaran terverifikasi melalui metode yang tersedia. Simpan nomor pesanan dan bukti pembayaran untuk keperluan pemeriksaan. Jangan mengirimkan PIN, kata sandi pembayaran, atau kode OTP kepada siapa pun yang mengaku sebagai staf Meoxstore.</p>

    <h2>Pengiriman Produk Digital</h2>
    <p>Produk dikirimkan melalui informasi atau cara yang dijelaskan pada halaman produk dan/atau petunjuk pesanan. Pembeli bertanggung jawab memastikan alamat email, nomor kontak, dan detail penerimaan yang diberikan sudah benar. Waktu pemrosesan dapat dipengaruhi ketersediaan produk dan gangguan pada layanan pihak ketiga.</p>

    <h2>Tanggung Jawab Pembeli</h2>
    <ul>
        <li>Pastikan produk, platform, dan detail pesanan sesuai kebutuhan sebelum membayar.</li>
        <li>Jaga kerahasiaan kredensial akun setelah produk diterima dan ubah kredensial bila diperlukan.</li>
        <li>Patuhi ketentuan platform atau penerbit game yang berlaku; Meoxstore tidak mengendalikan kebijakan pihak tersebut.</li>
    </ul>

    <h2>Layanan Pihak Ketiga</h2>
    <p>Situs dapat bergantung pada penyedia pembayaran, platform game, atau layanan eksternal lainnya. Gangguan pada layanan tersebut berada di luar kendali langsung Meoxstore, tetapi kami akan membantu memeriksa dampaknya terhadap pesanan Anda.</p>

    <h2>Perubahan dan Kontak</h2>
    <p>Ketentuan dapat diperbarui untuk mencerminkan perubahan layanan atau aturan yang berlaku. Versi terbaru akan tersedia di halaman ini. Untuk pertanyaan tentang pesanan atau ketentuan, silakan gunakan <a href="{{ route('contact') }}">halaman kontak</a>.</p>
@endsection
