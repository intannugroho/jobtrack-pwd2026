
import React from 'react';
import { S, cap, day } from '../utils/helpers';

export default function ApplicationCard({
  job,
  busy,
  onShow,
  onMove,
}) {
  return (
    <article
      className="card job"
      draggable={!busy}
      onDragStart={(e) =>
        e.dataTransfer.setData(
          'text/plain',
          String(job.id)
        )
      }
    >
      <button
        className="jobtitle"
        onClick={() => onShow(job)}
      >
        <span className="avatar">
          {job.posisi[0]}
        </span>

        <span>
          <strong>{job.posisi}</strong>
          <small>
            {job.company?.nama} · {day(job.tanggal_apply)}
          </small>
        </span>
      </button>

      <div className="chips">
        {job.tags?.map((tag) => (
          <span className="pill" key={tag.id}>
            {tag.nama}
          </span>
        ))}
      </div>

      <select
        aria-label="Ubah status"
        value={job.status}
        disabled={busy}
        onChange={(e) => onMove(job, e.target.value)}
      >
        {S.map((status) => (
          <option key={status} value={status}>
            {cap(status)}
          </option>
        ))}
      </select>
    </article>
  );
}
