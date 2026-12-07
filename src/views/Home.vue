<script setup>
import { ref, computed, onMounted, watch, nextTick, onUnmounted } from "vue";
import { RouterLink, useRoute, useRouter } from "vue-router";
import PetitionModal from "@/components/PetitionModal.vue";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

const route = useRoute();
const router = useRouter();
const showPetitionModal = ref(false);

watch(() => route.name, (name) => {
  if (name === 'Service') {
    showPetitionModal.value = true;
  }
}, { immediate: true });

watch(showPetitionModal, (val) => {
  if (!val && route.name === 'Service') {
    router.push({ name: 'Home' });
  }
});
const activeTab = ref('intro');

const scheduleEvents = ref([]);
const scheduleTypes = ref([]);
const weekOffset = ref(0);

const googleFormBaseUrl = "https://docs.google.com/forms/d/e/1FAIpQLSdjxtlIlumA2pIiVpSm_ItW6ebaRhVBcZvj6PpaPUPWOTQGzg/viewform";

function getTypeColor(typeName) {
  const t = scheduleTypes.value.find(t => t.name === typeName);
  return t?.color || '#28c8c8';
}

function buildVolunteerUrl(event) {
  const eventText = `我要參加 ${event.date} ${event.time} ${event.location} ${event.type}`;
  const params = new URLSearchParams({
    "usp": "pp_url",
    "entry.1683067847": "其他事項",
    "entry.1608282544": eventText,
    "entry.8069441": "no",
    "entry.329095753": "no",
    "entry.878731854": String(event.lng || "no"),
    "entry.158869420": String(event.lat || "no"),
    "entry.1072963415": "no",
  });
  return `${googleFormBaseUrl}?${params.toString()}`;
}

function isEventFuture(event) {
  const now = new Date();
  const utc = now.getTime() + now.getTimezoneOffset() * 60000;
  const gmt8 = new Date(utc + 8 * 3600000);
  const nowStr = `${gmt8.getFullYear()}-${String(gmt8.getMonth() + 1).padStart(2, '0')}-${String(gmt8.getDate()).padStart(2, '0')} ${String(gmt8.getHours()).padStart(2, '0')}:${String(gmt8.getMinutes()).padStart(2, '0')}`;
  const eventStr = `${event.date} ${event.time}`;
  return eventStr >= nowStr;
}

