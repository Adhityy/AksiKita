<script setup>
import { ref, watch } from 'vue'
import { X, Users, Building2, Sparkles, ArrowRight } from 'lucide-vue-next'
import { api, extractError } from '../services/api'
import { AREAS, CATEGORIES, SKILL_OPTIONS } from '../utils/format'

const props = defineProps({
  show: { type: Boolean, default: false },
  reason: { type: String, default: '' },
  initialTab: { type: String, default: 'login' }
})

const emit = defineEmits(['close', 'auth-success'])

const tab = ref(props.initialTab || 'login')
const loading = ref(false)
const error = ref('')

watch(
  () => [props.show, props.initialTab],
  ([visible, nextTab]) => {
    if (visible) {
      tab.value = nextTab || 'login'
      error.value = ''
    }
  },
  { immediate: true }
)

const loginEmail = ref('')
const loginPassword = ref('')

const volName = ref('')
const volEmail = ref('')
const volPassword = ref('')
const volCity = ref('Jakarta')
const volInterests = ref(['Lingkungan', 'Pendidikan'])
const volSkills = ref(['Koordinasi Lapangan', 'Dokumentasi'])

const orgPicName = ref('')
const orgEmail = ref('')
const orgPassword = ref('')
const orgName = ref('')
const orgCategory = ref('Lingkungan')
const orgCity = ref('Jakarta')
const orgLegalNumber = ref('')
const orgDescription = ref('')
const orgWebsite = ref('')

const toggleInterest = (val) => {
  const list = volInterests.value
  const idx = list.indexOf(val)
  if (idx >= 0) {
    if (list.length > 1) list.splice(idx, 1)
  } else {
    list.push(val)
  }
}

const toggleSkill = (val) => {
  const list = volSkills.value
  const idx = list.indexOf(val)
  if (idx >= 0) {
    if (list.length > 1) list.splice(idx, 1)
  } else {
    list.push(val)
  }
}

const submitLogin = async () => {
  error.value = ''
  loading.value = true
  try {
    const data = await api.login({
      email: loginEmail.value.trim(),
      password: loginPassword.value
    })
    emit('auth-success', data)
  } catch (err) {
    error.value = extractError(err, 'Email atau kata sandi salah.')
  } finally {
    loading.value = false
  }
}

const submitVolunteer = async () => {
  error.value = ''
  loading.value = true
  try {
    const data = await api.registerVolunteer({
      name: volName.value.trim(),
      email: volEmail.value.trim(),
      password: volPassword.value,
      city: volCity.value,
      interests: volInterests.value,
      skills: volSkills.value
    })
    emit('auth-success', data)
  } catch (err) {
    error.value = extractError(err, 'Gagal mendaftar akun relawan.')
  } finally {
    loading.value = false
  }
}

