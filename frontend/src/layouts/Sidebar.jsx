
import React from 'react';

const nav = [
  'Board',
  'Jadwal',
  'Statistik',
  'Perusahaan',
  'Tag',
  'Profil',
];

export default function Sidebar({
  tab,
  dark,
  onNavigate,
  onToggleTheme,
}) {
  return (
    <aside className="sidebar">
      <h2>JobTrack</h2>

      {nav.map((item) => (
        <button
          key={item}
          className={tab === item ? 'selected' : ''}
          onClick={() => onNavigate(item)}
        >
          {item}
        </button>
      ))}

      <button onClick={onToggleTheme}>
        {dark ? 'Light mode' : 'Dark mode'}
      </button>
    </aside>
  );
}
