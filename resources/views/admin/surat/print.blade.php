<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Bebas Pustaka</title>
    <style>
        /* --- SETTING HALAMAN A4 --- */
        @page {
            margin: 2.5cm 2.5cm 2.5cm 2.5cm; /* Margin standar Word (Top, Right, Bottom, Left) */
        }

        body {
            font-family: "Times New Roman", serif;
            font-size: 12pt;
            line-height: 1.5; /* Spasi baris 1.5 sesuai surat resmi */
            color: #000;
        }

        /* --- HELPER CLASSES --- */
        .text-center { text-align: center; }
        .text-justify { text-align: justify; }
        .text-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }
        
        /* Table Reset untuk Layout presisi */
        table {
            width: 100%;
            border-collapse: collapse;
            border: 0;
        }
        td {
            vertical-align: top;
            padding: 0;
        }

        /* --- KOP SURAT --- */
        .kop-wrapper {
            width: 100%;
            border-bottom: 3px double black; /* Garis ganda di bawah kop */
            padding-bottom: 10px;
            margin-bottom: 25px;
        }
        
        /* Menggunakan Table untuk Kop adalah cara teraman di DomPDF */
        .kop-table td.logo-cell {
            width: 15%; /* Lebar area logo */
            text-align: left;
        }
        .kop-table td.text-cell {
            width: 85%;
            text-align: center;
            padding-right: 15px; /* Kompensasi agar terlihat benar-benar tengah */
        }
        
        .kop-text-1 { font-size: 12pt; margin: 0; font-weight: bold; }
        .kop-text-2 { font-size: 14pt; margin: 0; font-weight: bold; } /* Nama Univ biasanya lebih besar */
        .kop-text-3 { font-size: 12pt; margin: 0; font-weight: bold; }
        .kop-alamat { font-size: 10pt; font-style: italic; margin: 0; font-weight: normal; }

        /* --- JUDUL & NOMOR --- */
        .judul-surat {
            text-decoration: underline;
            margin-bottom: 5px;
            font-size: 12pt;
        }
        .nomor-surat {
            margin-top: 0;
            margin-bottom: 30px;
        }

        /* --- IDENTITAS MAHASISWA --- */
        .tabel-data {
            margin-left: 30px; /* Indentasi masuk sedikit */
            margin-top: 10px;
            margin-bottom: 10px;
        }
        .tabel-data td {
            padding-bottom: 5px; /* Jarak antar baris data */
        }
        .col-label { width: 120px; } /* Lebar kolom label (Nama, NIM, dll) */
        .col-separator { width: 20px; text-align: center; }
        .col-value { width: auto; }

        /* --- TANDA TANGAN --- */
        .ttd-wrapper {
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .ttd-table td.qr-space { width: 40%; vertical-align: bottom; }
        .ttd-table td.ttd-area {
            width: 60%;
            text-align: right;
            vertical-align: bottom;
        }

        .signature-block {
            display: inline-block;
            width: 255px;
            line-height: 1.25;
            text-align: left;
        }

        .signature-block p {
            margin: 0;
        }

        .signature-date {
            margin-bottom: 2px !important;
        }

        .signature-title {
            margin-bottom: 0 !important;
        }

        .signature-space {
            width: 230px;
            height: 112px;
            margin: 0 0 0 0;
            text-align: center;
            overflow: hidden;
        }

        .ttd-image {
            display: block;
            width: auto;
            height: auto;
            max-width: 220px;
            max-height: 112px;
            margin: 0 auto;
        }

        .ttd-placeholder {
            height: 112px;
        }

        .signature-name {
            display: inline-block;
            min-width: 220px;
            margin-top: 0 !important;
            font-weight: bold;
            text-decoration: none;
        }

        .signature-nip {
            margin-top: 2px !important;
        }

        /* --- QR CODE --- */
        .qr-wrapper {
            width: 100%;
            text-align: center;
            page-break-inside: avoid;
        }
        .qr-image {
            display: inline-block;
            width: 100px;
            height: 100px;
        }
        .qr-label {
            font-family: "Times New Roman", serif;
            font-size: 8pt;
            margin: 2px 0 0 0;
            font-weight: bold;
        }
        .qr-url {
            font-family: "Courier New", monospace;
            font-size: 6pt;
            margin: 1px 0 0 0;
            word-break: break-all;
            color: #333;
        }
        .qr-verification-text {
            font-family: "Times New Roman", serif;
            font-size: 7pt;
            margin: 4px 0 0 0;
            color: #555;
            font-style: italic;
        }

    </style>
</head>
<body>

    <div class="kop-wrapper">
        <table class="kop-table">
            <tr>
                <td class="logo-cell">
                    <img src="{{ public_path('images/logosurat.png') }}" width="80" height="auto" alt="Logo">
                </td>
                <td class="text-cell">
                    <h3 class="kop-text-1">KEMENTERIAN AGAMA REPUBLIK INDONESIA</h3>
                    <h2 class="kop-text-2">UNIVERSITAS ISLAM NEGERI AR-RANIRY</h2>
                    <h3 class="kop-text-3">UPT. PERPUSTAKAAN</h3>
                    <p class="kop-alamat">Jalan Syeikh Abdul Rauf Kopelma Darussalam Banda Aceh, Telp. (0651) 7557321</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="text-center">
        <h3 class="judul-surat text-bold uppercase">SURAT KETERANGAN BEBAS PUSTAKA</h3>
        <p class="nomor-surat">Nomor : {{ $surat->nomor_surat ?? 'B-0135/Un.08/Pust/01/2026' }}</p>
    </div>

    <div class="text-justify">
        <p>Kepala UPT. Perpustakaan UIN Ar-Raniry dengan ini menerangkan:</p>

        <table class="tabel-data">
            <tr>
                <td class="col-label">Nama</td>
                <td class="col-separator">:</td>
                <td class="col-value text-bold">
        {{ mb_convert_case(mb_strtolower($surat->nama, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') }}
    </td>
            </tr>
            <tr>
                <td class="col-label">NIM</td>
                <td class="col-separator">:</td>
                <td class="col-value">{{ $surat->nim }}</td>
            </tr>
            <tr>
                <td class="col-label">Jurusan</td>
                <td class="col-separator">:</td>
                <td class="col-value">{{ $surat->prodi }}</td> </tr>
            <tr>
                <td class="col-label">No. Anggota</td>
                <td class="col-separator">:</td>
                <td class="col-value">{{ $surat->no_anggota }}</td>
            </tr>
            <tr>
                <td class="col-label">Alamat</td>
                <td class="col-separator">:</td>
                <td class="col-value">{{ $surat->alamat }}</td>
            </tr>
        </table>

        <p>
            Benar nama yang tersebut di atas telah mengembalikan koleksi cetak dan KTA milik UPT. Perpustakaan UIN Ar-Raniry.
        </p>

        <p>
            Demikian surat keterangan ini kami buat untuk dapat dipergunakan seperlunya.
        </p>
    </div>

    <div class="ttd-wrapper">
        <table class="ttd-table">
            <tr>
                <td class="qr-space">
                    @if(!empty($qrDataUri))
                    <div class="qr-wrapper">
                        <img src="{{ $qrDataUri }}" class="qr-image" alt="QR Code">
                        <p class="qr-label">Scan untuk verifikasi</p>
                        <p class="qr-url">{{ $verifyUrl }}</p>
                        <p class="qr-verification-text">Verifikasi keaslian dokumen</p>
                    </div>
                    @endif
                </td>

                <td class="ttd-area">
                    <div class="signature-block">
                        <p class="signature-date">Banda Aceh, {{ \Carbon\Carbon::parse($surat->created_at)->isoFormat('D MMMM Y') }}</p>
                        <p class="signature-title">Kepala</p>

                        <div class="signature-space">
                            @if(!empty($ttdDataUri))
                                <img src="{{ $ttdDataUri }}" class="ttd-image" alt="Tanda tangan kepala perpustakaan">
                            @else
                                <div class="ttd-placeholder"></div>
                            @endif
                        </div>

                        <p class="signature-name">{{ $kepalaNama ?? 'Suherman, S. Ag., S.IP., M.Ec.' }}</p>

                        @if(!empty($kepalaNip))
                            <p class="signature-nip">NIP. {{ $kepalaNip }}</p>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
