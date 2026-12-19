
import React from 'react';

const steps = [
  'Geser kartu, status berubah.',
  'Jadwalmu, lebih rapi.',
  'Pantau perjalanan karier.',
];

export default function Onboarding({
  onboard,
  setOnboard,
}) {
  if (onboard < 0) return null;

  function finish() {
    setOnboard(-1);
    localStorage.setItem('jt-onboard', '1');
  }

  function next() {
    if (onboard === 2) {
      finish();
    } else {
      setOnboard(onboard + 1);
    }
  }

  return (
    <div className="overlay">
      <div className="card dialog lime">
        <button onClick={finish}>
          Lewati
        </button>

        <p>{onboard + 1} dari 3</p>

        <h1>{steps[onboard]}</h1>

        <button
          className="primary"
          onClick={next}
        >
          Lanjut
        </button>
      </div>
    </div>
  );
}
