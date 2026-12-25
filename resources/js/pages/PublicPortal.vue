<script setup>
import { ref, computed, defineAsyncComponent } from 'vue'
import {
  Sparkles, Compass, Building2, ShieldCheck, User, Search,
  LayoutGrid, Map as MapIcon, SlidersHorizontal, ArrowRight,
  Clock, Award, CheckCircle2, Bookmark, BadgeCheck, Star,
  Settings, LogOut, KeyRound, LayoutDashboard, HeartHandshake
} from 'lucide-vue-next'
import EventCard from '../components/EventCard.vue'
import { AREAS, CATEGORIES, categoryMeta, formatDateId, initials } from '../utils/format'

// Lazy-load Map (Leaflet) & Certificate Verifier so homepage opens instantaneously
const MapExplorer = defineAsyncComponent(() => import('../components/MapExplorer.vue'))
const CertificateVerifyView = defineAsyncComponent(() => import('../components/CertificateVerifyView.vue'))

const props = defineProps({
  user: { type: Object, default: null },
  events: { type: Array, required: true },
  organizations: { type: Array, required: true },
  platformStats: { type: Object, required: true },
  initialTab: { type: String, default: 'explore' },
  initialVerifyCode: { type: String, default: '' }
})

const emit = defineEmits([
  'open-auth',
  'open-event',
  'toggle-save',
  'open-certificate',
  'open-settings',
  'checkin',
  'unregister',
  'enter-workspace',
  'logout'
])

const activeTab = ref(props.initialTab || 'explore') // 'explore' | 'organizations' | 'verify' | 'portfolio'
const viewMode = ref('grid') // 'grid' | 'map'
const searchQuery = ref('')
const selectedCategory = ref('Semua')
const selectedArea = ref('Semua')
const sortBy = ref('smart')
const portfolioTab = ref('active')
const quickCheckinCodes = ref({})
const verifyCodeRef = ref(props.initialVerifyCode || '')

const switchTab = (tab, mode = null) => {
  activeTab.value = tab
  if (mode) viewMode.value = mode
  window.scrollTo({ top: 0, behavior: 'auto' })
}

const openVerifyWithCode = (code) => {
  verifyCodeRef.value = code || ''
  switchTab('verify')
}

defineExpose({ openVerifyWithCode, switchTab })

const smartRecommendations = computed(() => {
  if (!props.user || props.user.accountType !== 'volunteer') return []
  return [...props.events]
    .filter(e => e.status === 'published' && !e.registered && e.matchScore >= 45)
    .sort((a, b) => b.matchScore - a.matchScore)
    .slice(0, 3)
})

const filteredEvents = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  const list = props.events.filter(ev => {
    const matchQ = !q ||
      ev.title.toLowerCase().includes(q) ||
      ev.location.toLowerCase().includes(q) ||
      ev.organizer.toLowerCase().includes(q)
    const matchCat = selectedCategory.value === 'Semua' ||
      (selectedCategory.value === 'Tersimpan' ? ev.saved : ev.category === selectedCategory.value)
    const matchArea = selectedArea.value === 'Semua' || ev.area === selectedArea.value
    return matchQ && matchCat && matchArea
  })

  return [...list].sort((a, b) => {
    if (sortBy.value === 'smart' && props.user?.accountType === 'volunteer') {
      if (b.matchScore !== a.matchScore) return b.matchScore - a.matchScore
    }
    if (sortBy.value === 'slots') return b.slots - a.slots
    return a.date.localeCompare(b.date)
  })
})

const joinedEvents = computed(() => props.events.filter(e => e.registered))
const completedEvents = computed(() => props.events.filter(e => e.registered && e.regStatus === 'completed'))
const savedEvents = computed(() => props.events.filter(e => e.saved))

const goalPercent = computed(() => {
  if (!props.user) return 0
  const goal = props.user.monthlyGoal || 20
  return Math.min(100, Math.round(((props.user.totalHours || 0) / goal) * 100))
})

const categoryBreakdown = computed(() => {
  const map = props.user?.hoursByCategory || {}
  const maxHours = Math.max(4, ...CATEGORIES.map(c => map[c]?.hours || 0))
  return CATEGORIES.map(c => ({
    name: c,
    hours: map[c]?.hours || 0,
    count: map[c]?.count || 0,
    pct: Math.round(((map[c]?.hours || 0) / maxHours) * 100),
    color: categoryMeta(c).color
  }))
})

const badges = computed(() => {
  const u = props.user || {}
  return [
    { name: 'Langkah Pertama', desc: 'Daftar ≥1 aksi', unlocked: (u.eventsJoined || 0) >= 1 },
    { name: 'Tersertifikasi', desc: 'Raih ≥1 E-Sertifikat', unlocked: (u.certificatesCount || 0) >= 1 },
    { name: 'Penggerak Aktif', desc: '≥12 jam kontribusi', unlocked: (u.totalHours || 0) >= 12 },
    { name: 'Juara Target', desc: '100% target bulanan', unlocked: goalPercent.value >= 100 }
  ]
})

