<script setup>
import { ref, watch } from 'vue'
import { X, Printer, Copy, Check, ShieldCheck, ExternalLink } from 'lucide-vue-next'
import { formatDateId } from '../utils/format'

const props = defineProps({
  certificate: { type: Object, default: null }
})

defineEmits(['close', 'open-verify'])

const qrDataUrl = ref('')
const copied = ref(false)

const buildVerifyUrl = (code) => {
  const base = `${window.location.origin}${window.location.pathname}`
  return `${base}?verify=${encodeURIComponent(code)}`
}

watch(
  () => props.certificate,
  async (cert) => {
    if (!cert?.certificateCode) {
      qrDataUrl.value = ''
      return
    }
    try {
      const QRCode = (await import('qrcode')).default
      qrDataUrl.value = await QRCode.toDataURL(buildVerifyUrl(cert.certificateCode), {
        width: 118,
        margin: 1,
        color: { dark: '#022c22', light: '#ffffff' }
      })
    } catch {
      qrDataUrl.value = ''
    }
  },
  { immediate: true }
)

const copyVerifyLink = async () => {
  if (!props.certificate?.certificateCode) return
  try {
    await navigator.clipboard.writeText(buildVerifyUrl(props.certificate.certificateCode))
    copied.value = true
    setTimeout(() => (copied.value = false), 2200)
  } catch {
    copied.value = false
  }
}

const printCert = () => window.print()
</script>

<template>
  <transition name="fade">
    <div v-if="certificate" class="cert-mask" @click.self="$emit('close')">
      <div class="cert-dialog" role="dialog" aria-modal="true" aria-label="E-Sertifikat Terverifikasi">
        <div class="cert-paper" id="printable-certificate">
          <div class="cert-frame">
            <div class="cert-top">
              <div class="brand-lockup">
                <span class="seal-dot"></span>
                <div>
                  <strong>AKSIKITA INDONESIA</strong>
                  <small>Sertifikat Kontribusi Sosial Resmi</small>
                </div>
              </div>
              <div class="code-pill">
                <small>KODE VERIFIKASI</small>
                <strong>{{ certificate.certificateCode }}</strong>
              </div>
            </div>

            <div class="cert-center">
              <span class="cert-kicker">E-SERTIFIKAT APRESIASI RELAWAN</span>
              <p class="cert-intro">Diberikan dengan penuh penghargaan kepada</p>
              <h2 class="cert-recipient">{{ certificate.userName }}</h2>
              <p class="cert-desc">
                Atas partisipasi terverifikasi sebagai
                <strong>{{ certificate.role }}</strong>
                <span v-if="certificate.shiftLabel"> ({{ certificate.shiftLabel }})</span>
                dalam kegiatan sosial:
              </p>
              <div class="cert-event">“{{ certificate.eventTitle }}”</div>
            </div>

            <div class="cert-grid">
              <div><span>Penyelenggara</span><strong>{{ certificate.organizer }}</strong></div>
              <div><span>Tanggal</span><strong>{{ formatDateId(certificate.date, true) }}</strong></div>
              <div><span>Kontribusi</span><strong>{{ certificate.hours }} Jam Kontribusi</strong></div>
            </div>

            <div class="cert-bottom">
              <div class="sign-col">
                <div class="sig-line"></div>
                <strong>Koordinator & Verifikator</strong>
                <small>{{ certificate.organizer }}</small>
                <div v-if="certificate.verificationHash" class="hash-line">
                  SHA-256: {{ certificate.verificationHash.slice(0, 22) }}…
                </div>
              </div>

              <div class="qr-col">
                <img v-if="qrDataUrl" :src="qrDataUrl" alt="QR Verifikasi" class="qr-img" />
                <div class="qr-caption"><ShieldCheck :size="11" /><span>Pindai Verifikasi</span></div>
              </div>
            </div>
          </div>
        </div>

        <div class="cert-toolbar no-print">
          <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="copyVerifyLink">
            <Check v-if="copied" :size="13" /><Copy v-else :size="13" />
            {{ copied ? 'Disalin!' : 'Salin Link' }}
          </button>
          <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="$emit('open-verify', certificate.certificateCode)">
            <ExternalLink :size="13" /> Cek Publik
          </button>
          <div class="spacer"></div>
          <button type="button" class="ak-btn ak-btn-ghost ak-btn-sm" @click="$emit('close')">
            <X :size="14" /> Tutup
          </button>
          <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="printCert">
            <Printer :size="14" /> Cetak PDF
          </button>
        </div>
      </div>
    </div>
  </transition>
