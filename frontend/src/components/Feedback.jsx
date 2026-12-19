
import React from 'react';
import { LinearProgress } from '@mui/material';

export default function Feedback({
  busy,
  error,
  notice,
  onCloseError,
}) {
  return (
    <>
      {busy && (
        <LinearProgress color="inherit" />
      )}

      {error && (
        <div
          role="alert"
          className="message error"
        >
          {error}

          <button onClick={onCloseError}>
            Tutup
          </button>
        </div>
      )}

      {notice && (
        <div
          role="status"
          className="message"
        >
          {notice}
        </div>
      )}
    </>
  );
}