function formatLocalDate(d) {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function getMonday(date) {
  const d = new Date(date);
  const day = d.getDay();
  const diff = d.getDate() - day + (day === 0 ? -6 : 1);
  d.setDate(diff);
  d.setHours(0, 0, 0, 0);
  return d;
}

const weekDays = computed(() => {
  const today = new Date();
  const todayStr = formatLocalDate(today);
  const monday = getMonday(today);
  monday.setDate(monday.getDate() + weekOffset.value * 7);
  const days = [];
  const dayNames = ['一', '二', '三', '四', '五', '六', '日'];
  for (let i = 0; i < 7; i++) {
    const d = new Date(monday);
    d.setDate(monday.getDate() + i);
    const dateStr = formatLocalDate(d);
    const isToday = dateStr === todayStr;
    days.push({
      date: dateStr,
      dayName: dayNames[i],
      dayNum: d.getDate(),
      month: d.getMonth() + 1,
      isToday,
      events: scheduleEvents.value.filter(e => e.date === dateStr),
    });
  }
  return days;
});

const weekLabel = computed(() => {
  if (weekDays.value.length === 0) return '';
  const first = weekDays.value[0];
  const last = weekDays.value[6];
  return `${first.month}/${first.dayNum} - ${last.month}/${last.dayNum}`;
});

const hasEvents = computed(() => weekDays.value.some(d => d.events.length > 0));

const copyStatus = ref('');
function copyWeekText() {
  const dayNames = ['一', '二', '三', '四', '五', '六', '日'];
  const lines = [];
  const first = weekDays.value[0];
  const last = weekDays.value[6];
  lines.push('北中西區台南議員候選人 江明宗');
  lines.push(`📅 行程 ${first.month}/${first.dayNum} - ${last.month}/${last.dayNum}`);
  lines.push('歡迎一起參與！');
  lines.push('');
  weekDays.value.forEach((day, i) => {
    if (day.events.length === 0) return;
    lines.push(`【${day.month}/${day.dayNum}（${dayNames[i]}）】`);
    day.events.forEach(event => {
      const time = event.end_time ? `${event.time}-${event.end_time}` : event.time;
      let line = `${time} ${event.location}（${event.type}）`;
      if (event.lat && event.lng) {
        line += `\nhttps://maps.google.com/maps?q=${event.lat},${event.lng}`;
      }
      lines.push(line);
    });
    lines.push('');
  });
  if (lines.length <= 2) {
    lines.push('本週無行程');
  }
  navigator.clipboard.writeText(lines.join('\n').trim()).then(() => {
    copyStatus.value = '已複製';
    setTimeout(() => { copyStatus.value = ''; }, 2000);
  });
}

function downloadWeekIcs() {
  const events = weekDays.value.flatMap(d => d.events);
  if (events.length === 0) return;
  const pad = (n) => String(n).padStart(2, '0');
  const toIcsDate = (dateStr, timeStr) => {
    const [y, m, d] = dateStr.split('-');
    const [h, min] = timeStr.split(':');
    return `${y}${pad(m)}${pad(d)}T${pad(h)}${pad(min)}00`;
  };
  const lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//江明宗//行程//ZH', 'CALSCALE:GREGORIAN'];
  events.forEach(event => {
    const dtStart = toIcsDate(event.date, event.time);
    const dtEnd = event.end_time
      ? toIcsDate(event.date, event.end_time)
      : toIcsDate(event.date, `${pad(parseInt(event.time.split(':')[0]) + 1)}:${event.time.split(':')[1]}`);
    const geo = (event.lat && event.lng) ? `https://maps.google.com/maps?q=${event.lat},${event.lng}` : '';
    lines.push('BEGIN:VEVENT');
    lines.push(`DTSTART;TZID=Asia/Taipei:${dtStart}`);
    lines.push(`DTEND;TZID=Asia/Taipei:${dtEnd}`);
    lines.push(`SUMMARY:${event.location}（${event.type}）- 江明宗`);
    if (geo) lines.push(`LOCATION:${event.location}\\n${geo}`);
    else lines.push(`LOCATION:${event.location}`);
    if (geo) lines.push(`URL:${geo}`);
    lines.push(`UID:${event.date}-${event.time}-${event.location}@tainan.olc.tw`);
    lines.push('END:VEVENT');
  });
  lines.push('END:VCALENDAR');
  const blob = new Blob([lines.join('\r\n')], { type: 'text/calendar;charset=utf-8' });
  const first = weekDays.value[0];
  const last = weekDays.value[6];
  const filename = `江明宗行程_${first.month}${pad(first.dayNum)}-${last.month}${pad(last.dayNum)}.ics`;
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = filename;
  a.click();
  URL.revokeObjectURL(a.href);
}

const scheduleMapContainer = ref(null);
let scheduleMap = null;
let scheduleMarkers = [];
let markerByIndex = {};
const highlightedEventIndex = ref(null);

const weekEvents = computed(() => {
  return weekDays.value.flatMap(d => d.events);
});

const eventIndexMap = computed(() => {
  const map = new Map();
  let idx = 1;
  weekDays.value.forEach(d => {
    d.events.forEach(event => {
      map.set(event, idx++);
    });
  });
  return map;
});

function updateScheduleMap() {
  if (!scheduleMap) return;

  scheduleMarkers.forEach(m => scheduleMap.removeLayer(m));
  scheduleMarkers = [];
  markerByIndex = {};

  const events = weekEvents.value.filter(e => e.lng && e.lat);
  if (events.length === 0) return;

  const eventsWithIndex = events.map(event => ({
    event,
    index: eventIndexMap.value.get(event),
  }));

  const grouped = {};
  eventsWithIndex.forEach(({ event, index }) => {
    const key = `${event.lat.toFixed(5)},${event.lng.toFixed(5)}`;
    if (!grouped[key]) grouped[key] = [];
    grouped[key].push({ event, index });
  });

  const bounds = [];
  Object.values(grouped).forEach(group => {
    const first = group[0];
    const circles = group.map(({ event, index }) => {
      const c = getTypeColor(event.type);
      return `<div style="width:24px;height:24px;line-height:24px;text-align:center;background:${c};color:#fff;font-weight:700;font-size:12px;border-radius:50%;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.3)">${index}</div>`;
    }).join('');
    const totalWidth = group.length * 24 + (group.length - 1) * 2;

    const marker = L.marker([first.event.lat, first.event.lng], {
      icon: L.divIcon({
        className: 'schedule-marker',
        html: `<div style="display:flex;gap:2px">${circles}</div>`,
        iconSize: [totalWidth, 24],
        iconAnchor: [totalWidth / 2, 12],
      }),
    }).addTo(scheduleMap);

    const popupItems = group.map(({ event, index }) => {
      const c = getTypeColor(event.type);
      const volunteerUrl = buildVolunteerUrl(event);
      const joinBtn = isEventFuture(event)
        ? `<a href="${volunteerUrl}" target="_blank" rel="noopener"
             style="display:inline-flex;align-items:center;padding:4px 14px;background:#28c8c8;color:#fff;text-decoration:none;border-radius:12px;font-size:12px;font-weight:600">我要參加</a>`
        : '';
      const navUrl = `https://www.google.com/maps/dir/?api=1&destination=${event.lat},${event.lng}`;
      return `
        <div style="text-align:center;padding:6px 4px;border-bottom:1px solid #eee">
          <div style="display:inline-block;width:20px;height:20px;line-height:20px;text-align:center;background:${c};color:#fff;border-radius:50%;font-size:11px;font-weight:700;margin-bottom:4px">${index}</div>
          <div style="font-weight:700;font-size:14px;margin-bottom:2px">${event.location}</div>
          <div style="font-size:13px;color:#666">${event.date} ${event.time}${event.end_time ? ' - ' + event.end_time : ''}</div>
          <div style="display:inline-block;font-size:11px;padding:1px 8px;border-radius:4px;background:${c}20;color:${c};font-weight:600;margin:4px 0">${event.type}</div>
          <div style="margin-top:4px;display:flex;gap:6px;justify-content:center">
            <a href="${navUrl}" target="_blank" rel="noopener"
               style="display:inline-flex;align-items:center;gap:4px;padding:4px 14px;background:#4285F4;color:#fff;text-decoration:none;border-radius:12px;font-size:12px;font-weight:600">📍 導航</a>
            ${joinBtn}
          </div>
        </div>`;
    }).join('');

    const popupHtml = `<div style="max-height:250px;overflow-y:auto">${popupItems}</div>`;
    marker.bindPopup(popupHtml, { closeButton: false, maxWidth: 280 });
    marker.on('click', () => {
      const idx = group[0].index;
      highlightedEventIndex.value = idx;
      nextTick(() => {
        const el = document.querySelector(`.event-card[data-event-index="${idx}"]`);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    });
    group.forEach(({ index }) => { markerByIndex[index] = marker; });
    scheduleMarkers.push(marker);
    bounds.push([first.event.lat, first.event.lng]);
  });

  if (bounds.length > 0) {
    scheduleMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
  }
}

function initScheduleMap() {
  if (!scheduleMapContainer.value || scheduleMap) return;

  scheduleMap = L.map(scheduleMapContainer.value, {
    center: [23.004582, 120.198],
    zoom: 14,
    zoomControl: true,
    scrollWheelZoom: false,
  });

  L.tileLayer("https://wmts.nlsc.gov.tw/wmts/EMAP/default/GoogleMapsCompatible/{z}/{y}/{x}", {
    attribution: '<a href="https://maps.nlsc.gov.tw/" target="_blank">國土測繪圖資服務雲</a>',
    maxZoom: 20,
  }).addTo(scheduleMap);

  updateScheduleMap();
}

function highlightEvent(event) {
  const idx = eventIndexMap.value.get(event);
  highlightedEventIndex.value = idx;
  const marker = markerByIndex[idx];
  if (marker && scheduleMap) {
    scheduleMap.setView(marker.getLatLng(), scheduleMap.getZoom(), { animate: true });
    marker.openPopup();
    if (scheduleMapContainer.value) {
      scheduleMapContainer.value.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }
}

watch([weekEvents, scheduleTypes], async () => {
  if (scheduleMap) {
    updateScheduleMap();
  } else {
    await nextTick();
    initScheduleMap();
  }
});

onMounted(async () => {
  // Schedule fetch disabled after election - no new events
  // try {
  //   const [schedRes, typesRes] = await Promise.all([
  //     fetch('/json/schedule.json'),
  //     fetch('/json/schedule_types.json'),
  //   ]);
  //   if (schedRes.ok) {
  //     scheduleEvents.value = await schedRes.json();
  //   }
  //   if (typesRes.ok) {
  //     scheduleTypes.value = await typesRes.json();
  //   }
  // } catch {
  //   // silent fail
  // }
});

onUnmounted(() => {
  if (scheduleMap) {
    scheduleMap.remove();
    scheduleMap = null;
  }
});
</script>

<template>
  <main class="home-page">
    <!-- Hero Section -->
    <section class="hero-section">
      <div class="hero-content">
        <div class="hero-photo">
          <img src="@/assets/images/kiang.png" alt="江明宗" />
          <span class="candidate-number-badge">2</span>
        </div>
        <div class="hero-text">
          <!-- Tab switcher -->
          <div class="hero-tabs">
            <button :class="['hero-tab', { active: activeTab === 'intro' }]" @click="activeTab = 'intro'">關於 2號 江明宗</button>
            <!-- <RouterLink :to="{ name: 'Donate' }" class="hero-tab" style="text-decoration: none;">
              政治獻金
              <span class="tab-badge">NEW</span>
            </RouterLink> -->
          </div>

          <!-- Tab: Intro -->
          <div v-show="activeTab === 'intro'" class="hero-tab-panel">
            <div class="candidate-name">
              <h1><span class="name-number-badge">2</span> 江明宗</h1>
              <span class="english-name">Finjon Kiang</span>
            </div>
            <p class="candidate-title">台南市議員參選人</p>
            <p class="candidate-district">北區・中西區</p>
            <p class="candidate-slogan">用科技找回台南 400 年榮景</p>

            <!-- Book Download Banner -->
            <div class="book-banner">
              <a href="/book.pdf" target="_blank" rel="noopener" class="book-banner-link">
                <span class="book-banner-icon">📖</span>
                <span class="book-banner-text">
                  <strong>《台灣政治實務入門手冊》</strong>
                  <small>免費電子書下載 — 一個工程師的十年政治實踐</small>
                </span>
                <span class="book-banner-btn">下載 PDF</span>
              </a>
            </div>

            <div class="hero-actions">
              <a href="https://line.me/ti/g2/zjfXeZ3ubQrzsNatxkigsGBiGM6EDfSNVjgihg" target="_blank" rel="noopener" class="btn-line-action">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M8 0c4.411 0 8 2.912 8 6.492 0 1.433-.555 2.723-1.715 3.994-1.678 1.932-5.431 4.285-6.285 4.645-.83.35-.734-.197-.696-.413l.003-.018.114-.685c.027-.204.055-.521-.026-.723-.09-.223-.444-.339-.704-.395C2.846 12.39 0 9.701 0 6.492 0 2.912 3.59 0 8 0ZM5.022 7.686H3.497V4.918a.156.156 0 0 0-.155-.156H2.78a.156.156 0 0 0-.156.156v3.486c0 .041.017.08.044.107v.001l.002.002.002.002a.154.154 0 0 0 .108.043h2.242c.086 0 .155-.07.155-.156v-.56a.156.156 0 0 0-.155-.157Zm.791-2.924a.156.156 0 0 0-.156.156v3.486c0 .086.07.155.156.155h.562c.086 0 .155-.07.155-.155V4.918a.156.156 0 0 0-.155-.156h-.562Zm3.863 0a.156.156 0 0 0-.156.156v2.07L7.923 4.832a.17.17 0 0 0-.013-.015v-.001a.139.139 0 0 0-.01-.01l-.003-.003a.092.092 0 0 0-.011-.009h-.001L7.88 4.79l-.003-.002a.029.029 0 0 0-.005-.003l-.008-.005h-.002l-.003-.002-.01-.004-.004-.002a.093.093 0 0 0-.01-.003h-.002l-.003-.001-.009-.002h-.006l-.003-.001h-.004l-.002-.001h-.574a.156.156 0 0 0-.156.155v3.486c0 .086.07.155.156.155h.56c.087 0 .157-.07.157-.155v-2.07l1.6 2.16a.154.154 0 0 0 .039.038l.001.001.01.006.004.002a.066.066 0 0 0 .008.004l.007.003.005.002a.168.168 0 0 0 .01.003h.003a.155.155 0 0 0 .04.006h.56c.087 0 .157-.07.157-.155V4.918a.156.156 0 0 0-.156-.156h-.561Zm3.815.717v-.56a.156.156 0 0 0-.155-.157h-2.242a.155.155 0 0 0-.108.044h-.001l-.001.002-.002.003a.155.155 0 0 0-.044.107v3.486c0 .041.017.08.044.107l.002.003.002.002a.155.155 0 0 0 .108.043h2.242c.086 0 .155-.07.155-.156v-.56a.156.156 0 0 0-.155-.157H11.81v-.589h1.525c.086 0 .155-.07.155-.156v-.56a.156.156 0 0 0-.155-.157H11.81v-.589h1.525c.086 0 .155-.07.155-.156Z"/>
                </svg>
                <span>線上服務處</span>
              </a>
              <button class="btn-petition-action" @click="showPetitionModal = true">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/>
                  <path d="M10.97 4.97a.75.75 0 0 1 1.071 1.05l-3.992 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.235.235 0 0 1 .02-.022z"/>
                </svg>
                <span>我要陳情</span>
              </button>
              <RouterLink :to="{ name: 'Politics' }" class="btn-primary-action">
                <span>了解政見</span>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                  <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/>
                </svg>
              </RouterLink>
            </div>

            <!-- Social Links -->
            <div class="social-links">
              <a href="https://line.me/ti/g2/zjfXeZ3ubQrzsNatxkigsGBiGM6EDfSNVjgihg" target="_blank" rel="noopener" aria-label="LINE" class="line-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M8 0c4.411 0 8 2.912 8 6.492 0 1.433-.555 2.723-1.715 3.994-1.678 1.932-5.431 4.285-6.285 4.645-.83.35-.734-.197-.696-.413l.003-.018.114-.685c.027-.204.055-.521-.026-.723-.09-.223-.444-.339-.704-.395C2.846 12.39 0 9.701 0 6.492 0 2.912 3.59 0 8 0ZM5.022 7.686H3.497V4.918a.156.156 0 0 0-.155-.156H2.78a.156.156 0 0 0-.156.156v3.486c0 .041.017.08.044.107v.001l.002.002.002.002a.154.154 0 0 0 .108.043h2.242c.086 0 .155-.07.155-.156v-.56a.156.156 0 0 0-.155-.157Zm.791-2.924a.156.156 0 0 0-.156.156v3.486c0 .086.07.155.156.155h.562c.086 0 .155-.07.155-.155V4.918a.156.156 0 0 0-.155-.156h-.562Zm3.863 0a.156.156 0 0 0-.156.156v2.07L7.923 4.832a.17.17 0 0 0-.013-.015v-.001a.139.139 0 0 0-.01-.01l-.003-.003a.092.092 0 0 0-.011-.009h-.001L7.88 4.79l-.003-.002a.029.029 0 0 0-.005-.003l-.008-.005h-.002l-.003-.002-.01-.004-.004-.002a.093.093 0 0 0-.01-.003h-.002l-.003-.001-.009-.002h-.006l-.003-.001h-.004l-.002-.001h-.574a.156.156 0 0 0-.156.155v3.486c0 .086.07.155.156.155h.56c.087 0 .157-.07.157-.155v-2.07l1.6 2.16a.154.154 0 0 0 .039.038l.001.001.01.006.004.002a.066.066 0 0 0 .008.004l.007.003.005.002a.168.168 0 0 0 .01.003h.003a.155.155 0 0 0 .04.006h.56c.087 0 .157-.07.157-.155V4.918a.156.156 0 0 0-.156-.156h-.561Zm3.815.717v-.56a.156.156 0 0 0-.155-.157h-2.242a.155.155 0 0 0-.108.044h-.001l-.001.002-.002.003a.155.155 0 0 0-.044.107v3.486c0 .041.017.08.044.107l.002.003.002.002a.155.155 0 0 0 .108.043h2.242c.086 0 .155-.07.155-.156v-.56a.156.156 0 0 0-.155-.157H11.81v-.589h1.525c.086 0 .155-.07.155-.156v-.56a.156.156 0 0 0-.155-.157H11.81v-.589h1.525c.086 0 .155-.07.155-.156Z"/>
                </svg>
              </a>
              <a href="https://facebook.com/k.olc.tw" target="_blank" rel="noopener" aria-label="Facebook">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951z"/>
                </svg>
              </a>
              <a href="https://www.youtube.com/@FinjonKiang" target="_blank" rel="noopener" aria-label="YouTube">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M8.051 1.999h.089c.822.003 4.987.033 6.11.335a2.01 2.01 0 0 1 1.415 1.42c.101.38.172.883.22 1.402l.01.104.022.26.008.104c.065.914.073 1.77.074 1.957v.075c-.001.194-.01 1.108-.082 2.06l-.008.105-.009.104c-.05.572-.124 1.14-.235 1.558a2.007 2.007 0 0 1-1.415 1.42c-1.16.312-5.569.334-6.18.335h-.142c-.309 0-1.587-.006-2.927-.052l-.17-.006-.087-.004-.171-.007-.171-.007c-1.11-.049-2.167-.128-2.654-.26a2.007 2.007 0 0 1-1.415-1.419c-.111-.417-.185-.986-.235-1.558L.09 9.82l-.008-.104A31.4 31.4 0 0 1 0 7.68v-.123c.002-.215.01-.958.064-1.778l.007-.103.003-.052.008-.104.022-.26.01-.104c.048-.519.119-1.023.22-1.402a2.007 2.007 0 0 1 1.415-1.42c.487-.13 1.544-.21 2.654-.26l.17-.007.172-.006.086-.003.171-.007A99.788 99.788 0 0 1 7.858 2h.193zM6.4 5.209v4.818l4.157-2.408L6.4 5.209z"/>
                </svg>
              </a>
              <a href="https://www.instagram.com/finjon_kiang/" target="_blank" rel="noopener" aria-label="Instagram">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.917 3.917 0 0 0-1.417.923A3.927 3.927 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.916 3.916 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.926 3.926 0 0 0-.923-1.417A3.911 3.911 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0h.003zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599.28.28.453.546.598.92.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.47 2.47 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.478 2.478 0 0 1-.92-.598 2.48 2.48 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233 0-2.136.008-2.388.046-3.231.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92.28-.28.546-.453.92-.598.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045v.002zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92zm-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217zm0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334z"/>
                </svg>
              </a>
              <a href="https://www.threads.net/@finjon_kiang" target="_blank" rel="noopener" aria-label="Threads">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M6.321 6.016c-.27-.18-1.166-.802-1.166-.802.756-1.081 1.753-1.502 3.132-1.502.975 0 1.803.327 2.394.948.591.621.928 1.509 1.005 2.644.328.138.63.299.905.484 1.109.745 1.719 1.86 1.719 3.137 0 2.716-2.226 5.075-6.256 5.075C4.594 16 1 13.987 1 7.994 1 2.034 4.482 0 8.044 0 9.69 0 13.55.243 15 5.036l-1.36.353C12.516 1.974 10.163 1.43 8.006 1.43c-3.565 0-5.582 2.171-5.582 6.79 0 4.143 2.254 6.343 5.63 6.343 2.777 0 4.847-1.443 4.847-3.556 0-1.438-1.208-2.127-1.27-2.127-.236 1.234-.868 3.31-3.644 3.31-1.618 0-3.013-1.118-3.013-2.582 0-2.09 1.984-2.847 3.55-2.847.586 0 1.294.04 1.663.114 0-.637-.54-1.728-1.9-1.728-1.25 0-1.566.405-1.967.868ZM8.716 8.19c-2.04 0-2.304.87-2.304 1.416 0 .878 1.043 1.168 1.6 1.168 1.02 0 2.067-.282 2.232-2.423a6.217 6.217 0 0 0-1.528-.161Z"/>
                </svg>
              </a>
              <a href="https://www.tiktok.com/@finjon.kiang" target="_blank" rel="noopener" aria-label="TikTok">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M9 0h1.98c.144.715.54 1.617 1.235 2.512C12.895 3.389 13.797 4 15 4v2c-1.753 0-3.07-.814-4-1.829V11a5 5 0 1 1-5-5v2a3 3 0 1 0 3 3V0Z"/>
                </svg>
              </a>
              <a href="mailto:service@olc.tw" aria-label="Email">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V4Zm2-1a1 1 0 0 0-1 1v.217l7 4.2 7-4.2V4a1 1 0 0 0-1-1H2Zm13 2.383-4.708 2.825L15 11.105V5.383Zm-.034 6.876-5.64-3.471L8 9.583l-1.326-.795-5.64 3.47A1 1 0 0 0 2 13h12a1 1 0 0 0 .966-.741ZM1 11.105l4.708-2.897L1 5.383v5.722Z"/>
                </svg>
              </a>
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- Election Result Announcement -->
    <section class="announcement-section">
      <div class="announcement-container">
        <div class="announcement-card">
          <h2 class="announcement-title">選舉結果聲明</h2>
          <div class="announcement-body">
            <p>各位北中西區的鄉親、朋友，大家晚安：</p>
            <p>今天的選舉結果出來了，我沒有當選。我尊重選民的決定，也恭喜所有當選的議員。希望各位上任以後，能把大家交付的責任扛起來，好好替北中西區做事。</p>
            <p>這段時間，我要謝謝每一位投給 2 號的 5042 位鄉親。每一票都是信任，也是對我的期待。我也要謝謝陪我站路口、發文宣、熬夜做圖、跑遍大街小巷的志工夥伴，還有一路支持我的家人。沒有你們，就沒有這場選戰。</p>
            <p>選戰期間，常有人問我：城西掩埋場在安南區，學甲爐渣在學甲，烏山頭水庫在官田，這些都不在北中西區，為什麼要花力氣去追？我的答案一直沒變。我們喝的水來自烏山頭，我們呼吸的空氣、腳下的土地沒有行政區的界線。一個城市怎麼處理汙染、怎麼面對責任，最後都會落在每一位台南人身上，當然也包括北中西區的你我。</p>
            <p>這些問題不會因為選舉結束就消失。我會用我最熟悉的方式，資料、程式和公開透明的平台，繼續追蹤，繼續監督。</p>
            <p>我也要謝謝龍介兄一路並肩作戰。「翻轉大台南、讓市民贏一次」，這一次我們沒能做到，但這個目標還在，我們不會放棄。</p>
            <p>選舉有輸贏，關心這座城市的心不會變。我還是那個寫程式、追資料、關心在地的江明宗。今天先好好休息，明天我們繼續一起努力。</p>
            <p>謝謝大家。</p>
            <p class="announcement-sign">北中西區台南議員候選人 2號 江明宗</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Schedule Section -->
    <section v-if="scheduleEvents.length > 0" class="schedule-section">
      <div class="schedule-container">
        <div class="schedule-header">
          <h2>行程</h2>
          <div class="week-nav">
            <button class="week-nav-btn" @click="weekOffset--" aria-label="上一週">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z"/>
              </svg>
            </button>
            <span class="week-label">{{ weekLabel }}</span>
            <button class="week-nav-btn" @click="weekOffset++" aria-label="下一週">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/>
              </svg>
            </button>
            <button class="copy-week-btn" @click="copyWeekText" title="複製本週行程文字">
              <svg v-if="!copyStatus" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                <path d="M4 2a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V2zm2-1a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H6zM2 5a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-1h1v1a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h1v1H2z"/>
              </svg>
              <span v-if="copyStatus" class="copy-status">{{ copyStatus }}</span>
            </button>
            <button class="copy-week-btn" @click="downloadWeekIcs" title="下載本週行程 (匯入Google日曆)">
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM2 2a1 1 0 0 0-1 1v1h14V3a1 1 0 0 0-1-1H2zm13 3H1v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V5z"/>
                <path d="M8 7.5a.5.5 0 0 1 .5.5v2.793l1.146-1.147a.5.5 0 0 1 .708.708l-2 2a.5.5 0 0 1-.708 0l-2-2a.5.5 0 1 1 .708-.708L7.5 10.793V8a.5.5 0 0 1 .5-.5z"/>
              </svg>
            </button>
          </div>
        </div>

        <div class="week-grid">
          <div v-for="day in weekDays" :key="day.date" class="day-column" :class="{ today: day.isToday }">
            <div class="day-header">
              <span class="day-name">{{ day.dayName }}</span>
              <span class="day-num" :class="{ 'today-num': day.isToday }">{{ day.dayNum }}</span>
            </div>
            <div class="day-events">
              <div v-for="(event, idx) in day.events" :key="idx" class="event-card" :class="{ highlighted: highlightedEventIndex === eventIndexMap.get(event) }" :data-event-index="eventIndexMap.get(event)" :style="{ borderLeftColor: getTypeColor(event.type) }" @click="highlightEvent(event)">
                <span class="event-index-badge" :style="{ background: getTypeColor(event.type) }">{{ eventIndexMap.get(event) }}</span>
                <span class="event-type-badge" :style="{ background: getTypeColor(event.type) + '1a', color: getTypeColor(event.type) }">{{ event.type }}</span>
                <span class="event-time">{{ event.time }}{{ event.end_time ? ' - ' + event.end_time : '' }}</span>
                <span class="event-location">{{ event.location }}</span>
                <a v-if="isEventFuture(event)" :href="buildVolunteerUrl(event)" target="_blank" rel="noopener" class="event-join-btn">我要參加</a>
              </div>
              <div v-if="day.events.length === 0" class="no-events">-</div>
            </div>
          </div>
        </div>

        <div v-if="!hasEvents" class="no-week-events">本週暫無行程安排</div>

        <div v-if="hasEvents" ref="scheduleMapContainer" class="schedule-map"></div>
      </div>
    </section>

    <!-- Quick Navigation Cards -->
    <section class="quick-nav-section">
      <div class="nav-cards">
        <button class="nav-card nav-card-petition" @click="showPetitionModal = true">
          <div class="nav-card-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 16 16">
              <path d="M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/>
              <path d="M10.97 4.97a.75.75 0 0 1 1.071 1.05l-3.992 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.235.235 0 0 1 .02-.022z"/>
            </svg>
          </div>
          <h3>我要陳情</h3>
          <p>反映地方問題，一起改善環境</p>
        </button>

        <RouterLink :to="{ name: 'Politics' }" class="nav-card">
          <div class="nav-card-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 16 16">
              <path d="M5 10.5a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5zm0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5zm0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5zm0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5z"/>
              <path d="M3 0h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-1h1v1a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v1H1V2a2 2 0 0 1 2-2z"/>
              <path d="M1 5v-.5a.5.5 0 0 1 1 0V5h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1H1zm0 3v-.5a.5.5 0 0 1 1 0V8h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1H1zm0 3v-.5a.5.5 0 0 1 1 0v.5h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1H1z"/>
            </svg>
          </div>
          <h3>政見</h3>
          <p>了解 2號 江明宗的政治理念與政策主張</p>
        </RouterLink>

        <RouterLink :to="{ name: 'DistrictMap' }" class="nav-card">
          <div class="nav-card-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 16 16">
              <path fill-rule="evenodd" d="M15.817.113A.5.5 0 0 1 16 .5v14a.5.5 0 0 1-.402.49l-5 1a.502.502 0 0 1-.196 0L5.5 15.01l-4.902.98A.5.5 0 0 1 0 15.5v-14a.5.5 0 0 1 .402-.49l5-1a.5.5 0 0 1 .196 0L10.5.99l4.902-.98a.5.5 0 0 1 .415.103zM10 1.91l-4-.8v12.98l4 .8V1.91zm1 12.98 4-.8V1.11l-4 .8v12.98zm-6-.8V1.11l-4 .8v12.98l4-.8z"/>
            </svg>
          </div>
          <h3>選區</h3>
          <p>北區・中西區人口統計與地圖</p>
        </RouterLink>

        <RouterLink :to="{ name: 'PastWorks' }" class="nav-card">
          <div class="nav-card-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" viewBox="0 0 16 16">
              <path d="M9.293 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.707A1 1 0 0 0 13.707 4L10 .293A1 1 0 0 0 9.293 0zM9.5 3.5v-2l3 3h-2a1 1 0 0 1-1-1zM4.5 9a.5.5 0 0 1 0-1h7a.5.5 0 0 1 0 1h-7zM4 10.5a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5zm.5 2.5a.5.5 0 0 1 0-1h4a.5.5 0 0 1 0 1h-4z"/>
            </svg>
          </div>
          <h3>過往紀錄</h3>
          <p>100+公民科技專案與媒體報導</p>
        </RouterLink>
      </div>
    </section>

    <!-- Brief Introduction -->
    <section class="intro-section">
      <div class="intro-content">
        <h2>公民科技專家</h2>
        <p>
          從登革熱地圖、口罩地圖到好食券地圖，過去多年來2號 江明宗一直用科技工具參與解決你我生活所面臨的問題。
          這些創作已經幫助了數百萬人，2號 江明宗希望把這個能力帶進台南市議會，從北區、中西區開始帶動台南科技發展！
        </p>
        <div class="intro-stats">
          <div class="stat-item">
            <span class="stat-number">100+</span>
            <span class="stat-label">公民科技專案</span>
          </div>
          <div class="stat-item">
            <span class="stat-number">數百萬</span>
            <span class="stat-label">服務人次</span>
          </div>
          <div class="stat-item">
            <span class="stat-number">Bloomberg</span>
            <span class="stat-label">國際媒體報導</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Petition Modal -->
    <PetitionModal v-model="showPetitionModal" />
  </main>
</template>

<style lang="scss">
.schedule-marker {
  background: transparent;
  border: none;
}
</style>

<style lang="scss" scoped>
.home-page {
  min-height: calc(100vh - 89.3px);
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);

  @media (min-width: 992px) {
    min-height: calc(100vh - 81.609px);
  }
}

// Hero Section
.hero-section {
  background: linear-gradient(135deg, #28c8c8 0%, #1a9a9a 100%);
  color: white;
  padding: 0;
}

.hero-content {
  max-width: 1200px;
  margin: 0 auto;
  position: relative;
  display: flex;
  align-items: flex-end;
  min-height: 400px;

  @media (max-width: 767px) {
    flex-direction: column;
    align-items: center;
    min-height: auto;
  }

  @media (min-width: 768px) {
    min-height: 480px;
  }

  @media (min-width: 992px) {
    min-height: 520px;
  }
}

.hero-photo {
  position: absolute;
  left: 0;
  bottom: 0;
  width: 55%;
  max-width: 600px;

  @media (max-width: 767px) {
    position: relative;
    width: 60%;
    max-width: 280px;
    opacity: 1;
    margin-top: 20px;
  }

  img {
    width: 100%;
    height: auto;
    display: block;
  }

  .candidate-number-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 56px;
    height: 56px;
    background: #ff6b6b;
    color: white;
    font-size: 32px;
    font-weight: 900;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(255, 107, 107, 0.5);
    border: 3px solid white;
    z-index: 2;

    @media (max-width: 767px) {
      width: 44px;
      height: 44px;
      font-size: 24px;
      top: 5px;
      right: 5px;
    }
  }
}

.hero-text {
  position: relative;
  z-index: 1;
  margin-left: auto;
  text-align: left;
  padding: 40px 20px 40px 0;
  max-width: 50%;

  @media (max-width: 767px) {
    max-width: 100%;
    padding: 0 20px 30px;
    text-align: center;
    margin-left: 0;
  }
}

.candidate-name {
  margin-bottom: 8px;

  h1 {
    font-size: 48px;
    font-weight: 800;
    margin: 0;
    letter-spacing: 4px;

    @media (min-width: 768px) {
      font-size: 64px;
    }
  }

  .english-name {
    display: block;
    font-size: 16px;
    font-weight: 400;
    opacity: 0.8;
    letter-spacing: 2px;

    @media (min-width: 768px) {
      font-size: 18px;
    }
  }

  .name-number-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1em;
    height: 1em;
    background: #ff6b6b;
    color: white;
    font-size: inherit;
    font-weight: 900;
    border-radius: 50%;
    vertical-align: middle;
    box-shadow: 0 3px 12px rgba(255, 107, 107, 0.4);
    margin-right: 0.2em;
  }
}

.candidate-title {
  font-size: 18px;
  font-weight: 600;
  margin: 0 0 4px;
  opacity: 0.95;

  @media (min-width: 768px) {
    font-size: 20px;
  }
}

.candidate-district {
  font-size: 16px;
  margin: 0 0 16px;
  opacity: 0.85;
}

.candidate-slogan {
  font-size: 20px;
  font-weight: 700;
  margin: 0 0 24px;
  padding: 12px 20px;
  background: rgba(255, 255, 255, 0.15);
  border-radius: 8px;
  display: inline-block;

  @media (min-width: 768px) {
    font-size: 24px;
  }
}

.book-banner {
  margin-bottom: 16px;
}

.book-banner-link {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
  border-radius: 12px;
  text-decoration: none;
  color: white;
  transition: transform 0.2s, box-shadow 0.2s;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.book-banner-link:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
  color: white;
}

.book-banner-icon {
  font-size: 28px;
  flex-shrink: 0;
}

.book-banner-text {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.book-banner-text strong {
  font-size: 14px;
  font-weight: 700;
}

.book-banner-text small {
  font-size: 11px;
  color: #94a3b8;
}

.book-banner-btn {
  flex-shrink: 0;
  padding: 6px 14px;
  background: #3b82f6;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
}

.hero-actions {
  display: flex;
  gap: 12px;
  justify-content: center;
  margin-bottom: 24px;

  @media (min-width: 768px) {
    justify-content: flex-start;
  }
}

.btn-primary-action {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 14px 28px;
  background: white;
  color: #1a9a9a;
  font-size: 16px;
  font-weight: 700;
  text-decoration: none;
  border-radius: 50px;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
  }
}

.btn-secondary-action {
  display: inline-flex;
  align-items: center;
  padding: 14px 24px;
  background: transparent;
  color: white;
  font-size: 16px;
  font-weight: 600;
  text-decoration: none;
  border: 2px solid rgba(255, 255, 255, 0.5);
  border-radius: 50px;
  transition: all 0.3s ease;

  &:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: white;
  }
}

.btn-line-action {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 14px 24px;
  background: #06c755;
  color: white;
  font-size: 16px;
  font-weight: 700;
  text-decoration: none;
  border-radius: 50px;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(6, 199, 85, 0.3);

  &:hover {
    background: #05b34c;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(6, 199, 85, 0.4);
  }
}

.btn-petition-action {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 14px 24px;
  background: #ff6b6b;
  color: white;
  font-size: 16px;
  font-weight: 700;
  text-decoration: none;
  border: none;
  border-radius: 50px;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);

  &:hover {
    background: #ee5a5a;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
  }
}