</template>

<style scoped>
.cert-mask { position: fixed; inset: 0; z-index: 420; background: rgba(15, 23, 42, 0.7); display: flex; align-items: center; justify-content: center; padding: 0.75rem; overflow-y: auto; }
.cert-dialog { width: 100%; max-width: 45rem; display: flex; flex-direction: column; gap: 0.6rem; animation: popIn 160ms ease-out; }
.cert-paper { background: #fff; border-radius: var(--r-lg); padding: 0.9rem; box-shadow: var(--shadow-lg); }
.cert-frame { border: 2px solid #065f46; border-radius: var(--r-md); padding: 1.35rem 1.5rem; background: radial-gradient(circle at 95% 5%, rgba(234, 88, 12, 0.07), transparent 36%), #fff; }
.cert-top { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border); flex-wrap: wrap; }
.brand-lockup { display: flex; align-items: center; gap: 0.5rem; }
.seal-dot { width: 12px; height: 12px; border-radius: 3px; background: linear-gradient(135deg, #065f46, #ea580c); }
.brand-lockup strong { display: block; font-size: 0.82rem; letter-spacing: 0.05em; color: #022c22; }
.brand-lockup small { font-size: 0.66rem; color: var(--ink-muted); }
.code-pill { background: var(--canvas); border: 1px solid var(--border); border-radius: var(--r-sm); padding: 0.25rem 0.55rem; }
.code-pill small { display: block; font-size: 0.55rem; font-weight: 800; color: var(--ink-muted); }
.code-pill strong { font-family: var(--font-mono); font-size: 0.74rem; color: var(--brand); }

.cert-center { text-align: center; padding: 1.1rem 0 1rem; }
.cert-kicker { display: inline-block; font-size: 0.66rem; font-weight: 800; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 0.3rem; }
.cert-intro { font-size: 0.78rem; color: var(--ink-secondary); }
.cert-recipient { font-size: clamp(1.3rem, 2.8vw, 1.85rem); color: #022c22; margin: 0.3rem 0 0.55rem; padding: 0 1rem 0.25rem; display: inline-block; border-bottom: 2px solid var(--brand-border); }
.cert-desc { max-width: 480px; margin: 0 auto 0.45rem; font-size: 0.78rem; color: var(--ink-secondary); }
.cert-event { font-size: 1rem; font-weight: 800; color: var(--ink); }

.cert-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.55rem; background: var(--canvas); border: 1px solid var(--border); border-radius: var(--r-md); padding: 0.65rem; margin-bottom: 1rem; text-align: center; }
.cert-grid span { display: block; font-size: 0.65rem; color: var(--ink-muted); }
.cert-grid strong { font-size: 0.76rem; }

.cert-bottom { display: flex; justify-content: space-between; align-items: flex-end; gap: 0.75rem; }
.sig-line { width: 155px; height: 1px; background: var(--border-strong); margin-bottom: 0.25rem; }
.sign-col strong { display: block; font-size: 0.74rem; }
.sign-col small { font-size: 0.68rem; color: var(--ink-secondary); }
.hash-line { margin-top: 0.3rem; font-family: var(--font-mono); font-size: 0.6rem; color: var(--ink-faint); }

.qr-col { display: flex; flex-direction: column; align-items: center; gap: 0.2rem; }
.qr-img { width: 80px; height: 80px; border: 1px solid var(--border); border-radius: 6px; padding: 3px; background: #fff; }
.qr-caption { display: inline-flex; align-items: center; gap: 0.2rem; font-size: 0.6rem; font-weight: 700; color: var(--brand); }

.cert-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.4rem; background: #fff; padding: 0.55rem 0.75rem; border-radius: var(--r-md); }
.spacer { flex: 1; }

@media (max-width: 600px) {
  .cert-frame { padding: 1rem; }
  .cert-grid { grid-template-columns: 1fr; text-align: left; }
}
</style>
