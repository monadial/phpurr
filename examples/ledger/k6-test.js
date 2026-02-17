/**
 * k6 load test for the PHPurr Money Ledger
 *
 * Install k6: https://k6.io/docs/getting-started/installation/
 *
 * Run:
 *   k6 run examples/ledger/k6-test.js
 *
 * Quick smoke test:
 *   k6 run --vus 5 --duration 5s examples/ledger/k6-test.js
 */

import http from "k6/http";
import { check, sleep } from "k6";

const BASE = __ENV.BASE_URL || "http://localhost:8080";

export const options = {
  stages: [
    { duration: "10s", target: 250 },
    { duration: "20s", target: 350 },
    { duration: "10s", target: 0 },
  ],
  thresholds: {
    http_req_duration: ["p(95)<500"],
    http_req_failed: ["rate<0.01"],
  },
};

export default function () {
  // POST /entries — create a ledger entry
  const amount = (Math.random() * 200 - 100).toFixed(2);
  const createRes = http.post(
    `${BASE}/entries`,
    JSON.stringify({
      description: `k6 entry ${Date.now()}`,
      amount: parseFloat(amount),
    }),
    { headers: { "Content-Type": "application/json" } },
  );
  check(createRes, {
    "create 201": (r) => r.status === 201,
    "has id": (r) => JSON.parse(r.body).id > 0,
  });

  // GET /balance
  const balanceRes = http.get(`${BASE}/balance`);
  check(balanceRes, {
    "balance 200": (r) => r.status === 200,
    "has balance": (r) => JSON.parse(r.body).balance !== undefined,
  });

  // GET /entries
  const listRes = http.get(`${BASE}/entries`);
  check(listRes, {
    "list 200": (r) => r.status === 200,
    "is array": (r) => Array.isArray(JSON.parse(r.body)),
  });

  sleep(0.1);
}