.social-links {
  display: flex;
  gap: 12px;
  justify-content: center;
  flex-wrap: wrap;

  @media (min-width: 768px) {
    justify-content: flex-start;
  }

  a {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    color: white;
    background: rgba(255, 255, 255, 0.15);
    border-radius: 50%;
    transition: all 0.3s ease;

    &:hover {
      background: rgba(255, 255, 255, 0.3);
      transform: translateY(-2px);
    }

    &.line-link:hover {
      background: #06c755;
    }
  }
}

// Announcement Section
.announcement-section {
  padding: 30px 20px 40px;
  background: #f8f9fa;

  @media (min-width: 768px) {
    padding: 40px 40px 50px;
  }
}

.announcement-container {
  max-width: 800px;
  margin: 0 auto;
}

.announcement-card {
  background: white;
  border-radius: 16px;
  padding: 32px 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
  border-left: 5px solid #28c8c8;

  @media (min-width: 768px) {
    padding: 40px;
  }
}

.announcement-title {
  font-size: 24px;
  font-weight: 800;
  color: #2c3e50;
  margin: 0 0 24px;

  @media (min-width: 768px) {
    font-size: 28px;
  }
}

.announcement-body {
  p {
    font-size: 16px;
    line-height: 1.9;
    color: #444;
    margin: 0 0 16px;

    &:last-child {
      margin-bottom: 0;
    }

    @media (min-width: 768px) {
      font-size: 17px;
    }
  }

  .announcement-sign {
    margin-top: 24px;
    font-weight: 700;
    color: #28c8c8;
    font-size: 18px;
  }
}

