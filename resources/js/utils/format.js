export const CATEGORIES = ['Lingkungan', 'Pendidikan', 'Kesehatan', 'Sosial']

export const AREAS = ['Jakarta', 'Bogor', 'Depok', 'Tangerang', 'Bekasi']

export const SKILL_OPTIONS = [
  'Koordinasi Lapangan',
  'Logistik',
  'Dokumentasi',
  'Pengajaran',
  'IT & Coding',
  'Medis Dasar',
  'Desain & Media',
  'Komunikasi'
]

export const AREA_COORDS = {
  Jakarta: { lat: -6.2088, lng: 106.8456 },
  Bogor: { lat: -6.5971, lng: 106.8060 },
  Depok: { lat: -6.3856, lng: 106.8307 },
  Tangerang: { lat: -6.1783, lng: 106.6319 },
  Bekasi: { lat: -6.2383, lng: 106.9756 }
}

export function categoryMeta(cat) {
  switch (cat) {
    case 'Lingkungan':
      return { pill: 'pill-emerald', color: '#059669', bg: '#ecfdf5' }
    case 'Pendidikan':
      return { pill: 'pill-blue', color: '#2563eb', bg: '#eff6ff' }
    case 'Kesehatan':
      return { pill: 'pill-rose', color: '#e11d48', bg: '#fff1f2' }
    case 'Sosial':
      return { pill: 'pill-orange', color: '#ea580c', bg: '#fff7ed' }
    default:
      return { pill: 'pill-slate', color: '#475569', bg: '#f1f5f9' }
  }
}

export function statusLabel(status) {
  const map = {
    pending: { text: 'Menunggu', cls: 'pill-amber' },
    approved: { text: 'Terdaftar', cls: 'pill-blue' },
    checked_in: { text: 'Sudah Check-In', cls: 'pill-orange' },
    completed: { text: 'Selesai & Tersertifikasi', cls: 'pill-emerald' },
    rejected: { text: 'Ditolak', cls: 'pill-red' },
    published: { text: 'Aktif / Publik', cls: 'pill-emerald' },
    verified: { text: 'Terverifikasi', cls: 'pill-emerald' }
  }
  return map[status] || { text: status || '-', cls: 'pill-slate' }
}

export function formatDateId(iso, short = false) {
  if (!iso) return '-'
  const monthsFull = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ]
  const monthsShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des']
  const clean = String(iso).slice(0, 10)
  const d = new Date(clean + 'T00:00:00')
  if (Number.isNaN(d.getTime())) return iso
  const list = short ? monthsShort : monthsFull
  return `${d.getDate()} ${list[d.getMonth()]} ${d.getFullYear()}`
}

export function formatDateTimeId(ts) {
  if (!ts) return '-'
  const d = new Date(String(ts).replace(' ', 'T'))
  if (Number.isNaN(d.getTime())) return ts
  const datePart = formatDateId(ts.slice(0, 10), true)
  const hh = String(d.getHours()).padStart(2, '0')
  const mm = String(d.getMinutes()).padStart(2, '0')
  return `${datePart}, ${hh}:${mm}`
}

export function initials(name) {
  if (!name) return 'AK'
  const parts = name.trim().split(/\s+/)
  return parts.slice(0, 2).map(p => p[0]).join('').toUpperCase()
}
