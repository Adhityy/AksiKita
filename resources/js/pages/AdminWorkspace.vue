<script setup>
import { ref, computed, onMounted } from 'vue'
import {
  BarChart3, Building2, CalendarCheck2, Users, ShieldCheck,
  RefreshCw, CheckCircle2, XCircle, Globe, LogOut, Search,
  Award, Activity, BadgeCheck, ExternalLink
} from 'lucide-vue-next'
import { api, extractError } from '../services/api'
import { categoryMeta, statusLabel, formatDateId, formatDateTimeId, initials } from '../utils/format'

const props = defineProps({
  user: { type: Object, required: true }
})

const emit = defineEmits(['notify', 'refresh-app', 'preview-public', 'logout', 'open-verify'])

const nav = ref('analytics')
const loading = ref(false)
const data = ref({
  kpis: {},
  categoryStats: [],
  areaStats: [],
  organizations: [],
  events: [],
  users: [],
  certificates: [],
  logs: []
})

const orgRejectReasons = ref({})
const eventRejectReasons = ref({})
const userSearch = ref('')
const eventFilter = ref('pending')
const selectedEventForPart = ref(null)

const loadOverview = async () => {
  loading.value = true
  try {
    data.value = await api.adminOverview()
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memuat data Admin.'))
  } finally {
    loading.value = false
  }
}

onMounted(loadOverview)

const pendingOrgs = computed(() => data.value.organizations.filter(o => o.verificationStatus === 'pending'))
const pendingEvents = computed(() => data.value.events.filter(e => e.status === 'pending'))
const shownEvents = computed(() =>
  eventFilter.value === 'pending' ? pendingEvents.value : data.value.events
)

const filteredUsers = computed(() => {
  const q = userSearch.value.trim().toLowerCase()
  if (!q) return data.value.users
  return data.value.users.filter(u =>
    u.name.toLowerCase().includes(q) ||
    u.email.toLowerCase().includes(q) ||
    u.city.toLowerCase().includes(q)
  )
})

const maxCatCount = computed(() =>
  Math.max(1, ...data.value.categoryStats.map(c => Number(c.events_count) || 0))
)
const maxAreaCount = computed(() =>
  Math.max(1, ...data.value.areaStats.map(a => Number(a.events_count) || 0))
)

const decideOrg = async (org, decision) => {
  const reason = (orgRejectReasons.value[org.id] || '').trim()
  if (decision === 'rejected' && !reason) {
    emit('notify', 'Isi alasan penolakan terlebih dahulu.')
    return
  }
  try {
    await api.adminVerifyOrg({ organizationId: org.id, decision, reason })
    emit('notify', decision === 'verified' ? `"${org.name}" terverifikasi!` : `"${org.name}" ditolak.`)
    await loadOverview()
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memproses verifikasi.'))
  }
}

const decideEvent = async (ev, decision) => {
  const reason = (eventRejectReasons.value[ev.id] || '').trim()
  if (decision === 'rejected' && !reason) {
    emit('notify', 'Isi alasan penolakan terlebih dahulu.')
    return
  }
  try {
    await api.adminModerateEvent({ eventId: ev.id, decision, reason })
    emit('notify', decision === 'published' ? `"${ev.title}" dipublikasikan!` : `"${ev.title}" ditolak.`)
    await loadOverview()
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memproses moderasi.'))
  }
}

const adminVerifyParticipant = async (p) => {
  try {
    const res = await api.verifyParticipant(p.registrationId)
    emit('notify', `${p.name} diverifikasi! Sertifikat ${res.certificateCode} terbit.`)
    await loadOverview()
    if (selectedEventForPart.value) {
      selectedEventForPart.value = data.value.events.find(e => e.id === selectedEventForPart.value.id) || null
    }
    emit('refresh-app')
  } catch (err) {
    emit('notify', extractError(err, 'Gagal memverifikasi peserta.'))
  }
}
</script>

