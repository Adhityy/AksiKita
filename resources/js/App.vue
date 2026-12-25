<script setup>
import { ref, computed, onMounted, nextTick, defineAsyncComponent } from 'vue'
import { api, extractError } from './services/api'
import PublicPortal from './pages/PublicPortal.vue'

// Lazy-load workspaces & modals so initial mobile load is ultra-fast
const OrganizerWorkspace = defineAsyncComponent(() => import('./pages/OrganizerWorkspace.vue'))
const AdminWorkspace = defineAsyncComponent(() => import('./pages/AdminWorkspace.vue'))
const AuthModal = defineAsyncComponent(() => import('./components/AuthModal.vue'))
const EventDetailModal = defineAsyncComponent(() => import('./components/EventDetailModal.vue'))
const CertificateModal = defineAsyncComponent(() => import('./components/CertificateModal.vue'))
const ProfileSettingsModal = defineAsyncComponent(() => import('./components/ProfileSettingsModal.vue'))

const loading = ref(true)
const user = ref(null)
const events = ref([])
const organizations = ref([])
const platformStats = ref({
  verifiedOrganizations: 0,
  totalEvents: 0,
  totalVolunteers: 0,
  verifiedHours: 0,
  certificatesIssued: 0
})

const surfaceOverride = ref('auto')
const portalRef = ref(null)
const initialPortalTab = ref('explore')
const initialVerifyCode = ref('')

const showAuth = ref(false)
const authTab = ref('login')
const authReason = ref('')
const pendingAction = ref(null)

const activeEventId = ref(null)
const eventActionBusy = ref(false)
const activeCertificate = ref(null)
const showSettings = ref(false)
const savingProfile = ref(false)

const toast = ref({ show: false, message: '' })
let toastTimer = null
const notify = (message) => {
  toast.value = { show: true, message }
  if (toastTimer) clearTimeout(toastTimer)
  toastTimer = setTimeout(() => {
    toast.value.show = false
  }, 3400)
}

const activeEvent = computed(() =>
  events.value.find(e => e.id === activeEventId.value) || null
)

const activeShell = computed(() => {
  if (surfaceOverride.value === 'public') return 'public'
  if (user.value?.accountType === 'admin') return 'admin'
  if (user.value?.accountType === 'organizer') return 'organizer'
  return 'public'
})

const applyBootstrapData = (data) => {
  user.value = data.user || null
  events.value = data.events || []
  organizations.value = data.organizations || []
  if (data.platformStats) {
    platformStats.value = data.platformStats
  }
}

const bootstrap = async () => {
  loading.value = true
  try {
    const data = await api.bootstrap()
    applyBootstrapData(data)
  } catch (err) {
    notify(extractError(err, 'Gagal terhubung ke server API.'))
  } finally {
    loading.value = false
  }
}

const silentRefresh = async () => {
  try {
    const data = await api.bootstrap()
    applyBootstrapData(data)
  } catch {
    // ignore background refresh error
  }
}

onMounted(async () => {
  const params = new URLSearchParams(window.location.search)
  const verifyParam = params.get('verify')
  if (verifyParam) {
    initialVerifyCode.value = verifyParam.trim().toUpperCase()
    initialPortalTab.value = 'verify'
    surfaceOverride.value = 'public'
  }
  await bootstrap()
})

const openAuth = ({ tab = 'login', reason = '', after = null } = {}) => {
  authTab.value = tab
  authReason.value = reason
  pendingAction.value = after
  showAuth.value = true
}

const handleAuthSuccess = async (data) => {
  applyBootstrapData(data)
  showAuth.value = false
  surfaceOverride.value = 'auto'
  notify(`Selamat datang, ${data.user.name}!`)
  if (pendingAction.value) {
    const fn = pendingAction.value
    pendingAction.value = null
    await fn()
  }
}

