<script setup>
import { ref, watch, computed } from 'vue'
import {
  X, Calendar, Clock, MapPin, BadgeCheck, ShieldCheck,
  Users, CheckCircle2, KeyRound, Award, Star, Bookmark, Sparkles
} from 'lucide-vue-next'
import { categoryMeta, formatDateId } from '../utils/format'

const props = defineProps({
  event: { type: Object, default: null },
  user: { type: Object, default: null },
  busy: { type: Boolean, default: false }
})

const emit = defineEmits([
  'close',
  'register',
  'unregister',
  'checkin',
  'open-certificate',
  'submit-review',
  'toggle-save'
])

const selectedRoleId = ref(null)
const note = ref('')
const checkinCodeInput = ref('')
const reviewRating = ref(5)
const reviewComment = ref('')

watch(
  () => props.event,
  (ev) => {
    if (!ev) return
    const firstOpen = (ev.roles || []).find(r => r.remainingSlots > 0) || ev.roles?.[0]
    selectedRoleId.value = firstOpen ? firstOpen.id : null
    note.value = ''
    checkinCodeInput.value = ''
    reviewRating.value = 5
    reviewComment.value = ''
  },
  { immediate: true }
)

const cat = computed(() => (props.event ? categoryMeta(props.event.category) : {}))
const isVolunteerOrGuest = computed(() => !props.user || props.user.accountType === 'volunteer')
const isEventCompleted = computed(() => props.event?.status === 'completed')

const submitReg = () => {
  if (!selectedRoleId.value || !props.event) return
  emit('register', {
    event: props.event,
    eventRoleId: selectedRoleId.value,
    note: note.value.trim()
  })
}

const submitCheckin = () => {
  if (!checkinCodeInput.value.trim() || !props.event) return
  emit('checkin', {
    event: props.event,
    code: checkinCodeInput.value.trim().toUpperCase()
  })
}

const sendReview = () => {
  if (!reviewComment.value.trim() || !props.event) return
  emit('submit-review', {
    eventId: props.event.id,
    rating: reviewRating.value,
    comment: reviewComment.value.trim()
  })
}
</script>

