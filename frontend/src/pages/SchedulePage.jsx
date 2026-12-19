
import React from 'react';
import { interviewLabel } from '../utils/helpers';

export default function SchedulePage({
  interviews,
  onReload,
  onOpen,
  onRemove,
}) {
  return (
    <>
      <h1>Jadwal</h1>

      <button onClick={onReload}>
        Muat ulang
      </button>

      {!interviews.length && (
        <p>Tidak ada jadwal interview.</p>
      )}

      {interviews.map((item) => (
        <div
          className="card lavender"
          key={`${item.job.id}-${item.id}`}
        >
          <small>
            {interviewLabel(item.jadwal)}
          </small>

          <h2>{item.jenis}</h2>

          <p>
            {item.job.posisi}
            {' · '}
            {item.job.company?.nama}
          </p>

          <p>{item.catatan}</p>

          <button
            onClick={() =>
              onOpen('interview', {
                id: item.id,
                application_id: item.job.id,
                jenis: item.jenis,
                jadwal: item.jadwal
                  .replace(' ', 'T')
                  .slice(0, 16),
                catatan: item.catatan,
              })
            }
          >
            Edit
          </button>

          <button
            onClick={() =>
              onRemove(
                `/applications/${item.job.id}/interviews/${item.id}`,
                item.jenis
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
