
import React from 'react';

export default function TagsPage({
  tags,
  jobs,
  user,
  onOpen,
  onRemove,
}) {
  return (
    <>
      <h1>Kelola tag</h1>

      <button
        className="primary"
        onClick={() =>
          onOpen('tag', {
            nama: '',
          })
        }
      >
        + Tambah tag
      </button>

      {tags.map((tag) => (
        <div
          className="card listrow"
          key={tag.id}
        >
          <span className="avatar">•</span>

          <strong>{tag.nama}</strong>

          <small>
            {
              jobs.filter((job) =>
                job.tags?.some(
                  (item) => item.id === tag.id
                )
              ).length
            }{' '}
            lamaran
          </small>

          {user?.role === 'admin' && (
            <>
              <button
                onClick={() =>
                  onOpen('tag', tag)
                }
              >
                Edit
              </button>

              <button
                onClick={() =>
                  onRemove(
                    `/tags/${tag.id}`,
                    tag.nama
                  )
                }
              >
                Hapus
              </button>
            </>
          )}
        </div>
      ))}

      <p>
        {user?.role === 'admin'
          ? 'Master tag digunakan bersama. Tag yang masih digunakan tidak dapat dihapus.'
          : 'Master tag digunakan bersama. Edit dan hapus hanya tersedia untuk admin.'}
      </p>
    </>
  );
}