const filterByOrg = (orgName) => {
  searchQuery.value = orgName
  selectedCategory.value = 'Semua'
  selectedArea.value = 'Semua'
  switchTab('explore', 'grid')
}

const submitQuickCheckin = (ev) => {
  const code = (quickCheckinCodes.value[ev.id] || '').trim().toUpperCase()
  if (!code) return
  emit('checkin', { event: ev, code })
  quickCheckinCodes.value[ev.id] = ''
}

const handleMobileAccountTap = () => {
  if (!props.user) {
    emit('open-auth', { tab: 'login' })
  } else if (props.user.accountType === 'volunteer') {
    switchTab('portfolio')
  } else {
    emit('enter-workspace')
  }
}
</script>

<template>
  <div class="portal">
    <!-- Compact Sticky Topbar (52px) -->
    <header class="topbar">
      <div class="topbar-inner">
        <a href="#" class="brand" @click.prevent="switchTab('explore', 'grid')">
          <span class="brand-icon"><HeartHandshake :size="16" /></span>
          <div>
            <strong>AksiKita</strong>
            <small>Kolaborasi Relawan</small>
          </div>
        </a>

        <!-- Desktop Navigation -->
        <nav class="nav-desktop">
          <button type="button" :class="{ active: activeTab === 'explore' && viewMode === 'grid' }" @click="switchTab('explore', 'grid')">
            <Compass :size="14" /> Jelajahi
          </button>
          <button type="button" :class="{ active: activeTab === 'explore' && viewMode === 'map' }" @click="switchTab('explore', 'map')">
            <MapIcon :size="14" /> Peta Aksi
          </button>
          <button type="button" :class="{ active: activeTab === 'organizations' }" @click="switchTab('organizations')">
            <Building2 :size="14" /> Organisasi
          </button>
          <button type="button" :class="{ active: activeTab === 'verify' }" @click="switchTab('verify')">
            <ShieldCheck :size="14" /> Cek Sertifikat
          </button>
          <button
            v-if="user?.accountType === 'volunteer'"
            type="button"
            :class="{ active: activeTab === 'portfolio' }"
            @click="switchTab('portfolio')"
          >
            <User :size="14" /> Portofolio
            <span v-if="joinedEvents.length" class="nav-count">{{ joinedEvents.length }}</span>
          </button>
        </nav>

        <!-- Right User Controls -->
        <div class="nav-right">
          <button
            v-if="user && (user.accountType === 'admin' || user.accountType === 'organizer')"
            type="button"
            class="ak-btn ak-btn-accent ak-btn-sm"
            @click="emit('enter-workspace')"
          >
            <LayoutDashboard :size="13" />
            <span class="hide-xs">{{ user.accountType === 'admin' ? 'Admin Center' : 'Workspace' }}</span>
          </button>

          <template v-if="user">
            <button
              v-if="user.accountType === 'volunteer'"
              type="button"
              class="profile-chip"
              @click="switchTab('portfolio')"
            >
              <span class="avatar-dot">{{ initials(user.name) }}</span>
              <span class="chip-info hide-xs">
                <strong>{{ user.name.split(' ')[0] }}</strong>
                <small>{{ user.totalHours }}j</small>
              </span>
            </button>
            <button type="button" class="icon-btn" title="Pengaturan" @click="emit('open-settings')">
              <Settings :size="15" />
            </button>
            <button type="button" class="icon-btn danger-ic" title="Keluar" @click="emit('logout')">
              <LogOut :size="15" />
            </button>
          </template>

          <template v-else>
            <button type="button" class="ak-btn ak-btn-ghost ak-btn-sm hide-xs" @click="emit('open-auth', { tab: 'organization' })">
              Daftar Organisasi
            </button>
            <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="emit('open-auth', { tab: 'login' })">
              Masuk
            </button>
          </template>
        </div>
      </div>
    </header>

    <main class="portal-main">
      <!-- =========================================================== -->
      <!-- TAB 1: EXPLORE (COMPACT INDONESIAN HERO + FILTERS + LIST)   -->
      <!-- =========================================================== -->
      <template v-if="activeTab === 'explore'">
        <!-- Compact Indonesian Photo Hero + Inline Stats -->
        <section class="hero-compact">
          <div class="hero-banner">
            <img src="images/hero-1.webp" alt="Gotong Royong Relawan Indonesia" class="hero-bg" width="960" height="360" />
            <div class="hero-overlay"></div>
            <div class="hero-copy">
              <span class="hero-tag"><Sparkles :size="11" /> Gerakan Gotong Royong Nusantara</span>
              <h1>Aksi Nyata, Jam Kontribusi & E-Sertifikat Terverifikasi.</h1>
              <p>Pilih peran & shift di komunitas sosial Indonesia dengan kuota aman dan pelacakan dampak transparan.</p>
              <div class="hero-btns">
                <button
                  v-if="!user"
                  type="button"
                  class="ak-btn ak-btn-accent ak-btn-sm"
                  @click="emit('open-auth', { tab: 'volunteer' })"
                >
                  Gabung Relawan <ArrowRight :size="13" />
                </button>
                <button
                  v-if="!user"
                  type="button"
                  class="ak-btn hero-ghost-btn ak-btn-sm"
                  @click="emit('open-auth', { tab: 'organization' })"
                >
                  Daftarkan Komunitas
                </button>
                <button
                  type="button"
                  class="ak-btn hero-ghost-btn ak-btn-sm"
                  @click="viewMode = viewMode === 'map' ? 'grid' : 'map'"
                >
                  <MapIcon v-if="viewMode === 'grid'" :size="13" />
                  <LayoutGrid v-else :size="13" />
                  {{ viewMode === 'grid' ? 'Buka Peta Aksi' : 'Lihat Daftar Kartu' }}
                </button>
              </div>
            </div>
          </div>

          <div class="stats-strip">
            <div><strong>{{ platformStats.verifiedOrganizations }}</strong><span>Organisasi</span></div>
            <div><strong>{{ platformStats.totalEvents }}</strong><span>Kegiatan</span></div>
            <div><strong>{{ platformStats.verifiedHours }}+</strong><span>Jam Sah</span></div>
            <div><strong>{{ platformStats.certificatesIssued }}</strong><span>E-Sertifikat</span></div>
          </div>
        </section>

        <!-- Compact Smart Matching Strip (for logged-in Volunteer) -->
        <section v-if="smartRecommendations.length > 0 && viewMode === 'grid'" class="smart-block">
          <div class="sec-bar">
            <div class="sec-title-row">
              <span class="smart-pill"><Sparkles :size="11" /> Cocok Untukmu</span>
              <h2>Rekomendasi Sesuai Minat & Keahlian</h2>
            </div>
            <button type="button" class="link-btn" @click="emit('open-settings')">Atur Minat</button>
          </div>
          <div class="cards-grid">
            <EventCard
              v-for="ev in smartRecommendations"
              :key="'rec-' + ev.id"
              :event="ev"
              :show-match="true"
              @select="emit('open-event', $event)"
              @toggle-save="emit('toggle-save', $event)"
            />
          </div>
        </section>

        <!-- Compact Filter & Discovery Section -->
        <section class="discover-block">
          <div class="toolbar-compact">
            <div class="search-row">
              <div class="search-box">
                <Search :size="15" />
                <input v-model="searchQuery" type="text" placeholder="Cari aksi, komunitas, lokasi..." />
              </div>

              <select v-model="selectedArea" class="ak-select mini-sel" aria-label="Filter wilayah">
                <option value="Semua">Semua Kota</option>
                <option v-for="a in AREAS" :key="a" :value="a">{{ a }}</option>
              </select>

              <select v-model="sortBy" class="ak-select mini-sel hide-xs" aria-label="Urutkan">
                <option value="smart">Paling Cocok</option>
                <option value="date">Terdekat</option>
                <option value="slots">Kuota Banyak</option>
              </select>

              <div class="view-switch hide-mobile">
                <button type="button" :class="{ active: viewMode === 'grid' }" @click="viewMode = 'grid'" title="Kartu">
                  <LayoutGrid :size="14" />
                </button>
                <button type="button" :class="{ active: viewMode === 'map' }" @click="viewMode = 'map'" title="Peta">
                  <MapIcon :size="14" />
                </button>
              </div>
            </div>

            <!-- Horizontally Swipeable Category Chips -->
            <div class="chips-scroll hide-scrollbar">
              <button
                v-for="c in ['Semua', ...CATEGORIES, ...(user ? ['Tersimpan'] : [])]"
                :key="c"
                type="button"
                class="c-chip"
                :class="{ active: selectedCategory === c }"
                @click="selectedCategory = c"
              >
                {{ c }}
              </button>
              <span class="result-count">{{ filteredEvents.length }} kegiatan</span>
            </div>
          </div>

          <!-- Grid View -->
          <div v-if="viewMode === 'grid'">
            <div v-if="filteredEvents.length === 0" class="empty-compact">
              <SlidersHorizontal :size="22" />
              <strong>Tidak ada kegiatan ditemukan</strong>
              <p>Ubah kata kunci pencarian atau reset filter wilayah & kategori.</p>
              <button
                type="button"
                class="ak-btn ak-btn-outline ak-btn-sm"
                @click="searchQuery = ''; selectedCategory = 'Semua'; selectedArea = 'Semua'"
              >
                Reset Filter
              </button>
            </div>

            <div v-else class="cards-grid">
              <EventCard
                v-for="ev in filteredEvents"
                :key="ev.id"
                :event="ev"
                :show-match="user?.accountType === 'volunteer'"
                @select="emit('open-event', $event)"
                @toggle-save="emit('toggle-save', $event)"
              />
            </div>
          </div>

          <!-- Lazy-Loaded Leaflet Map View -->
          <MapExplorer
            v-else
            :events="filteredEvents"
            @select="emit('open-event', $event)"
          />
        </section>
      </template>

      <!-- =========================================================== -->
      <!-- TAB 2: VERIFIED ORGANIZATIONS (COMPACT CARDS)               -->
      <!-- =========================================================== -->
      <section v-else-if="activeTab === 'organizations'" class="sub-page">
        <div class="page-head-compact">
          <div>
            <h1>Organisasi & Komunitas Mitra</h1>
            <p>Komunitas Indonesia yang telah diverifikasi legalitasnya oleh Admin AksiKita.</p>
          </div>
          <button
            v-if="!user"
            type="button"
            class="ak-btn ak-btn-primary ak-btn-sm"
            @click="emit('open-auth', { tab: 'organization' })"
          >
            + Daftarkan Organisasi
          </button>
        </div>

        <div class="org-grid">
          <article v-for="org in organizations" :key="org.id" class="org-card">
            <div class="org-top">
              <div class="org-av" :style="{ background: org.logoColor }">{{ initials(org.name) }}</div>
              <div class="org-title">
                <div class="org-name-row">
                  <h3>{{ org.name }}</h3>
                  <BadgeCheck :size="14" class="v-ic" />
                </div>
                <div class="org-tags">
                  <span class="ak-pill" :class="categoryMeta(org.category).pill">{{ org.category }}</span>
                  <span>{{ org.city }}</span>
                </div>
              </div>
            </div>

            <p class="org-desc">{{ org.description }}</p>

            <div class="org-foot">
              <div class="org-mini-stats">
                <span><strong>{{ org.eventsCount }}</strong> Aksi</span>
                <span><strong>{{ org.volunteersCount }}</strong> Relawan</span>
                <span v-if="org.avgRating"><strong>★ {{ org.avgRating }}</strong></span>
              </div>
              <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="filterByOrg(org.name)">
                Lihat Aksi <ArrowRight :size="13" />
              </button>
            </div>
          </article>
        </div>
      </section>

      <!-- =========================================================== -->
      <!-- TAB 3: PUBLIC CERTIFICATE VERIFICATION                      -->
      <!-- =========================================================== -->
      <CertificateVerifyView
        v-else-if="activeTab === 'verify'"
        :initial-code="verifyCodeRef"
      />

      <!-- =========================================================== -->
      <!-- TAB 4: COMPACT VOLUNTEER PORTFOLIO                          -->
      <!-- =========================================================== -->
      <section v-else-if="activeTab === 'portfolio' && user" class="sub-page">
        <div class="pf-banner">
          <div class="pf-user">
            <div class="pf-av">{{ initials(user.name) }}</div>
            <div>
              <h1>{{ user.name }}</h1>
              <p>{{ user.bio || `${user.role} · ${user.city}` }}</p>
            </div>
          </div>
          <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="emit('open-settings')">
            <Settings :size="14" /> Edit Profil
          </button>
        </div>

        <div class="pf-grid-2">
          <div class="pf-box">
            <div class="pf-kpis">
              <div><strong>{{ user.totalHours }}</strong><span>Jam Sah</span></div>
              <div><strong>{{ user.eventsJoined }}</strong><span>Diikuti</span></div>
              <div><strong>{{ user.certificatesCount || 0 }}</strong><span>Sertifikat</span></div>
            </div>
            <div class="goal-strip">
              <div class="goal-lbl">
                <span>Target Bulanan</span>
                <strong>{{ user.totalHours }}/{{ user.monthlyGoal }} jam ({{ goalPercent }}%)</strong>
              </div>
              <div class="goal-bar"><div :style="{ width: goalPercent + '%' }"></div></div>
            </div>
          </div>

          <div class="pf-box">
            <h3>Kontribusi per Isu</h3>
            <div class="cat-list">
              <div v-for="c in categoryBreakdown" :key="c.name" class="cat-row">
                <span>{{ c.name }}</span>
                <div class="cat-track"><div :style="{ width: c.pct + '%', background: c.color }"></div></div>
                <strong>{{ c.hours }}j</strong>
              </div>
            </div>
          </div>
        </div>

        <!-- Compact Badges Row -->
        <div class="badges-row hide-scrollbar">
          <div v-for="b in badges" :key="b.name" class="b-chip" :class="{ locked: !b.unlocked }">
            <Award :size="14" />
            <div>
              <strong>{{ b.name }}</strong>
              <small>{{ b.desc }}</small>
            </div>
          </div>
        </div>

        <!-- Portfolio Sub-tabs -->
        <div class="pf-tabs">
          <button type="button" :class="{ active: portfolioTab === 'active' }" @click="portfolioTab = 'active'">
            Tiket & Check-In ({{ joinedEvents.length }})
          </button>
          <button type="button" :class="{ active: portfolioTab === 'certificates' }" @click="portfolioTab = 'certificates'">
            E-Sertifikat ({{ completedEvents.length }})
          </button>
          <button type="button" :class="{ active: portfolioTab === 'saved' }" @click="portfolioTab = 'saved'">
            Tersimpan ({{ savedEvents.length }})
          </button>
        </div>

        <!-- Active Tickets -->
        <div v-if="portfolioTab === 'active'" class="ticket-list">
          <div v-if="joinedEvents.length === 0" class="empty-compact">
            <strong>Belum ada pendaftaran kegiatan</strong>
            <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="switchTab('explore', 'grid')">
              Cari Kegiatan
            </button>
          </div>

          <article v-for="ev in joinedEvents" :key="ev.id" class="tk-card">
            <img :src="ev.image" :alt="ev.title" class="tk-thumb" loading="lazy" @click="emit('open-event', ev)" />
            <div class="tk-info">
              <div class="tk-pills">
                <span class="ak-pill" :class="categoryMeta(ev.category).pill">{{ ev.category }}</span>
                <span
                  class="ak-pill"
                  :class="ev.regStatus === 'completed' ? 'pill-emerald' : (ev.regStatus === 'checked_in' ? 'pill-orange' : 'pill-blue')"
                >
                  {{ ev.regStatus === 'completed' ? 'Tersertifikasi' : (ev.regStatus === 'checked_in' ? 'Sudah Check-In' : 'Terdaftar') }}
                </span>
              </div>
              <h3 @click="emit('open-event', ev)">{{ ev.title }}</h3>
              <p>{{ formatDateId(ev.date, true) }} · {{ ev.area }} · <strong>{{ ev.selectedRole }}</strong></p>

              <div v-if="ev.regStatus === 'approved'" class="checkin-inline">
                <KeyRound :size="13" />
                <input
                  v-model="quickCheckinCodes[ev.id]"
                  type="text"
                  placeholder="Kode Sesi Hari-H"
                  @keyup.enter="submitQuickCheckin(ev)"
                />
                <button type="button" class="ak-btn ak-btn-accent ak-btn-sm" @click="submitQuickCheckin(ev)">
                  Check-In
                </button>
              </div>
            </div>

            <div class="tk-btns">
              <button v-if="ev.regStatus === 'completed'" type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="emit('open-certificate', ev)">
                <Award :size="13" /> Sertifikat
              </button>
              <button v-if="ev.regStatus === 'completed' && !ev.hasReviewed" type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="emit('open-event', ev)">
                <Star :size="13" /> Ulas
              </button>
              <button v-if="ev.regStatus !== 'completed'" type="button" class="ak-btn ak-btn-danger-outline ak-btn-sm" @click="emit('unregister', ev)">
                Batal
              </button>
            </div>
          </article>
        </div>

        <!-- Certificates -->
        <div v-else-if="portfolioTab === 'certificates'" class="cert-grid">
          <div v-if="completedEvents.length === 0" class="empty-compact full-span">
            <strong>Belum ada E-Sertifikat terbit</strong>
            <p>Sertifikat otomatis terbit begitu kehadiranmu divalidasi koordinator.</p>
          </div>
          <article v-for="ev in completedEvents" :key="'cert-' + ev.id" class="cert-tile">
            <div class="ct-head">
              <span class="ak-pill pill-emerald"><CheckCircle2 :size="11" /> Sah</span>
              <code>{{ ev.certificateCode }}</code>
            </div>
            <h4>{{ ev.title }}</h4>
            <small>{{ ev.organizer }} · {{ ev.hoursEarned || ev.hours }} Jam</small>
            <div class="ct-btns">
              <button type="button" class="ak-btn ak-btn-primary ak-btn-sm" @click="emit('open-certificate', ev)">Buka PDF</button>
              <button type="button" class="ak-btn ak-btn-outline ak-btn-sm" @click="openVerifyWithCode(ev.certificateCode)">Verifikasi</button>
            </div>
          </article>
        </div>

        <!-- Saved -->
        <div v-else class="cards-grid">
          <div v-if="savedEvents.length === 0" class="empty-compact full-span">
            <Bookmark :size="20" />
            <strong>Belum ada kegiatan tersimpan</strong>
          </div>
          <EventCard
            v-for="ev in savedEvents"
            :key="'sv-' + ev.id"
            :event="ev"
            @select="emit('open-event', $event)"
            @toggle-save="emit('toggle-save', $event)"
          />
        </div>
      </section>
    </main>

    <!-- Native-App Style Mobile Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav" aria-label="Navigasi Utama Mobile">
      <button
        type="button"
        :class="{ active: activeTab === 'explore' && viewMode === 'grid' }"
        @click="switchTab('explore', 'grid')"
      >
        <Compass :size="18" />
        <span>Jelajahi</span>
      </button>
      <button
        type="button"
        :class="{ active: activeTab === 'explore' && viewMode === 'map' }"
        @click="switchTab('explore', 'map')"
      >
        <MapIcon :size="18" />
        <span>Peta</span>
      </button>
      <button
        type="button"
        :class="{ active: activeTab === 'organizations' }"
        @click="switchTab('organizations')"
      >
        <Building2 :size="18" />
        <span>Komunitas</span>
      </button>
      <button
        type="button"
        :class="{ active: activeTab === 'verify' }"
        @click="switchTab('verify')"
      >
        <ShieldCheck :size="18" />
        <span>Sertifikat</span>
      </button>
      <button
        type="button"
        :class="{ active: activeTab === 'portfolio' }"
        @click="handleMobileAccountTap"
      >
        <User :size="18" />
        <span>{{ user ? (user.accountType === 'volunteer' ? 'Portofolio' : 'Panel') : 'Akun' }}</span>
      </button>
    </nav>
  </div>
