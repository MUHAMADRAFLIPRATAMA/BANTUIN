import http from 'k6/http';
import { check, sleep } from 'k6';

// Uji beban NFR-02/NFR-03: 100 pengguna bersamaan melihat katalog.
// Jalankan:
//   k6 run tests/load/catalog.js
// Opsional:
//   BASE_URL=http://localhost:8000 k6 run tests/load/catalog.js
export const options = {
  vus: 100,
  duration: '2m',
  thresholds: {
    http_req_duration: ['p(95)<500'],
    http_req_failed: ['rate<0.01'],
  },
};

const BASE_URL = __ENV.BASE_URL || 'http://localhost:8000';
const QUERIES = ['jilid', 'desain', 'les', 'fotografi', 'kebersihan'];

export default function () {
  const query = QUERIES[Math.floor(Math.random() * QUERIES.length)];
  const category = Math.random() > 0.5 ? '&kategori=desain-grafis' : '';

  const responses = http.batch([
    ['GET', `${BASE_URL}/api/services?q=${query}${category}`, null, { tags: { name: 'search' } }],
    ['GET', `${BASE_URL}/api/categories`, null, { tags: { name: 'categories' } }],
    ['GET', `${BASE_URL}/api/meeting-points`, null, { tags: { name: 'meeting-points' } }],
  ]);

  responses.forEach((response) => {
    check(response, { 'status 200': (r) => r.status === 200 });
  });

  sleep(1);
}
