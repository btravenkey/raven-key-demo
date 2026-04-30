#!/usr/bin/env node
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const OUT_JSON = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-report.json');
const OUT_MD = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-report.md');
const OUT_ARCHIVE_DIR = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-runs');

function runStep(name, cmd, args) {
  const started = new Date().toISOString();
  try {
    execFileSync(cmd, args, {
      cwd: ROOT,
      encoding: 'utf8',
      stdio: ['ignore', 'pipe', 'pipe'],
    });
    return {
      name,
      status: 'pass',
      started_at: started,
      finished_at: new Date().toISOString(),
    };
  } catch (err) {
    return {
      name,
      status: 'fail',
      started_at: started,
      finished_at: new Date().toISOString(),
      error: String(err?.stderr || err?.message || 'unknown_error').trim(),
    };
  }
}

async function main() {
  const steps = [];
  steps.push(runStep('standalone_app_static_check', 'npm', ['run', 'check:ravenkey-app:static']));
  steps.push(runStep('import_dry_run_check', 'npm', ['run', 'check:import-dry-run']));
  steps.push(runStep('sync_handshake_check', 'npm', ['run', 'check:sync-handshake']));
  steps.push(runStep('hosted_control_plane_doc_check', 'npm', ['run', 'check:hosted-control-plane-doc']));
  steps.push(runStep('sprint2_evidence_bundle_check', 'npm', ['run', 'check:sprint2-evidence-bundle']));

  const passCount = steps.filter((s) => s.status === 'pass').length;
  const overall = passCount === steps.length ? 'pass' : 'fail';
  const artifacts = [
    'ravenkey-autonomous/05-status/import-dry-run-summary.json',
    'ravenkey-autonomous/05-status/sync-handshake-report.json',
    'ravenkey-autonomous/05-status/sync-handshake-report.md',
    'ravenkey-autonomous/05-status/sprint-2-readiness-snapshot.json',
    'ravenkey-autonomous/05-status/sprint-2-readiness-snapshot.md',
    'ravenkey-autonomous/05-status/summary-consistency.md',
    'ravenkey-autonomous/05-status/release-readiness-summary.md',
    'ravenkey-autonomous/05-status/sprint-2-latest-evidence-bundle.md',
    'ravenkey-autonomous/03-plan/sprint-2-execution-board.md',
    'docs/ravenkey-hosted-control-plane-v0.md',
    'ravenkey-autonomous/05-status/demo-flow-runs-index.json',
    'ravenkey-autonomous/05-status/demo-flow-runs-index.md',
  ];

  const report = {
    timestamp_utc: new Date().toISOString(),
    overall,
    summary: {
      pass_steps: passCount,
      total_steps: steps.length,
    },
    steps,
    artifacts,
  };

  fs.mkdirSync(path.dirname(OUT_JSON), { recursive: true });
  fs.mkdirSync(OUT_ARCHIVE_DIR, { recursive: true });
  fs.writeFileSync(OUT_JSON, `${JSON.stringify(report, null, 2)}\n`);
  const stamp = report.timestamp_utc.replace(/[-:]/g, '').replace(/\..+/, 'Z');
  const archiveJson = path.join(OUT_ARCHIVE_DIR, `demo-flow-${stamp}.json`);
  fs.writeFileSync(archiveJson, `${JSON.stringify(report, null, 2)}\n`);

  const md = [
    '# Demo Flow Report',
    `- timestamp_utc: ${report.timestamp_utc}`,
    `- overall: ${report.overall}`,
    `- pass_steps: ${report.summary.pass_steps}`,
    `- total_steps: ${report.summary.total_steps}`,
    '',
    '## Steps',
    ...steps.map((s) => `- ${s.name}: ${s.status}`),
    '',
    '## Artifacts',
    ...artifacts.map((a) => `- ${a}`),
    '',
  ].join('\n');
  fs.writeFileSync(OUT_MD, md);
  const archiveMd = path.join(OUT_ARCHIVE_DIR, `demo-flow-${stamp}.md`);
  fs.writeFileSync(archiveMd, md);
  execFileSync(process.execPath, [path.join(ROOT, 'ravenkey-app', 'build-demo-run-index.js')], {
    cwd: ROOT,
    stdio: ['ignore', 'pipe', 'pipe'],
  });

  process.stdout.write(`RAVENKEY_DEMO_FLOW_${overall.toUpperCase()} ${OUT_JSON}\n`);
  if (overall !== 'pass') {
    process.exitCode = 1;
  }
}

main();