</template>

<style scoped>
.portal {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.topbar {
  position: sticky;
  top: 0;
  z-index: 180;
  background: #ffffff;
  border-bottom: 1px solid var(--border);
  height: 3.35rem;
}

.topbar-inner {
  width: 100%;
  max-width: 100%;
  height: 100%;
  margin: 0 auto;
  padding: 0 1.4rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  text-decoration: none;
  color: var(--ink);
}

.brand-icon {
  width: 2rem;
  height: 2rem;
  border-radius: 0.52rem;
  background: var(--brand);
  color: #ffffff;
  display: grid;
  place-items: center;
}

.brand strong { display: block; font-size: 0.96rem; line-height: 1.05; }
.brand small { display: block; font-size: 0.63rem; color: var(--ink-muted); font-weight: 600; }

.nav-desktop {
  display: flex;
  align-items: center;
  gap: 0.18rem;
}

.nav-desktop button {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.38rem 0.7rem;
  border: 0;
  border-radius: var(--r-md);
  background: transparent;
  color: var(--ink-secondary);
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
}

.nav-desktop button:hover { background: var(--surface-subtle); color: var(--ink); }
.nav-desktop button.active { background: var(--brand-soft); color: var(--brand); font-weight: 700; }

.nav-count {
  background: var(--brand);
  color: #ffffff;
  font-size: 0.64rem;
  font-weight: 800;
  padding: 0.05rem 0.38rem;
  border-radius: var(--r-full);
}

.nav-right {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.profile-chip {
  display: flex;
  align-items: center;
  gap: 0.42rem;
  padding: 0.2rem 0.55rem 0.2rem 0.22rem;
  border-radius: var(--r-full);
  border: 1px solid var(--border);
  background: var(--canvas);
  cursor: pointer;
}

.avatar-dot {
  width: 1.7rem;
  height: 1.7rem;
  border-radius: 50%;
  background: var(--brand);
  color: #ffffff;
  font-size: 0.68rem;
  font-weight: 800;
  display: grid;
  place-items: center;
}

.chip-info { text-align: left; line-height: 1.1; }
.chip-info strong { display: block; font-size: 0.74rem; }
.chip-info small { font-size: 0.64rem; color: var(--brand); font-weight: 700; }

.icon-btn {
  width: 2rem;
  height: 2rem;
  border-radius: var(--r-sm);
  border: 1px solid var(--border);
  background: #ffffff;
  color: var(--ink-secondary);
  display: grid;
  place-items: center;
  cursor: pointer;
}

.icon-btn.danger-ic:hover { background: var(--danger-soft); color: var(--danger); }

.portal-main {
  width: 100%;
  max-width: 100%;
  margin: 0 auto;
  padding: 1.05rem 1.4rem 2.5rem;
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

/* Compact Indonesian Hero Banner */
.hero-compact {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-xl);
  overflow: hidden;
  box-shadow: var(--shadow-xs);
}

.hero-banner {
  position: relative;
  min-height: 11.6rem;
  display: flex;
  align-items: center;
  padding: 1.25rem 1.5rem;
  background: #022c22;
}

.hero-bg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center 35%;
}

.hero-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(95deg, rgba(2, 44, 34, 0.92) 0%, rgba(6, 95, 70, 0.78) 58%, rgba(15, 23, 42, 0.42) 100%);
}

