import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE_URL || 'http://localhost:8088';
const data = JSON.parse(open('./data.json'));

export const options = {
  vus: Number(__ENV.VUS || 20),
  duration: __ENV.DURATION || '30s',
  thresholds: { checks: ['rate>0.99'], 'http_req_duration': ['p(95)<1500'] },
};

export default function () {
  const user = (__VU - 1) % data.tokens.length;
  // Each virtual user walks its own sequence of jobs, so every request is a new bid.
  const job = data.jobs[(user * 7 + __ITER) % data.jobs.length];
  const res = http.post(`${BASE}/api/v1/jobs/${job}/bids`, JSON.stringify({
    amount: '500.00', delivery_days: 7, cover_letter: 'Load test proposal with enough text to be valid.',
  }), {
    headers: {
      Authorization: `Bearer ${data.tokens[user]}`, 'Content-Type': 'application/json', Accept: 'application/json',
      'Idempotency-Key': `k6-bid-${user}-${job}`,
    },
    responseCallback: http.expectedStatuses(201, 409),
  });
  check(res, { 'bid accepted or already placed': (r) => r.status === 201 || r.status === 409 });
  sleep(1);
}
