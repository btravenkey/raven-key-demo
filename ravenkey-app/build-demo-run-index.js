#!/usr/bin/env node
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const RUNS_DIR = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-runs');
const OUT_MD = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-runs-index.md');
const OUT_JSON = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'demo-flow-runs-index.json');

function loadRuns() {
  if (!fs.existsSync(RUNS_DIR)) {
    return [];
  }
  return fs
    .readdirSync(RUNS_DIR)
    .filter((f) => f.endsWith('.json'))
    .map((f) => {
      const p = path.join(RUNS_DIR, f);
      const report = JSON.parse(fs.readFileSync(p, 'utf8'));
      return {
        file: f,
        timestamp: report.timestamp_utc || 'unknown',
        overall: report.overall || 'unknown',
        passSteps: report.summary?.pass_steps ?? 'unknown',
        totalSteps: report.summary?.total_steps ?? 'unknown',
      };
    })
    .sort((a, b) => String(b.timestamp).localeCompare(String(a.timestamp)));
}

function buildMarkdown(runs) {
  const lines = [
    '# Demo Flow Run Index',
    `- generated_utc: ${new Date().toISOString()}`,
    `- total_runs: ${runs.length}`,
    '',
    '## Latest Runs',
  ];

  if (runs.length === 0) {
    lines.push('- none');
    lines.push('');
    return lines.join('\n');
  }

  for (const run of runs.slice(0, 20)) {
    lines.push(`- ${run.timestamp} | overall=${run.overall} | steps=${run.passSteps}/${run.totalSteps} | ${run.file}`);
  }
  lines.push('');
  return lines.join('\n');
}

function main() {
  const runs = loadRuns();
  const md = buildMarkdown(runs);
  const json = {
    generated_utc: new Date().toISOString(),
    total_runs: runs.length,
    runs: runs.slice(0, 50),
  };
  fs.writeFileSync(OUT_JSON, `${JSON.stringify(json, null, 2)}\n`);
  fs.writeFileSync(OUT_MD, md);
  process.stdout.write(`RAVENKEY_DEMO_RUN_INDEX_WRITTEN ${OUT_MD}\n`);
}

main();
