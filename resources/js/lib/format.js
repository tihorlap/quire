const day = new Intl.DateTimeFormat('en', { day: 'numeric', month: 'short', year: 'numeric' });
const relative = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });

export function timeAgo(value) {
    const minutes = Math.round((new Date(value) - Date.now()) / 60000);
    if (minutes > -1) return 'just now';
    if (minutes > -60) return relative.format(minutes, 'minute');
    if (minutes > -1440) return relative.format(Math.round(minutes / 60), 'hour');
    if (minutes > -10080) return relative.format(Math.round(minutes / 1440), 'day');
    return day.format(new Date(value));
}

export const initials = (name) => name.split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase();
