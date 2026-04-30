#!/usr/bin/env node
const { spawn } = require('child_process');
const http = require('http');

const port = Number(process.env.RAVENKEY_APP_PORT || 4210);
const child = spawn(process.execPath, ['ravenkey-app/server.js'], {
  env: { ...process.env, RAVENKEY_APP_PORT: String(port) },
  stdio: ['ignore', 'pipe', 'pipe'],
});

function request(path) {
  return new Promise((resolve, reject) => {
    const req = http.get({ hostname: '127.0.0.1', port, path, timeout: 4000 }, (res) => {
      let body = '';
      res.on('data', (chunk) => { body += chunk; });
      res.on('end', () => resolve({ statusCode: res.statusCode, body }));
    });
    req.on('error', reject);
    req.on('timeout', () => {
      req.destroy(new Error(`timeout:${path}`));
    });
  });
}

async function run() {
  await new Promise((r) => setTimeout(r, 400));
  const health = await request('/health');
  const version = await request('/version');

  if (health.statusCode !== 200) throw new Error('health_failed');
  if (version.statusCode !== 200) throw new Error('version_failed');

  process.stdout.write('RAVENKEY_APP_CHECK_PASS\n');
}

run()
  .catch((err) => {
    process.stderr.write(`RAVENKEY_APP_CHECK_FAIL: ${err.message}\n`);
    process.exitCode = 1;
  })
  .finally(() => {
    child.kill('SIGTERM');
  });
