
import React from 'react';
import { cap } from '../utils/helpers';

export default function Chips({
  items,
  value,
  onChange,
}) {
  return (
    <div className="chips">
      {items.map((s) => (
        <button
          type="button"
          key={s}
          className={value === s ? 'selected' : ''}
          onClick={() => onChange(s)}
        >
          {cap(s)}
        </button>
      ))}
    </div>
  );
}
