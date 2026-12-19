
import React, { useState, useEffect } from 'react';

import { api, all } from './services/api';
import { emptyJob, storedToken } from './utils/helpers';

import Feedback from './components/Feedback';
import Modal from './components/Modal';
import Onboarding from './components/Onboarding';

import Sidebar from './layouts/Sidebar';
import BottomNavigation from './layouts/BottomNavigation';

import AuthPage from './pages/AuthPage';
import BoardPage from './pages/BoardPage';
import ApplicationDetail from './pages/ApplicationDetail';
import SchedulePage from './pages/SchedulePage';
import StatisticsPage from './pages/StatisticsPage';
import CompaniesPage from './pages/CompaniesPage';
import TagsPage from './pages/TagsPage';
import ProfilePage from './pages/ProfilePage';
import AdminPage from './pages/AdminPage';

export default function App() {
  // Authentication state
  const [restoring, SR] = useState(
    () => !!storedToken()
  );
  const [token, T] = useState('');
  const [user, U] = useState(null);
  const [reg, R] = useState(false);

  const [auth, A] = useState({
    nama: '',
    email: '',
    password: '',
    password_confirmation: '',
  });

  // Application data
  const [jobs, J] = useState([]);
  const [companies, C] = useState([]);
  const [tags, G] = useState([]);
  const [interviews, I] = useState([]);
  const [stats, Q] = useState(null);
  const [users, V] = useState([]);

  // Interface state
  const [tab, N] = useState('Board');
  const [busy, B] = useState(false);
  const [error, E] = useState('');
  const [notice, H] = useState('');
  const [modal, M] = useState(null);
  const [f, F] = useState({});
  const [detail, D] = useState(null);

  // Search, filter, and sorting
  const [search, X] = useState('');
  const [filter, Y] = useState('all');
  const [tagFilter, TF] = useState('all');
  const [sort, Z] = useState('new');

  // Theme and mobile state
  const [dark, K] = useState(
    () => localStorage.getItem('jt-theme') === 'dark'
  );

  const [mobileStatus, MS] = useState('applied');
  const [session, SS] = useState(false);
  const [onboard, OB] = useState(-1);

  // API request
  const req = (path, method = 'GET', body) =>
    api(path, { method, body, token });

  // Asynchronous loading and error handling
  async function run(fn) {
    B(true);
    E('');
    H('');

    try {
      await fn();
    } catch (e) {
      E(e.message);

      if (e.status === 401 && token) {
        clearSession();
        SS(true);
      }
    } finally {
      B(false);
    }
  }

  // Load applications, companies, and tags
  async function load(t = token) {
    const [j, c, g] = await Promise.all([
      all('/applications', t),
      all('/companies', t),
      api('/tags', { token: t }),
    ]);

    J(j);
    C(c);
    G(g.data);

    if (detail) {
      D(
        j.find((item) => item.id === detail.id) ||
          null
      );
    }

    return j;
  }

  // Load interview schedules
  async function schedule(source = jobs) {
    const rows = await Promise.all(
      source.map(async (job) => {
        const response = await req(
          `/applications/${job.id}/interviews`
        );

        return response.data.map((item) => ({
          ...item,
          job,
        }));
      })
    );

    I(
      rows.flat().sort((a, b) =>
        a.jadwal.localeCompare(b.jadwal)
      )
    );
  }

  // Save theme preference
  useEffect(() => {
    localStorage.setItem(
      'jt-theme',
      dark ? 'dark' : 'light'
    );
  }, [dark]);

  // Restore existing session
  async function restore() {
    const t = storedToken();

    if (!t) {
      SR(false);
      return;
    }

    SR(true);
    E('');

    try {
      const response = await api('/auth/me', {
        token: t,
      });

      if (!response.user) {
        throw new Error(
          'Respons profil tidak valid.'
        );
      }

      U(response.user);
      T(t);
      SR(false);
    } catch (e) {
      E(e.message);

      if (e.status === 401) {
        sessionStorage.removeItem('jt-token');
        SS(true);
        SR(false);
      }
    }
  }

  useEffect(() => {
    if (storedToken()) {
      restore();
    }
  }, []);

  useEffect(() => {
    if (token) {
      run(() => load(token));
    }
  }, [token]);

  // Load data according to the active page
  useEffect(() => {
    if (!token) return;

    if (tab === 'Jadwal') {
      run(schedule);
    }

    if (tab === 'Statistik') {
      run(async () => {
        Q((await req('/statistics')).data);
      });
    }

    if (tab === 'Admin' && user?.role === 'admin') {
      run(async () => {
        V(await all('/admin/users', token));
      });
    }
  }, [tab, token]);

  // Clear session and application data
  function clearSession() {
    sessionStorage.removeItem('jt-token');

    T('');
    U(null);
    J([]);
    C([]);
    G([]);
    I([]);
    Q(null);
    V([]);
    D(null);
    M(null);
    N('Board');
    X('');
    Y('all');
    TF('all');
    Z('new');
    MS('applied');
    OB(-1);
  }

  // Navigation
  function go(page) {
    N(page);
    D(null);
    X('');
    E('');
    H('');
  }

  // Open modal
  function open(type, data = {}) {
    M(type);
    F(data);
    E('');
    H('');
  }

  function closeModal() {
    M(null);
    E('');
  }

  // Login and registration
  function login(e) {
    e.preventDefault();

    run(async () => {
      if (reg) {
        if (
          auth.password !==
          auth.password_confirmation
        ) {
          throw new Error('Password tidak sama.');
        }

        await api('/auth/register', {
          method: 'POST',
          body: auth,
        });

        R(false);
        H('Akun berhasil dibuat. Masuk dulu, yuk.');
      } else {
        const response = await api('/auth/login', {
          method: 'POST',
          body: {
            email: auth.email,
            password: auth.password,
          },
        });

        sessionStorage.setItem(
          'jt-token',
          response.access_token
        );

        U(response.user);
        T(response.access_token);
        N('Board');
        D(null);
        SS(false);

        if (!localStorage.getItem('jt-onboard')) {
          OB(0);
        }
      }

      A((old) => ({
        ...old,
        password: '',
        password_confirmation: '',
      }));
    });
  }

  // Create or edit application
  function jobForm(job) {
    open(
      'job',
      job
        ? {
            id: job.id,
            posisi: job.posisi,
            company_id: job.company_id,
            status: job.status,
            sumber: job.sumber,
            tanggal_apply:
              job.tanggal_apply?.slice(0, 10) || '',
            catatan: job.catatan,
            tag_ids: (job.tags || []).map(
              (tag) => tag.id
            ),
          }
        : { ...emptyJob }
    );
  }

  // Save modal data
  function save(e) {
    e.preventDefault();

    run(async () => {
      if (modal === 'job') {
        const { id, tag_ids, ...body } = f;

        const response = await req(
          '/applications' + (id ? `/${id}` : ''),
          id ? 'PUT' : 'POST',
          {
            ...body,
            company_id: Number(body.company_id),
            tanggal_apply:
              body.tanggal_apply || null,
          }
        );

        try {
          await req(
            `/applications/${response.data.id}/tags`,
            'PUT',
            { tag_ids }
          );
        } catch (e) {
          M(null);
          await load();

          throw new Error(
            'Lamaran tersimpan, tetapi tag gagal disimpan. ' +
              e.message
          );
        }
      } else if (modal === 'company') {
        const { id, nama, website, lokasi } = f;

        await req(
          '/companies' + (id ? `/${id}` : ''),
          id ? 'PUT' : 'POST',
          {
            nama,
            website: website || null,
            lokasi: lokasi || null,
          }
        );
      } else if (modal === 'tag') {
        await req(
          '/tags' + (f.id ? `/${f.id}` : ''),
          f.id ? 'PUT' : 'POST',
          { nama: f.nama }
        );
      } else if (modal === 'interview') {
        const {
          id,
          application_id,
          jenis,
          jadwal,
          catatan,
        } = f;

        await req(
          `/applications/${application_id}/interviews` +
            (id ? `/${id}` : ''),
          id ? 'PUT' : 'POST',
          {
            jenis,
            jadwal:
              jadwal.replace('T', ' ').slice(0, 16) +
              ':00',
            catatan,
          }
        );
      } else if (modal === 'profile') {
        const response = await req(
          '/auth/profile',
          'PUT',
          {
            nama: f.nama,
            email: f.email,
          }
        );

        U(response.user);
      } else if (modal === 'password') {
        if (
          f.password !== f.password_confirmation
        ) {
          throw new Error(
            'Konfirmasi password tidak sama.'
          );
        }

        if (f.password.length < 8) {
          throw new Error(
            'Password minimal 8 karakter.'
          );
        }

        await req('/auth/password', 'PUT', {
          current_password: f.current_password,
          password: f.password,
          password_confirmation:
            f.password_confirmation,
        });

        clearSession();

        H(
          'Password berhasil diubah. Silakan masuk kembali.'
        );

        return;
      } else if (modal === 'admin') {
        await req(`/admin/users/${f.id}`, 'PUT', {
          nama: f.nama,
          email: f.email,
          role: f.role,
        });

        V(await all('/admin/users', token));
        U((await req('/auth/me')).user);
      }

      M(null);

      const updatedJobs = await load();

      if (tab === 'Jadwal' || detail) {
        await schedule(updatedJobs);
      }

      H('Berhasil disimpan!');
    });
  }

  // Update application status
  function move(job, status) {
    if (job.status === status || busy) return;

    run(async () => {
      await req(
        `/applications/${job.id}/status`,
        'PATCH',
        { status }
      );

      await load();
      H('Status diperbarui.');
    });
  }

  // Delete confirmation
  function remove(path, label) {
    open('delete', { path, label });
  }

  function confirmDelete() {
    run(async () => {
      await req(f.path, 'DELETE');

      M(null);
      D(null);

      const updatedJobs = await load();

      if (tab === 'Jadwal') {
        await schedule(updatedJobs);
      }

      if (tab === 'Admin') {
        V(await all('/admin/users', token));
      }

      H('Data dihapus.');
    });
  }

  // Show application detail
  function show(job) {
    D(job);

    run(async () => {
      const response = await req(
        `/applications/${job.id}`
      );

      D(response.data);

      const result = await req(
        `/applications/${job.id}/interviews`
      );

      I(
        result.data.map((item) => ({
          ...item,
          job,
        }))
      );
    });
  }

  // Retry failed request
  function retry() {
    run(async () => {
      const updatedJobs = await load();

      if (tab === 'Jadwal') {
        await schedule(updatedJobs);
      }

      if (tab === 'Statistik') {
        Q((await req('/statistics')).data);
      }

      if (tab === 'Admin') {
        V(await all('/admin/users', token));
      }
    });
  }

  // Logout
  function logout() {
    run(async () => {
      await req('/auth/logout', 'POST');
      clearSession();
    });
  }

  // Authentication page
  if (restoring || !token) {
    return (
      <AuthPage
        restoring={restoring}
        reg={reg}
        auth={auth}
        busy={busy}
        error={error}
        notice={notice}
        session={session}
        setAuth={A}
        setReg={R}
        setError={E}
        setNotice={H}
        setSession={SS}
        setRestoring={SR}
        onLogin={login}
        onRestore={restore}
      />
    );
  }

  // Main application layout
  return (
    <div className={'workspace ' + (dark ? 'dark' : '')}>
      <Sidebar
        tab={tab}
        dark={dark}
        onNavigate={go}
        onToggleTheme={() => K(!dark)}
      />

      <main className="content">
        <header>
          <strong className="mobilebrand">
            JobTrack
          </strong>

          <button
            className="avatar"
            onClick={() => go('Profil')}
          >
            {user?.nama?.[0] || 'U'}
          </button>
        </header>

        <Feedback
          busy={busy}
          error={error}
          notice={notice}
          onCloseError={() => E('')}
        />

        {error && !busy && (
          <button onClick={retry}>
            Coba lagi
          </button>
        )}

        {detail ? (
          <ApplicationDetail
            detail={detail}
            interviews={interviews}
            onBack={() => D(null)}
            onEdit={jobForm}
            onMove={move}
            onOpen={open}
            onRemove={remove}
          />
        ) : tab === 'Board' ? (
          <BoardPage
            user={user}
            jobs={jobs}
            busy={busy}
            search={search}
            filter={filter}
            tagFilter={tagFilter}
            sort={sort}
            mobileStatus={mobileStatus}
            setSearch={X}
            setFilter={Y}
            setTagFilter={TF}
            setMobileStatus={MS}
            onOpenFilter={() => open('filter')}
            onNewJob={() => jobForm()}
            onReload={() => run(() => load())}
            onShow={show}
            onMove={move}
          />
        ) : tab === 'Jadwal' ? (
          <SchedulePage
            interviews={interviews}
            onReload={() => run(schedule)}
            onOpen={open}
            onRemove={remove}
          />
        ) : tab === 'Statistik' ? (
          <StatisticsPage stats={stats} />
        ) : tab === 'Perusahaan' ? (
          <CompaniesPage
            companies={companies}
            jobs={jobs}
            search={search}
            setSearch={X}
            onOpen={open}
            onRemove={remove}
          />
        ) : tab === 'Tag' ? (
          <TagsPage
            tags={tags}
            jobs={jobs}
            user={user}
            onOpen={open}
            onRemove={remove}
          />
        ) : tab === 'Admin' &&
          user?.role === 'admin' ? (
          <AdminPage
            users={users}
            user={user}
            onOpen={open}
            onRemove={remove}
          />
        ) : (
          <ProfilePage
            user={user}
            onNavigate={go}
            onOpen={open}
            onToggleTheme={() => K(!dark)}
            onLogout={logout}
          />
        )}
      </main>

      <BottomNavigation
        tab={tab}
        onNavigate={go}
      />

      <Modal
        modal={modal}
        f={f}
        busy={busy}
        error={error}
        companies={companies}
        tags={tags}
        filter={filter}
        tagFilter={tagFilter}
        sort={sort}
        setFilter={Y}
        setTagFilter={TF}
        setSort={Z}
        setMobileStatus={MS}
        setForm={F}
        onClose={closeModal}
        onOpen={open}
        onSave={save}
        onDelete={confirmDelete}
      />

      <Onboarding
        onboard={onboard}
        setOnboard={OB}
      />
    </div>
  );
}
