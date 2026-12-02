@extends('legal.layout')

@section('title', 'Kebijakan Privasi')
@section('meta_description', 'Pelajari bagaimana Meoxstore menggunakan dan melindungi data pribadi pembeli.')

@section('content')
    <p>Kebijakan Privasi ini menjelaskan data yang dapat diproses saat Anda mengunjungi situs, menghubungi kami, atau melakukan transaksi di Meoxstore.</p>

    <h2>Data yang Kami Kumpulkan</h2>
    <ul>
        <li>Informasi kontak dan penerima pesanan, seperti nama, email, dan nomor telepon yang Anda berikan.</li>
        <li>Informasi pesanan dan pembayaran, seperti produk, nilai transaksi, status pembayaran, serta bukti pembayaran jika dikirimkan.</li>
        <li>Pesan yang Anda sampaikan kepada dukungan pelanggan.</li>
        <li>Data teknis dasar yang diperlukan agar situs dan sesi belanja berfungsi, seperti alamat IP, jenis perangkat/peramban, dan cookie atau penyimpanan sesi.</li>
    </ul>

    <h2>Tujuan Penggunaan Data</h2>
    <p>Data digunakan untuk memproses dan mengirim pesanan, memverifikasi pembayaran, membantu layanan pelanggan, mencegah penyalahgunaan, menjaga keamanan situs, serta memenuhi kewajiban hukum yang berlaku.</p>

    <h2>Pembagian Data</h2>
    <p>Kami tidak menjual data pribadi Anda. Data hanya dibagikan bila diperlukan untuk menjalankan transaksi (misalnya kepada penyedia pembayaran atau pengiriman digital), melindungi layanan, atau memenuhi permintaan yang diwajibkan hukum. Pihak ketiga tersebut dapat memiliki kebijakan privasinya sendiri.</p>

    <h2>Penyimpanan dan Keamanan</h2>
    <p>Data disimpan selama diperlukan untuk memenuhi tujuan di atas, menangani sengketa, dan memenuhi kewajiban pencatatan. Kami menerapkan langkah pengamanan yang wajar, tetapi tidak ada transmisi atau penyimpanan elektronik yang dapat dijamin sepenuhnya bebas risiko.</p>

    <h2>Hak dan Permintaan Anda</h2>
    <p>Anda dapat meminta akses, koreksi, atau penghapusan data tertentu dengan menghubungi kami. Permintaan dapat memerlukan verifikasi identitas dan mungkin dibatasi jika data perlu disimpan untuk transaksi atau kewajiban hukum. Silakan hubungi kami melalui <a href="{{ route('contact') }}">halaman kontak</a>.</p>

    <h2>Perubahan Kebijakan</h2>
    <p>Kami dapat memperbarui kebijakan ini saat praktik layanan atau ketentuan hukum berubah. Perubahan akan dipublikasikan di halaman ini.</p>
@endsection
