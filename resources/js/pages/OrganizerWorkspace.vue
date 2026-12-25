<script setup>
import { ref, computed, onMounted, watch, defineAsyncComponent } from 'vue'
import {
  LayoutDashboard, CalendarRange, ClipboardCheck, Building2,
  Plus, RefreshCw, CheckCircle2, BadgeCheck, AlertTriangle,
  Edit3, Trash2, KeyRound, Users, Award, Globe, LogOut,
  CheckCheck, XCircle, Sparkles, Save
} from 'lucide-vue-next'
import { api, extractError } from '../services/api'
import { AREAS, CATEGORIES, categoryMeta, statusLabel, formatDateId, formatDateTimeId, initials } from '../utils/format'

const EventFormModal = defineAsyncComponent(() => import('../components/EventFormModal.vue'))

const props = defineProps({
  user: { type: Object, required: true }
})

const emit = defineEmits(['notify', 'refresh-app', 'preview-public', 'logout', 'open-verify'])

const nav = ref('overview')
const hosted = ref([])
const loading = ref(false)
const selectedEventId = ref(null)
const participantFilter = ref('all')
const checkinQrUrl = ref('')

const showEventModal = ref(false)
const editingEvent = ref(null)
const savingEvent = ref(false)
const formError = ref('')

const orgForm = ref({
  name: '',
  category: 'Lingkungan',
  city: 'Jakarta',
  legalNumber: '',
  description: '',
  website: ''
})
const savingOrg = ref(false)

const org = computed(() => props.user?.organization || null)
const isVerified = computed(() => org.value?.verificationStatus === 'verified')

const selectedEvent = computed(() =>
  hosted.value.find(e => e.id === selectedEventId.value) || hosted.value[0] || null
)

const filteredParticipants = computed(() => {
  if (!selectedEvent.value) return []
  const list = selectedEvent.value.participants || []
  if (participantFilter.value === 'all') return list
  return list.filter(p => p.status === participantFilter.value)
})

const stats = computed(() => {
  const all = hosted.value
  const active = all.filter(e => e.status === 'published').length
  const pending = all.filter(e => e.status === 'pending').length
  const totalPart = all.reduce((s, e) => s + e.participants.filter(p => p.status !== 'rejected').length, 0)
  const checkedIn = all.reduce((s, e) => s + e.participants.filter(p => p.status === 'checked_in').length, 0)
  const certified = all.reduce((s, e) => s + e.participants.filter(p => p.status === 'completed').length, 0)
  return { total: all.length, active, pending, totalPart, checkedIn, certified }
})

const loadHosted = async () => {
  loading.value = true
  try {
    const data = await api.myHostedEvents()
    hosted.value = data.hosted || []
    if (!selectedEventId.value && hosted.value.length > 0) {
      selectedEventId.value = hosted.value[0].id
    } else if (selectedEventId.value && !hosted.value.some(e => e.id === selectedEventId.value)) {
      selectedEventId.value = hosted.value[0]?.id || null
    }
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memuat kegiatan organisasi.'))
  } finally {
    loading.value = false
  }
}

const syncOrgForm = () => {
  if (!org.value) return
  orgForm.value = {
    name: org.value.name || '',
    category: org.value.category || 'Lingkungan',
    city: org.value.city || 'Jakarta',
    legalNumber: org.value.legalNumber || '',
    description: org.value.description || '',
    website: org.value.website || ''
  }
}

watch(
  () => [nav.value, selectedEvent.value?.checkinCode],
  async ([currentNav, code]) => {
    if (currentNav !== 'attendance' || !code) {
      checkinQrUrl.value = ''
      return
    }
    try {
      const QRCode = (await import('qrcode')).default
      checkinQrUrl.value = await QRCode.toDataURL(`AKSIKITA-CHECKIN:${code}`, {
        width: 120,
        margin: 1,
        color: { dark: '#0f172a', light: '#ffffff' }
      })
    } catch {
      checkinQrUrl.value = ''
    }
  },
  { immediate: true }
)

