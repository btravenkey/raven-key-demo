#!/usr/bin/env node
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const ROOT = path.resolve(__dirname, '..');
const DEFAULT_JSON = path.join(
  ROOT,
  'ravenkey-autonomous',
  '05-status',
  'sync-handshake-report.json'
);
const DEFAULT_MD = path.join(
  ROOT,
  'ravenkey-autonomous',
  '05-status',
  'sync-handshake-report.md'
);

function parseArgs(argv) {
  const args = {
    outJson: DEFAULT_JSON,
    outMd: DEFAULT_MD,
  };
  for (let i = 2; i < argv.length; i += 1) {
    const token = argv[i];
    if (token === '--out-json' && argv[i + 1]) {
      args.outJson = path.resolve(argv[i + 1]);
      i += 1;
    } else if (token === '--out-md' && argv[i + 1]) {
      args.outMd = path.resolve(argv[i + 1]);
      i += 1;
    }
  }
  return args;
}

function randomId(prefix) {
  return `${prefix}_${crypto.randomBytes(6).toString('hex')}`;
}

function makeHandshake() {
  const now = new Date();
  const expires = new Date(now.getTime() + 24 * 60 * 60 * 1000);
  const nodeId = randomId('node');
  const registrationToken = randomId('regtok');
  const enrollmentToken = randomId('enroll');
  const syncCredentialId = randomId('synccred');

  const publicKeyPem = [
    '-----BEGIN PUBLIC KEY-----',
    Buffer.from(`ravenkey:${nodeId}`).toString('base64'),
    '-----END PUBLIC KEY-----',
  ].join('\n');

  const registrationPayload = {
    node_id: nodeId,
    node_name: 'ravenkey-client-dev',
    node_version: '0.1.0-sprint2',
    public_key: publicKeyPem,
    capabilities: ['items', 'collections', 'assets', 'config'],
    requested_scope: 'sync:write',
    requested_at: now.toISOString(),
  };

  const registrationAck = {
    accepted: true,
    enrollment_token: enrollmentToken,
    token_expires_at: expires.toISOString(),
    issued_scope: 'sync:write',
  };

  const credentialExchange = {
    accepted: true,
    sync_credential_id: syncCredentialId,
    rotation_seconds: 86400,
    not_before: now.toISOString(),
    not_after: expires.toISOString(),
  };

  return {
    registrationPayload,
    registrationAck,
    credentialExchange,
    localContext: {
      registration_token: registrationToken,
      node_id: nodeId,
    },
  };
}

function validateHandshake(handshake) {
  const checks = [];
  const p = handshake.registrationPayload;
  const a = handshake.registrationAck;
  const c = handshake.credentialExchange;

  checks.push({
    check: 'registration_payload_shape',
    pass: Boolean(p.node_id && p.public_key && p.requested_scope),
  });
  checks.push({
    check: 'registration_ack_shape',
    pass: Boolean(a.accepted === true && a.enrollment_token && a.token_expires_at),
  });
  checks.push({
    check: 'credential_exchange_shape',
    pass: Boolean(c.accepted === true && c.sync_credential_id && c.rotation_seconds > 0),
  });
  checks.push({
    check: 'scope_match',
    pass: p.requested_scope === a.issued_scope,
  });

  const passCount = checks.filter((c0) => c0.pass).length;
  return {
    checks,
    passCount,
    totalChecks: checks.length,
    overall: passCount === checks.length ? 'pass' : 'fail',
  };
}

function writeReports(args, handshake, validation) {
  fs.mkdirSync(path.dirname(args.outJson), { recursive: true });
  fs.mkdirSync(path.dirname(args.outMd), { recursive: true });

  const jsonPayload = {
    timestamp_utc: new Date().toISOString(),
    mode: 'local_simulation',
    spec_version: 'sync-v0',
    overall: validation.overall,
    summary: {
      pass_checks: validation.passCount,
      total_checks: validation.totalChecks,
    },
    registration_payload: handshake.registrationPayload,
    registration_ack: handshake.registrationAck,
    credential_exchange: handshake.credentialExchange,
    checks: validation.checks,
  };

  fs.writeFileSync(args.outJson, `${JSON.stringify(jsonPayload, null, 2)}\n`);

  const md = [
    '# Sync Handshake Report',
    `- timestamp_utc: ${jsonPayload.timestamp_utc}`,
    `- mode: ${jsonPayload.mode}`,
    `- spec_version: ${jsonPayload.spec_version}`,
    `- overall: ${jsonPayload.overall}`,
    `- pass_checks: ${validation.passCount}`,
    `- total_checks: ${validation.totalChecks}`,
    '',
    '## Checks',
    ...validation.checks.map((c0) => `- ${c0.check}: ${c0.pass ? 'pass' : 'fail'}`),
    '',
    '## Registration Payload',
    `- node_id: ${handshake.registrationPayload.node_id}`,
    `- requested_scope: ${handshake.registrationPayload.requested_scope}`,
    '',
    '## Registration Ack',
    `- accepted: ${handshake.registrationAck.accepted}`,
    `- enrollment_token: ${handshake.registrationAck.enrollment_token}`,
    '',
    '## Credential Exchange',
    `- accepted: ${handshake.credentialExchange.accepted}`,
    `- sync_credential_id: ${handshake.credentialExchange.sync_credential_id}`,
    `- rotation_seconds: ${handshake.credentialExchange.rotation_seconds}`,
    '',
  ].join('\n');

  fs.writeFileSync(args.outMd, md);
}

function main() {
  const args = parseArgs(process.argv);
  const handshake = makeHandshake();
  const validation = validateHandshake(handshake);
  writeReports(args, handshake, validation);
  process.stdout.write(`RAVENKEY_SYNC_HANDSHAKE_${validation.overall.toUpperCase()} ${args.outJson}\n`);
}

main();
