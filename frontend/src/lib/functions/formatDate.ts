export const formatDate = (date: string) => new Intl.DateTimeFormat('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(new Date(date));

// Short German weekday without the trailing period Intl adds, e.g. "Do"
export const formatWeekdayShort = (date: string) => new Intl.DateTimeFormat('de-DE', { weekday: 'short' }).format(new Date(date)).replace(/\.$/, '');

// Full German weekday, e.g. "Donnerstag"
export const formatWeekdayLong = (date: string) => new Intl.DateTimeFormat('de-DE', { weekday: 'long' }).format(new Date(date));
