
import React from 'react';
import Chips from '../components/Chips';
import { S, interviewLabel } from '../utils/helpers';

export default function ApplicationDetail({
  detail,
  interviews,
  onBack,
  onEdit,
  onMove,
  onOpen,
  onRemove,
}) {
  return (
    <>
      <button onClick={onBack}>
        ← Kembali
      </button>

      <button onClick={() => onEdit(detail)}>
        Edit
      </button>

      <div className="card lavender">
        <h1>{detail.posisi}</h1>
        <p>{detail.company?.nama}</p>
      </div>

      <p>Status lamaran (tap untuk ganti)</p>

      <Chips
        items={S}
        value={detail.status}
        onChange={(status) =>
          onMove(detail, status)
        }
      />

      <div className="card">
        <h2>Jadwal interview</h2>

        {interviews
          .filter(
            (item) => item.job.id === detail.id
          )
          .map((item) => (
            <p key={item.id}>
              {interviewLabel(item.jadwal)}
              {' · '}
              {item.jenis}
            </p>
          ))}

        <button
          onClick={() =>
            onOpen('interview', {
              application_id: detail.id,
              jenis: 'Online',
              jadwal: '',
              catatan: '',
            })
          }
        >
          + Tambah jadwal
        </button>
      </div>

      <div className="chips">
        {detail.tags?.map((tag) => (
          <span className="pill" key={tag.id}>
            {tag.nama}
          </span>
        ))}
      </div>

      <div className="card">
        <small>Catatan</small>
        <p>{detail.catatan}</p>
      </div>

      <button
        onClick={() =>
          onRemove(
            `/applications/${detail.id}`,
            detail.posisi
          )
        }
      >
        Hapus lamaran
      </button>
    </>
  );
}