const submitOrganization = async () => {
  error.value = ''
  loading.value = true
  try {
    const data = await api.registerOrganization({
      name: orgPicName.value.trim(),
      email: orgEmail.value.trim(),
      password: orgPassword.value,
      orgName: orgName.value.trim(),
      category: orgCategory.value,
      city: orgCity.value,
      legalNumber: orgLegalNumber.value.trim(),
      description: orgDescription.value.trim(),
      website: orgWebsite.value.trim()
    })
    emit('auth-success', data)
  } catch (err) {
    error.value = extractError(err, 'Gagal mendaftarkan organisasi.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <transition name="fade">
    <div v-if="show" class="auth-backdrop" @click.self="$emit('close')">
      <div class="auth-card" role="dialog" aria-modal="true" aria-label="Masuk atau Daftar AksiKita">
        <div class="auth-top">
          <div class="brand-mini">
            <span class="b-ic"><Sparkles :size="15" /></span>
            <div>
              <h3>{{ tab === 'login' ? 'Masuk ke AksiKita' : (tab === 'volunteer' ? 'Daftar Jadi Relawan' : 'Daftarkan Organisasi') }}</h3>
              <p>{{ reason || 'Akses Portal Relawan, Workspace Organisasi, atau Admin.' }}</p>
            </div>
          </div>
          <button type="button" class="close-btn" @click="$emit('close')" aria-label="Tutup">
            <X :size="16" />
          </button>
        </div>

        <div class="mode-tabs">
          <button type="button" :class="{ active: tab === 'login' }" @click="tab = 'login'; error = ''">
            Masuk
          </button>
          <button type="button" :class="{ active: tab === 'volunteer' }" @click="tab = 'volunteer'; error = ''">
            <Users :size="13" /> Relawan
          </button>
          <button type="button" :class="{ active: tab === 'organization' }" @click="tab = 'organization'; error = ''">
            <Building2 :size="13" /> Organisasi
          </button>
        </div>

        <div class="auth-scroll">
          <!-- TAB 1: LOGIN -->
          <div v-if="tab === 'login'">
            <form @submit.prevent="submitLogin" class="form-stack">
              <div class="ak-field">
                <label class="ak-label">Email</label>
                <input v-model="loginEmail" type="email" class="ak-input" placeholder="nama@email.com" required />
              </div>
              <div class="ak-field">
                <label class="ak-label">Kata Sandi</label>
                <input v-model="loginPassword" type="password" class="ak-input" placeholder="••••••••" required />
              </div>

              <p v-if="error" class="err-box">{{ error }}</p>

              <button type="submit" class="ak-btn ak-btn-primary ak-btn-lg" :disabled="loading">
                {{ loading ? 'Memverifikasi...' : 'Masuk ke Akun' }}
                <ArrowRight :size="15" />
              </button>
            </form>

            <div class="auth-switch-hint">
              <span>Belum punya akun?</span>
              <button type="button" @click="tab = 'volunteer'; error = ''">Daftar Relawan</button>
              <span>·</span>
              <button type="button" @click="tab = 'organization'; error = ''">Daftar Organisasi</button>
            </div>
          </div>

          <!-- TAB 2: REGISTER VOLUNTEER -->
          <form v-else-if="tab === 'volunteer'" @submit.prevent="submitVolunteer" class="form-stack">
            <div class="two-col">
              <div class="ak-field">
                <label class="ak-label">Nama Lengkap</label>
                <input v-model="volName" type="text" class="ak-input" placeholder="Contoh: Rina Sari" required />
              </div>
              <div class="ak-field">
                <label class="ak-label">Domisili</label>
                <select v-model="volCity" class="ak-select">
                  <option v-for="a in AREAS" :key="a" :value="a">{{ a }}</option>
                </select>
              </div>
            </div>

            <div class="two-col">
              <div class="ak-field">
                <label class="ak-label">Email</label>
                <input v-model="volEmail" type="email" class="ak-input" placeholder="rina@email.com" required />
              </div>
              <div class="ak-field">
                <label class="ak-label">Kata Sandi</label>
                <input v-model="volPassword" type="password" minlength="6" class="ak-input" placeholder="Min. 6 karakter" required />
              </div>
            </div>

            <div class="ak-field">
              <label class="ak-label">Minat Isu Sosial <small class="hint-inline">(pilih minimal 1)</small></label>
              <div class="chip-wrap">
                <button
                  v-for="c in CATEGORIES"
                  :key="c"
                  type="button"
                  class="chip-btn"
                  :class="{ selected: volInterests.includes(c) }"
                  :aria-pressed="volInterests.includes(c)"
                  @click="toggleInterest(c)"
                >
                  <span>{{ volInterests.includes(c) ? '✓ ' : '+ ' }}{{ c }}</span>
                </button>
              </div>
            </div>

            <div class="ak-field">
              <label class="ak-label">Keahlian <small class="hint-inline">(pilih minimal 1)</small></label>
              <div class="chip-wrap">
                <button
                  v-for="s in SKILL_OPTIONS"
                  :key="s"
                  type="button"
                  class="chip-btn"
                  :class="{ selected: volSkills.includes(s) }"
                  :aria-pressed="volSkills.includes(s)"
                  @click="toggleSkill(s)"
                >
                  <span>{{ volSkills.includes(s) ? '✓ ' : '+ ' }}{{ s }}</span>
                </button>
              </div>
            </div>

            <p v-if="error" class="err-box">{{ error }}</p>

            <button type="submit" class="ak-btn ak-btn-primary ak-btn-lg" :disabled="loading">
              {{ loading ? 'Membuat Akun...' : 'Buat Akun Relawan' }}
              <ArrowRight :size="15" />
            </button>
          </form>

          <!-- TAB 3: REGISTER ORGANIZATION -->
          <form v-else @submit.prevent="submitOrganization" class="form-stack">
            <div class="two-col">
              <div class="ak-field">
                <label class="ak-label">Nama Organisasi / Komunitas</label>
                <input v-model="orgName" type="text" class="ak-input" placeholder="Muda Peduli Ciliwung" required />
              </div>
              <div class="ak-field">
                <label class="ak-label">No. Legalitas / SK</label>
                <input v-model="orgLegalNumber" type="text" class="ak-input" placeholder="AHU / SK Komunitas" required />
              </div>
            </div>

            <div class="two-col">
              <div class="ak-field">
                <label class="ak-label">Fokus Isu</label>
                <select v-model="orgCategory" class="ak-select">
                  <option v-for="c in CATEGORIES" :key="c" :value="c">{{ c }}</option>
                </select>
              </div>
              <div class="ak-field">
                <label class="ak-label">Wilayah</label>
                <select v-model="orgCity" class="ak-select">
                  <option v-for="a in AREAS" :key="a" :value="a">{{ a }}</option>
                </select>
              </div>
            </div>

            <div class="two-col">
              <div class="ak-field">
                <label class="ak-label">Nama Koordinator (PIC)</label>
                <input v-model="orgPicName" type="text" class="ak-input" placeholder="Nama PIC" required />
              </div>
              <div class="ak-field">
                <label class="ak-label">Email Organisasi</label>
                <input v-model="orgEmail" type="email" class="ak-input" placeholder="halo@komunitas.id" required />
              </div>
            </div>

            <div class="two-col">
              <div class="ak-field">
                <label class="ak-label">Kata Sandi</label>
                <input v-model="orgPassword" type="password" minlength="6" class="ak-input" placeholder="Min. 6 karakter" required />
              </div>
              <div class="ak-field">
                <label class="ak-label">Website / IG (Opsional)</label>
                <input v-model="orgWebsite" type="text" class="ak-input" placeholder="https://..." />
              </div>
            </div>

            <div class="ak-field">
              <label class="ak-label">Deskripsi Singkat Komunitas</label>
              <textarea v-model="orgDescription" class="ak-textarea" rows="2" placeholder="Fokus gerakan komunitas..." required></textarea>
            </div>

            <p v-if="error" class="err-box">{{ error }}</p>

            <button type="submit" class="ak-btn ak-btn-primary ak-btn-lg" :disabled="loading">
              {{ loading ? 'Mengirim...' : 'Ajukan Verifikasi Organisasi' }}
              <ArrowRight :size="15" />
            </button>
          </form>
        </div>
      </div>
    </div>
  </transition>
</template>

<style scoped>
.auth-backdrop {
  position: fixed;
  inset: 0;
  z-index: 400;
  background: rgba(15, 23, 42, 0.58);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0.75rem;
}

.auth-card {
  width: 100%;
  max-width: 31rem;
  max-height: 90vh;
  background: var(--surface);
  border-radius: var(--r-xl);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow-lg);
  animation: popIn 160ms ease-out;
}

.auth-top {
  padding: 1rem 1.15rem 0.75rem;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
}

.brand-mini { display: flex; align-items: flex-start; gap: 0.6rem; }
.b-ic {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  background: var(--brand);
  color: #ffffff;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  margin-top: 2px;
}

.auth-top h3 { font-size: 1.1rem; }
.auth-top p { font-size: 0.75rem; color: var(--ink-secondary); margin-top: 0.1rem; }

.close-btn {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  border: 1px solid var(--border);
  background: var(--canvas);
  color: var(--ink-secondary);
  display: grid;
  place-items: center;
  cursor: pointer;
  flex-shrink: 0;
}

.mode-tabs {
  margin: 0 1.15rem 0.75rem;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.25rem;
  background: var(--surface-subtle);
  padding: 0.22rem;
  border-radius: var(--r-md);
}

.mode-tabs button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0.42rem;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--ink-secondary);
  font-size: 0.77rem;
  font-weight: 700;
  cursor: pointer;
}

