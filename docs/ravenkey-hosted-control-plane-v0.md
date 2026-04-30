# Ravenkey Hosted Control Plane v0

## Purpose
Define the first hosted architecture that can manage client nodes for enrollment, sync, publish, updates, and administrative operations.

## Component Map

### 1) Control API
- Responsibilities:
  - Node registration and lifecycle
  - Tenant/project administration
  - Policy distribution
- Core endpoints (v0 draft):
  - `POST /v0/nodes/register`
  - `POST /v0/nodes/:nodeId/credentials/exchange`
  - `GET /v0/tenants/:tenantId/policies`

### 2) Identity + Credential Service
- Responsibilities:
  - Enrollment token issuance
  - Sync credential rotation
  - Signature verification key management
- Notes:
  - Short-lived tokens
  - Mandatory rotation window (default 24h)

### 3) Sync Ingestion Service
- Responsibilities:
  - Accept signed append-only node events
  - Validate envelope + signatures
  - Deduplicate by `event_id`
- Envelope baseline:
  - `event_id`, `node_id`, `stream`, `entity_id`, `op`, `revision`, `occurred_at`, `payload`, `payload_hash`, `sig`

### 4) Event Log + Materialization
- Responsibilities:
  - Immutable event storage
  - Per-stream materialized read models for admin/search/publish
- Notes:
  - Ordering guarantee per `(node_id, stream)`
  - Replay from last acknowledged event

### 5) Publish + Distribution Service
- Responsibilities:
  - Package publication snapshots
  - Drive downstream site/exhibit publication
  - Emit publish audit events

### 6) Update Orchestrator
- Responsibilities:
  - Node version inventory
  - Update channel assignment (stable/preview)
  - Update rollout + rollback controls

### 7) Operations + Verifier Interface
- Responsibilities:
  - Health/status aggregation
  - Incident state and remediation signals
  - Evidence artifact index for release decisions

## Tenant/Node Config Model (v0 Draft)

```json
{
  "tenant": {
    "tenant_id": "tenant_abc123",
    "name": "Example Archive Org",
    "region": "us-west",
    "policy_profile": "default-v0"
  },
  "project": {
    "project_id": "proj_ravenkey_main",
    "slug": "main-archive",
    "publish_mode": "manual_approve"
  },
  "node": {
    "node_id": "node_local_a1",
    "display_name": "Ravenkey Node A1",
    "version": "0.1.0",
    "channel": "stable",
    "enrollment": {
      "status": "enrolled",
      "credential_rotation_seconds": 86400
    },
    "sync": {
      "mode": "node_to_cloud_required",
      "last_ack_event_id": "01H...",
      "backoff_profile": "exp_jitter_v0"
    }
  }
}
```

## Deployment Topology Options

### Option A: Single-Tenant Stack (Simpler)
- Best for: private institutional deployments
- Characteristics:
  - One control-plane instance per tenant
  - Strong isolation, simpler compliance boundaries
  - Higher operational overhead per tenant

### Option B: Multi-Tenant Shared Control Plane (Scalable)
- Best for: SaaS network mode
- Characteristics:
  - Shared services with tenant-scoped data isolation
  - Lower unit cost, centralized operations
  - Requires stricter authz and noisy-neighbor controls

## Recommended v0 Direction
- Start with Option A semantics in code contracts (clear isolation boundaries).
- Implement data model and service interfaces that can be promoted to Option B without breaking node contracts.
- Keep node protocol stable across both deployment modes.

## Near-Term Implementation Hooks
- RK-203 handshake simulation maps to:
  - registration + credential exchange contracts
- RK-205 demo flow maps to:
  - basic node lifecycle verification and artifact evidence
