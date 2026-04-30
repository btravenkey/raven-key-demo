#!/usr/bin/env node
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const OUT = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'sprint-2-latest-evidence-bundle.md');

function exists(relPath) {
  return fs.existsSync(path.join(ROOT, relPath));
}

function main() {
  const files = [
    'ravenkey-autonomous/05-status/release-readiness-summary.md',
    'ravenkey-autonomous/05-status/sprint-2-readiness-snapshot.json',
    'ravenkey-autonomous/05-status/sprint-2-readiness-snapshot.md',
    'ravenkey-autonomous/05-status/summary-consistency.md',
    'ravenkey-autonomous/05-status/demo-flow-report.json',
    'ravenkey-autonomous/05-status/demo-flow-report.md',
    'ravenkey-autonomous/05-status/demo-flow-runs-index.json',
    'ravenkey-autonomous/05-status/demo-flow-runs-index.md',
    'ravenkey-autonomous/05-status/import-dry-run-summary.json',
    'ravenkey-autonomous/05-status/sync-handshake-report.json',
    'ravenkey-autonomous/05-status/sync-handshake-report.md',
    'docs/ravenkey-hosted-control-plane-v0.md',
    'ravenkey-autonomous/03-plan/sprint-2-execution-board.md',
  ];

  const lines = [
    '# Sprint 2 Latest Evidence Bundle',
    `- generated_utc: ${new Date().toISOString()}`,
  ];

  const evidenceRoot = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'evidence-packs');
  let latestVerifierPack = 'unknown';
  let latestGateLine = 'unknown';
  if (fs.existsSync(evidenceRoot)) {
    const packs = fs
      .readdirSync(evidenceRoot)
      .filter((d) => d.startsWith('verifier-'))
      .map((d) => {
        const full = path.join(evidenceRoot, d);
        return { d, full, mtime: fs.statSync(full).mtimeMs };
      })
      .sort((a, b) => b.mtime - a.mtime);
    if (packs.length > 0) {
      latestVerifierPack = `ravenkey-autonomous/05-status/evidence-packs/${packs[0].d}`;
      const gatePath = path.join(packs[0].full, 'gate-result.txt');
      if (fs.existsSync(gatePath)) {
        const gateLines = fs.readFileSync(gatePath, 'utf8').trim().split('\n');
        latestGateLine = gateLines[gateLines.length - 1] || 'unknown';
      }
    }
  }

  lines.push(`- latest_verifier_pack: ${latestVerifierPack}`);
  lines.push(`- latest_gate_result: ${latestGateLine}`);
  lines.push('');
  lines.push('## Included Artifacts');

  for (const file of files) {
    lines.push(`- ${file}: ${exists(file) ? 'present' : 'missing'}`);
  }
  lines.push('');

  fs.writeFileSync(OUT, lines.join('\n'));
  process.stdout.write(`RAVENKEY_SPRINT2_EVIDENCE_BUNDLE_WRITTEN ${OUT}\n`);
}

main();
