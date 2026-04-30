#!/usr/bin/env node
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const serverPath = path.join(ROOT, 'ravenkey-app', 'server.js');
const packagePath = path.join(ROOT, 'package.json');

const serverCode = fs.readFileSync(serverPath, 'utf8');
const pkg = JSON.parse(fs.readFileSync(packagePath, 'utf8'));

if (!serverCode.includes("req.url === '/health'")) {
  throw new Error('health_endpoint_missing');
}
if (!serverCode.includes("req.url === '/version'")) {
  throw new Error('version_endpoint_missing');
}
if (!pkg.scripts || pkg.scripts['start:ravenkey-app'] !== 'node ravenkey-app/server.js') {
  throw new Error('start_script_missing_or_invalid');
}

process.stdout.write('RAVENKEY_APP_STATIC_CHECK_PASS\n');
