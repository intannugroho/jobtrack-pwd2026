
import React from 'react';
import Field from './Field';
import Chips from './Chips';
import { S } from '../utils/helpers';

export default function Modal({
  modal,
  f,
  busy,
  error,
  companies,
  tags,
  filter,
  tagFilter,
  sort,
  setFilter,
  setTagFilter,
  setSort,
  setMobileStatus,
  setForm,
  onClose,
  onOpen,
  onSave,
  onDelete,
}) {
  if (!modal) return null;

  const set = (key, value) => {
    setForm((old) => ({
      ...old,
      [key]: value,
    }));
  };

  const field = (
    key,
    label,
    type = 'text',
    required = true,
    placeholder
  ) => (
    <Field
      key={key}
      label={label}
      value={f[key]}
      onChange={(value) => set(key, value)}
      type={type}
      required={required}
      placeholder={placeholder}
    />
  );

  const titles = {
    job: f.id ? 'Edit lamaran' : 'Lamaran baru',
    company: 'Perusahaan',
    tag: 'Tag baru',
    interview: 'Jadwal interview',
    admin: 'Edit pengguna',
    profile: 'Ubah profil',
    password: 'Ubah password',
  };

  return (
    <div className="overlay">
      <div
        className="card dialog"
        role="dialog"
        aria-modal="true"
      >
        <button disabled={busy} onClick={onClose}>
          ← Kembali
        </button>

        {error && (
          <p className="message error">{error}</p>
        )}

        {modal === 'delete' ? (
          <>
            <h2>Hapus {f.label}?</h2>
            <p>Tindakan ini tidak bisa dibatalkan.</p>

            <button onClick={onClose}>
              Batal
            </button>

            <button
              className="pink"
              disabled={busy}
              onClick={onDelete}
            >
              Hapus
            </button>
          </>
        ) : modal === 'unsupported' ? (
          <>
            <h2>{f.label}</h2>
            <p>
              Endpoint untuk fitur ini belum tersedia
              pada backend M2.
            </p>
          </>
        ) : modal === 'filter' ? (
          <>
            <h2>Filter</h2>

            <Chips
              items={['all', ...S]}
              value={filter}
              onChange={setFilter}
            />

            <label>
              Tag
              <select
                value={tagFilter}
                onChange={(e) =>
                  setTagFilter(e.target.value)
                }
              >
                <option value="all">
                  Semua tag
                </option>

                {tags.map((tag) => (
                  <option key={tag.id} value={tag.id}>
                    {tag.nama}
                  </option>
                ))}
              </select>
            </label>

            <Chips
              items={['new', 'old', 'az']}
              value={sort}
              onChange={setSort}
            />

            <button
              onClick={() => {
                setFilter('all');
                setTagFilter('all');
                setSort('new');
              }}
            >
              Reset
            </button>

            <button
              className="primary"
              onClick={() => {
                if (filter !== 'all') {
                  setMobileStatus(filter);
                }

                onClose();
              }}
            >
              Terapkan
            </button>
          </>
        ) : (
          <form onSubmit={onSave}>
            <h2>{titles[modal]}</h2>

            {modal === 'job' ? (
              <>
                {field('posisi', 'Posisi')}

                <label>
                  Perusahaan
                  <select
                    required
                    value={f.company_id}
                    onChange={(e) =>
                      set('company_id', e.target.value)
                    }
                  >
                    <option value="">
                      Pilih perusahaan
                    </option>

                    {companies.map((company) => (
                      <option
                        key={company.id}
                        value={company.id}
                      >
                        {company.nama}
                      </option>
                    ))}
                  </select>
                </label>

                {!companies.length && (
                  <button
                    type="button"
                    onClick={() =>
                      onOpen('company', {
                        nama: '',
                        website: '',
                        lokasi: '',
                      })
                    }
                  >
                    + Buat perusahaan dulu
                  </button>
                )}

                <Chips
                  items={S}
                  value={f.status}
                  onChange={(value) =>
                    set('status', value)
                  }
                />

                {field(
                  'tanggal_apply',
                  'Tanggal kirim',
                  'date',
                  false
                )}

                {field('sumber', 'Sumber lamaran')}
                {field('catatan', 'Catatan')}

                <div className="chips">
                  {tags.map((tag) => (
                    <button
                      type="button"
                      key={tag.id}
                      className={
                        f.tag_ids.includes(tag.id)
                          ? 'selected'
                          : ''
                      }
                      onClick={() =>
                        set(
                          'tag_ids',
                          f.tag_ids.includes(tag.id)
                            ? f.tag_ids.filter(
                                (id) => id !== tag.id
                              )
                            : [...f.tag_ids, tag.id]
                        )
                      }
                    >
                      {tag.nama}
                    </button>
                  ))}
                </div>
              </>
            ) : modal === 'company' ? (
              <>
                {field('nama', 'Nama perusahaan')}
                {field('website', 'Website', 'url', false)}
                {field('lokasi', 'Lokasi', 'text', false)}
              </>
            ) : modal === 'profile' ? (
              <>
                {field('nama', 'Nama')}
                {field('email', 'Email', 'email')}
              </>
            ) : modal === 'password' ? (
              <>
                {field(
                  'current_password',
                  'Password lama',
                  'password'
                )}

                {field(
                  'password',
                  'Password baru',
                  'password'
                )}

                {field(
                  'password_confirmation',
                  'Ulangi password baru',
                  'password'
                )}
              </>
            ) : modal === 'tag' ? (
              field('nama', 'Nama tag')
            ) : modal === 'interview' ? (
              <>
                {field(
                  'jadwal',
                  'Tanggal dan jam',
                  'datetime-local'
                )}

                <Chips
                  items={['Online', 'Onsite', 'Telepon']}
                  value={f.jenis}
                  onChange={(value) =>
                    set('jenis', value)
                  }
                />

                {field(
                  'catatan',
                  'Catatan / link / interviewer'
                )}
              </>
            ) : (
              <>
                {field('nama', 'Nama')}
                {field('email', 'Email', 'email')}

                <Chips
                  items={['user', 'admin']}
                  value={f.role}
                  onChange={(value) =>
                    set('role', value)
                  }
                />
              </>
            )}

            <button
              className="primary"
              disabled={busy}
            >
              Simpan
            </button>
          </form>
        )}
      </div>
    </div>
  );
}