<template>
  <div class="adm-layout">
    <aside class="adm-sidebar">
      <div class="adm-top-mobile">
        <div class="adm-brand">
          <span class="adm-shield"><ShieldCheck :size="16" /></span>
          <div>
            <strong>AksiKita Admin</strong>
            <small>Control Center</small>
          </div>
        </div>
        <div class="adm-mobile-btns">
          <button type="button" class="m-ic-btn" title="Portal Publik" @click="emit('preview-public')">
            <Globe :size="15" />
          </button>
          <button type="button" class="m-ic-btn out" title="Keluar" @click="emit('logout')">
            <LogOut :size="15" />
          </button>
        </div>
      </div>

      <nav class="adm-nav hide-scrollbar">
        <button type="button" :class="{ active: nav === 'analytics' }" @click="nav = 'analytics'">
          <BarChart3 :size="15" /> <span>Analitik</span>
        </button>
        <button type="button" :class="{ active: nav === 'organizations' }" @click="nav = 'organizations'">
          <Building2 :size="15" /> <span>Organisasi</span>
          <span v-if="pendingOrgs.length" class="adm-badge hot">{{ pendingOrgs.length }}</span>
        </button>
        <button type="button" :class="{ active: nav === 'events' }" @click="nav = 'events'">
          <CalendarCheck2 :size="15" /> <span>Moderasi</span>
          <span v-if="pendingEvents.length" class="adm-badge hot">{{ pendingEvents.length }}</span>
        </button>
        <button type="button" :class="{ active: nav === 'users' }" @click="nav = 'users'">
          <Users :size="15" /> <span>Pengguna</span>
          <span class="adm-badge">{{ data.users.length }}</span>
        </button>
        <button type="button" :class="{ active: nav === 'audit' }" @click="nav = 'audit'">
          <Award :size="15" /> <span>Sertifikat & Log</span>
        </button>
      </nav>

      <div class="adm-bottom hide-mobile">
        <button type="button" class="adm-ghost" @click="emit('preview-public')">
          <Globe :size="14" /> Portal Publik
        </button>
        <button type="button" class="adm-ghost out" @click="emit('logout')">
          <LogOut :size="14" /> Keluar ({{ user.name.split(' ')[0] }})
        </button>
      </div>
    </aside>

    <main class="adm-main">
      <header class="adm-topbar">
        <h1>
          {{
            nav === 'analytics' ? 'Analitik Ekosistem' :
            nav === 'organizations' ? 'Verifikasi Organisasi' :
            nav === 'events' ? 'Moderasi Kegiatan' :
            nav === 'users' ? 'Direktori Pengguna' :
            'Sertifikat & Audit'
          }}
        </h1>
        <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="loadOverview" :disabled="loading">
          <RefreshCw :size="13" /> Segarkan
        </button>
      </header>

      <!-- ANALYTICS -->
      <section v-if="nav === 'analytics'" class="adm-stack">
        <div class="kpi-grid">
          <article class="kpi"><small>Organisasi Sah</small><strong>{{ data.kpis.verifiedOrganizations || 0 }}</strong><span>{{ data.kpis.pendingOrganizations || 0 }} pending</span></article>
          <article class="kpi"><small>Kegiatan Publik</small><strong>{{ data.kpis.publishedEvents || 0 }}</strong><span>{{ data.kpis.pendingEvents || 0 }} pending</span></article>
          <article class="kpi"><small>Relawan</small><strong>{{ data.kpis.totalVolunteers || 0 }}</strong><span>{{ data.kpis.totalRegistrations || 0 }} partisipasi</span></article>
          <article class="kpi em"><small>Jam Sah</small><strong>{{ data.kpis.totalVerifiedHours || 0 }}</strong><span>{{ data.kpis.certificatesIssued || 0 }} sertifikat</span></article>
        </div>

        <div v-if="pendingOrgs.length || pendingEvents.length" class="alert-strip">
          <div v-if="pendingOrgs.length" class="alert-item" @click="nav = 'organizations'">
            <Building2 :size="16" />
            <span><strong>{{ pendingOrgs.length }} Organisasi</strong> menunggu verifikasi</span>
            <small>Tinjau →</small>
          </div>
          <div v-if="pendingEvents.length" class="alert-item" @click="nav = 'events'; eventFilter = 'pending'">
            <CalendarCheck2 :size="16" />
            <span><strong>{{ pendingEvents.length }} Kegiatan</strong> menunggu moderasi</span>
            <small>Buka →</small>
          </div>
        </div>

        <div class="charts-grid">
          <article class="card-panel">
            <h3>Sebaran Kategori</h3>
            <div class="bar-list">
              <div v-for="c in data.categoryStats" :key="c.category" class="bar-item">
                <div class="bar-head"><span>{{ c.category }}</span><strong>{{ c.events_count }}</strong></div>
                <div class="bar-track"><div class="bar-fill" :style="{ width: Math.round((Number(c.events_count) / maxCatCount) * 100) + '%', background: categoryMeta(c.category).color }"></div></div>
              </div>
            </div>
          </article>

          <article class="card-panel">
            <h3>Sebaran Wilayah</h3>
            <div class="bar-list">
              <div v-for="a in data.areaStats" :key="a.area" class="bar-item">
                <div class="bar-head"><span>{{ a.area }}</span><strong>{{ a.events_count }}</strong></div>
                <div class="bar-track"><div class="bar-fill" :style="{ width: Math.round((Number(a.events_count) / maxAreaCount) * 100) + '%', background: '#065f46' }"></div></div>
              </div>
            </div>
          </article>
        </div>

        <article class="card-panel">
          <div class="cp-head">
            <h3><Activity :size="15" /> Aktivitas Terbaru</h3>
            <button type="button" class="ak-btn ak-btn-ghost ak-btn-sm" @click="nav = 'audit'">Semua</button>
          </div>
          <div class="log-list">
            <div v-for="l in data.logs.slice(0, 6)" :key="l.id" class="log-row">
              <span class="log-dot"></span>
              <div class="log-body"><strong>{{ l.actorName }}</strong> — {{ l.summary }}</div>
              <small>{{ formatDateTimeId(l.createdAt) }}</small>
            </div>
          </div>
        </article>
      </section>

      <!-- ORGANIZATIONS -->
      <section v-else-if="nav === 'organizations'" class="adm-stack">
        <article class="card-panel">
          <h3>Antrean Verifikasi ({{ pendingOrgs.length }})</h3>
          <p v-if="pendingOrgs.length === 0" class="empty-msg">Semua pengajuan telah diproses.</p>
          <div v-else class="mod-list">
            <article v-for="org in pendingOrgs" :key="org.id" class="mod-card">
              <div class="mc-id">
                <span class="org-av" :style="{ background: org.logoColor }">{{ initials(org.name) }}</span>
                <div>
                  <div class="mc-badges">
                    <span class="ak-pill pill-amber">Pending</span>
                    <span class="ak-pill" :class="categoryMeta(org.category).pill">{{ org.category }} · {{ org.city }}</span>
                  </div>
                  <h4>{{ org.name }}</h4>
                  <small>{{ org.picName }} ({{ org.picEmail }}) · Legalitas: <code>{{ org.legalNumber }}</code></small>
                </div>
              </div>
              <p class="mc-desc">{{ org.description }}</p>
              <div class="mc-actions">
                <input v-model="orgRejectReasons[org.id]" type="text" class="ak-input reason-in" placeholder="Alasan penolakan (wajib jika tolak)" />
                <button type="button" class="ak-btn ak-btn-danger-outline ak-btn-sm" @click="decideOrg(org, 'rejected')"><XCircle :size="13" /> Tolak</button>
                <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="decideOrg(org, 'verified')"><CheckCircle2 :size="13" /> Verifikasi</button>
              </div>
            </article>
          </div>
        </article>

        <article class="card-panel">
          <h3>Semua Organisasi ({{ data.organizations.length }})</h3>
          <div class="table-wrap">
            <table class="adm-table">
              <thead><tr><th>Organisasi</th><th>Wilayah</th><th>Legalitas</th><th>Aksi</th><th>Status</th></tr></thead>
              <tbody>
                <tr v-for="org in data.organizations" :key="org.id">
                  <td>
                    <strong class="org-cell">{{ org.name }} <BadgeCheck v-if="org.verificationStatus === 'verified'" :size="13" class="v-ic" /></strong>
                    <small class="sub-cell">{{ org.picEmail }}</small>
                  </td>
                  <td>{{ org.category }} · {{ org.city }}</td>
                  <td><code>{{ org.legalNumber || '-' }}</code></td>
                  <td>{{ org.eventsCount }}</td>
                  <td><span class="ak-pill" :class="statusLabel(org.verificationStatus).cls">{{ statusLabel(org.verificationStatus).text }}</span></td>
                </tr>
              </tbody>
            </table>
          </div>
        </article>
      </section>

      <!-- EVENTS -->
      <section v-else-if="nav === 'events'" class="adm-stack">
        <div class="sub-filter">
          <button type="button" :class="{ active: eventFilter === 'pending' }" @click="eventFilter = 'pending'">Pending ({{ pendingEvents.length }})</button>
          <button type="button" :class="{ active: eventFilter === 'all' }" @click="eventFilter = 'all'">Semua ({{ data.events.length }})</button>
        </div>

        <div v-if="shownEvents.length === 0" class="card-panel empty-msg">Tidak ada kegiatan pada filter ini.</div>
        <div v-else class="mod-list">
          <article v-for="ev in shownEvents" :key="ev.id" class="mod-card">
            <div class="mc-top">
              <div>
                <div class="mc-badges">
                  <span class="ak-pill" :class="statusLabel(ev.status).cls">{{ statusLabel(ev.status).text }}</span>
                  <span class="ak-pill" :class="categoryMeta(ev.category).pill">{{ ev.category }} · {{ ev.area }}</span>
                  <span class="code-tag">{{ ev.checkinCode }}</span>
                </div>
                <h4>{{ ev.title }}</h4>
                <small>{{ ev.organizer }} · {{ formatDateId(ev.date, true) }} ({{ ev.hours }}j) · {{ ev.location }}</small>
              </div>
              <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="selectedEventForPart = selectedEventForPart?.id === ev.id ? null : ev">
                <Users :size="13" /> Relawan ({{ ev.participants.length }})
              </button>
            </div>
            <p class="mc-desc">{{ ev.description }}</p>
            <div class="roles-inline">
              <span v-for="(r, i) in ev.roles" :key="i" class="ri-pill">{{ r.roleName }} ({{ r.filledCount }}/{{ r.quota }})</span>
            </div>

            <div v-if="ev.status === 'pending'" class="mc-actions">
              <input v-model="eventRejectReasons[ev.id]" type="text" class="ak-input reason-in" placeholder="Alasan penolakan (wajib jika tolak)" />
              <button type="button" class="ak-btn ak-btn-danger-outline ak-btn-sm" @click="decideEvent(ev, 'rejected')"><XCircle :size="13" /> Tolak</button>
              <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="decideEvent(ev, 'published')"><CheckCircle2 :size="13" /> Publikasikan</button>
            </div>

            <div v-if="selectedEventForPart?.id === ev.id" class="part-drawer">
              <p v-if="ev.participants.length === 0" class="empty-inline">Belum ada relawan terdaftar.</p>
              <div v-for="p in ev.participants" :key="p.registrationId" class="pd-row">
                <div><strong>{{ p.name }}</strong><small>{{ p.roleName }} · {{ p.email }}</small></div>
                <span class="ak-pill" :class="statusLabel(p.status).cls">{{ statusLabel(p.status).text }}</span>
                <button v-if="p.status === 'checked_in' || p.status === 'approved'" type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="adminVerifyParticipant(p)">Validasi</button>
                <button v-else-if="p.certificateCode" type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="emit('open-verify', p.certificateCode)">{{ p.certificateCode }}</button>
              </div>
            </div>
          </article>
        </div>
      </section>

      <!-- USERS -->
      <section v-else-if="nav === 'users'" class="adm-stack">
        <article class="card-panel">
          <div class="cp-head">
            <h3>Pengguna ({{ filteredUsers.length }})</h3>
            <div class="search-mini"><Search :size="14" /><input v-model="userSearch" type="text" placeholder="Cari pengguna..." /></div>
          </div>
          <div class="table-wrap">
            <table class="adm-table">
              <thead><tr><th>Nama</th><th>Peran</th><th>Kota</th><th>Aksi</th><th>Jam Sah</th></tr></thead>
              <tbody>
                <tr v-for="u in filteredUsers" :key="u.id">
                  <td><strong>{{ u.name }}</strong><small class="sub-cell">{{ u.email }}</small></td>
                  <td>
                    <span class="ak-pill" :class="u.accountType === 'admin' ? 'pill-orange' : (u.accountType === 'organizer' ? 'pill-blue' : 'pill-emerald')">
                      {{ u.accountType === 'admin' ? 'Admin' : (u.accountType === 'organizer' ? 'Organisasi' : 'Relawan') }}
                    </span>
                  </td>
                  <td>{{ u.city }}</td>
                  <td>{{ u.eventsJoined }}</td>
                  <td><strong>{{ u.verifiedHours }}j</strong></td>
                </tr>
              </tbody>
            </table>
          </div>
        </article>
      </section>

      <!-- AUDIT -->
      <section v-else-if="nav === 'audit'" class="adm-stack">
        <article class="card-panel">
          <h3>E-Sertifikat Terbit ({{ data.certificates.length }})</h3>
          <div class="table-wrap">
            <table class="adm-table">
              <thead><tr><th>Kode</th><th>Relawan</th><th>Kegiatan</th><th>Jam</th><th></th></tr></thead>
              <tbody>
                <tr v-for="c in data.certificates" :key="c.certificateCode">
                  <td><code class="mono-cert">{{ c.certificateCode }}</code></td>
                  <td><strong>{{ c.volunteerName }}</strong></td>
                  <td>{{ c.eventTitle }}<small class="sub-cell">{{ c.organizer }}</small></td>
                  <td><strong>{{ c.hoursEarned }}j</strong></td>
                  <td><button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="emit('open-verify', c.certificateCode)"><ExternalLink :size="12" /></button></td>
                </tr>
              </tbody>
            </table>
          </div>
        </article>

        <article class="card-panel">
          <h3>Log Audit</h3>
          <div class="log-list">
            <div v-for="l in data.logs" :key="l.id" class="log-row">
              <span class="log-dot"></span>
              <div class="log-body"><strong>{{ l.actorName }}</strong> — {{ l.summary }}</div>
              <small>{{ formatDateTimeId(l.createdAt) }}</small>
            </div>
          </div>
        </article>
      </section>
    </main>
  </div>
