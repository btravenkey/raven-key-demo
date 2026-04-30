#!/usr/bin/env node
const http = require('http');

const APP_VERSION = process.env.RAVENKEY_APP_VERSION || '0.1.0-sprint2';
const PORT = Number(process.env.RAVENKEY_APP_PORT || 4210);

function json(res, statusCode, body) {
  const payload = JSON.stringify(body);
  res.writeHead(statusCode, {
    'Content-Type': 'application/json; charset=utf-8',
    'Content-Length': Buffer.byteLength(payload),
  });
  res.end(payload);
}

const server = http.createServer((req, res) => {
  if (!req.url) {
    return json(res, 400, { error: 'missing_url' });
  }

  if (req.method === 'GET' && req.url === '/health') {
    return json(res, 200, {
      ok: true,
      service: 'ravenkey-app',
      status: 'healthy',
      timestamp_utc: new Date().toISOString(),
    });
  }

  if (req.method === 'GET' && req.url === '/version') {
    return json(res, 200, {
      service: 'ravenkey-app',
      version: APP_VERSION,
      node: process.version,
    });
  }

  return json(res, 404, {
    error: 'not_found',
    path: req.url,
  });
});

server.listen(PORT, () => {
  process.stdout.write(`ravenkey-app listening on :${PORT}\n`);
});

process.on('SIGINT', () => {
  server.close(() => process.exit(0));
});
process.on('SIGTERM', () => {
  server.close(() => process.exit(0));
});
