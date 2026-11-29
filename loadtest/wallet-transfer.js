import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE_URL || 'http://localhost:8088';
const data = JSON.parse(open('./data.json'));
const RUN = Date.now();

export const options = {
  vus: Number(__ENV.VUS || 20),
  duration: __ENV.DURATION || '30s',
  thresholds: { checks: ['rate>0.99'], 'http_req_duration': ['p(95)<1500'] },
};

export default function () {
  // Ten wallets shared by all virtual users, to create row-lock contention.
  const token = data.tokens[__VU % 10];
  const params = {
    headers: {
      Authorization: `Bearer ${token}`, 'Content-Type': 'application/json', Accept: 'application/json',
      'Idempotency-Key': `k6-pay-${RUN}-${__VU}-${__ITER}`,
    },
  };
  const body = JSON.stringify({ amount: 1000, currency: 'USD', destination: 'LOADTEST' });

  const first = http.post(`${BASE}/api/v1/wallet/payouts`, body, params);
  const retry = http.post(`${BASE}/api/v1/wallet/payouts`, body, params);
  check(first, { 'created': (r) => r.status === 201 });
  check(retry, { 'retry replays the same payout': (r) => r.status === 201 && r.json('data.id') === first.json('data.id') });
  sleep(1);
}
