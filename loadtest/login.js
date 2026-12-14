// k6 load test: log in, open the dashboard, log out.
// Logging in hashes the password, which uses a lot of CPU. That is what makes the app scale.
//
//   BASE_URL  address of the app (required)
//   MAX_VUS   peak number of simulated users (default 40)
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL;
const MAX_VUS = parseInt(__ENV.MAX_VUS || '40', 10);

export const options = {
  // New connection for every request, like separate visitors. With reused connections
  // Kubernetes cannot send traffic to newly started pods.
  noConnectionReuse: true,
  stages: [
    { duration: '30s', target: Math.ceil(MAX_VUS / 4) }, // warm up
    { duration: '1m', target: MAX_VUS },                 // ramp up
    { duration: '3m', target: MAX_VUS },                 // hold the peak
    { duration: '30s', target: 0 },                      // stop
  ],
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<3000'],
    checks: ['rate>0.99'],
  },
};

function csrfToken(response) {
  return response.html().find('input[name=_token]').first().attr('value');
}

// Runs once: creates the user every simulated visitor logs in as.
export function setup() {
  const user = {
    name: 'Load Test',
    email: `k6-${Date.now()}@example.com`,
    password: 'secret123',
  };

  const form = http.get(`${BASE_URL}/register`);
  const res = http.post(`${BASE_URL}/register`, {
    _token: csrfToken(form),
    name: user.name,
    email: user.email,
    password: user.password,
    password_confirmation: user.password,
  });

  if (res.status !== 200 || !res.url.endsWith('/home')) {
    throw new Error(`Could not register the test user (status ${res.status}, ${res.url})`);
  }

  return user;
}

export default function (user) {
  const loginPage = http.get(`${BASE_URL}/login`);
  check(loginPage, { 'login page loads': (r) => r.status === 200 });

  const dashboard = http.post(`${BASE_URL}/login`, {
    _token: csrfToken(loginPage),
    email: user.email,
    password: user.password,
  });
  check(dashboard, {
    'login reaches the dashboard': (r) => r.status === 200 && r.url.endsWith('/home'),
    'dashboard shows the user': (r) => r.body.includes('Welcome, Load Test'),
  });

  const out = http.post(`${BASE_URL}/logout`, { _token: csrfToken(dashboard) });
  check(out, { 'logout works': (r) => r.status === 200 });

  sleep(1);
}