// Schedule Section
.schedule-section {
  padding: 30px 20px 40px;
  background: white;

  @media (min-width: 768px) {
    padding: 40px 40px 50px;
  }
}

.schedule-container {
  max-width: 1200px;
  margin: 0 auto;
}

.schedule-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  margin-bottom: 24px;

  @media (min-width: 480px) {
    flex-direction: row;
    justify-content: space-between;
  }

  h2 {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
    color: #333;
  }
}

.week-nav {
  display: flex;
  align-items: center;
  gap: 8px;
}

.week-nav-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  border-radius: 50%;
  color: #666;
  cursor: pointer;
  transition: all 0.2s;

  &:hover {
    border-color: #28c8c8;
    color: #28c8c8;
  }
}

.copy-week-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  height: 32px;
  padding: 0 10px;
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  border-radius: 16px;
  color: #666;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 13px;
  margin-left: 4px;

  &:hover {
    border-color: #28c8c8;
    color: #28c8c8;
  }

  .copy-status {
    color: #28c8c8;
    font-weight: 600;
    font-size: 12px;
  }
}

.week-label {
  font-size: 15px;
  font-weight: 600;
  color: #555;
  min-width: 100px;
  text-align: center;
}

.week-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 8px;

  @media (max-width: 767px) {
    grid-template-columns: 1fr;
    gap: 4px;
  }
}

