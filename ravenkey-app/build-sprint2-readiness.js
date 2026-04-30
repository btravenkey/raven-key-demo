#!/usr/bin/env node
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const STATUS_DIR = path.join(ROOT, 'ravenkey-autonomous', '05-status');
const OUT_JSON = path.join(STATUS_DIR, 'sprint-2-readiness-snapshot.json');
const OUT_MD = path.join(STATUS_DIR, 'sprint-2-readiness-snapshot.md');

function exists(relPath) {
  return fs.existsSync(path.join(ROOT, relPath));
}

function readJson(relPath) {
  return JSON.parse(fs.readFileSync(path.join(ROOT, relPath), 'utf8'));
}

function buildSnapshot() {
  const checks = [
    {
      id: 'rk201_standalone_app',
      required: ['ravenkey-app/server.js', 'ravenkey-app/check-ravenkey-app-static.js'],
    },
    {
      id: 'rk202_import_dry_run',
      required: ['ravenkey-app/import-dry-run.js', 'ravenkey-autonomous/05-status/import-dry-run-summary.json'],
    },
    {
      id: 'rk203_sync_handshake',
      required: [
        'ravenkey-app/sync-handshake-sim.js',
        'ravenkey-autonomous/05-status/sync-handshake-report.json',
        'ravenkey-autonomous/05-status/sync-handshake-report.md',
      ],
    },
    {
      id: 'rk204_hosted_control_plane_doc',
      required: ['docs/ravenkey-hosted-control-plane-v0.md', 'ravenkey-app/check-hosted-control-plane-doc.js'],
    },
    {
      id: 'rk205_demo_flow',
      required: [
        'ravenkey-app/run-demo-flow.js',
        'ravenkey-app/check-demo-flow.js',
        'ravenkey-autonomous/05-status/demo-flow-report.json',
        'ravenkey-autonomous/05-status/demo-flow-runs-index.md',
      ],
    },
  ];

  const results = checks.map((check) => {
    const missing = check.required.filter((p) => !exists(p));
    return {
      id: check.id,
      status: missing.length === 0 ? 'pass' : 'fail',
      missing,
    };
  });

  let demoOverall = 'unknown';
  if (exists('ravenkey-autonomous/05-status/demo-flow-report.json')) {
    demoOverall = readJson('ravenkey-autonomous/05-status/demo-flow-report.json').overall || 'unknown';
  }

  const passCount = results.filter((r) => r.status === 'pass').length;
  let summaryConsistency = 'unknown';
  if (exists('ravenkey-autonomous/05-status/summary-consistency.md')) {
    const consistencyMd = fs.readFileSync(
      path.join(ROOT, 'ravenkey-autonomous/05-status/summary-consistency.md'),
      'utf8'
    );
    const match = consistencyMd.match(/^- status:\s*([a-z_]+)/m);
    if (match && match[1]) {
      summaryConsistency = match[1];
    }
  }
  const overall = passCount === results.length && demoOverall === 'pass' ? 'pass' : 'provisional';

  return {
    timestamp_utc: new Date().toISOString(),
    overall,
    summary: {
      pass_checks: passCount,
      total_checks: results.length,
      demo_flow_overall: demoOverall,
      summary_consistency_status: summaryConsistency,
    },
    checks: results,
  };
}

function writeSnapshot(snapshot) {
  fs.writeFileSync(OUT_JSON, `${JSON.stringify(snapshot, null, 2)}\n`);

  const lines = [
    '# Sprint 2 Readiness Snapshot',
    `- timestamp_utc: ${snapshot.timestamp_utc}`,
    `- overall: ${snapshot.overall}`,
    `- pass_checks: ${snapshot.summary.pass_checks}`,
    `- total_checks: ${snapshot.summary.total_checks}`,
    `- demo_flow_overall: ${snapshot.summary.demo_flow_overall}`,
    `- summary_consistency_status: ${snapshot.summary.summary_consistency_status}`,
    '',
    '## Checks',
  ];

  for (const check of snapshot.checks) {
    lines.push(`- ${check.id}: ${check.status}`);
    if (check.missing.length > 0) {
      lines.push(`- ${check.id}_missing: ${check.missing.join(', ')}`);
    }
  }
  lines.push('');

  fs.writeFileSync(OUT_MD, lines.join('\n'));
}

function main() {
  const snapshot = buildSnapshot();
  writeSnapshot(snapshot);
  process.stdout.write(`RAVENKEY_SPRINT2_SNAPSHOT_${snapshot.overall.toUpperCase()} ${OUT_JSON}\n`);
}

main();
