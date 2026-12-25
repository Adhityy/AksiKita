<script setup>
import { ref, watch } from 'vue'
import { X, Save } from 'lucide-vue-next'
import { AREAS, CATEGORIES, SKILL_OPTIONS } from '../utils/format'

const props = defineProps({
  show: { type: Boolean, default: false },
  user: { type: Object, default: null },
  saving: { type: Boolean, default: false }
})

const emit = defineEmits(['close', 'save'])

const form = ref({
  name: '',
  email: '',
  city: 'Jakarta',
  bio: '',
  role: 'Relawan Aktif',
  monthlyGoal: 20,
  interests: [],
  skills: [],
  notifications: true
})

watch(
  () => [props.show, props.user],
  ([visible, u]) => {
    if (visible && u) {
      form.value = {
        name: u.name || '',
        email: u.email || '',
        city: u.city || 'Jakarta',
        bio: u.bio || '',
        role: u.role || 'Relawan Aktif',
        monthlyGoal: u.monthlyGoal || 20,
        interests: [...(u.interests || [])],
        skills: [...(u.skills || [])],
        notifications: u.notifications !== false
      }
    }
  },
  { immediate: true }
)

const toggle = (key, val) => {
  const arr = form.value[key]
  const i = arr.indexOf(val)
  if (i >= 0) arr.splice(i, 1)
  else arr.push(val)
}

const submit = () => emit('save', { ...form.value })
</script>

<template>
  <transition name="fade">
    <div v-if="show" class="mask" @click.self="$emit('close')">
      <div class="dialog" role="dialog" aria-modal="true">
        <div class="head">
          <div>
            <h3>Profil & Smart Matching</h3>
            <p>Minat & keahlian menyesuaikan rekomendasi kegiatan.</p>
          </div>
          <button type="button" class="x-btn" @click="$emit('close')"><X :size="16" /></button>
        </div>

        <form @submit.prevent="submit" class="body">
          <div class="grid-2">
            <div class="ak-field">
              <label class="ak-label">Nama Lengkap</label>
              <input v-model="form.name" type="text" class="ak-input" required />
            </div>
            <div class="ak-field">
              <label class="ak-label">Email</label>
              <input v-model="form.email" type="email" class="ak-input" required />
            </div>
          </div>

          <div class="grid-2">
            <div class="ak-field">
              <label class="ak-label">Domisili</label>
              <select v-model="form.city" class="ak-select">
                <option v-for="a in AREAS" :key="a" :value="a">{{ a }}</option>
              </select>
            </div>
            <div class="ak-field">
              <label class="ak-label">Target Bulanan: {{ form.monthlyGoal }} jam</label>
              <input v-model.number="form.monthlyGoal" type="range" min="4" max="60" step="2" class="range-in" />
            </div>
          </div>

          <div class="ak-field">
            <label class="ak-label">Bio Singkat</label>
            <textarea v-model="form.bio" class="ak-textarea" rows="2" placeholder="Ceritakan minat sosialmu..."></textarea>
          </div>

          <div v-if="user?.accountType === 'volunteer'" class="ak-field">
            <label class="ak-label">Minat Kategori Isu</label>
            <div class="chips">
              <button
                v-for="c in CATEGORIES"
                :key="c"
                type="button"
                class="chip"
                :class="{ on: form.interests.includes(c) }"
                :aria-pressed="form.interests.includes(c)"
                @click="toggle('interests', c)"
              >
                {{ form.interests.includes(c) ? '✓ ' : '+ ' }}{{ c }}
              </button>
            </div>
          </div>

          <div v-if="user?.accountType === 'volunteer'" class="ak-field">
            <label class="ak-label">Keahlian Relawan</label>
            <div class="chips">
              <button
                v-for="s in SKILL_OPTIONS"
                :key="s"
                type="button"
                class="chip"
                :class="{ on: form.skills.includes(s) }"
                :aria-pressed="form.skills.includes(s)"
                @click="toggle('skills', s)"
              >
                {{ form.skills.includes(s) ? '✓ ' : '+ ' }}{{ s }}
              </button>
            </div>
          </div>

          <div class="foot">
            <button type="button" class="ak-btn ak-btn-ghost" @click="$emit('close')">Batal</button>
            <button type="submit" class="ak-btn ak-btn-primary" :disabled="saving">
              <Save :size="14" /> {{ saving ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </transition>
</template>

<style scoped>
.mask { position: fixed; inset: 0; z-index: 410; background: rgba(15, 23, 42, 0.56); display: flex; align-items: center; justify-content: center; padding: 0.75rem; }
.dialog { width: 100%; max-width: 32rem; max-height: 90vh; background: var(--surface); border-radius: var(--r-xl); overflow: hidden; display: flex; flex-direction: column; box-shadow: var(--shadow-lg); animation: popIn 150ms ease-out; }
.head { padding: 0.9rem 1.1rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; }
.head h3 { font-size: 1rem; }
.head p { font-size: 0.73rem; color: var(--ink-muted); }
.x-btn { width: 30px; height: 30px; border-radius: 50%; border: 1px solid var(--border); background: var(--canvas); cursor: pointer; display: grid; place-items: center; }
.body { padding: 0.95rem 1.1rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.7rem; }
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; }
.range-in { width: 100%; accent-color: var(--brand); margin-top: 0.35rem; }
.chips { display: flex; flex-wrap: wrap; gap: 0.32rem; }
.chip { padding: 0.32rem 0.65rem; border-radius: var(--r-full); border: 1.5px solid var(--border-strong); background: #fff; color: var(--ink-secondary); font-size: 0.73rem; font-weight: 600; cursor: pointer; user-select: none; transition: all 120ms ease; }
.chip:hover { border-color: var(--brand); color: var(--brand); }
.chip.on { background: var(--brand); border-color: var(--brand); color: #fff; }
.foot { display: flex; justify-content: flex-end; gap: 0.5rem; padding-top: 0.65rem; border-top: 1px solid var(--border); }

@media (max-width: 640px) {
  .mask { align-items: flex-end; padding: 0; }
  .dialog { max-width: none; max-height: 92dvh; border-radius: 18px 18px 0 0; animation: sheetUp 170ms ease-out; }
  .body { padding-bottom: calc(1rem + env(safe-area-inset-bottom, 0px)); }
  .grid-2 { grid-template-columns: 1fr; }
}
</style>
