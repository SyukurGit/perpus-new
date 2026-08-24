const http = require('http');

const port = Number(process.env.PORT || 3001);

function getNimFromPath(pathname, suffix = '') {
  const escapedSuffix = suffix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const pattern = new RegExp(`^/siakadcloud/v1/mahasiswa/([^/]+)${escapedSuffix}$`);

  return pathname.match(pattern)?.[1] || '220705058';
}

function buildMahasiswaResponse(req) {
  const baseUrl = `http://${req.headers.host}`;
  const url = new URL(req.url, baseUrl);
  const nim = getNimFromPath(url.pathname);

  return {
    type: 'mahasiswa',
    url: `${baseUrl}/siakadcloud/v1/mahasiswa/${nim}`,
    id: nim,
    attributes: {
      nim,
      nama: nim,
      program_studi: 'Teknologi Informasi',
      alamat: 'Alamat dummy untuk pengujian Surat Bebas Pustaka',
      id_periode: '20221',
      id_periode_terakhir: '20252',
      id_status_mahasiswa: 'A',
      status_mahasiswa: 'Aktif',
      email: `${nim}@student.ar-raniry.ac.id`,
      jenis_kelamin: 'L',
      created_at: '2024-05-16 16:26:22.587131',
      updated_at: '2025-11-02 19:53:01',
    },
    relationships: [
      { invoice: `${baseUrl}/siakadcloud/v1/mahasiswa/${nim}/invoice` },
    ],
  };
}

function buildInvoiceResponse(req) {
  const baseUrl = `http://${req.headers.host}`;
  const url = new URL(req.url, baseUrl);
  const nim = getNimFromPath(url.pathname, '/invoice');
  const accountId = url.searchParams.get('f-id_jenis_akun') || '012';

  return {
    meta: {
      total: 1,
      current_page: 1,
      per_page: 100,
      last_page: 1,
    },
    urls: {
      self: `${baseUrl}${url.pathname}${url.search}`,
    },
    data: [
      {
        type: 'invoice',
        url: `${baseUrl}/siakadcloud/v1/invoice/1672117-3364590`,
        id: '1672117-3364590',
        attributes: {
          id_tagihan: 1672117,
          id_transaksi: 3364590,
          kode_transaksi: 'INV/20252/0024541',
          id_periode: '20252',
          uraian: '',
          tanggal_transaksi: '2026-07-15T00:00:00.000+07:00',
          tanggal_akhir: '',
          nim,
          nama_mahasiswa: 'MUHAMMAD SYUKUR',
          id_pendaftar: '',
          nama_pendaftar: '',
          id_periode_daftar: '',
          id_jenis_akun: accountId,
          jenis_akun: 'DENDA PERPUSTAKAAN',
          id_mata_uang: 'IDR',
          nominal_tagihan: '0',
          nominal_denda: '0.00',
          nominal_potongan: '0.00',
          total_potongan: '0.00',
          nominal_terbayar: '1000.00',
          nominal_sisa_tagihan: '0.00',
          is_lunas: '1',
          is_batal: '0',
          is_rekon: '0',
          waktu_rekon: '',
          tanggal_suspend: '',
          is_transfer_nanti: '0',
          tanggal_transfer: '',
          is_deleted: '0',
          created_at: '2026-07-15 16:33:55.483653',
          updated_at: '2026-07-15 16:35:58',
        },
      },
    ],
  };
}

const server = http.createServer((req, res) => {
  const baseUrl = `http://${req.headers.host}`;
  const url = new URL(req.url, baseUrl);

  if (req.method === 'GET' && /^\/siakadcloud\/v1\/mahasiswa\/[^/]+$/.test(url.pathname)) {
    res.writeHead(200, {
      'Content-Type': 'application/json; charset=utf-8',
      'Access-Control-Allow-Origin': '*',
    });
    res.end(JSON.stringify(buildMahasiswaResponse(req), null, 2));
    return;
  }

  if (req.method === 'GET' && /^\/siakadcloud\/v1\/mahasiswa\/[^/]+\/invoice$/.test(url.pathname)) {
    res.writeHead(200, {
      'Content-Type': 'application/json; charset=utf-8',
      'Access-Control-Allow-Origin': '*',
    });
    res.end(JSON.stringify(buildInvoiceResponse(req), null, 2));
    return;
  }

  res.writeHead(404, { 'Content-Type': 'application/json; charset=utf-8' });
  res.end(JSON.stringify({ message: 'Not found' }, null, 2));
});

server.listen(port, () => {
  console.log(`Mock Sevima server running at http://localhost:${port}`);
  console.log(`Try: http://localhost:${port}/siakadcloud/v1/mahasiswa/220705058`);
  console.log(`Try: http://localhost:${port}/siakadcloud/v1/mahasiswa/220705058/invoice?f-id_jenis_akun=012`);
});
