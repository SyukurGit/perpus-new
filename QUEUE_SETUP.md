# 🚀 Setup Queue untuk Sinkronisasi Async

## 📌 Masalah yang Dipecahkan

Sebelumnya, tombol **"Sinkron Semua (Pending)"** memproses data secara **synchronous** (satu per satu menunggu selesai), yang menyebabkan:

1. **Timeout** jika data banyak (100 data = 5 menit)
2. **User harus menunggu** sampai selesai
3. **Browser loading** terus-menerus

Sekarang menggunakan **Laravel Queue** untuk proses **asynchronous** (background):
- ✅ Response langsung ke user (tidak perlu menunggu)
- ✅ Proses berjalan di background
- ✅ Menghindari timeout PHP
- ✅ Rate limiting otomatis (3 detik per request)

---

## ⚙️ Konfigurasi

### 1️⃣ **Development (Local) - SYNC Mode**

Untuk development/testing di lokal, gunakan mode `sync` (langsung proses):

```env
# .env
QUEUE_CONNECTION=sync
```

**Cara Kerja:**
- Job langsung dieksekusi saat dipanggil
- Tidak perlu menjalankan `queue:work`
- Cocok untuk debugging

---

### 2️⃣ **Production (Server) - DATABASE Mode**

Untuk production, gunakan `database` queue dengan worker daemon:

```env
# .env
QUEUE_CONNECTION=database
```

#### **Setup Database Queue Table**

Jalankan command ini **SEKALI SAJA** saat pertama kali setup:

```bash
php artisan queue:table
php artisan migrate
```

#### **Jalankan Queue Worker**

**Option A: Manual (untuk testing)**
```bash
php artisan queue:work --queue=sync --tries=3
```

**Option B: Supervisor (untuk production - recommended)**

Install Supervisor:
```bash
sudo apt-get install supervisor
```

Buat config file `/etc/supervisor/conf.d/opac-worker.conf`:

```ini
[program:opac-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/opac/artisan queue:work database --queue=sync --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/opac/storage/logs/worker.log
stopwaitsecs=3600
```

Reload Supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start opac-worker:*
```

Cek status:
```bash
sudo supervisorctl status opac-worker:*
```

---

### 3️⃣ **Alternative - REDIS Mode (Advanced)**

Untuk performa lebih baik, gunakan Redis:

```env
# .env
QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

**Install Redis:**
```bash
sudo apt-get install redis-server
php artisan queue:work redis --queue=sync
```

---

## 🔍 Monitoring Queue

### **Cek Jumlah Job di Queue**

```bash
php artisan queue:work --queue=sync --once
```

### **Lihat Failed Jobs**

```bash
php artisan queue:failed
```

### **Retry Failed Jobs**

```bash
php artisan queue:retry all
```

### **Clear Failed Jobs**

```bash
php artisan queue:flush
```

---

## 🐛 Troubleshooting

### **Job tidak berjalan**

1. Cek apakah worker jalan:
   ```bash
   sudo supervisorctl status opac-worker:*
   ```

2. Cek log:
   ```bash
   tail -f storage/logs/laravel.log
   tail -f storage/logs/worker.log
   ```

3. Restart worker:
   ```bash
   php artisan queue:restart
   ```

### **Job terlalu lama**

Sesuaikan timeout di Supervisor config:
```ini
stopwaitsecs=7200  # 2 jam
```

### **Rate Limit Sevima API**

Job sudah dikonfigurasi dengan delay 3 detik per request:
```php
->delay(now()->addSeconds($delaySeconds))
```

Jika masih kena rate limit, ubah delay di `StatusController.php`:
```php
$delaySeconds += 5; // Dari 3 jadi 5 detik
```

---

## 📊 Performance

### **Estimasi Waktu Sinkronisasi**

| Jumlah Data | Mode Sync (Old) | Mode Queue (New) |
|------------|-----------------|------------------|
| 10 data    | 30 detik        | ~1 detik (response) |
| 50 data    | 2.5 menit       | ~1 detik (response) |
| 100 data   | **5 menit (TIMEOUT!)** | ~1 detik (response) |
| 500 data   | **25 menit (ERROR!)** | ~1 detik (response) |

*Background processing time tetap sama, tapi user tidak perlu menunggu!*

---

## ✅ Testing

### **Test Single Sync**
1. Buat data pending di halaman status
2. Klik tombol "Sinkron" per item
3. Cek apakah status berubah jadi `completed`

### **Test Sync All**
1. Buat beberapa data pending
2. Klik tombol "Sinkron Semua (Pending)"
3. Lihat flash message sukses
4. Refresh halaman setelah beberapa saat
5. Cek status berubah jadi `completed`

### **Test dengan Log**
```bash
tail -f storage/logs/laravel.log | grep "SYNC"
```

---

## 🔒 Security Notes

- Job tidak menyimpan sensitive data
- Timeout per job: 60 detik (default)
- Retry: 3 kali jika gagal
- Rate limiting: 3 detik per request ke API Sevima

---

## 📝 Changelog

### Version 2.0 (16 Jan 2026)
- ✅ Migrate dari synchronous ke asynchronous processing
- ✅ Fix case sensitivity bug (`pending` vs `Pending` vs `PENDING`)
- ✅ Add database normalization migration
- ✅ Add rate limiting dengan delay
- ✅ Add proper logging

### Version 1.0 (Previous)
- ❌ Synchronous processing
- ❌ Timeout risk untuk data besar
- ❌ Mixed case status handling

---

**Dokumentasi ini harus disimpan dan diberikan ke tim DevOps untuk production deployment!**
