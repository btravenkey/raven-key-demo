#!/usr/bin/env node
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const REPORT_JSON = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-report.json');
const REPORT_MD = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-report.md');
const INDEX_JSON = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-runs-index.json');

execFileSync(process.execPath, [path.join(ROOT, 'ravenkey-app', 'run-demo-flow.js')], {
  cwd: ROOT,
  stdio: 'inherit',
});

const report = JSON.parse(fs.readFileSync(REPORT_JSON, 'utf8'));
if (report.overall !== 'pass') {
  throw new Error('demo_flow_not_pass');
}
if (!Array.isArray(report.steps) || report.steps.length < 3) {
  throw new Error('demo_flow_step_count_invalid');
}
if (!fs.existsSync(REPORT_MD)) {
  throw new Error('demo_flow_markdown_missing');
}
if (!fs.existsSync(INDEX_JSON)) {
  throw new Error('demo_flow_index_json_missing');
}

const index = JSON.parse(fs.readFileSync(INDEX_JSON, 'utf8'));
if (!Array.isArray(index.runs) || index.runs.length === 0) {
  throw new Error('demo_flow_index_runs_missing');
}
if (index.runs[0].overall !== 'pass') {
  throw new Error('demo_flow_index_latest_not_pass');
}
if (!Array.isArray(report.artifacts)) {
  throw new Error('demo_flow_artifacts_missing');
}
const requiredArtifacts = [
  'ravenkey-autonomous/05-status/sprint-2-latest-evidence-bundle.md',
  'ravenkey-autonomous/05-status/summary-consistency.md',
];
for (const artifact of requiredArtifacts) {
  if (!report.artifacts.includes(artifact)) {
    throw new Error(`demo_flow_required_artifact_missing:${artifact}`);
  }
}

process.stdout.write('RAVENKEY_DEMO_FLOW_CHECK_PASS\n');