.hero-copy {
  position: relative;
  z-index: 2;
  max-width: 40rem;
  color: #ffffff;
}

.hero-tag {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  padding: 0.18rem 0.56rem;
  border-radius: var(--r-full);
  background: rgba(255, 255, 255, 0.15);
  color: #a7f3d0;
  font-size: 0.68rem;
  font-weight: 700;
  margin-bottom: 0.45rem;
}

.hero-copy h1 {
  color: #ffffff;
  font-size: clamp(1.2rem, 2.5vw, 1.68rem);
  margin-bottom: 0.35rem;
}

.hero-copy p {
  font-size: 0.8rem;
  color: rgba(255, 255, 255, 0.86);
  margin-bottom: 0.75rem;
}

.hero-btns {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.hero-ghost-btn {
  background: rgba(255, 255, 255, 0.14);
  color: #ffffff;
  border-color: rgba(255, 255, 255, 0.3);
}

.hero-ghost-btn:hover { background: rgba(255, 255, 255, 0.24); }

.stats-strip {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  border-top: 1px solid var(--border);
  background: #ffffff;
}

.stats-strip > div {
  padding: 0.58rem 0.65rem;
  text-align: center;
  border-right: 1px solid var(--border);
}

.stats-strip > div:last-child { border-right: 0; }
.stats-strip strong { display: block; font-size: 1.05rem; font-weight: 800; color: var(--brand); line-height: 1.15; }
.stats-strip span { font-size: 0.67rem; color: var(--ink-muted); font-weight: 600; }

/* Smart Matching Strip */
.smart-block, .discover-block { display: flex; flex-direction: column; gap: 0.65rem; }

.sec-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.sec-title-row { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
.sec-title-row h2 { font-size: 1.02rem; }

.smart-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
  padding: 0.16rem 0.5rem;
  border-radius: var(--r-full);
  background: var(--accent-soft);
  color: var(--accent);
  font-size: 0.68rem;
  font-weight: 800;
}

.link-btn {
  border: 0;
  background: transparent;
  color: var(--brand);
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
}

/* Compact Discovery Toolbar */
.toolbar-compact {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-lg);
  padding: 0.65rem 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}

