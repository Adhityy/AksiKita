<script setup>
import { ref, watch, onMounted } from 'vue'
import { Search, ShieldCheck, ShieldAlert, BadgeCheck, Calendar, Clock, MapPin, Award, Hash } from 'lucide-vue-next'
import { api, extractError } from '../services/api'
import { formatDateId, formatDateTimeId } from '../utils/format'

const props = defineProps({
  initialCode: { type: String, default: '' }
})

const codeInput = ref(props.initialCode || '')
const loading = ref(false)
const result = ref(null)
const errorMsg = ref('')

const verify = async (overrideCode = null) => {
  const target = (overrideCode ?? codeInput.value).trim().toUpperCase()
  if (!target) return
  codeInput.value = target
  loading.value = true
  errorMsg.value = ''
  result.value = null
  try {
    const data = await api.verifyCertificate(target)
    result.value = data.certificate
  } catch (err) {
    errorMsg.value = extractError(err, 'Kode sertifikat tidak ditemukan.')
  } finally {
    loading.value = false
  }
}

watch(() => props.initialCode, (val) => {
  if (val) verify(val)
})

onMounted(() => {
  if (props.initialCode) verify(props.initialCode)
})
</script>

<template>
  <section class="verify-wrap">
    <div class="verify-hero">
      <span class="kicker"><ShieldCheck :size="13" /> VERIFIKASI PUBLIK</span>
      <h1>Cek Keaslian E-Sertifikat AksiKita</h1>
      <p>Validasi keabsahan sertifikat kontribusi relawan menggunakan nomor resmi dokumen atau pindai QR Code.</p>

      <form @submit.prevent="verify()" class="search-form">
        <div class="input-icon-wrap">
          <Search :size="16" />
          <input
            v-model="codeInput"
            type="text"
            class="code-input"
            placeholder="Nomor sertifikat (cth: AK-2026-0001-0005)"
            required
          />
        </div>
        <button type="submit" class="ak-btn ak-btn-primary" :disabled="loading">
          {{ loading ? 'Memeriksa...' : 'Verifikasi' }}
        </button>
      </form>
    </div>

    <div v-if="errorMsg" class="result-card invalid">
      <div class="res-icon red"><ShieldAlert :size="20" /></div>
      <div>
        <h3>Sertifikat Tidak Ditemukan</h3>
        <p>{{ errorMsg }}</p>
      </div>
    </div>

    <div v-if="result" class="result-card valid">
      <div class="valid-banner">
        <div class="vb-left">
          <div class="res-icon green"><ShieldCheck :size="20" /></div>
          <div>
            <span class="vb-label">DOKUMEN SAH & TERVERIFIKASI</span>
            <h3>Terdaftar Resmi di AksiKita</h3>
          </div>
        </div>
        <span class="mono-code">{{ result.certificateCode }}</span>
      </div>

      <div class="valid-grid">
        <div class="vg-block">
          <small>Penerima Sertifikat</small>
          <strong class="big-name">{{ result.volunteerName }}</strong>
          <span class="sub-line">{{ result.volunteerCity }} · Total {{ result.volunteerTotalHours }} jam sah</span>
        </div>

        <div class="vg-block">
          <small>Organisasi Penerbit</small>
          <strong class="org-val">
            {{ result.organizationName }}
            <BadgeCheck v-if="result.organizationVerified" :size="14" class="v-check" />
          </strong>
          <span class="sub-line">Legalitas: {{ result.organizationLegalNumber || 'Terverifikasi' }}</span>
        </div>

        <div class="vg-block full">
          <small>Kegiatan & Peran</small>
          <strong class="ev-val">{{ result.eventTitle }}</strong>
          <div class="meta-chips">
            <span><Award :size="13" /> {{ result.roleName }} ({{ result.shiftLabel }})</span>
            <span><Clock :size="13" /> {{ result.hoursEarned }} Jam</span>
            <span><Calendar :size="13" /> {{ formatDateId(result.eventDate, true) }}</span>
            <span><MapPin :size="13" /> {{ result.eventLocation }}</span>
          </div>
        </div>
      </div>

      <div class="hash-footer">
        <div>
          <Hash :size="12" />
          <code>SHA-256: {{ result.verificationHash }}</code>
        </div>
        <small>{{ formatDateTimeId(result.issuedAt) }}</small>
      </div>
    </div>
  </section>
</template>

