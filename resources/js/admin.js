// ============================================================
// ADMIN bundle — panel admin/CMS.
// Memuat semua yang dibutuhkan admin: Alpine, Lucide, CKEditor, ApexCharts.
// ============================================================

import './ckeditor';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import intersect from '@alpinejs/intersect';
import ApexCharts from 'apexcharts';
import qrcode from 'qrcode-generator';
// Lucide: registry tree-shakeable (resources/icons/icons.json) + sanitizer fallback.
import './lucide';

// Exposed globally for the inline scripts that use them (no CDN):
// ApexCharts on the dashboard, qrcode on the 2FA enrollment screen.
window.ApexCharts = ApexCharts;
window.qrcode = qrcode;

window.Alpine = Alpine;

Alpine.plugin(collapse);
Alpine.plugin(intersect);

Alpine.start();