.search-row {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.search-box {
  flex: 1;
  position: relative;
  display: flex;
  align-items: center;
  min-width: 0;
}

.search-box svg {
  position: absolute;
  left: 0.7rem;
  color: var(--ink-muted);
}

.search-box input {
  width: 100%;
  padding: 0.48rem 0.7rem 0.48rem 2.05rem;
  border-radius: var(--r-md);
  border: 1.5px solid var(--border);
  background: var(--canvas);
  font-size: 0.82rem;
}

.search-box input:focus { outline: none; border-color: var(--brand); background: #ffffff; }

.mini-sel {
  width: auto;
  padding: 0.46rem 0.6rem;
  font-size: 0.78rem;
  flex-shrink: 0;
}

.view-switch {
  display: inline-flex;
  background: var(--surface-subtle);
  border-radius: var(--r-sm);
  padding: 2px;
  flex-shrink: 0;
}

.view-switch button {
  width: 30px;
  height: 28px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--ink-muted);
  display: grid;
  place-items: center;
  cursor: pointer;
}

.view-switch button.active { background: #ffffff; color: var(--brand); box-shadow: var(--shadow-xs); }

.chips-scroll {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  overflow-x: auto;
}

.c-chip {
  padding: 0.3rem 0.68rem;
  border-radius: var(--r-full);
  border: 1px solid var(--border);
  background: #ffffff;
  color: var(--ink-secondary);
  font-size: 0.74rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
}

.c-chip.active { background: var(--brand); border-color: var(--brand); color: #ffffff; }

.result-count {
  margin-left: auto;
  font-size: 0.72rem;
  color: var(--ink-muted);
  white-space: nowrap;
  padding-left: 0.4rem;
}

/* Responsive Compact Cards Grid */
.cards-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.8rem;
}

.empty-compact {
  background: var(--surface);
  border: 1px dashed var(--border-strong);
  border-radius: var(--r-lg);
  padding: 1.8rem 1rem;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
  color: var(--ink-muted);
}

.empty-compact strong { color: var(--ink); font-size: 0.9rem; }
.empty-compact p { font-size: 0.78rem; }
.full-span { grid-column: 1 / -1; }

/* Sub-pages */
.sub-page { display: flex; flex-direction: column; gap: 0.95rem; }

.page-head-compact {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.page-head-compact h1 { font-size: 1.3rem; }
.page-head-compact p { font-size: 0.78rem; color: var(--ink-secondary); }

.org-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.8rem;
}

.org-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-lg);
  padding: 0.95rem;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.org-top { display: flex; align-items: center; gap: 0.65rem; }
.org-av {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  color: #ffffff;
  font-weight: 800;
  font-size: 0.84rem;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}

.org-name-row { display: flex; align-items: center; gap: 0.25rem; }
.org-name-row h3 { font-size: 0.9rem; }
.v-ic { color: #059669; flex-shrink: 0; }
.org-tags { display: flex; align-items: center; gap: 0.4rem; margin-top: 0.15rem; font-size: 0.7rem; color: var(--ink-muted); }
.org-desc { font-size: 0.77rem; color: var(--ink-secondary); flex: 1; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

.org-foot {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
  padding-top: 0.55rem;
  border-top: 1px solid var(--border);
}

.org-mini-stats { display: flex; gap: 0.55rem; font-size: 0.7rem; color: var(--ink-secondary); }

/* Compact Portfolio */
.pf-banner {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-lg);
  padding: 0.95rem 1.1rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
}

.pf-user { display: flex; align-items: center; gap: 0.75rem; }
.pf-av {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: var(--brand);
  color: #ffffff;
  font-weight: 800;
  font-size: 1rem;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}

.pf-user h1 { font-size: 1.12rem; }
.pf-user p { font-size: 0.76rem; color: var(--ink-secondary); }

.pf-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; }
.pf-box {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-lg);
  padding: 0.9rem 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}
