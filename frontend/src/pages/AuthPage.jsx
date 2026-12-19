
import React from 'react';
import { LinearProgress } from '@mui/material';
import Field from '../components/Field';
import Feedback from '../components/Feedback';
import { S, cap } from '../utils/helpers';

export default function AuthPage({
  restoring,
  reg,
  auth,
  busy,
  error,
  notice,
  session,
  setAuth,
  setReg,
  setError,
  setNotice,
  setSession,
  setRestoring,
  onLogin,
  onRestore,
}) {
  const labels = {
    nama: 'Nama',
    email: 'Email',
    password: 'Password',
    password_confirmation: 'Ulangi password',
  };

  const fields = reg
    ? [
        'nama',
        'email',
        'password',
        'password_confirmation',
      ]
    : ['email', 'password'];

  if (restoring) {
    return (
      <main className="auth">
        <div className="card authwrap">
          <h2>Memulihkan sesi...</h2>

          {error ? (
            <>
              <p role="alert">{error}</p>

              <button onClick={onRestore}>
                Coba lagi
              </button>

              <button
                onClick={() => {
                  sessionStorage.removeItem('jt-token');
                  setRestoring(false);
                  setError('');
                }}
              >
                Masuk ulang
              </button>
            </>
          ) : (
            <LinearProgress color="inherit" />
          )}
        </div>
      </main>
    );
  }

  return (
    <main className={'auth ' + (reg ? 'register' : '')}>
      <div className="authwrap">
        <span className="brand pill">JobTrack</span>

        <h1>
          {reg ? (
            <>
              Mulai lacak
              <br />
              lamaranmu <mark>hari ini.</mark>
            </>
          ) : (
            <>
              Lamar kerja,
              <br />
              tapi tetap
              <br />
              <mark>chill.</mark>
            </>
          )}
        </h1>

        {!reg && (
          <p>
            Semua lamaranmu rapi di satu tempat.
            <br />
            Tinggal geser, selesai.
          </p>
        )}

        <Feedback
          busy={busy}
          error={error}
          notice={notice}
          onCloseError={() => setError('')}
        />

        <form
          className="card authform"
          onSubmit={onLogin}
        >
          {fields.map((key) => (
            <Field
              key={key}
              label={labels[key]}
              value={auth[key]}
              type={
                key.includes('password')
                  ? 'password'
                  : key === 'email'
                    ? 'email'
                    : 'text'
              }
              placeholder={
                key === 'email'
                  ? 'kamu@email.com'
                  : key === 'nama'
                    ? 'Nama lengkap'
                    : 'Minimal 8 karakter'
              }
              onChange={(value) =>
                setAuth({
                  ...auth,
                  [key]: value,
                })
              }
            />
          ))}

          <button
            className="primary"
            disabled={busy}
          >
            {reg ? 'Buat akun' : 'Masuk'}
          </button>

          <button
            type="button"
            className="link"
            onClick={() => {
              setReg(!reg);
              setError('');
              setNotice('');
            }}
          >
            {reg
              ? 'Sudah punya akun? Masuk'
              : 'Belum punya akun? Daftar gratis'}
          </button>
        </form>

        <div className="authchips">
          {S.slice(0, 4).map((status) => (
            <span
              key={status}
              className={'pill ' + status}
            >
              {cap(status)}
            </span>
          ))}
        </div>
      </div>

      {session && (
        <div className="overlay">
          <div className="card dialog">
            <h2>Sesi kamu habis</h2>

            <p>
              Demi keamanan, kamu perlu masuk lagi.
            </p>

            <button
              className="primary"
              onClick={() => setSession(false)}
            >
              Masuk lagi
            </button>
          </div>
        </div>
      )}
    </main>
  );
}
