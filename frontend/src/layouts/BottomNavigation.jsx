
import React from 'react';

const menus = [
  'Board',
  'Jadwal',
  'Statistik',
  'Profil',
];

export default function BottomNavigation({
  tab,
  onNavigate,
}) {
  return (
    <nav className="bottom">
      {menus.map((item) => (
        <button
          key={item}
          className={tab === item ? 'selected' : ''}
          onClick={() => onNavigate(item)}
        >
          {item}
        </button>
      ))}
    </nav>
  );
}