.pf-box h3 { font-size: 0.88rem; }

.pf-kpis { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.45rem; text-align: center; }
.pf-kpis > div { background: var(--canvas); border-radius: var(--r-sm); padding: 0.5rem; }
.pf-kpis strong { display: block; font-size: 1.18rem; color: var(--brand); }
.pf-kpis span { font-size: 0.67rem; color: var(--ink-muted); font-weight: 600; }

.goal-strip { background: var(--brand-soft); border-radius: var(--r-sm); padding: 0.55rem 0.7rem; }
.goal-lbl { display: flex; justify-content: space-between; font-size: 0.72rem; margin-bottom: 0.3rem; }
.goal-bar { height: 6px; border-radius: var(--r-full); background: rgba(6, 95, 70, 0.16); overflow: hidden; }
.goal-bar > div { height: 100%; background: var(--brand); border-radius: var(--r-full); }

.cat-list { display: flex; flex-direction: column; gap: 0.45rem; }
.cat-row { display: grid; grid-template-columns: 76px 1fr 30px; align-items: center; gap: 0.5rem; font-size: 0.73rem; }
.cat-track { height: 6px; border-radius: var(--r-full); background: var(--surface-subtle); overflow: hidden; }
.cat-track > div { height: 100%; border-radius: var(--r-full); }
.cat-row strong { text-align: right; }