<style scoped>
.verify-wrap {
  max-width: 50rem;
  margin: 0 auto;
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.verify-hero {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-xl);
  padding: 1.35rem 1.25rem;
  text-align: center;
}

.kicker {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.2rem 0.6rem;
  border-radius: var(--r-full);
  background: var(--brand-soft);
  color: var(--brand);
  font-size: 0.68rem;
  font-weight: 800;
  margin-bottom: 0.5rem;
}

.verify-hero h1 { font-size: clamp(1.2rem, 2.6vw, 1.55rem); margin-bottom: 0.35rem; }
.verify-hero p { max-width: 500px; margin: 0 auto 1rem; font-size: 0.8rem; color: var(--ink-secondary); }

.search-form { display: flex; gap: 0.45rem; max-width: 520px; margin: 0 auto; }
.input-icon-wrap { flex: 1; position: relative; display: flex; align-items: center; }
.input-icon-wrap svg { position: absolute; left: 0.75rem; color: var(--ink-muted); }

.code-input {
  width: 100%;
  padding: 0.58rem 0.8rem 0.58rem 2.2rem;
  border-radius: var(--r-md);
  border: 1.5px solid var(--border-strong);
  font-family: var(--font-mono);
  font-size: 0.84rem;
  font-weight: 700;
  text-transform: uppercase;
}
.code-input:focus { outline: none; border-color: var(--brand); }

.result-card {
  background: var(--surface);
  border-radius: var(--r-lg);
  border: 1px solid var(--border);
  overflow: hidden;
}

.result-card.invalid {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.95rem 1.1rem;
  border-color: #fecaca;
  background: #fff5f5;
}
.result-card.invalid h3 { font-size: 0.92rem; }
.result-card.invalid p { font-size: 0.78rem; color: var(--ink-secondary); }

.valid-banner {
  background: linear-gradient(135deg, #065f46, #022c22);
  color: #ffffff;
  padding: 0.9rem 1.1rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.vb-left { display: flex; align-items: center; gap: 0.65rem; }
.vb-label { font-size: 0.62rem; font-weight: 800; letter-spacing: 0.08em; color: #6ee7b7; display: block; }
.valid-banner h3 { color: #ffffff; font-size: 0.95rem; }

.mono-code {
  font-family: var(--font-mono);
  font-size: 0.78rem;
  font-weight: 700;
  padding: 0.28rem 0.65rem;
  border-radius: var(--r-sm);
  background: rgba(255, 255, 255, 0.14);
}

.res-icon { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; flex-shrink: 0; }
.res-icon.green { background: rgba(110, 231, 183, 0.18); color: #6ee7b7; }
.res-icon.red { background: #fee2e2; color: #dc2626; }

.valid-grid { padding: 0.95rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem; }
.vg-block { background: var(--canvas); border: 1px solid var(--border); border-radius: var(--r-md); padding: 0.75rem 0.85rem; }
.vg-block.full { grid-column: 1 / -1; }
.vg-block small { display: block; font-size: 0.68rem; color: var(--ink-muted); margin-bottom: 0.15rem; }
.big-name { display: block; font-size: 1rem; }
.org-val { display: inline-flex; align-items: center; gap: 0.25rem; font-size: 0.92rem; }
.v-check { color: #059669; }
.sub-line { display: block; font-size: 0.71rem; color: var(--ink-secondary); margin-top: 0.15rem; }
.ev-val { display: block; font-size: 0.95rem; margin-bottom: 0.45rem; }

.meta-chips { display: flex; flex-wrap: wrap; gap: 0.4rem 0.8rem; font-size: 0.74rem; color: var(--ink-secondary); }
.meta-chips span { display: inline-flex; align-items: center; gap: 0.25rem; }
.meta-chips svg { color: var(--brand); }

.hash-footer {
  padding: 0.65rem 0.95rem;
  border-top: 1px solid var(--border);
  background: var(--surface-subtle);
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
  font-size: 0.68rem;
  color: var(--ink-muted);
}
.hash-footer > div { display: flex; align-items: center; gap: 0.3rem; min-width: 0; }
.hash-footer code { font-family: var(--font-mono); font-size: 0.65rem; word-break: break-all; }

@media (max-width: 560px) {
  .search-form { flex-direction: column; }
  .code-input { font-size: 16px; }
  .valid-grid { grid-template-columns: 1fr; }
}
</style>
