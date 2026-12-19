
export const S = [
  'wishlist',
  'applied',
  'interview',
  'offer',
  'rejected',
];

export const cap = (s) => {
  const labels = {
    all: 'Semua',
    new: 'Terbaru',
    old: 'Terlama',
    az: 'A–Z',
  };

  return labels[s] || s[0].toUpperCase() + s.slice(1);
};

export const day = (s) => {
  return s ? String(s).slice(0, 10) : '—';
};

export const emptyJob = {
  posisi: '',
  company_id: '',
  status: 'wishlist',
  sumber: '',
  tanggal_apply: '',
  catatan: '',
  tag_ids: [],
};

export const storedToken = () => {
  return sessionStorage.getItem('jt-token') || '';
};

export const interviewLabel = (s) => {
  if (!s) return '—';

  const m = String(s).match(
    /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/
  );

  if (!m) return String(s);

  return `${m[3]}/${m[2]}/${m[1]} · ${m[4]}:${m[5]}`;
};
