<script setup lang="ts">
import { computed, ref } from 'vue';

interface EventItem {
    name: string;
    context: string;
    url: string;
}

const { agenda } = defineProps<{
    agenda: {
        month: string;
        selected: string;
        today: string;
        offset: number;
        days: number;
        events: Record<string, EventItem[]>;
    };
}>();

const selected = ref(agenda.selected);
const formatter = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long' });
const dayLabel = (date: string) => formatter.format(new Date(date + 'T12:00:00'));
const dates = Array.from({ length: agenda.days }, (_, index) => {
    const day = index + 1;
    const date = agenda.month + '-' + String(day).padStart(2, '0');
    return { day, date, count: agenda.events[date]?.length ?? 0 };
});
const events = computed(() => agenda.events[selected.value] ?? []);
</script>

<template>
    <div class="calendar-days">
        <span v-for="day in ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']" :key="day">{{ day }}</span>
        <i v-for="offset in agenda.offset" :key="'empty-' + offset" aria-hidden="true"></i>
        <button v-for="cell in dates" :key="cell.date" type="button"
            :aria-label="dayLabel(cell.date) + ', ' + cell.count + ' kegiatan'"
            :aria-pressed="selected === cell.date" :aria-current="cell.date === agenda.today ? 'date' : undefined"
            @click="selected = cell.date">
            {{ cell.day }}<i v-if="cell.count" aria-hidden="true"></i>
        </button>
    </div>
    <div class="calendar-schedule">
        <h3 aria-live="polite">{{ dayLabel(selected) }} <small>· {{ events.length }} kegiatan</small></h3>
        <ul class="role-list">
            <li v-for="event in events" :key="event.url">
                <a :href="event.url"><span>{{ event.name }}<small>{{ event.context }}</small></span><span aria-hidden="true">→</span></a>
            </li>
            <li v-if="!events.length" class="muted">Tidak ada kegiatan pada tanggal ini.</li>
        </ul>
    </div>
</template>
