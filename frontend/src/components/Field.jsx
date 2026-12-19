
import React from 'react';

export default function Field({
  label,
  value,
  onChange,
  type = 'text',
  required = true,
  placeholder,
}) {
  return (
    <label>
      {label}
      <input
        type={type}
        required={required}
        value={value ?? ''}
        placeholder={placeholder}
        onChange={(e) => onChange(e.target.value)}
      />
    </label>
  );
}