.day-column {
  min-height: 80px;
  border-radius: 10px;
  background: #f8f9fa;
  overflow: hidden;

  &.today {
    background: rgba(40, 200, 200, 0.06);
    border: 1px solid rgba(40, 200, 200, 0.2);
  }

  @media (max-width: 767px) {
    min-height: auto;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 12px;

    .day-header {
      flex-shrink: 0;
      width: 50px;
      padding: 0;
      border-bottom: none;
      text-align: center;
    }

    .day-events {
      flex: 1;
      padding: 0;
    }
  }
}

.day-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 8px 4px;
  border-bottom: 1px solid #e9ecef;

  .day-name {
    font-size: 12px;
    font-weight: 600;
    color: #888;
    text-transform: uppercase;
  }

  .day-num {
    font-size: 18px;
    font-weight: 700;
    color: #333;

    &.today-num {
      color: white;
      background: #28c8c8;
      border-radius: 50%;
      width: 28px;
      height: 28px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
    }
  }
}

.day-events {
  padding: 6px;
}

.event-card {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 8px;
  border-radius: 8px;
  background: white;
  border-left: 3px solid #28c8c8;
  margin-bottom: 6px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
  cursor: pointer;
  transition: box-shadow 0.2s, transform 0.2s;

  &:hover {
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
  }

  &.highlighted {
    box-shadow: 0 0 0 2px rgba(40, 200, 200, 0.5), 0 2px 8px rgba(0, 0, 0, 0.12);
    transform: scale(1.02);
  }

  @media (max-width: 767px) {
    flex-direction: row;
    align-items: center;
    gap: 10px;
    margin-bottom: 4px;
  }
}