.badges-row { display: flex; gap: 0.55rem; overflow-x: auto; }
.b-chip {
  flex: 1 0 180px;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-md);
  padding: 0.6rem 0.75rem;
  color: var(--brand);
}
.b-chip.locked { opacity: 0.5; color: var(--ink-muted); }
.b-chip strong { display: block; font-size: 0.78rem; color: var(--ink); }
.b-chip small { font-size: 0.68rem; color: var(--ink-muted); }

.pf-tabs { display: flex; gap: 0.35rem; border-bottom: 1px solid var(--border); padding-bottom: 0.45rem; overflow-x: auto; }
.pf-tabs button {
  padding: 0.38rem 0.75rem;
  border-radius: var(--r-sm);
  border: 0;
  background: transparent;
  color: var(--ink-secondary);
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
}
.pf-tabs button.active { background: var(--brand-soft); color: var(--brand); }

.ticket-list { display: flex; flex-direction: column; gap: 0.6rem; }
.tk-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-md);
  padding: 0.7rem;
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.tk-thumb { width: 84px; height: 66px; border-radius: var(--r-sm); object-fit: cover; flex-shrink: 0; cursor: pointer; }
.tk-info { flex: 1; min-width: 0; }
.tk-pills { display: flex; gap: 0.35rem; margin-bottom: 0.2rem; }
.tk-info h3 { font-size: 0.88rem; cursor: pointer; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tk-info p { font-size: 0.73rem; color: var(--ink-secondary); }

.checkin-inline {
  margin-top: 0.4rem;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  background: var(--accent-soft);
  border: 1px solid var(--accent-border);
  padding: 0.22rem 0.28rem 0.22rem 0.5rem;
  border-radius: var(--r-sm);
  color: #9a3412;
}
.checkin-inline input {
  width: 120px;
  border: 0;
  background: transparent;
  font-family: var(--font-mono);
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  outline: none;
}

.tk-btns { display: flex; gap: 0.35rem; flex-shrink: 0; }

.cert-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; }
.cert-tile {
  background: var(--surface);
  border: 1px solid var(--brand-border);
  border-radius: var(--r-md);
  padding: 0.85rem;
  display: flex;
  flex-direction: column;
  gap: 0.38rem;
}
.ct-head { display: flex; justify-content: space-between; align-items: center; }
.ct-head code { font-family: var(--font-mono); font-size: 0.68rem; font-weight: 700; color: var(--brand); }
.cert-tile h4 { font-size: 0.86rem; }
.cert-tile small { font-size: 0.72rem; color: var(--ink-secondary); }
.ct-btns { display: flex; gap: 0.38rem; margin-top: 0.25rem; }

