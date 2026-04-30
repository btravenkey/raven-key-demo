#!/usr/bin/env node
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const BUNDLE_PATH = path.join(
  ROOT,
  'ravenkey-autonomous',
  '05-status',
  'sprint-2-latest-evidence-bundle.md'
);

if (!fs.existsSync(BUNDLE_PATH)) {
  throw new Error('sprint2_evidence_bundle_missing');
}

const content = fs.readFileSync(BUNDLE_PATH, 'utf8');
const requiredMarkers = [
  '- latest_verifier_pack:',
  '- latest_gate_result:',
  'ravenkey-autonomous/05-status/release-readiness-summary.md: present',
  'ravenkey-autonomous/05-status/sprint-2-readiness-snapshot.json: present',
  'ravenkey-autonomous/05-status/demo-flow-report.json: present',
  'ravenkey-autonomous/05-status/summary-consistency.md: present',
];

for (const marker of requiredMarkers) {
  if (!content.includes(marker)) {
    throw new Error(`sprint2_evidence_bundle_missing_marker:${marker}`);
  }
}

process.stdout.write('RAVENKEY_SPRINT2_EVIDENCE_BUNDLE_CHECK_PASS\n');