.event-index-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  color: white;
  font-size: 11px;
  font-weight: 700;
  flex-shrink: 0;
  align-self: flex-start;

  @media (max-width: 767px) {
    align-self: center;
  }
}

.event-type-badge {
  display: inline-block;
  font-size: 10px;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 4px;
  align-self: flex-start;

  @media (max-width: 767px) {
    flex-shrink: 0;
  }
}

.event-time {
  font-size: 13px;
  font-weight: 700;
  color: #333;
}

.event-location {
  font-size: 12px;
  color: #666;
  line-height: 1.3;

  @media (max-width: 767px) {
    flex: 1;
  }
}

.event-join-btn {
  display: inline-block;
  font-size: 11px;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 12px;
  background: #28c8c8;
  color: white;
  text-decoration: none;
  text-align: center;
  transition: background 0.2s;

  &:hover {
    background: #20b0b0;
    color: white;
  }
}

.no-events {
  text-align: center;
  font-size: 13px;
  color: #ccc;
  padding: 8px 0;
}

.no-week-events {
  text-align: center;
  padding: 20px;
  color: #999;
  font-size: 15px;
}

.schedule-map {
  height: 300px;
  border-radius: 12px;
  margin-top: 20px;
  border: 1px solid #e9ecef;

  @media (min-width: 768px) {
    height: 350px;
  }
}

