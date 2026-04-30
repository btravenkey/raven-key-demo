#!/usr/bin/env node
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const JSON_OUT = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'sprint-2-readiness-snapshot.json');
const MD_OUT = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'sprint-2-readiness-snapshot.md');

execFileSync(process.execPath, [path.join(ROOT, 'ravenkey-app', 'build-sprint2-readiness.js')], {
  cwd: ROOT,
  stdio: 'inherit',
});

const report = JSON.parse(fs.readFileSync(JSON_OUT, 'utf8'));
if (!Array.isArray(report.checks) || report.checks.length < 5) {
  throw new Error('sprint2_snapshot_checks_invalid');
}
if (!fs.existsSync(MD_OUT)) {
  throw new Error('sprint2_snapshot_markdown_missing');
}

process.stdout.write('RAVENKEY_SPRINT2_SNAPSHOT_CHECK_PASS\n');
