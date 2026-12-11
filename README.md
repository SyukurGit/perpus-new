# UIN Ar-Raniry Library Fine & Clearance Letter System (`perpus-new`)

Production operational system built for **UPT Perpustakaan UIN Ar-Raniry** to connect campus library fine records, online/offline payment processing, automated PDF library clearance letters (*Surat Bebas Pustaka*), and QR-code document verification.

- **Live System:** [https://admin.opac.ar-raniry.ac.id/](https://admin.opac.ar-raniry.ac.id/)
- **Case Study:** [https://syukur.dev/en/projects/sistem-denda-perpustakaan-uin](https://syukur.dev/en/projects/sistem-denda-perpustakaan-uin)

## Architecture & Key Modules

- **Framework & Runtime:** PHP 8.2+, Laravel 11, Laravel Octane (RoadRunner), Tailwind CSS, Vite
- **Authentication:** Multi-role admin & student flows with Keycloak SSO (`laravel/socialite` + `socialiteproviders/keycloak`)
- **Library & Academic Integration (`app/Services/`):**
  - `LoanApiAuthService`, `LoanService`, `LoanReturnLogService` — campus loan and fine API retrieval & synchronization
  - `SevimaProfileService`, `EdLinkService`, `PaymentService`, `OnlinePaymentSyncService` — SEVIMA EdLink & multi-channel payment workflows
  - `SuratBebasPustakaService` — automated PDF clearance letter generation (`barryvdh/laravel-dompdf`) and QR verification (`chillerlan/php-qrcode`)
  - `LogActivity` — audit trail for operational and payment state changes
- **Reporting & Background Processing:** Excel reporting (`maatwebsite/excel`) and asynchronous rate-limited sync queues (see [QUEUE_SETUP.md](./QUEUE_SETUP.md)).

## Related Documentation

- [Queue Synchronization Setup](./QUEUE_SETUP.md)