const handleLogout = async () => {
  try {
    await api.logout()
  } finally {
    user.value = null
    surfaceOverride.value = 'public'
    activeEventId.value = null
    await silentRefresh()
    notify('Anda telah keluar dari akun.')
  }
}

const handleToggleSave = async (ev) => {
  if (!user.value) {
    openAuth({
      tab: 'login',
      reason: 'Masuk sebagai relawan untuk menyimpan kegiatan favorit.',
      after: () => handleToggleSave(ev)
    })
    return
  }
  try {
    const res = await api.toggleBookmark(ev.id)
    events.value = res.events
    notify(res.saved ? `"${ev.title}" disimpan.` : `"${ev.title}" dihapus dari tersimpan.`)
  } catch (err) {
    notify(extractError(err, 'Gagal menyimpan kegiatan.'))
  }
}

const handleRegisterEvent = async ({ event, eventRoleId, note }) => {
  if (!user.value) {
    openAuth({
      tab: 'login',
      reason: `Masuk sebagai relawan untuk mendaftar di "${event.title}".`,
      after: () => handleRegisterEvent({ event, eventRoleId, note })
    })
    return
  }
  eventActionBusy.value = true
  try {
    const res = await api.registerEvent({ eventId: event.id, eventRoleId, note })
    user.value = res.user
    events.value = res.events
    notify(`Terdaftar di "${event.title}"! Cek tiket di Portofolio Saya.`)
  } catch (err) {
    notify(extractError(err, 'Gagal mendaftar kegiatan.'))
  } finally {
    eventActionBusy.value = false
  }
}

const handleUnregister = async (ev) => {
  if (!window.confirm(`Batalkan pendaftaran pada "${ev.title}"?`)) return
  eventActionBusy.value = true
  try {
    const res = await api.unregisterEvent(ev.id)
    user.value = res.user
    events.value = res.events
    notify(`Pendaftaran "${ev.title}" dibatalkan.`)
  } catch (err) {
    notify(extractError(err, 'Gagal membatalkan pendaftaran.'))
  } finally {
    eventActionBusy.value = false
  }
}

const handleCheckin = async ({ event, code }) => {
  eventActionBusy.value = true
  try {
    const res = await api.checkInWithCode({ eventId: event.id, code })
    user.value = res.user
    events.value = res.events
    notify(`Check-in hari-H untuk "${event.title}" berhasil tercatat!`)
  } catch (err) {
    notify(extractError(err, 'Kode sesi check-in tidak valid.'))
  } finally {
    eventActionBusy.value = false
  }
}

const handleSubmitReview = async ({ eventId, rating, comment }) => {
  eventActionBusy.value = true
  try {
    const res = await api.submitReview({ eventId, rating, comment })
    events.value = res.events
    if (res.organizations) organizations.value = res.organizations
    notify('Terima kasih! Ulasan kamu telah dipublikasikan.')
  } catch (err) {
    notify(extractError(err, 'Gagal mengirim ulasan.'))
  } finally {
    eventActionBusy.value = false
  }
}

const openCertificate = (ev) => {
  activeCertificate.value = {
    userName: user.value?.name || 'Relawan',
    role: ev.selectedRole || 'Relawan',
    shiftLabel: ev.selectedShift || '',
    eventTitle: ev.title,
    organizer: ev.organizer,
    date: ev.date,
    hours: ev.hoursEarned || ev.hours,
    certificateCode: ev.certificateCode,
    verificationHash: ev.verificationHash
  }
}

const openPublicPreview = () => {
  initialPortalTab.value = 'explore'
  initialVerifyCode.value = ''
  surfaceOverride.value = 'public'
}

const openVerifyPage = async (code) => {
  activeCertificate.value = null
  activeEventId.value = null
  initialVerifyCode.value = code || ''
  initialPortalTab.value = 'verify'
  surfaceOverride.value = 'public'
  await nextTick()
  portalRef.value?.openVerifyWithCode(code)
}

