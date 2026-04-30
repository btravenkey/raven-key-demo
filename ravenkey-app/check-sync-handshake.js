#!/usr/bin/env node
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const JSON_OUT = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'sync-handshake-report.json');
const MD_OUT = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'sync-handshake-report.md');

execFileSync(process.execPath, [path.join(ROOT, 'ravenkey-app', 'sync-handshake-sim.js')], {
  cwd: ROOT,
  stdio: 'inherit',
});

const report = JSON.parse(fs.readFileSync(JSON_OUT, 'utf8'));
if (report.overall !== 'pass') {
  throw new Error('sync_handshake_overall_not_pass');
}
if (!Array.isArray(report.checks) || report.checks.length === 0) {
  throw new Error('sync_handshake_checks_missing');
}
if (!fs.existsSync(MD_OUT)) {
  throw new Error('sync_handshake_markdown_missing');
}

process.stdout.write('RAVENKEY_SYNC_HANDSHAKE_CHECK_PASS\n');