/* Mobile Bottom Navigation (Hidden on Desktop) */
.mobile-bottom-nav { display: none; }

@media (max-width: 960px) {
  .cards-grid, .org-grid, .cert-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 768px) {
  .nav-desktop, .hide-mobile { display: none; }
  .portal-main {
    padding: 0.7rem 0.75rem calc(74px + env(safe-area-inset-bottom, 0px));
    gap: 0.85rem;
  }

  .hero-banner { min-height: 152px; padding: 0.95rem 1rem; }
  .hero-copy p { font-size: 0.75rem; margin-bottom: 0.6rem; }
  .stats-strip strong { font-size: 0.92rem; }
  .stats-strip span { font-size: 0.62rem; }

  .pf-grid-2, .org-grid, .cert-grid { grid-template-columns: 1fr; }

  .mobile-bottom-nav {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 220;
    height: calc(56px + env(safe-area-inset-bottom, 0px));
    padding-bottom: env(safe-area-inset-bottom, 0px);
    background: #ffffff;
    border-top: 1px solid var(--border);
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    box-shadow: 0 -2px 10px rgba(15, 23, 42, 0.06);
  }

  .mobile-bottom-nav button {
    border: 0;
    background: transparent;
    color: var(--ink-muted);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    font-size: 0.64rem;
    font-weight: 700;
    cursor: pointer;
  }

  .mobile-bottom-nav button.active {
    color: var(--brand);
  }
}

@media (max-width: 560px) {
  .hide-xs { display: none; }
  .cards-grid { grid-template-columns: 1fr; gap: 0.55rem; }
  .search-box input { font-size: 16px; padding-top: 0.42rem; padding-bottom: 0.42rem; }
  .mini-sel { font-size: 0.76rem; padding: 0.44rem 0.45rem; max-width: 112px; }
  .tk-card { flex-wrap: wrap; }
  .tk-btns { width: 100%; justify-content: flex-end; }
}
</style>
