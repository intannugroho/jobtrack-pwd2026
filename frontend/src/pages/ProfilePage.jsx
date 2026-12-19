
import React from 'react';

export default function ProfilePage({
  user,
  onNavigate,
  onOpen,
  onToggleTheme,
  onLogout,
}) {
  return (
    <>
      <h1>Profil</h1>

      <div className="card lime">
        <span className="avatar">
          {user?.nama?.[0]}
        </span>

        <h2>{user?.nama}</h2>

        <p>{user?.email}</p>

        <span className="pill">
          {user?.role}
        </span>
      </div>

      <div className="card profile">
        <button
          onClick={() =>
            onOpen('profile', {
              nama: user.nama,
              email: user.email,
            })
          }
        >
          Ubah profil ›
        </button>

        <button
          onClick={() =>
            onOpen('password', {
              current_password: '',
              password: '',
              password_confirmation: '',
            })
          }
        >
          Ubah password ›
        </button>

        <button
          onClick={() => onNavigate('Tag')}
        >
          Kelola tag ›
        </button>

        <button
          onClick={() => onNavigate('Perusahaan')}
        >
          Daftar perusahaan ›
        </button>
      </div>

      {user?.role === 'admin' && (
        <button
          className="lavender"
          onClick={() => onNavigate('Admin')}
        >
          Panel admin ›
        </button>
      )}

      <button onClick={onToggleTheme}>
        Ganti tema
      </button>

      <button onClick={onLogout}>
        Keluar
      </button>
    </>
  );
}
