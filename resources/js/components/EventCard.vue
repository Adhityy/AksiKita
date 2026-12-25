<script setup>
import { computed } from 'vue'
import {
  MapPin, Calendar, Clock, Bookmark, Sparkles,
  BadgeCheck, Star, CheckCircle2
} from 'lucide-vue-next'
import { categoryMeta, formatDateId } from '../utils/format'

const props = defineProps({
  event: { type: Object, required: true },
  showMatch: { type: Boolean, default: false }
})

const emit = defineEmits(['select', 'toggle-save'])

const cat = computed(() => categoryMeta(props.event.category))
const fillPct = computed(() => {
  if (!props.event.totalSlots) return 0
  return Math.min(100, Math.round((props.event.filledSlots / props.event.totalSlots) * 100))
})
const isFull = computed(() => props.event.slots <= 0)
const isCompleted = computed(() => props.event.status === 'completed')
</script>

<template>
  <article class="ev-card" @click="emit('select', event)">
    <div class="ev-media">
      <img
        :src="event.image"
        :alt="event.title"
        loading="lazy"
        decoding="async"
        width="480"
        height="300"
      />
      <span class="cat-tag ak-pill" :class="cat.pill">{{ event.category }}</span>

      <span v-if="showMatch && event.matchScore >= 40" class="match-chip">
        <Sparkles :size="11" /> {{ event.matchScore }}%
      </span>

      <button
        type="button"
        class="save-btn"
        :class="{ saved: event.saved }"
        :title="event.saved ? 'Hapus dari tersimpan' : 'Simpan kegiatan'"
        @click.stop="emit('toggle-save', event)"
      >
        <Bookmark :size="14" :fill="event.saved ? 'currentColor' : 'none'" />
      </button>
    </div>

    <div class="ev-body">
      <div class="org-row">
        <span class="org-dot" :style="{ background: event.organization?.logoColor || '#065f46' }"></span>
        <span class="org-name">{{ event.organizer }}</span>
        <BadgeCheck v-if="event.organization?.verified" :size="13" class="verified-ic" />
        <span v-if="event.averageRating" class="rating-inline">
          <Star :size="11" fill="currentColor" /> {{ event.averageRating }}
        </span>
      </div>

      <h3 class="ev-title">{{ event.title }}</h3>

      <div class="ev-meta">
        <span><Calendar :size="12" /> {{ formatDateId(event.date, true) }}</span>
        <span><MapPin :size="12" /> {{ event.area }}</span>
        <span><Clock :size="12" /> {{ event.hours }}j</span>
      </div>

      <div class="ev-bottom">
        <div class="quota-wrap">
          <div class="quota-text">
            <span v-if="isCompleted" class="div-count">Kegiatan Selesai</span>
            <span v-else-if="isFull" class="quota-full">Penuh</span>
            <span v-else>Sisa <strong>{{ event.slots }}</strong>/{{ event.totalSlots }} slot</span>
            <span class="div-count">{{ event.roles?.length || 1 }} shift</span>
          </div>
          <div class="quota-bar">
            <div class="quota-fill" :style="{ width: fillPct + '%', background: isFull ? '#dc2626' : cat.color }"></div>
          </div>
        </div>

        <span v-if="event.registered" class="reg-pill" :class="{ done: event.regStatus === 'completed' }">
          <CheckCircle2 :size="12" />
          {{ event.regStatus === 'completed' ? 'Sertifikat' : (event.regStatus === 'checked_in' ? 'Check-In' : 'Terdaftar') }}
        </span>
      </div>
    </div>
  </article>
</template>

<style scoped>
.ev-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--r-lg);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  cursor: pointer;
  transition: border-color 140ms ease, box-shadow 140ms ease;
  contain: content;
}

.ev-card:hover {
  box-shadow: var(--shadow-sm);
  border-color: var(--brand);
}

