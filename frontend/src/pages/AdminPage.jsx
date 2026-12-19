
import React from 'react';

export default function AdminPage({
  users,
  user,
  onOpen,
  onRemove,
}) {
  return (
    <>
      <h1>Kelola pengguna</h1>

      {users.map((item) => (
        <div
          className="card listrow"
          key={item.id}
        >
          <div>
            <strong>{item.nama}</strong>

            <small>
              {item.email}
              {' · '}
              {item.role}
            </small>
          </div>

          <button
            onClick={() =>
              onOpen('admin', item)
            }
          >
            Edit
          </button>

          <button
            disabled={
              item.id === user.id ||
              item.role === 'admin'
            }
            onClick={() =>
              onRemove(
                `/admin/users/${item.id}`,
                item.nama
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