// Quick Navigation Section
.quick-nav-section {
  padding: 40px 20px;
  margin-top: -30px;

  @media (min-width: 768px) {
    padding: 60px 40px;
    margin-top: -40px;
  }
}

.nav-cards {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 1fr;
  gap: 16px;

  @media (min-width: 576px) {
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
  }

  @media (min-width: 768px) {
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
  }
}

.nav-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 30px 20px;
  background: white;
  border-radius: 16px;
  text-decoration: none;
  color: #333;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  border: none;
  cursor: pointer;

  &:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);

    .nav-card-icon {
      background: #28c8c8;
      color: white;
    }
  }

  &.nav-card-petition {
    .nav-card-icon {
      background: rgba(255, 107, 107, 0.1);
      color: #ff6b6b;
    }

    &:hover .nav-card-icon {
      background: #ff6b6b;
      color: white;
    }
  }
}

.nav-card-icon {
  width: 64px;
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(40, 200, 200, 0.1);
  color: #28c8c8;
  border-radius: 16px;
  margin-bottom: 16px;
  transition: all 0.3s ease;
}

.nav-card h3 {
  font-size: 18px;
  font-weight: 700;
  margin: 0 0 8px;
  color: #333;
}

.nav-card p {
  font-size: 14px;
  color: #666;
  margin: 0;
  text-align: center;
}

