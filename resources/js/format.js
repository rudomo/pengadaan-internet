export const date = (d) =>
    new Date(`${d}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

export const dates = (item) =>
    item.end_date && item.end_date !== item.start_date ? `${date(item.start_date)} – ${date(item.end_date)}` : date(item.start_date);

export const size = (bytes) =>
    bytes < 1048576 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1048576).toFixed(1)} MB`;
