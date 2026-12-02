@extends('legal.layout')

@section('title', 'Kebijakan Refund')
@section('meta_description', 'Ketentuan pengajuan refund Meoxstore untuk masalah yang terbukti disebabkan kesalahan toko.')

@section('content')
    <p>Kebijakan ini berlaku untuk pembelian produk digital di Meoxstore. Refund hanya dapat dipertimbangkan jika pemeriksaan menunjukkan masalah terjadi karena kesalahan Meoxstore atau pengelola toko.</p>

    <h2>Kondisi yang Dapat Dipertimbangkan karena Kesalahan Meoxstore</h2>
    <ul>
        <li>Pembayaran telah terverifikasi, tetapi pesanan tidak dapat dipenuhi karena kesalahan stok atau proses internal Meoxstore.</li>
        <li>Produk yang dikirim berbeda secara material dari deskripsi pesanan karena kesalahan pencatatan atau pengiriman dari pihak Meoxstore.</li>
        <li>Terjadi pembayaran ganda yang dapat diverifikasi untuk pesanan yang sama.</li>
        <li>Status atau jumlah pembayaran tercatat keliru akibat kesalahan sistem atau administrasi Meoxstore.</li>
    </ul>
    <p>Jika masalah dapat diselesaikan dengan pemenuhan pesanan yang benar, kami akan membahas penyelesaian tersebut dengan Anda. Refund akan diproses bila penyelesaian yang sesuai adalah pengembalian dana dan kesalahan toko telah terverifikasi.</p>

    <h2>Kondisi yang Umumnya Tidak Memenuhi Syarat</h2>
    <ul>
        <li>Berubah pikiran atau salah memilih produk, platform, server, atau detail pesanan yang sebelumnya telah ditampilkan dengan benar.</li>
        <li>Informasi penerima yang diberikan pembeli tidak benar atau tidak dapat digunakan.</li>
        <li>Masalah yang timbul dari tindakan pembeli atau kebijakan, perubahan, dan gangguan pada platform pihak ketiga, kecuali masalah tersebut disebabkan oleh informasi atau tindakan Meoxstore yang keliru.</li>
        <li>Produk digital telah dikirim dan sesuai dengan pesanan, tanpa bukti adanya kesalahan dari Meoxstore.</li>
    </ul>
    <p>Daftar ini tidak menghapus hak konsumen yang tidak dapat dikesampingkan berdasarkan hukum yang berlaku.</p>

    <h2>Cara Mengajukan Pemeriksaan</h2>
    <p>Hubungi kami sesegera mungkin melalui <a href="{{ route('contact') }}">halaman kontak</a> dan sertakan nomor pesanan, email yang digunakan saat membeli, uraian masalah, serta bukti yang relevan. Jangan sertakan kata sandi, PIN, atau kode OTP. Kami akan memeriksa catatan pesanan dan dapat meminta informasi tambahan yang wajar.</p>

    <h2>Hasil Pemeriksaan dan Pengembalian Dana</h2>
    <p>Jika kesalahan Meoxstore terverifikasi dan refund disetujui, pengembalian dana akan diarahkan melalui metode pembayaran asal bila tersedia. Waktu dana diterima dapat bergantung pada penyedia pembayaran atau bank. Kami akan menyampaikan hasil pemeriksaan dan langkah berikutnya melalui kontak yang Anda berikan.</p>
@endsection