watch(() => props.user?.organization, syncOrgForm, { deep: true })

onMounted(() => {
  loadHosted()
  syncOrgForm()
})

const openCreate = () => {
  if (!isVerified.value) {
    emit('notify', 'Organisasi Anda masih menunggu verifikasi Admin.')
    return
  }
  editingEvent.value = null
  formError.value = ''
  showEventModal.value = true
}

const openEdit = (ev) => {
  editingEvent.value = ev
  formError.value = ''
  showEventModal.value = true
}

const handleSaveEvent = async (payload) => {
  savingEvent.value = true
  formError.value = ''
  try {
    if (editingEvent.value) {
      await api.updateEvent(payload)
      emit('notify', `Kegiatan "${payload.title}" diperbarui.`)
    } else {
      await api.createEvent(payload)
      emit('notify', `Kegiatan "${payload.title}" diajukan ke Admin.`)
    }
    showEventModal.value = false
    await loadHosted()
    emit('refresh-app')
  } catch (err) {
    formError.value = extractError(err, 'Gagal menyimpan kegiatan.')
  } finally {
    savingEvent.value = false
  }
}

const handleDelete = async (ev) => {
  if (!window.confirm(`Hapus kegiatan "${ev.title}"?`)) return
  try {
    await api.deleteEvent(ev.id)
    emit('notify', `Kegiatan "${ev.title}" dihapus.`)
    await loadHosted()
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal menghapus kegiatan.'))
  }
}

const handleComplete = async (ev) => {
  if (!window.confirm(`Tandai kegiatan "${ev.title}" selesai?`)) return
  try {
    await api.completeEvent(ev.id)
    emit('notify', `Kegiatan "${ev.title}" selesai.`)
    await loadHosted()
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal menyelesaikan kegiatan.'))
  }
}

const rotateCheckinCode = async (ev) => {
  try {
    const res = await api.regenerateCheckin(ev.id)
    ev.checkinCode = res.checkinCode
    emit('notify', `Kode sesi baru: ${res.checkinCode}`)
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memperbarui kode sesi.'))
  }
}

const verifyOne = async (p) => {
  try {
    const res = await api.verifyParticipant(p.registrationId)
    emit('notify', `${p.name} tervalidasi! Sertifikat ${res.certificateCode} terbit.`)
    await loadHosted()
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memvalidasi kehadiran.'))
  }
}

const verifyAllCheckedIn = async (includeApproved = false) => {
  if (!selectedEvent.value) return
  try {
    const res = await api.bulkVerify({
      eventId: selectedEvent.value.id,
      includeApproved
    })
    emit('notify', `${res.verifiedCount} relawan divalidasi & sertifikat terbit!`)
    await loadHosted()
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memvalidasi massal.'))
  }
}

const rejectOne = async (p) => {
  if (!window.confirm(`Tolak pendaftaran ${p.name}?`)) return
  try {
    await api.rejectParticipant(p.registrationId)
    emit('notify', `Pendaftaran ${p.name} ditolak.`)
    await loadHosted()
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal menolak peserta.'))
  }
}

const saveOrgProfile = async () => {
  savingOrg.value = true
  try {
    await api.updateOrganization(orgForm.value)
    emit('notify', 'Profil organisasi diperbarui.')
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memperbarui profil.'))
  } finally {
    savingOrg.value = false
  }
}

const openAttendanceFor = (ev) => {
  selectedEventId.value = ev.id
  nav.value = 'attendance'
}
</script>

