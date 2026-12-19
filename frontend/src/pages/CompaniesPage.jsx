
import React from 'react';

export default function CompaniesPage({
  companies,
  jobs,
  search,
  setSearch,
  onOpen,
  onRemove,
}) {
  return (
    <>
      <h1>Perusahaan</h1>

      <div className="tools">
        <input
          placeholder="Cari perusahaan"
          value={search}
          onChange={(e) =>
            setSearch(e.target.value)
          }
        />

        <button
          className="primary"
          onClick={() =>
            onOpen('company', {
              nama: '',
              website: '',
              lokasi: '',
            })
          }
        >
          + Perusahaan
        </button>
      </div>

      {companies
        .filter((company) =>
          company.nama
            .toLowerCase()
            .includes(search.toLowerCase())
        )
        .map((company) => (
          <div
            className="card listrow"
            key={company.id}
          >
            <span className="avatar">
              {company.nama[0]}
            </span>

            <div>
              <strong>{company.nama}</strong>

              <small>
                {company.lokasi}
                {' · '}
                {
                  jobs.filter(
                    (job) =>
                      job.company_id === company.id
                  ).length
                }{' '}
                lamaran
              </small>
            </div>

            <button
              onClick={() =>
                onOpen('company', company)
              }
            >
              Edit
            </button>

            <button
              onClick={() =>
                onRemove(
                  `/companies/${company.id}`,
                  company.nama
                )
              }
            >
              Hapus
            </button>
          </div>
        ))}
    </>
  );
}
