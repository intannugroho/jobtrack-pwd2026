
import React from 'react';
import Chips from '../components/Chips';
import ApplicationCard from '../components/ApplicationCard';
import { S, cap } from '../utils/helpers';

export default function BoardPage({
  user,
  jobs,
  busy,
  search,
  filter,
  tagFilter,
  sort,
  mobileStatus,
  setSearch,
  setFilter,
  setTagFilter,
  setMobileStatus,
  onOpenFilter,
  onNewJob,
  onReload,
  onShow,
  onMove,
}) {
  const visible = jobs
    .filter(
      (job) =>
        (filter === 'all' || job.status === filter) &&
        (tagFilter === 'all' ||
          job.tags?.some(
            (tag) => String(tag.id) === tagFilter
          )) &&
        `${job.posisi} ${job.company?.nama}`
          .toLowerCase()
          .includes(search.toLowerCase())
    )
    .sort((a, b) =>
      sort === 'az'
        ? a.posisi.localeCompare(b.posisi)
        : sort === 'old'
          ? a.id - b.id
          : b.id - a.id
    );

  function handleDrop(event, status) {
    event.preventDefault();

    const id = event.dataTransfer.getData('text/plain');

    const job = jobs.find(
      (item) => String(item.id) === id
    );

    if (job) {
      onMove(job, status);
    }
  }

  return (
    <>
      <div className="heading">
        <div>
          <h1>Hai, {user?.nama}</h1>

          <p>
            {
              jobs.filter(
                (job) => job.status === 'interview'
              ).length
            }{' '}
            lamaran tahap interview. Semangat!
          </p>
        </div>

        <div className="tools">
          <input
            placeholder="Cari posisi atau perusahaan"
            value={search}
            onChange={(e) =>
              setSearch(e.target.value)
            }
          />

          <button
            className="lavender"
            onClick={onOpenFilter}
          >
            Filter
          </button>

          <button
            className="primary"
            onClick={onNewJob}
          >
            + Lamaran baru
          </button>
        </div>
      </div>

      {!jobs.length && !busy ? (
        <div className="empty">
          <div className="art">
            <i />
            <i />
          </div>

          <h1>Belum ada lamaran</h1>

          <p>
            Mulai dari satu. Catat posisi impianmu
            dan pantau perkembangannya.
          </p>

          <button
            className="primary"
            onClick={onNewJob}
          >
            Tambah lamaran pertama
          </button>

          <button onClick={onReload}>
            Muat ulang
          </button>
        </div>
      ) : (
        <>
          <div className="mobilechips">
            <Chips
              items={S}
              value={mobileStatus}
              onChange={(value) => {
                setMobileStatus(value);

                if (filter !== 'all') {
                  setFilter(value);
                }
              }}
            />
          </div>

          {!visible.length && !busy && (
            <div className="card" role="status">
              <h2>Tidak ada hasil</h2>

              <p>
                Coba kata kunci atau filter lain.
              </p>

              <button
                onClick={() => {
                  setSearch('');
                  setFilter('all');
                  setTagFilter('all');
                }}
              >
                Reset pencarian dan filter
              </button>
            </div>
          )}

          <div className="board">
            {S.filter(
              (status) =>
                filter === 'all' || status === filter
            ).map((status) => (
              <section
                key={status}
                className={
                  status === mobileStatus
                    ? 'mobileactive'
                    : ''
                }
                onDragOver={(e) =>
                  e.preventDefault()
                }
                onDrop={(e) =>
                  handleDrop(e, status)
                }
              >
                <h3 className={'pill ' + status}>
                  {cap(status)}

                  <span>
                    {
                      visible.filter(
                        (job) => job.status === status
                      ).length
                    }
                  </span>
                </h3>

                {visible
                  .filter(
                    (job) => job.status === status
                  )
                  .map((job) => (
                    <ApplicationCard
                      key={job.id}
                      job={job}
                      busy={busy}
                      onShow={onShow}
                      onMove={onMove}
                    />
                  ))}
              </section>
            ))}
          </div>
        </>
      )}
    </>
  );
}
