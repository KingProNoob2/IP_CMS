/**
 * Parse a Laravel UTC timestamp ("YYYY-MM-DD HH:mm:ss") reliably across all browsers.
 */
export function parseUtcDate(value) {
  if (!value) return null;
  const iso = value.includes('T') ? value : `${value.replace(' ', 'T')}Z`;
  const date = new Date(iso);
  return Number.isNaN(date.getTime()) ? null : date;
}

/**
 * Format a UTC timestamp into Czech date notation (e.g. "24. 11. 2026").
 */
export function formatDate(value) {
  const date = parseUtcDate(value);
  if (!date) return '';
  return date.toLocaleDateString('cs-CZ', {
    day: 'numeric',
    month: 'numeric',
    year: 'numeric',
  });
}

/**
 * Format a UTC timestamp into Czech time notation (e.g. "13:45").
 */
export function formatTime(value) {
  const date = parseUtcDate(value);
  if (!date) return '';
  return date.toLocaleTimeString('cs-CZ', {
    hour: '2-digit',
    minute: '2-digit',
  });
}

/**
 * Format a YYYY-MM-DD date string without timezone shifts.
 */
export function formatDateOnly(dateStr) {
  if (!dateStr) return '';
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(dateStr);
  if (!match) return dateStr;
  return `${Number(match[3])}. ${Number(match[2])}. ${match[1]}`;
}

/**
 * Czech noun pluralization helper: 1 -> one, 2..4 -> few, 0 or 5+ -> many.
 */
export function pluralizeCs(count, one, few, many) {
  const abs = Math.abs(Number(count) || 0);
  if (abs === 1) return `${count} ${one}`;
  if (abs >= 2 && abs <= 4) return `${count} ${few}`;
  return `${count} ${many}`;
}