<template>
  <div class="ws-layout">
    <!-- Sidebar (Collapses cleanly into compact mobile header + swipeable tabs on <= 900px) -->
    <aside class="ws-sidebar">
      <div class="ws-top-mobile">
        <div class="ws-brand">
          <span class="ws-logo"><Sparkles :size="15" /></span>
          <div>
            <strong>AksiKita</strong>
            <small>Workspace Organisasi</small>
          </div>
        </div>

        <div class="ws-mobile-btns">
          <button type="button" class="m-ic-btn" title="Portal Publik" @click="emit('preview-public')">
            <Globe :size="15" />
          </button>
          <button type="button" class="m-ic-btn out" title="Keluar" @click="emit('logout')">
            <LogOut :size="15" />
          </button>
        </div>
      </div>

      <div v-if="org" class="org-pill-card hide-mobile">
        <div class="opc-avatar" :style="{ background: org.logoColor }">{{ initials(org.name) }}</div>
        <div class="opc-info">
          <strong>{{ org.name }}</strong>
          <span v-if="isVerified" class="v-tag ok"><BadgeCheck :size="11" /> Terverifikasi</span>
          <span v-else class="v-tag wait"><AlertTriangle :size="11" /> Menunggu</span>
        </div>
      </div>

      <nav class="ws-nav hide-scrollbar">
        <button type="button" :class="{ active: nav === 'overview' }" @click="nav = 'overview'">
          <LayoutDashboard :size="15" /> <span>Ringkasan</span>
        </button>
        <button type="button" :class="{ active: nav === 'events' }" @click="nav = 'events'">
          <CalendarRange :size="15" /> <span>Kegiatan</span>
          <span class="nav-badge">{{ stats.total }}</span>
        </button>
        <button type="button" :class="{ active: nav === 'attendance' }" @click="nav = 'attendance'">
          <ClipboardCheck :size="15" /> <span>Absensi</span>
          <span v-if="stats.checkedIn > 0" class="nav-badge hot">{{ stats.checkedIn }}</span>
        </button>
        <button type="button" :class="{ active: nav === 'profile' }" @click="nav = 'profile'; syncOrgForm()">
          <Building2 :size="15" /> <span>Profil</span>
        </button>
      </nav>

      <div class="ws-bottom hide-mobile">
        <button type="button" class="ws-ghost-btn" @click="emit('preview-public')">
          <Globe :size="14" /> Portal Publik
        </button>
        <button type="button" class="ws-ghost-btn logout" @click="emit('logout')">
          <LogOut :size="14" /> Keluar
        </button>
      </div>
    </aside>

    <main class="ws-main">
      <header class="ws-topbar">
        <div>
          <h1>
            {{
              nav === 'overview' ? 'Ringkasan Organisasi' :
              nav === 'events' ? 'Kegiatan & Shift' :
              nav === 'attendance' ? 'Absensi & E-Sertifikat' :
              'Profil Organisasi'
            }}
          </h1>
        </div>

        <div class="ws-top-actions">
          <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="loadHosted" :disabled="loading">
            <RefreshCw :size="13" />
          </button>
          <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="openCreate">
            <Plus :size="14" /> Buat Kegiatan
          </button>
        </div>
      </header>

      <div v-if="org && !isVerified" class="pending-banner">
        <AlertTriangle :size="16" />
        <div>
          <strong>Menunggu Verifikasi Admin.</strong>
          <span>{{ org.verificationStatus === 'rejected' ? `Ditolak: ${org.rejectionReason}` : 'Anda dapat membuat kegiatan setelah legalitas disetujui.' }}</span>
        </div>
      </div>

      <!-- OVERVIEW -->
      <section v-if="nav === 'overview'" class="ws-content">
        <div class="kpi-row">
          <article class="kpi-card"><small>Aktif</small><strong>{{ stats.active }}</strong><span>{{ stats.pending }} pending</span></article>
          <article class="kpi-card"><small>Relawan</small><strong>{{ stats.totalPart }}</strong><span>Semua shift</span></article>
          <article class="kpi-card accent"><small>Check-In</small><strong>{{ stats.checkedIn }}</strong><span>Siap validasi</span></article>
          <article class="kpi-card emerald"><small>Sertifikat</small><strong>{{ stats.certified }}</strong><span>Terbit sah</span></article>
        </div>

        <div class="panel">
          <div class="panel-head">
            <h3>Kegiatan Terbaru</h3>
            <button type="button" class="ak-btn ak-btn-ghost ak-btn-sm" @click="nav = 'events'">Semua →</button>
          </div>

          <div v-if="hosted.length === 0" class="empty-box">Belum ada kegiatan.</div>
          <div v-else class="ov-list">
            <article v-for="ev in hosted.slice(0, 5)" :key="ev.id" class="ov-row">
              <div class="ov-info">
                <div class="ov-badges">
                  <span class="ak-pill" :class="statusLabel(ev.status).cls">{{ statusLabel(ev.status).text }}</span>
                  <span class="ak-pill" :class="categoryMeta(ev.category).pill">{{ ev.category }}</span>
                </div>
                <h4>{{ ev.title }}</h4>
                <small>{{ formatDateId(ev.date, true) }} · {{ ev.area }} · Kode: <code>{{ ev.checkinCode }}</code> · {{ ev.filledSlots }}/{{ ev.totalSlots }} slot</small>
              </div>
              <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="openAttendanceFor(ev)">
                Absensi ({{ ev.participants.length }})
              </button>
            </article>
          </div>
        </div>
      </section>

      <!-- EVENTS -->
      <section v-else-if="nav === 'events'" class="ws-content">
        <div v-if="hosted.length === 0" class="empty-box">Belum ada kegiatan organisasi.</div>
        <div v-else class="events-stack">
          <article v-for="ev in hosted" :key="ev.id" class="ev-manage-card">
            <div class="emc-head">
              <div>
                <div class="ov-badges">
                  <span class="ak-pill" :class="statusLabel(ev.status).cls">{{ statusLabel(ev.status).text }}</span>
                  <span class="ak-pill" :class="categoryMeta(ev.category).pill">{{ ev.category }} · {{ ev.area }}</span>
                  <span class="code-chip"><KeyRound :size="11" /> {{ ev.checkinCode }}</span>
                </div>
                <h3>{{ ev.title }}</h3>
                <p class="emc-meta">{{ formatDateId(ev.date, true) }} · {{ ev.time }} ({{ ev.hours }}j) · {{ ev.location }}</p>
                <p v-if="ev.reviewNote" class="reject-note">Catatan Admin: {{ ev.reviewNote }}</p>
              </div>

              <div class="emc-actions">
                <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="openAttendanceFor(ev)">
                  Absensi ({{ ev.participants.length }})
                </button>
                <button v-if="ev.status === 'published'" type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="handleComplete(ev)">
                  <CheckCircle2 :size="13" /> Selesai
                </button>
                <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="openEdit(ev)">
                  <Edit3 :size="13" />
                </button>
                <button type="button" class="ak-btn ak-btn-danger-outline ak-btn-sm" @click="handleDelete(ev)">
                  <Trash2 :size="13" />
                </button>
              </div>
            </div>

            <div class="roles-mini-grid">
              <div v-for="r in ev.roles" :key="r.id" class="rm-chip">
                <div><strong>{{ r.roleName }}</strong><small>{{ r.shiftLabel }}</small></div>
                <span class="rm-count">{{ r.filledCount }}/{{ r.quota }}</span>
              </div>
            </div>
          </article>
        </div>
      </section>

      <!-- ATTENDANCE -->
      <section v-else-if="nav === 'attendance'" class="ws-content">
        <div v-if="hosted.length === 0" class="empty-box">Belum ada kegiatan.</div>
        <div v-else class="att-grid">
          <div class="att-picker panel">
            <div class="picker-list hide-scrollbar">
              <button
                v-for="ev in hosted"
                :key="ev.id"
                type="button"
                class="pick-btn"
                :class="{ active: selectedEvent?.id === ev.id }"
                @click="selectedEventId = ev.id"
              >
                <strong>{{ ev.title }}</strong>
                <small>{{ formatDateId(ev.date, true) }} · {{ ev.participants.length }} relawan</small>
              </button>
            </div>
          </div>

          <div v-if="selectedEvent" class="att-console">
            <div class="checkin-console-card">
              <div class="cc-left">
                <span class="cc-kicker"><KeyRound :size="12" /> KODE SESI CHECK-IN HARI-H</span>
                <h3>{{ selectedEvent.title }}</h3>
                <div class="code-display-row">
                  <span class="big-code">{{ selectedEvent.checkinCode }}</span>
                  <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="rotateCheckinCode(selectedEvent)">
                    <RefreshCw :size="13" /> Acak
                  </button>
                </div>
              </div>
              <div v-if="checkinQrUrl" class="cc-qr">
                <img :src="checkinQrUrl" alt="QR Sesi" />
              </div>
            </div>

            <div class="panel">
              <div class="panel-head wrap-head">
                <div class="filter-pills hide-scrollbar">
                  <button type="button" :class="{ active: participantFilter === 'all' }" @click="participantFilter = 'all'">
                    Semua ({{ selectedEvent.participants.length }})
                  </button>
                  <button type="button" :class="{ active: participantFilter === 'checked_in' }" @click="participantFilter = 'checked_in'">
                    Check-In ({{ selectedEvent.participants.filter(p => p.status === 'checked_in').length }})
                  </button>
                  <button type="button" :class="{ active: participantFilter === 'approved' }" @click="participantFilter = 'approved'">
                    Terdaftar ({{ selectedEvent.participants.filter(p => p.status === 'approved').length }})
                  </button>
                  <button type="button" :class="{ active: participantFilter === 'completed' }" @click="participantFilter = 'completed'">
                    Sertifikat ({{ selectedEvent.participants.filter(p => p.status === 'completed').length }})
                  </button>
                </div>

                <button
                  v-if="selectedEvent.participants.some(p => p.status === 'checked_in')"
                  type="button"
                  class="ak-btn ak-btn-primary ak-btn-sm"
                  @click="verifyAllCheckedIn(false)"
                >
                  <CheckCheck :size="14" /> Validasi Semua Check-In
                </button>
              </div>

              <div v-if="filteredParticipants.length === 0" class="empty-box">Belum ada peserta pada status ini.</div>
              <div v-else class="part-list">
                <article v-for="p in filteredParticipants" :key="p.registrationId" class="part-row">
                  <div class="pr-main">
                    <div class="pr-head">
                      <strong>{{ p.name }}</strong>
                      <span class="ak-pill" :class="statusLabel(p.status).cls">{{ statusLabel(p.status).text }}</span>
                    </div>
                    <small>{{ p.email }} · {{ p.city }}</small>
                    <div class="pr-role"><Users :size="12" /> {{ p.roleName }} ({{ p.shiftLabel }})</div>
                  </div>

                  <div class="pr-actions">
                    <template v-if="p.status === 'checked_in' || p.status === 'approved'">
                      <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="verifyOne(p)">
                        <Award :size="13" /> Validasi
                      </button>
                      <button type="button" class="ak-btn ak-btn-danger-outline ak-btn-sm" @click="rejectOne(p)">
                        <XCircle :size="13" />
                      </button>
                    </template>
                    <button
                      v-else-if="p.certificateCode"
                      type="button"
                      class="ak-btn ak-btn-outline ak-btn-sm"
                      @click="emit('open-verify', p.certificateCode)"
                    >
                      <code>{{ p.certificateCode }}</code>
                    </button>
                  </div>
                </article>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- PROFILE -->
      <section v-else-if="nav === 'profile'" class="ws-content">
        <form @submit.prevent="saveOrgProfile" class="panel profile-form">
          <div class="grid-2">
            <div class="ak-field"><label class="ak-label">Nama Organisasi</label><input v-model="orgForm.name" type="text" class="ak-input" required /></div>
            <div class="ak-field"><label class="ak-label">No. Legalitas / SK</label><input v-model="orgForm.legalNumber" type="text" class="ak-input" required /></div>
          </div>
          <div class="grid-2">
            <div class="ak-field">
              <label class="ak-label">Kategori</label>
              <select v-model="orgForm.category" class="ak-select"><option v-for="c in CATEGORIES" :key="c" :value="c">{{ c }}</option></select>
            </div>
            <div class="ak-field">
              <label class="ak-label">Wilayah</label>
              <select v-model="orgForm.city" class="ak-select"><option v-for="a in AREAS" :key="a" :value="a">{{ a }}</option></select>
            </div>
          </div>
          <div class="ak-field"><label class="ak-label">Website</label><input v-model="orgForm.website" type="text" class="ak-input" /></div>
          <div class="ak-field"><label class="ak-label">Deskripsi</label><textarea v-model="orgForm.description" class="ak-textarea" rows="3" required></textarea></div>
          <div>
            <button type="submit" class="ak-btn ak-btn-primary" :disabled="savingOrg">
              <Save :size="14" /> {{ savingOrg ? 'Menyimpan...' : 'Simpan Profil' }}
            </button>
          </div>
        </form>
      </section>
    </main>

    <EventFormModal
      v-if="showEventModal"
      :show="showEventModal"
      :editing="editingEvent"
      :saving="savingEvent"
      :error="formError"
      @close="showEventModal = false"
      @submit="handleSaveEvent"
    />
  </div>