</template>

<style scoped>
.adm-layout {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 15rem minmax(0, 1fr);
  background: var(--canvas);
}

.adm-sidebar {
  background: var(--sidebar-admin);
  color: #d1fae5;
  padding: 1rem 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  position: sticky;
  top: 0;
  height: 100vh;
}

.adm-top-mobile { display: flex; align-items: center; justify-content: space-between; }
.adm-mobile-btns { display: none; gap: 0.35rem; }
.m-ic-btn { width: 30px; height: 30px; border-radius: 7px; border: 1px solid rgba(255,255,255,0.16); background: rgba(255,255,255,0.08); color: #fff; display: grid; place-items: center; cursor: pointer; }
.m-ic-btn.out { color: #fca5a5; }

.adm-brand { display: flex; align-items: center; gap: 0.55rem; }
.adm-shield { width: 31px; height: 31px; border-radius: 8px; background: #059669; color: #fff; display: grid; place-items: center; }
.adm-brand strong { display: block; color: #fff; font-size: 0.95rem; line-height: 1.05; }
.adm-brand small { font-size: 0.65rem; color: #6ee7b7; font-weight: 600; }

.adm-nav { display: flex; flex-direction: column; gap: 0.22rem; flex: 1; }
.adm-nav button {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.54rem 0.7rem;
  border: 0;
  border-radius: var(--r-md);
  background: transparent;
  color: #a7f3d0;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
}
.adm-nav button:hover { background: rgba(255,255,255,0.08); color: #fff; }
.adm-nav button.active { background: #059669; color: #fff; font-weight: 700; }

.adm-badge { margin-left: auto; padding: 0.08rem 0.42rem; border-radius: var(--r-full); font-size: 0.66rem; font-weight: 800; background: rgba(255,255,255,0.14); }
.adm-badge.hot { background: var(--accent); color: #fff; }

.adm-bottom { display: flex; flex-direction: column; gap: 0.25rem; padding-top: 0.65rem; border-top: 1px solid rgba(255,255,255,0.1); }
.adm-ghost { display: flex; align-items: center; gap: 0.5rem; padding: 0.46rem 0.65rem; border: 0; border-radius: var(--r-sm); background: transparent; color: #a7f3d0; font-size: 0.76rem; font-weight: 600; cursor: pointer; }
.adm-ghost:hover { background: rgba(255,255,255,0.08); color: #fff; }

.adm-main { padding: 1.1rem 1.35rem 2.5rem; display: flex; flex-direction: column; gap: 0.95rem; min-width: 0; }
.adm-topbar { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.adm-topbar h1 { font-size: 1.25rem; }

.adm-stack { display: flex; flex-direction: column; gap: 0.85rem; }
.kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.65rem; }
.kpi { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 0.8rem 0.9rem; }
.kpi small { display: block; font-size: 0.69rem; font-weight: 700; color: var(--ink-muted); }
.kpi strong { display: block; font-size: 1.45rem; margin: 0.1rem 0; }
.kpi span { font-size: 0.68rem; color: var(--ink-secondary); }
.kpi.em { background: linear-gradient(135deg, #065f46, #022c22); border-color: transparent; }
.kpi.em small, .kpi.em span { color: #a7f3d0; }
.kpi.em strong { color: #fff; }

.alert-strip { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0.6rem; }
.alert-item { display: flex; align-items: center; gap: 0.55rem; padding: 0.68rem 0.9rem; border-radius: var(--r-md); background: var(--accent-soft); border: 1px solid var(--accent-border); color: #9a3412; cursor: pointer; font-size: 0.78rem; }
.alert-item span { flex: 1; }
.alert-item small { font-weight: 800; }

.charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.card-panel { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 0.95rem 1.05rem; }
.card-panel h3 { font-size: 0.92rem; display: flex; align-items: center; gap: 0.35rem; }
.cp-head { display: flex; justify-content: space-between; align-items: center; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 0.65rem; }

.bar-list { display: flex; flex-direction: column; gap: 0.55rem; margin-top: 0.65rem; }
.bar-head { display: flex; justify-content: space-between; font-size: 0.74rem; margin-bottom: 0.18rem; }
.bar-track { height: 6px; border-radius: var(--r-full); background: var(--surface-subtle); overflow: hidden; }
.bar-fill { height: 100%; border-radius: var(--r-full); }

.log-list { display: flex; flex-direction: column; gap: 0.45rem; margin-top: 0.5rem; }
.log-row { display: flex; align-items: center; gap: 0.5rem; padding: 0.4rem 0; border-bottom: 1px solid var(--border); font-size: 0.76rem; flex-wrap: wrap; }
.log-row:last-child { border-bottom: 0; }
.log-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--brand); flex-shrink: 0; }
.log-body { flex: 1; min-width: 180px; color: var(--ink-secondary); }
.log-body strong { color: var(--ink); }
.log-row small { color: var(--ink-muted); font-size: 0.68rem; }

.sub-filter { display: flex; gap: 0.35rem; }
.sub-filter button { padding: 0.36rem 0.75rem; border-radius: var(--r-full); border: 1px solid var(--border); background: #fff; color: var(--ink-secondary); font-size: 0.75rem; font-weight: 700; cursor: pointer; }
.sub-filter button.active { background: var(--brand); border-color: var(--brand); color: #fff; }

.mod-list { display: flex; flex-direction: column; gap: 0.65rem; margin-top: 0.65rem; }
.mod-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-lg); padding: 0.9rem 1rem; display: flex; flex-direction: column; gap: 0.55rem; }
.mc-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.65rem; flex-wrap: wrap; }
.mc-id { display: flex; gap: 0.6rem; align-items: flex-start; }
.org-av { width: 34px; height: 34px; border-radius: 9px; color: #fff; font-weight: 800; font-size: 0.75rem; display: grid; place-items: center; flex-shrink: 0; }
.mc-badges { display: flex; flex-wrap: wrap; gap: 0.3rem; margin-bottom: 0.2rem; }
.code-tag { font-family: var(--font-mono); font-size: 0.68rem; font-weight: 700; background: var(--surface-subtle); padding: 0.14rem 0.48rem; border-radius: var(--r-full); }
.mod-card h4 { font-size: 0.94rem; }
.mod-card small { font-size: 0.71rem; color: var(--ink-muted); }
.mc-desc { font-size: 0.77rem; color: var(--ink-secondary); }
.roles-inline { display: flex; flex-wrap: wrap; gap: 0.3rem; }
.ri-pill { font-size: 0.68rem; font-weight: 600; background: var(--canvas); border: 1px solid var(--border); padding: 0.18rem 0.48rem; border-radius: var(--r-sm); }

.mc-actions { display: flex; gap: 0.4rem; align-items: center; flex-wrap: wrap; padding-top: 0.35rem; border-top: 1px solid var(--border); }
.reason-in { flex: 1 1 180px; padding: 0.42rem 0.65rem; font-size: 0.76rem; }

.part-drawer { padding: 0.65rem 0.75rem; border-radius: var(--r-md); background: var(--canvas); border: 1px solid var(--border); display: flex; flex-direction: column; gap: 0.45rem; }
.empty-inline { font-size: 0.74rem; color: var(--ink-muted); }
.pd-row { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; padding-top: 0.4rem; border-top: 1px solid var(--border); }
.pd-row:first-child { border-top: 0; padding-top: 0; }
.pd-row strong { display: block; font-size: 0.78rem; }
.pd-row small { font-size: 0.68rem; color: var(--ink-muted); }

.empty-msg { text-align: center; padding: 1.4rem; color: var(--ink-muted); font-size: 0.8rem; }

.table-wrap { overflow-x: auto; margin-top: 0.6rem; }
.adm-table { width: 100%; border-collapse: collapse; font-size: 0.76rem; }
.adm-table th, .adm-table td { text-align: left; padding: 0.55rem 0.5rem; border-bottom: 1px solid var(--border); white-space: nowrap; }
.adm-table th { font-size: 0.67rem; text-transform: uppercase; color: var(--ink-muted); }
.org-cell { display: inline-flex; align-items: center; gap: 0.25rem; }
.v-ic { color: #059669; }
.sub-cell { display: block; font-size: 0.68rem; color: var(--ink-muted); }
.mono-cert { font-family: var(--font-mono); font-size: 0.71rem; font-weight: 700; color: var(--brand); }

.search-mini { position: relative; display: flex; align-items: center; }
.search-mini svg { position: absolute; left: 0.6rem; color: var(--ink-muted); }
.search-mini input { padding: 0.4rem 0.7rem 0.4rem 1.85rem; border-radius: var(--r-md); border: 1px solid var(--border-strong); font-size: 0.78rem; width: 200px; }

@media (max-width: 900px) {
  .adm-layout { grid-template-columns: 1fr; }
  .hide-mobile { display: none; }
  .adm-mobile-btns { display: flex; }
  .adm-sidebar {
    position: sticky;
    top: 0;
    z-index: 190;
    height: auto;
    padding: 0.6rem 0.75rem;
    gap: 0.5rem;
  }
  .adm-nav { flex-direction: row; overflow-x: auto; gap: 0.3rem; }
  .adm-nav button { padding: 0.4rem 0.65rem; font-size: 0.75rem; }
  .adm-badge { margin-left: 0.2rem; }
  .adm-main { padding: 0.85rem 0.75rem 2rem; }
  .kpi-grid { grid-template-columns: 1fr 1fr; gap: 0.5rem; }
  .charts-grid { grid-template-columns: 1fr; }
}
</style>
