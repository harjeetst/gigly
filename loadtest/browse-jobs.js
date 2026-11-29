import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE_URL || 'http://localhost:8088';
const data = JSON.parse(open('./data.json'));

export const options = {
  vus: Number(__ENV.VUS || 20),
  duration: __ENV.DURATION || '30s',
  thresholds: { http_req_failed: ['rate<0.01'], 'http_req_duration{page:api}': ['p(95)<800'], 'http_req_duration{page:web}': ['p(95)<1500'] },
};

export default function () {
  const token = data.tokens[(__VU - 1) % data.tokens.length];
  const sorts = ['newest', 'budget_high', 'budget_low'];
  const api = http.get(`${BASE}/api/v1/jobs?page%5Bsize%5D=12&sort=${sorts[__ITER % 3]}`, {
    headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' }, tags: { page: 'api' },
  });
  check(api, { 'api 200': (r) => r.status === 200 });
  check(http.get(`${BASE}/jobs`, { tags: { page: 'web' } }), { 'web 200': (r) => r.status === 200 });
  sleep(1);
}
