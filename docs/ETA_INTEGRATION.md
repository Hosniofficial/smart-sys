# Egyptian ETA e-Invoicing Integration

## Status

This repository contains a tenant-scoped foundation for Egyptian ETA e-Invoicing:

- tenant-scoped ETA document state,
- OAuth 2.0 client credentials support,
- invoice JSON payload construction,
- JSON document serialization,
- CAdES/CMS signing hooks,
- submission and document-details polling,
- duplicate/submission-state persistence,
- sale edit/void protection after an ETA document is submitted.

This is not a complete ETA production integration. Electronic receipts, credit/debit notes,
official cancellation, notifications, and tax calculations other than the currently supported
`T1` are not implemented. Non-EGP invoices are rejected rather than converted. The integration
is not production-certified until it is tested successfully against ETA Preproduction with
the taxpayer's official eSeal certificate and account.

## Official references

- Production SDK: https://sdk.invoicing.eta.gov.eg/
- Preproduction SDK: https://sdk.preprod.invoicing.eta.gov.eg/
- Document submission: https://sdk.invoicing.eta.gov.eg/einvoicingapi/01-submit-documents/
- Document details: https://sdk.invoicing.eta.gov.eg/einvoicingapi/11-get-document-details/
- Signature creation: https://sdk.invoicing.eta.gov.eg/signature-creation/
- Serialization: https://sdk.invoicing.eta.gov.eg/document-serialization-approach/
- Code tables: https://sdk.invoicing.eta.gov.eg/codes/

## Required owner inputs

- registered taxpayer registration number,
- taxpayer activity code,
- Preproduction/Production Client ID and Client Secret,
- Preproduction/Production eSeal X.509 certificate,
- private key or PFX/P12 archive and password,
- ETA branch ID for each issuing branch,
- issuer address fields,
- GS1/EGS item codes,
- ETA unit codes,
- applicable tax type, subtype, and rate for every item,
- customer receiver type and address/tax registration fields where required.

Do not place secrets or private-key files in the repository or in application logs.

## Database migration

Review the migration status, then apply the migration on a restorable database:

```powershell
php database/migrate.php status
php database/migrate.php up --confirm-irreversible --backup-reference=REAL_RESTORABLE_BACKUP_ID
```

This integration adds migrations `056_create_eta_integration_foundation`,
`057_create_eta_tenant_configuration`, and `058_create_eta_attempt_history`.

## Configuration

`ETA_ENABLED` is a platform-level kill switch. OAuth credentials, taxpayer identity,
certificate, branch/taxpayer address, receiver threshold, and environment are configured
separately for each tenant through Settings > ETA. Customer receiver data and product
item/unit/tax mappings are managed with their respective records.

Generate `ETA_CONFIG_ENCRYPTION_KEY` with:

```powershell
php scripts/generate_eta_config_key.php
```

Set the generated base64 value in the API environment before saving tenant credentials.
Credentials are authenticated-encrypted with AES-256-GCM using OpenSSL. Back up the key
securely and retain it across deployments; losing or changing it makes stored credentials
unreadable. Never store it in the repository or database.

The optional `ETA_IDENTITY_BASE_URL`, `ETA_API_BASE_URL`, and `ETA_REQUEST_TIMEOUT_SECONDS`
variables in `.env.production.example` are platform overrides. Leave the base URLs unset
unless a documented environment-specific need requires an override.

The default PreProd endpoints are:

- identity: `https://id.preprod.eta.gov.eg`
- API: `https://api.preprod.invoicing.eta.gov.eg`

Production endpoints must only be enabled after PreProd validation:

- identity: `https://id.eta.gov.eg`
- API: `https://api.invoicing.eta.gov.eg`

## API endpoints

- `POST /api/v1/sales/{id}/eta/submit`
- `GET /api/v1/sales/{id}/eta/status`
- `POST /api/v1/sales/{id}/eta/poll`

Submission requires `sale.create`; status and polling require `sale.view`.

## Submission lifecycle

1. ERP creates and validates the sale.
2. The ETA payload is built and validated.
3. The document is serialized and signed.
4. The signed payload is submitted.
5. `submissionUUID`, ETA UUID, and long ID are persisted.
6. Document details are polled until `valid`, `invalid`, `rejected`, or `cancelled`.
7. ERP internal sale status remains separate from ETA state.

The system prevents automatic re-POST after an ambiguous submission result; such documents
are marked `submission_unknown` and need manual reconciliation before any further action.
It also prevents editing or internal void of a sale after it enters ETA processing.

## Validation boundary

The current unit tests validate local payload/configuration behavior and migrations only.
They do not prove that ETA accepts the document signature, payload, tax codes, or taxpayer
configuration. Before production, run the documented ETA scenarios in Preproduction with
non-production data, valid tenant credentials, and the official certificate. The signature
hook currently uses OpenSSL CMS; this alone does not prove CAdES-BES compliance.

## Signing limitation

ETA requires a Base64-encoded CAdES-BES signature over the SHA-256 hash of the canonical
document. A generic OpenSSL CMS signature is not sufficient. The integration now requires
an explicit `OPENSSL_CMS_CADES` capability and DER output; when PHP/OpenSSL does not expose
that capability, signing fails closed and the document is not submitted. This runtime still
requires an ETA-compatible signer and successful Preproduction validation before sending
documents can be enabled.

The eReceipt solution is a separate integration path. Its official flow requires POS
authentication and activation, POS identity headers, a receipt UUID/previous-UUID chain,
and receipt-specific schema and validation. Those workflows are not implemented by the
eInvoicing endpoints in this repository.
