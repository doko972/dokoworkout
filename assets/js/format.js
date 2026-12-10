/* ==========================================================================
   DokoWorkout - Mise en forme des valeurs affichées (format français)
   ========================================================================== */

// 2.5 -> "2,5"
export function formatNumber(value) {
  return value.toLocaleString('fr-FR');
}

// "2026-12-04" -> "4 déc."
export function formatDate(isoDate) {
  return new Date(isoDate).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
}

// 150 -> "2 min 30", 120 -> "2 min", 45 -> "45 s"
export function formatRest(seconds) {
  const min = Math.floor(seconds / 60);
  const sec = seconds % 60;
  if (min === 0) return `${sec} s`;
  return sec === 0 ? `${min} min` : `${min} min ${sec}`;
}

// Valeur d'une série selon la mesure : 8 -> "8", 15 secondes -> "15 s"
export function formatValue(value, measure) {
  return measure === 'seconds' ? `${value}&nbsp;s` : `${value}`;
}

// 95 -> "01:35" (minuteur et chrono)
export function formatClock(totalSeconds) {
  const min = String(Math.floor(totalSeconds / 60)).padStart(2, '0');
  const sec = String(totalSeconds % 60).padStart(2, '0');
  return `${min}:${sec}`;
}

// Durée d'une séance : 3420 -> "57 min", 3900 -> "1 h 05"
export function formatDuration(seconds) {
  const totalMin = Math.round(seconds / 60);
  const h = Math.floor(totalMin / 60);
  const min = totalMin % 60;
  return h === 0 ? `${min} min` : `${h} h ${String(min).padStart(2, '0')}`;
}

// Série record : "82 kg × 8", "12" ou "20 s" ; "—" si aucune
export function formatRecord(set, measure) {
  if (!set) return '—';
  if (set.load_kg !== null) return `${formatNumber(set.load_kg)} kg × ${set.reps_done}`;
  return formatValue(set.reps_done, measure);
}
