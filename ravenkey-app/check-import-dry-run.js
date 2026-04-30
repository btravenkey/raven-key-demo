#!/usr/bin/env node
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const OUT = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'import-dry-run-summary.json');

execFileSync(process.execPath, [path.join(ROOT, 'ravenkey-app', 'import-dry-run.js'), '--out', OUT], {
  cwd: ROOT,
  stdio: 'inherit',
});

const summary = JSON.parse(fs.readFileSync(OUT, 'utf8'));
if (summary.mode !== 'dry_run') {
  throw new Error('summary_mode_invalid');
}
if (!summary.sources || !summary.sources.wordpress || !summary.sources.omeka) {
  throw new Error('summary_sources_missing');
}
if (typeof summary.totals?.read !== 'number' || summary.totals.read <= 0) {
  throw new Error('summary_total_read_invalid');
}
if (summary.target_write_adapter?.status !== 'stubbed') {
  throw new Error('target_write_adapter_status_invalid');
}

process.stdout.write('RAVENKEY_IMPORT_DRY_RUN_CHECK_PASS\n');