<template>
  <transition name="fade">
    <div v-if="event" class="modal-mask" @click.self="$emit('close')">
      <div class="detail-dialog" role="dialog" aria-modal="true">
        <div class="detail-hero">
          <img :src="event.image" :alt="event.title" decoding="async" />
          <div class="hero-grad"></div>
          <button type="button" class="hero-close" @click="$emit('close')" aria-label="Tutup">
            <X :size="16" />
          </button>

          <div class="hero-overlay-content">
            <div class="hero-pills">
              <span class="ak-pill" :class="cat.pill">{{ event.category }}</span>
              <span class="hero-loc"><MapPin :size="11" /> {{ event.area }}</span>
              <span v-if="event.matchScore >= 40" class="hero-match">
                <Sparkles :size="11" /> {{ event.matchScore }}% Cocok
              </span>
            </div>
            <h2>{{ event.title }}</h2>
            <div class="hero-org">
              <span class="org-badge">
                <BadgeCheck v-if="event.organization?.verified" :size="13" />
                {{ event.organizer }}
              </span>
              <span v-if="event.averageRating" class="hero-rating">
                <Star :size="12" fill="currentColor" /> {{ event.averageRating }} ({{ event.reviewsCount }})
              </span>
            </div>
          </div>
        </div>

        <div class="detail-body">
          <div class="detail-main">
            <div class="quick-facts">
              <div class="fact">
                <Calendar :size="14" />
                <div><small>Tanggal</small><strong>{{ formatDateId(event.date, true) }}</strong></div>
              </div>
              <div class="fact">
                <Clock :size="14" />
                <div><small>Waktu</small><strong>{{ event.time }} ({{ event.hours }}j)</strong></div>
              </div>
              <div class="fact full-xs">
                <MapPin :size="14" />
                <div><small>Lokasi</small><strong>{{ event.location }}</strong></div>
              </div>
            </div>

            <section class="section-block">
              <h4>Deskripsi Kegiatan</h4>
              <p class="desc-text">{{ event.description }}</p>
              <div v-if="event.requiredSkills?.length" class="skills-row">
                <span v-for="s in event.requiredSkills" :key="s" class="ak-pill pill-slate">{{ s }}</span>
              </div>
            </section>

            <section class="section-block">
              <div class="sec-head">
                <h4>Pilih Divisi & Shift</h4>
                <span class="lock-hint"><ShieldCheck :size="12" /> Anti-Overbook</span>
              </div>

              <div class="roles-list">
                <label
                  v-for="role in event.roles"
                  :key="role.id"
                  class="role-card"
                  :class="{
                    selected: selectedRoleId === role.id && !event.registered && !isEventCompleted,
                    disabled: role.remainingSlots <= 0 || event.registered || isEventCompleted,
                    mine: event.registered && event.selectedRoleId === role.id
                  }"
                >
                  <input
                    v-if="!event.registered && isVolunteerOrGuest && !isEventCompleted"
                    type="radio"
                    name="event-role"
                    :value="role.id"
                    v-model="selectedRoleId"
                    :disabled="role.remainingSlots <= 0"
                  />
                  <div class="role-info">
                    <div class="role-top">
                      <strong>{{ role.roleName }}</strong>
                      <span class="shift-tag">{{ role.shiftLabel }}</span>
                    </div>
                    <p v-if="role.description">{{ role.description }}</p>
                  </div>
                  <div class="role-quota">
                    <span v-if="event.registered && event.selectedRoleId === role.id" class="ak-pill pill-emerald">Pilihanmu</span>
                    <span v-else-if="role.remainingSlots <= 0" class="ak-pill pill-red">Penuh</span>
                    <span v-else class="slot-num"><strong>{{ role.remainingSlots }}</strong>/{{ role.quota }}</span>
                  </div>
                </label>
              </div>
            </section>

            <section v-if="event.reviews?.length" class="section-block">
              <h4>Ulasan Relawan ({{ event.reviewsCount }})</h4>
              <div class="reviews-stack">
                <article v-for="rev in event.reviews" :key="rev.id" class="rev-item">
                  <div class="rev-top">
                    <strong>{{ rev.userName }}</strong>
                    <span class="rev-stars"><Star v-for="n in rev.rating" :key="n" :size="11" fill="currentColor" /></span>
                  </div>
                  <p>{{ rev.comment }}</p>
                </article>
              </div>
            </section>
          </div>

          <aside class="detail-aside">
            <div v-if="event.registered" class="action-card">
              <div class="status-banner" :class="event.regStatus">
                <CheckCircle2 :size="16" />
                <div>
                  <strong>
                    {{
                      event.regStatus === 'completed'
                        ? 'Kehadiran Terverifikasi'
                        : (event.regStatus === 'checked_in' ? 'Sudah Check-In' : 'Kamu Terdaftar')
                    }}
                  </strong>
                  <small>{{ event.selectedRole }}</small>
                </div>
              </div>

              <div v-if="event.regStatus === 'approved'" class="checkin-box">
                <label class="ak-label"><KeyRound :size="13" /> Check-In Kode Sesi Hari-H</label>
                <div class="checkin-row">
                  <input v-model="checkinCodeInput" type="text" class="ak-input mono-input" placeholder="Kode Sesi" @keyup.enter="submitCheckin" />
                  <button type="button" class="ak-btn ak-btn-accent ak-btn-sm" :disabled="busy || !checkinCodeInput.trim()" @click="submitCheckin">
                    Kirim
                  </button>
                </div>
              </div>

              <div v-else-if="event.regStatus === 'checked_in'" class="info-note">
                Check-in tercatat. Menunggu validasi akhir koordinator.
              </div>

              <template v-else-if="event.regStatus === 'completed'">
                <button type="button" class="ak-btn ak-btn-primary full-btn" @click="emit('open-certificate', event)">
                  <Award :size="15" /> Buka E-Sertifikat
                </button>

                <div v-if="!event.hasReviewed" class="review-form">
                  <label class="ak-label">Beri Ulasan</label>
                  <div class="star-picker">
                    <button v-for="n in 5" :key="n" type="button" class="star-btn" :class="{ on: n <= reviewRating }" @click="reviewRating = n">
                      <Star :size="16" :fill="n <= reviewRating ? 'currentColor' : 'none'" />
                    </button>
                  </div>
                  <textarea v-model="reviewComment" class="ak-textarea" rows="2" placeholder="Tulis pengalamanmu (min. 8 karakter)..."></textarea>
                  <button type="button" class="ak-btn ak-btn-outline ak-btn-sm full-btn" :disabled="busy || reviewComment.trim().length < 8" @click="sendReview">
                    Kirim Ulasan
                  </button>
                </div>
              </template>

              <button
                v-if="event.regStatus !== 'completed'"
                type="button"
                class="ak-btn ak-btn-danger-outline ak-btn-sm full-btn"
                :disabled="busy"
                @click="emit('unregister', event)"
              >
                Batalkan Pendaftaran
              </button>
            </div>

            <div v-else-if="isEventCompleted" class="action-card">
              <div class="info-note">
                Kegiatan ini telah selesai dilaksanakan. Pendaftaran relawan sudah ditutup.
              </div>
              <button type="button" class="ak-btn ak-btn-outline ak-btn-sm full-btn" @click="emit('toggle-save', event)">
                <Bookmark :size="13" :fill="event.saved ? 'currentColor' : 'none'" />
                {{ event.saved ? 'Tersimpan' : 'Simpan Kegiatan' }}
              </button>
            </div>

            <div v-else-if="isVolunteerOrGuest" class="action-card">
              <div class="slots-summary">
                <Users :size="16" />
                <div>
                  <strong>{{ event.slots > 0 ? `${event.slots} Slot Tersedia` : 'Kuota Penuh' }}</strong>
                  <small>Total {{ event.totalSlots }} kuota</small>
                </div>
              </div>

              <div class="ak-field">
                <label class="ak-label">Catatan Singkat (Opsional)</label>
                <textarea v-model="note" class="ak-textarea" rows="2" placeholder="Pengalaman / kesiapan..."></textarea>
              </div>

              <button
                type="button"
                class="ak-btn ak-btn-primary full-btn"
                :disabled="busy || event.slots <= 0 || !selectedRoleId"
                @click="submitReg"
              >
                {{ busy ? 'Memproses...' : (user ? 'Daftar Shift Ini' : 'Masuk & Daftar') }}
              </button>

              <button type="button" class="ak-btn ak-btn-outline ak-btn-sm full-btn" @click="emit('toggle-save', event)">
                <Bookmark :size="13" :fill="event.saved ? 'currentColor' : 'none'" />
                {{ event.saved ? 'Tersimpan' : 'Simpan Kegiatan' }}
              </button>
            </div>

            <div v-else class="action-card">
              <div class="info-note">
                Pratinjau publik sebagai <strong>{{ user.accountType === 'admin' ? 'Admin' : 'Organisasi' }}</strong>.
              </div>
            </div>
          </aside>
        </div>
      </div>
    </div>
  </transition>