.mode-tabs button.active { background: #ffffff; color: var(--brand); box-shadow: var(--shadow-xs); }

.auth-scroll {
  padding: 0 1.15rem 1.2rem;
  overflow-y: auto;
}

.form-stack { display: flex; flex-direction: column; gap: 0.68rem; }
.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; }

.hint-inline { font-weight: 500; color: var(--ink-muted); font-size: 0.68rem; }
.chip-wrap { display: flex; flex-wrap: wrap; gap: 0.36rem; }
.chip-btn {
  padding: 0.32rem 0.65rem;
  border-radius: var(--r-full);
  border: 1.5px solid var(--border-strong);
  background: #ffffff;
  color: var(--ink-secondary);
  font-size: 0.73rem;
  font-weight: 600;
  cursor: pointer;
  user-select: none;
  transition: all 120ms ease;
}
.chip-btn:hover { border-color: var(--brand); color: var(--brand); }
.chip-btn.selected { background: var(--brand); border-color: var(--brand); color: #ffffff; }

.err-box {
  padding: 0.52rem 0.72rem;
  border-radius: var(--r-md);
  background: var(--danger-soft);
  color: #991b1b;
  font-size: 0.76rem;
  font-weight: 600;
}

.auth-switch-hint {
  margin-top: 0.9rem;
  padding-top: 0.8rem;
  border-top: 1px solid var(--border);
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.76rem;
  color: var(--ink-secondary);
}

.auth-switch-hint button {
  border: 0;
  background: transparent;
  color: var(--brand);
  font-weight: 700;
  font-size: 0.76rem;
  cursor: pointer;
}

@media (max-width: 680px) {
  .auth-backdrop {
    align-items: flex-end;
    padding: 0;
  }
  .auth-card {
    max-width: none;
    max-height: 92dvh;
    border-radius: 18px 18px 0 0;
    animation: sheetUp 180ms ease-out;
  }
  .auth-scroll {
    padding-bottom: calc(1.1rem + env(safe-area-inset-bottom, 0px));
  }
  .two-col { grid-template-columns: 1fr; }
}
</style>