.ev-media {
  position: relative;
  height: 9.2rem;
  overflow: hidden;
  background: var(--surface-muted);
  flex-shrink: 0;
}

.ev-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cat-tag {
  position: absolute;
  top: 0.5rem;
  left: 0.5rem;
  z-index: 2;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.14);
}

.match-chip {
  position: absolute;
  bottom: 0.45rem;
  left: 0.5rem;
  z-index: 2;
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  padding: 0.15rem 0.46rem;
  border-radius: var(--r-full);
  background: var(--accent);
  color: #ffffff;
  font-size: 0.66rem;
  font-weight: 800;
}

.save-btn {
  position: absolute;
  top: 0.45rem;
  right: 0.45rem;
  z-index: 2;
  width: 1.85rem;
  height: 1.85rem;
  border-radius: 50%;
  border: 0;
  background: rgba(255, 255, 255, 0.92);
  color: var(--ink-secondary);
  display: grid;
  place-items: center;
  cursor: pointer;
}

.save-btn.saved { background: var(--accent); color: #ffffff; }

.ev-body {
  padding: 0.72rem 0.82rem 0.78rem;
  display: flex;
  flex-direction: column;
  flex: 1;
  gap: 0.36rem;
  min-width: 0;
}

.org-row {
  display: flex;
  align-items: center;
  gap: 0.32rem;
  font-size: 0.7rem;
  color: var(--ink-secondary);
  font-weight: 600;
}

.org-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
}

.org-name {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.verified-ic { color: #059669; flex-shrink: 0; }

.rating-inline {
  margin-left: auto;
  display: inline-flex;
  align-items: center;
  gap: 2px;
  color: #d97706;
  font-weight: 700;
  flex-shrink: 0;
}

.ev-title {
  font-size: 0.92rem;
  font-weight: 800;
  line-height: 1.28;
  color: var(--ink);
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.ev-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.55rem;
  font-size: 0.72rem;
  color: var(--ink-muted);
}

.ev-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
}

.ev-bottom {
  margin-top: auto;
  padding-top: 0.38rem;
  display: flex;
  align-items: flex-end;
  gap: 0.5rem;
}

.quota-wrap { flex: 1; min-width: 0; }

.quota-text {
  display: flex;
  justify-content: space-between;
  font-size: 0.69rem;
  color: var(--ink-secondary);
  margin-bottom: 0.22rem;
}

.quota-full { color: var(--danger); font-weight: 700; }
.div-count { color: var(--ink-muted); }

.quota-bar {
  height: 4px;
  border-radius: var(--r-full);
  background: var(--surface-muted);
  overflow: hidden;
}

.quota-fill {
  height: 100%;
  border-radius: var(--r-full);
}

.reg-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
  padding: 0.16rem 0.48rem;
  border-radius: var(--r-full);
  font-size: 0.66rem;
  font-weight: 700;
  background: #eff6ff;
  color: #1d4ed8;
  flex-shrink: 0;
}

.reg-pill.done {
  background: #d1fae5;
  color: #065f46;
}

/* Mobile Compact Horizontal Card Layout (fits 3+ items on one phone screen!) */
@media (max-width: 560px) {
  .ev-card {
    flex-direction: row;
    align-items: stretch;
    border-radius: var(--r-md);
  }

  .ev-media {
    width: 112px;
    height: auto;
    min-height: 114px;
  }

  .cat-tag {
    top: 0.35rem;
    left: 0.35rem;
    font-size: 0.6rem;
    padding: 0.12rem 0.4rem;
  }

  .save-btn {
    width: 24px;
    height: 24px;
    top: 0.35rem;
    right: 0.35rem;
  }

  .ev-body {
    padding: 0.6rem 0.7rem;
    gap: 0.26rem;
  }

  .ev-title {
    font-size: 0.86rem;
  }

  .ev-meta {
    gap: 0.45rem;
    font-size: 0.69rem;
  }
}
</style>