</template>

<style scoped>
.modal-mask {
  position: fixed;
  inset: 0;
  z-index: 380;
  background: rgba(15, 23, 42, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0.75rem;
}

.detail-dialog {
  width: 100%;
  max-width: 52rem;
  max-height: 90vh;
  background: var(--surface);
  border-radius: var(--r-xl);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow-lg);
  animation: popIn 160ms ease-out;
}

.detail-hero {
  position: relative;
  height: 11rem;
  flex-shrink: 0;
  background: #022c22;
}

.detail-hero img { width: 100%; height: 100%; object-fit: cover; }
.hero-grad { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(15, 23, 42, 0.2) 0%, rgba(15, 23, 42, 0.85) 100%); }

.hero-close {
  position: absolute;
  top: 0.65rem;
  right: 0.65rem;
  z-index: 3;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  border: 0;
  background: rgba(15, 23, 42, 0.6);
  color: #ffffff;
  display: grid;
  place-items: center;
  cursor: pointer;
}

.hero-overlay-content {
  position: absolute;
  left: 1rem;
  right: 1rem;
  bottom: 0.85rem;
  z-index: 2;
  color: #ffffff;
}

.hero-pills { display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; margin-bottom: 0.35rem; }
.hero-loc, .hero-match {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
  padding: 0.15rem 0.5rem;
  border-radius: var(--r-full);
  font-size: 0.66rem;
  font-weight: 700;
}
.hero-loc { background: rgba(255, 255, 255, 0.2); }
.hero-match { background: var(--accent); }

