
import React from 'react';
import { S, cap } from '../utils/helpers';

export default function StatisticsPage({ stats }) {
  return (
    <>
      <h1>Statistik</h1>

      <div className="card lime">
        <p>Total lamaran</p>

        <h1 className="number">
          {stats?.total_applications ?? '—'}
        </h1>
      </div>

      <div className="twocol">
        <div className="card pink">
          Interview

          <h2>
            {stats?.by_status?.interview ?? '—'}
          </h2>
        </div>

        <div className="card lavender">
          Offer

          <h2>
            {stats?.by_status?.offer ?? '—'}
          </h2>
        </div>
      </div>

      <div className="card">
        <h2>Lamaran per bulan</h2>

        <div className="bars">
          {stats?.by_month?.map((month) => (
            <div key={month.month}>
              <strong>{month.total}</strong>

              <i
                style={{
                  height: Math.max(
                    5,
                    (month.total /
                      Math.max(
                        1,
                        ...stats.by_month.map(
                          (item) => item.total
                        )
                      )) *
                      150
                  ),
                }}
              />

              <small>{month.month}</small>
            </div>
          ))}
        </div>
      </div>

      <div className="card">
        <h2>Sebaran status</h2>

        <div className="chips">
          {S.map((status) => (
            <span
              className={'pill ' + status}
              key={status}
            >
              {cap(status)}{' '}
              {stats?.by_status?.[status] ?? '—'}
            </span>
          ))}
        </div>
      </div>
    </>
  );
}