// Introduction Section
.intro-section {
  padding: 40px 20px 60px;
  background: white;

  @media (min-width: 768px) {
    padding: 60px 40px 80px;
  }
}

.intro-content {
  max-width: 800px;
  margin: 0 auto;
  text-align: center;

  h2 {
    font-size: 28px;
    font-weight: 700;
    color: #333;
    margin: 0 0 20px;

    @media (min-width: 768px) {
      font-size: 32px;
    }
  }

  p {
    font-size: 16px;
    line-height: 1.8;
    color: #555;
    margin: 0 0 32px;

    @media (min-width: 768px) {
      font-size: 18px;
    }
  }
}

.intro-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;

  @media (min-width: 576px) {
    gap: 40px;
  }
}

.stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;

  .stat-number {
    font-size: 24px;
    font-weight: 800;
    color: #28c8c8;
    margin-bottom: 4px;

    @media (min-width: 576px) {
      font-size: 32px;
    }
  }

  .stat-label {
    font-size: 12px;
    color: #666;

    @media (min-width: 576px) {
      font-size: 14px;
    }
  }
}

// Hero Tabs
.hero-tabs {
  display: flex;
  gap: 0;
  margin-bottom: 16px;

  @media (max-width: 767px) {
    justify-content: center;
  }
}

.hero-tab {
  padding: 8px 20px;
  background: rgba(255, 255, 255, 0.15);
  color: rgba(255, 255, 255, 0.7);
  border: none;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
  position: relative;

  &:first-child {
    border-radius: 8px 0 0 8px;
  }

  &:last-child {
    border-radius: 0 8px 8px 0;
  }

  &.active {
    background: rgba(255, 255, 255, 0.3);
    color: white;
  }

  &:hover:not(.active) {
    background: rgba(255, 255, 255, 0.2);
  }

  @media (min-width: 768px) {
    font-size: 15px;
    padding: 10px 24px;
  }
}

.tab-badge {
  display: inline-block;
  background: #ff6b6b;
  color: white;
  font-size: 10px;
  font-weight: 800;
  padding: 1px 6px;
  border-radius: 8px;
  margin-left: 6px;
  letter-spacing: 0.5px;
  vertical-align: middle;
}

.hero-tab-panel {
  text-align: center;

  @media (min-width: 768px) {
    text-align: left;
  }
}



</style>