.hero-overlay-content h2 { color: #ffffff; font-size: clamp(1.05rem, 2.2vw, 1.4rem); margin-bottom: 0.25rem; }
.hero-org { display: flex; align-items: center; gap: 0.75rem; font-size: 0.75rem; color: rgba(255, 255, 255, 0.9); }
.org-badge, .hero-rating { display: inline-flex; align-items: center; gap: 0.28rem; font-weight: 600; }
.org-badge svg { color: #6ee7b7; }
.hero-rating svg { color: #fbbf24; }

.detail-body {
  display: grid;
  grid-template-columns: minmax(0, 1.45fr) 17.5rem;
  gap: 1rem;
  padding: 1rem;
  overflow-y: auto;
}

.detail-main { display: flex; flex-direction: column; gap: 0.95rem; }

.quick-facts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.45rem; }
.fact {
  display: flex;
  align-items: flex-start;
  gap: 0.42rem;
  padding: 0.5rem 0.6rem;
  border-radius: var(--r-md);
  background: var(--canvas);
  border: 1px solid var(--border);
}
.fact svg { color: var(--brand); flex-shrink: 0; margin-top: 2px; }
.fact small { display: block; font-size: 0.64rem; color: var(--ink-muted); }
.fact strong { font-size: 0.73rem; line-height: 1.25; }

.section-block h4 { font-size: 0.88rem; margin-bottom: 0.35rem; }
.sec-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.45rem; }
.sec-head h4 { margin: 0; }
.lock-hint { display: inline-flex; align-items: center; gap: 0.25rem; font-size: 0.66rem; font-weight: 700; color: var(--brand); background: var(--brand-soft); padding: 0.14rem 0.45rem; border-radius: var(--r-full); }

.desc-text { font-size: 0.8rem; color: var(--ink-secondary); line-height: 1.55; }
.skills-row { display: flex; flex-wrap: wrap; gap: 0.3rem; margin-top: 0.5rem; }

.roles-list { display: flex; flex-direction: column; gap: 0.42rem; }
.role-card {
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
  padding: 0.6rem 0.7rem;
  border: 1.5px solid var(--border);
  border-radius: var(--r-md);
  cursor: pointer;
}
.role-card input { margin-top: 3px; accent-color: var(--brand); }
.role-card.selected, .role-card.mine { border-color: var(--brand); background: var(--brand-soft); }
.role-card.disabled:not(.mine) { opacity: 0.55; cursor: not-allowed; }
.role-info { flex: 1; min-width: 0; }
.role-top { display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; }
.role-top strong { font-size: 0.8rem; }
.shift-tag { font-size: 0.65rem; font-weight: 700; color: var(--brand); background: #ffffff; border: 1px solid var(--brand-border); padding: 0.08rem 0.4rem; border-radius: var(--r-full); }
.role-info p { font-size: 0.71rem; color: var(--ink-secondary); margin-top: 0.18rem; }
.slot-num { font-size: 0.72rem; color: var(--ink-secondary); }
.slot-num strong { color: var(--brand); }

.reviews-stack { display: flex; flex-direction: column; gap: 0.45rem; }
.rev-item { padding: 0.55rem 0.7rem; border-radius: var(--r-md); background: var(--canvas); border: 1px solid var(--border); }
.rev-top { display: flex; justify-content: space-between; font-size: 0.76rem; margin-bottom: 0.2rem; }
.rev-stars { display: inline-flex; gap: 1px; color: #f59e0b; }
.rev-item p { font-size: 0.74rem; color: var(--ink-secondary); }

.action-card {
  background: var(--canvas);
  border: 1px solid var(--border);
  border-radius: var(--r-lg);
  padding: 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.slots-summary { display: flex; align-items: center; gap: 0.5rem; padding-bottom: 0.55rem; border-bottom: 1px solid var(--border); }
.slots-summary svg { color: var(--brand); }
.slots-summary strong { display: block; font-size: 0.84rem; }
.slots-summary small { font-size: 0.68rem; color: var(--ink-muted); }
.full-btn { width: 100%; }

.status-banner { display: flex; align-items: center; gap: 0.45rem; padding: 0.55rem 0.65rem; border-radius: var(--r-md); background: #eff6ff; color: #1e40af; }
.status-banner.checked_in { background: var(--accent-soft); color: #9a3412; }
.status-banner.completed { background: var(--brand-soft); color: var(--brand); }
.status-banner strong { display: block; font-size: 0.78rem; }
.status-banner small { font-size: 0.68rem; }

.checkin-box { background: #ffffff; border: 1px solid var(--accent-border); border-radius: var(--r-md); padding: 0.65rem; display: flex; flex-direction: column; gap: 0.38rem; }
.checkin-box .ak-label { display: flex; align-items: center; gap: 0.3rem; color: #9a3412; }
.checkin-row { display: flex; gap: 0.35rem; }
.mono-input { font-family: var(--font-mono); text-transform: uppercase; font-weight: 700; padding: 0.42rem 0.6rem; }
.info-note { font-size: 0.74rem; color: var(--ink-secondary); background: #ffffff; border: 1px solid var(--border); border-radius: var(--r-md); padding: 0.58rem; }

.review-form { display: flex; flex-direction: column; gap: 0.4rem; padding-top: 0.45rem; border-top: 1px solid var(--border); }
.star-picker { display: flex; gap: 0.2rem; }
.star-btn { border: 0; background: transparent; color: var(--border-strong); cursor: pointer; }
.star-btn.on { color: #f59e0b; }

/* Mobile Bottom Sheet Modal */
@media (max-width: 768px) {
  .modal-mask {
    align-items: flex-end;
    padding: 0;
  }
  .detail-dialog {
    max-height: 92dvh;
    border-radius: 18px 18px 0 0;
    animation: sheetUp 180ms ease-out;
  }
  .detail-hero { height: 148px; }
  .detail-body {
    grid-template-columns: 1fr;
    padding: 0.85rem 0.85rem calc(1rem + env(safe-area-inset-bottom, 0px));
    gap: 0.85rem;
  }
  .quick-facts { grid-template-columns: 1fr 1fr; }
  .fact.full-xs { grid-column: 1 / -1; }
}
</style>