</template>

<style scoped>
.ws-layout {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 14.8rem minmax(0, 1fr);
  background: var(--canvas);
}

.ws-sidebar {
  background: var(--sidebar-org);
  color: #e2e8f0;
  padding: 1rem 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.95rem;
  position: sticky;
  top: 0;
  height: 100vh;
}

.ws-top-mobile { display: flex; align-items: center; justify-content: space-between; }
.ws-mobile-btns { display: none; gap: 0.35rem; }
.m-ic-btn { width: 30px; height: 30px; border-radius: 7px; border: 1px solid rgba(255,255,255,0.16); background: rgba(255,255,255,0.08); color: #fff; display: grid; place-items: center; cursor: pointer; }
.m-ic-btn.out { color: #fca5a5; }

.ws-brand { display: flex; align-items: center; gap: 0.55rem; }
.ws-logo { width: 30px; height: 30px; border-radius: 8px; background: #0d9488; color: #fff; display: grid; place-items: center; }
.ws-brand strong { display: block; color: #fff; font-size: 0.95rem; line-height: 1.05; }
.ws-brand small { font-size: 0.65rem; color: #94a3b8; font-weight: 600; }

.org-pill-card { display: flex; align-items: center; gap: 0.55rem; padding: 0.55rem 0.65rem; border-radius: var(--r-md); background: rgba(255,255,255,0.06); }
.opc-avatar { width: 30px; height: 30px; border-radius: 8px; color: #fff; font-weight: 800; font-size: 0.72rem; display: grid; place-items: center; flex-shrink: 0; }
.opc-info { min-width: 0; }
.opc-info strong { display: block; font-size: 0.75rem; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.v-tag { display: inline-flex; align-items: center; gap: 0.2rem; font-size: 0.64rem; font-weight: 700; }
.v-tag.ok { color: #6ee7b7; }
.v-tag.wait { color: #fbbf24; }

.ws-nav { display: flex; flex-direction: column; gap: 0.22rem; flex: 1; }
.ws-nav button {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.54rem 0.7rem;
  border: 0;
  border-radius: var(--r-md);
  background: transparent;
  color: #cbd5e1;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
}
.ws-nav button:hover { background: rgba(255,255,255,0.08); color: #fff; }
.ws-nav button.active { background: #065f46; color: #fff; font-weight: 700; }

.nav-badge { margin-left: auto; font-size: 0.66rem; font-weight: 800; padding: 0.08rem 0.42rem; border-radius: var(--r-full); background: rgba(255,255,255,0.14); }
.nav-badge.hot { background: var(--accent); color: #fff; }

.ws-bottom { display: flex; flex-direction: column; gap: 0.25rem; padding-top: 0.65rem; border-top: 1px solid rgba(255,255,255,0.1); }
.ws-ghost-btn { display: flex; align-items: center; gap: 0.5rem; padding: 0.46rem 0.65rem; border: 0; border-radius: var(--r-sm); background: transparent; color: #94a3b8; font-size: 0.76rem; font-weight: 600; cursor: pointer; }
.ws-ghost-btn:hover { background: rgba(255,255,255,0.08); color: #fff; }

.ws-main { padding: 1.1rem 1.35rem 2.5rem; display: flex; flex-direction: column; gap: 0.95rem; min-width: 0; }
.ws-topbar { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.ws-topbar h1 { font-size: 1.25rem; }
.ws-top-actions { display: flex; gap: 0.4rem; }

.pending-banner { display: flex; align-items: center; gap: 0.6rem; padding: 0.7rem 0.9rem; border-radius: var(--r-md); background: var(--warning-soft); border: 1px solid #fcd34d; color: #92400e; font-size: 0.76rem; }

.ws-content { display: flex; flex-direction: column; gap: 0.9rem; }
.kpi-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.65rem; }
.kpi-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 0.8rem 0.9rem; }
.kpi-card small { display: block; font-size: 0.69rem; font-weight: 700; color: var(--ink-muted); }
.kpi-card strong { display: block; font-size: 1.45rem; margin: 0.1rem 0; }
.kpi-card span { font-size: 0.68rem; color: var(--ink-secondary); }
.kpi-card.accent { background: var(--accent-soft); border-color: var(--accent-border); }
.kpi-card.accent strong { color: var(--accent); }
.kpi-card.emerald { background: var(--brand-soft); border-color: var(--brand-border); }
.kpi-card.emerald strong { color: var(--brand); }

.panel { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 0.95rem 1.05rem; }
.panel-head { display: flex; justify-content: space-between; align-items: center; gap: 0.65rem; padding-bottom: 0.65rem; border-bottom: 1px solid var(--border); margin-bottom: 0.75rem; }
.wrap-head { flex-wrap: wrap; }
.panel-head h3 { font-size: 0.92rem; }
.empty-box { text-align: center; padding: 1.6rem 0.75rem; font-size: 0.8rem; color: var(--ink-muted); }

.ov-list, .events-stack, .part-list { display: flex; flex-direction: column; gap: 0.55rem; }
.ov-row { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.7rem 0.8rem; border-radius: var(--r-md); border: 1px solid var(--border); background: var(--canvas); }
.ov-badges { display: flex; flex-wrap: wrap; gap: 0.3rem; margin-bottom: 0.2rem; }
.ov-info h4 { font-size: 0.86rem; }
.ov-info small { font-size: 0.71rem; color: var(--ink-secondary); }
.ov-info code { font-family: var(--font-mono); font-weight: 700; color: var(--brand); }

.ev-manage-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 0.95rem 1.05rem; display: flex; flex-direction: column; gap: 0.7rem; }
.emc-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; flex-wrap: wrap; }
.emc-head h3 { font-size: 0.96rem; margin-bottom: 0.15rem; }
.emc-meta { font-size: 0.74rem; color: var(--ink-secondary); }
.reject-note { margin-top: 0.2rem; font-size: 0.73rem; color: var(--danger); font-weight: 600; }
.emc-actions { display: flex; flex-wrap: wrap; gap: 0.35rem; }
.code-chip { display: inline-flex; align-items: center; gap: 0.2rem; padding: 0.14rem 0.48rem; border-radius: var(--r-full); background: var(--surface-subtle); font-family: var(--font-mono); font-size: 0.68rem; font-weight: 700; }

.roles-mini-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.45rem; }
.rm-chip { display: flex; justify-content: space-between; align-items: center; gap: 0.4rem; padding: 0.48rem 0.65rem; border-radius: var(--r-sm); background: var(--canvas); border: 1px solid var(--border); }
.rm-chip strong { display: block; font-size: 0.74rem; }
.rm-chip small { font-size: 0.66rem; color: var(--ink-muted); }
.rm-count { font-family: var(--font-mono); font-size: 0.72rem; font-weight: 700; color: var(--brand); }

.att-grid { display: grid; grid-template-columns: 240px minmax(0, 1fr); gap: 0.85rem; align-items: start; }
.picker-list { display: flex; flex-direction: column; gap: 0.4rem; }
.pick-btn { text-align: left; padding: 0.55rem 0.68rem; border-radius: var(--r-md); border: 1.5px solid var(--border); background: #fff; cursor: pointer; display: flex; flex-direction: column; gap: 0.15rem; }
.pick-btn.active { border-color: var(--brand); background: var(--brand-soft); }
.pick-btn strong { font-size: 0.78rem; }
.pick-btn small { font-size: 0.68rem; color: var(--ink-muted); }

.att-console { display: flex; flex-direction: column; gap: 0.75rem; min-width: 0; }
.checkin-console-card { background: #0f172a; color: #fff; border-radius: var(--r-lg); padding: 0.95rem 1.1rem; display: flex; justify-content: space-between; align-items: center; gap: 0.85rem; }
.cc-kicker { display: inline-flex; align-items: center; gap: 0.25rem; font-size: 0.64rem; font-weight: 800; color: #6ee7b7; margin-bottom: 0.2rem; }
.checkin-console-card h3 { color: #fff; font-size: 0.98rem; margin-bottom: 0.45rem; }
.code-display-row { display: flex; align-items: center; gap: 0.5rem; }
.big-code { font-family: var(--font-mono); font-size: 1.15rem; font-weight: 800; letter-spacing: 0.1em; padding: 0.28rem 0.75rem; border-radius: var(--r-sm); background: rgba(255,255,255,0.12); color: #6ee7b7; }
.cc-qr { background: #fff; padding: 0.35rem; border-radius: var(--r-sm); flex-shrink: 0; }
.cc-qr img { width: 78px; height: 78px; }

.filter-pills { display: flex; gap: 0.3rem; overflow-x: auto; }
.filter-pills button { padding: 0.3rem 0.62rem; border-radius: var(--r-full); border: 1px solid var(--border); background: #fff; color: var(--ink-secondary); font-size: 0.71rem; font-weight: 700; cursor: pointer; white-space: nowrap; }
.filter-pills button.active { background: var(--brand); border-color: var(--brand); color: #fff; }

.part-row { display: flex; justify-content: space-between; align-items: center; gap: 0.65rem; padding: 0.65rem 0.75rem; border-radius: var(--r-md); border: 1px solid var(--border); background: var(--canvas); }
.pr-head { display: flex; align-items: center; gap: 0.4rem; }
.pr-head strong { font-size: 0.82rem; }
.pr-main small { font-size: 0.69rem; color: var(--ink-muted); }
.pr-role { display: flex; align-items: center; gap: 0.28rem; font-size: 0.72rem; color: var(--ink-secondary); margin-top: 0.15rem; }
.pr-actions { display: flex; gap: 0.3rem; flex-shrink: 0; }

.profile-form { max-width: 640px; display: flex; flex-direction: column; gap: 0.7rem; }
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem; }

@media (max-width: 900px) {
  .ws-layout { grid-template-columns: 1fr; }
  .hide-mobile { display: none; }
  .ws-mobile-btns { display: flex; }
  .ws-sidebar {
    position: sticky;
    top: 0;
    z-index: 190;
    height: auto;
    padding: 0.6rem 0.75rem;
    gap: 0.5rem;
  }
  .ws-nav {
    flex-direction: row;
    overflow-x: auto;
    gap: 0.3rem;
  }
  .ws-nav button { padding: 0.4rem 0.65rem; font-size: 0.75rem; }
  .nav-badge { margin-left: 0.2rem; }

  .ws-main { padding: 0.85rem 0.75rem 2rem; }
  .kpi-row { grid-template-columns: 1fr 1fr; gap: 0.5rem; }
  .att-grid, .roles-mini-grid { grid-template-columns: 1fr; }
  .picker-list { flex-direction: row; overflow-x: auto; }
  .pick-btn { min-width: 190px; flex-shrink: 0; }
}

@media (max-width: 560px) {
  .grid-2 { grid-template-columns: 1fr; }
  .ov-row, .part-row { flex-direction: column; align-items: flex-start; }
  .pr-actions { width: 100%; justify-content: flex-end; }
}
</style>
