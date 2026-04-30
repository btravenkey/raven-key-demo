#!/usr/bin/env node
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const DOC_PATH = path.join(ROOT, 'docs', 'ravenkey-hosted-control-plane-v0.md');

if (!fs.existsSync(DOC_PATH)) {
  throw new Error('hosted_control_plane_doc_missing');
}

const content = fs.readFileSync(DOC_PATH, 'utf8');
const requiredMarkers = [
  '## Component Map',
  '## Tenant/Node Config Model (v0 Draft)',
  '## Deployment Topology Options',
  '## Recommended v0 Direction',
  '`POST /v0/nodes/register`',
];

for (const marker of requiredMarkers) {
  if (!content.includes(marker)) {
    throw new Error(`hosted_control_plane_doc_missing_marker:${marker}`);
  }
}

process.stdout.write('RAVENKEY_HOSTED_CONTROL_PLANE_DOC_CHECK_PASS\n');