const handleSaveProfile = async (payload) => {
  savingProfile.value = true
  try {
    const res = await api.updateProfile(payload)
    user.value = res.user
    if (res.events) events.value = res.events
    showSettings.value = false
    notify('Profil berhasil diperbarui!')
  } catch (err) {
    notify(extractError(err, 'Gagal menyimpan profil.'))
  } finally {
    savingProfile.value = false
  }
}
</script>

<template>
  <div class="app-root">
    <div v-if="loading" class="boot-screen">
      <div class="boot-spinner"></div>
      <strong>Memuat AksiKita…</strong>
    </div>

    <AdminWorkspace
      v-else-if="activeShell === 'admin'"
      :user="user"
      @notify="notify"
      @refresh-app="silentRefresh"
      @preview-public="openPublicPreview"
      @open-verify="openVerifyPage"
      @logout="handleLogout"
    />

    <OrganizerWorkspace
      v-else-if="activeShell === 'organizer'"
      :user="user"
      @notify="notify"
      @refresh-app="silentRefresh"
      @preview-public="openPublicPreview"
      @open-verify="openVerifyPage"
      @logout="handleLogout"
    />

    <PublicPortal
      v-else
      ref="portalRef"
      :user="user"
      :events="events"
      :organizations="organizations"
      :platform-stats="platformStats"
      :initial-tab="initialPortalTab"
      :initial-verify-code="initialVerifyCode"
      @open-auth="openAuth"
      @open-event="activeEventId = $event.id"
      @toggle-save="handleToggleSave"
      @open-certificate="openCertificate"
      @open-settings="showSettings = true"
      @checkin="handleCheckin"
      @unregister="handleUnregister"
      @enter-workspace="surfaceOverride = 'auto'"
      @logout="handleLogout"
    />

    <AuthModal
      v-if="showAuth"
      :show="showAuth"
      :initial-tab="authTab"
      :reason="authReason"
      @close="showAuth = false; pendingAction = null"
      @auth-success="handleAuthSuccess"
    />

    <EventDetailModal
      v-if="activeEvent"
      :event="activeEvent"
      :user="user"
      :busy="eventActionBusy"
      @close="activeEventId = null"
      @register="handleRegisterEvent"
      @unregister="handleUnregister"
      @checkin="handleCheckin"
      @open-certificate="openCertificate"
      @submit-review="handleSubmitReview"
      @toggle-save="handleToggleSave"
    />

    <CertificateModal
      v-if="activeCertificate"
      :certificate="activeCertificate"
      @close="activeCertificate = null"
      @open-verify="openVerifyPage"
    />

    <ProfileSettingsModal
      v-if="showSettings"
      :show="showSettings"
      :user="user"
      :saving="savingProfile"
      @close="showSettings = false"
      @save="handleSaveProfile"
    />

    <transition name="fade">
      <div v-if="toast.show" class="ak-toast" role="status">
        <span>{{ toast.message }}</span>
      </div>
    </transition>
  </div>
</template>

<style scoped>
.app-root { min-height: 100vh; }

.boot-screen {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  font-size: 0.86rem;
  color: var(--ink);
}

.boot-spinner {
  width: 28px;
  height: 28px;
  border: 2.5px solid var(--border-strong);
  border-top-color: var(--brand);
  border-radius: 50%;
  animation: spin 0.65s linear infinite;
}

.ak-toast {
  position: fixed;
  bottom: 1.15rem;
  right: 1.15rem;
  z-index: 500;
  max-width: 360px;
  padding: 0.68rem 0.95rem;
  border-radius: var(--r-md);
  background: #0f172a;
  color: #ffffff;
  font-size: 0.79rem;
  font-weight: 600;
  box-shadow: var(--shadow-md);
  border-left: 3.5px solid #10b981;
}

@media (max-width: 768px) {
  .ak-toast {
    left: 0.75rem;
    right: 0.75rem;
    max-width: none;
    bottom: calc(64px + env(safe-area-inset-bottom, 0px));
  }
}
</style>
