import type { ClaimStatus, OrganizationRole } from "./types";

/**
 * The single place in the frontend that maps roles to capabilities.
 *
 * This mirrors the backend role map (config/permissions.php) for the
 * Milestone 1, Milestone 2, Milestone 3, and Milestone 4 surface, and is used to
 * enable or hide controls. It is a usability aid, not a security
 * boundary: the backend enforces every permission and the UI must
 * handle 403 responses gracefully.
 */

function isOneOf(
  role: OrganizationRole | null | undefined,
  allowed: OrganizationRole[],
): boolean {
  return role !== null && role !== undefined && allowed.includes(role);
}

const SHIPMENT_EDITORS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

const SHIPMENT_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
];

const CUSTOMIZATION_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
];

const SHIPMENT_EXPORTERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "billing_staff",
];

const EVIDENCE_UPLOADERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
  "billing_staff",
];

const CLAIM_CREATORS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "billing_staff",
];

const CLAIM_REVIEWERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
];

const CLAIM_PAYMENT_RECORDERS: OrganizationRole[] = [
  "owner",
  "admin",
  "billing_staff",
];

const CLAIM_EVIDENCE_ATTACHERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
  "billing_staff",
];

const REQUIREMENT_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
];

// ViewReports in the backend map also covers viewers: they can read
// reports but cannot export them.
const REPORT_VIEWERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "billing_staff",
  "viewer",
];

const REPORT_EXPORTERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "billing_staff",
];

// ViewAnalytics in the backend map: every role that can view
// claims can view analytics, including dispatchers and viewers.
// Exporting still needs export-reports.
const ANALYTICS_VIEWERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
  "billing_staff",
  "viewer",
];

const AUDIT_LOG_VIEWERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
];

const OPERATIONS_VIEWERS: OrganizationRole[] = ["owner", "admin"];

const SECURITY_VIEWERS: OrganizationRole[] = ["owner", "admin"];

// ManageBilling in the backend map (config/permissions.php):
// Owner, Admin, and Billing Staff. Viewers, dispatchers, and
// operations managers can see the plan catalog but not the
// subscription, invoices, or billing actions.
const BILLING_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "billing_staff",
];

export function canManageOrganization(role: OrganizationRole | null | undefined): boolean {
  return role === "owner" || role === "admin";
}

export function canManageMembers(role: OrganizationRole | null | undefined): boolean {
  return role === "owner" || role === "admin";
}

export function canManageInvitations(role: OrganizationRole | null | undefined): boolean {
  return role === "owner" || role === "admin";
}

export function canCreateShipments(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_EDITORS);
}

export function canEditShipments(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_EDITORS);
}

export function canArchiveShipments(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_MANAGERS);
}

export function canImportShipments(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_MANAGERS);
}

export function canExportShipments(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_EXPORTERS);
}

export function canExportClaims(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_EXPORTERS);
}

export function canManageCustomization(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CUSTOMIZATION_MANAGERS);
}

export function canManageEvents(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_EDITORS);
}

export function canDeleteEvents(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_MANAGERS);
}

export function canUploadEvidence(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, EVIDENCE_UPLOADERS);
}

export function canDeleteEvidence(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_MANAGERS);
}

export function canVerifyEvidence(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SHIPMENT_EXPORTERS);
}

export function canCreateClaims(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CLAIM_CREATORS);
}

export function canEditClaims(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CLAIM_CREATORS);
}

export function canReviewClaims(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CLAIM_REVIEWERS);
}

export function canSubmitClaims(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CLAIM_CREATORS);
}

export function canRecordClaimPayments(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CLAIM_PAYMENT_RECORDERS);
}

export function canAttachClaimEvidence(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CLAIM_EVIDENCE_ATTACHERS);
}

export function canGenerateClaimPackages(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CLAIM_CREATORS);
}

export function canManageEvidenceRequirements(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, REQUIREMENT_MANAGERS);
}

export function canManageDeadlines(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, CLAIM_CREATORS);
}

export function canViewReports(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, REPORT_VIEWERS);
}

export function canExportReports(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, REPORT_EXPORTERS);
}

export function canViewAnalytics(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, ANALYTICS_VIEWERS);
}

export function canViewAuditLogs(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, AUDIT_LOG_VIEWERS);
}

export function canViewOperations(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, OPERATIONS_VIEWERS);
}

export function canViewSecurity(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SECURITY_VIEWERS);
}

export function canManageBilling(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, BILLING_MANAGERS);
}

// ManageSupport in the backend map (config/permissions.php):
// Owner and Admin. They triage tickets, change statuses, and
// write internal notes. Every member may open a ticket and
// reply on it.
const SUPPORT_MANAGERS: OrganizationRole[] = ["owner", "admin"];

export function canManageSupport(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, SUPPORT_MANAGERS);
}

// ManageEmailIntake in the backend map (config/permissions.php):
// Owner, Admin, Operations Manager, and Dispatcher. They manage
// inbound addresses and match, unmatch, and dismiss inbound
// emails. Every member may list and read them.
const EMAIL_INTAKE_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageEmailIntake(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, EMAIL_INTAKE_MANAGERS);
}

// Owner, Admin, Operations Manager, and Dispatcher. They manage
// saved CSV mappings, schedules, sync runs, and error
// correction. Every member may list and read import history.
const IMPORT_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageImports(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, IMPORT_MANAGERS);
}

// Owner, Admin, Operations Manager, and Dispatcher. They manage
// TMS provider connections, connection tests, sync runs, and
// integration settings. Every member may list integrations and
// read sync runs.
const TMS_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageTmsIntegrations(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, TMS_MANAGERS);
}

// Owner, Admin, Operations Manager, and Dispatcher. They manage
// Slack and Teams channels, channel tests, driver evidence
// links, and resends. Every member may list channels,
// deliveries, and links.
const COMMUNICATION_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageCommunications(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, COMMUNICATION_MANAGERS);
}

// Owner, Admin, Operations Manager, and Dispatcher. They manage
// the claim payment ledger, claim balances, and reconciliation
// reports. Every member may read the ledger, balances, summary,
// and reports. Nothing here moves real money.
const RECONCILIATION_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageReconciliation(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, RECONCILIATION_MANAGERS);
}

// ManageWorkflows in the backend map (config/permissions.php):
// Owner, Admin, Operations Manager, and Dispatcher. They
// configure workflows, test them, and retry failed runs. Every
// member may list workflows and read runs. Creating or changing
// a workflow needs the Starter plan or better.
const WORKFLOW_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageWorkflows(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, WORKFLOW_MANAGERS);
}

// ManageDocumentProcessing in the backend map
// (config/permissions.php): Owner, Admin, Operations Manager,
// and Dispatcher. They process documents, verify extracted
// fields, link shipments, and reject extractions. Every member
// may list extractions and read the accuracy monitor.
// Processing and verification need the Starter plan or better.
const DOCUMENT_PROCESSING_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageDocumentProcessing(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, DOCUMENT_PROCESSING_MANAGERS);
}

/**
 * Whether the role may move a claim to the given target status.
 * Mirrors the backend ClaimPolicy: submitting needs the submit
 * permission, review outcomes need the review permission, and the
 * remaining moves need the edit permission. Paid is never a
 * transition target; payments go through record-payment only.
 */
export function canTransitionClaimTo(
  role: OrganizationRole | null | undefined,
  target: ClaimStatus,
): boolean {
  switch (target) {
    case "submitted":
      return canSubmitClaims(role);
    case "ready_to_submit":
    case "accepted":
    case "partially_accepted":
    case "rejected":
      return canReviewClaims(role);
    case "paid":
      return false;
    default:
      return canEditClaims(role);
  }
}

// ManageApiKeys in the backend map (config/permissions.php):
// Owner, Admin, Operations Manager, and Dispatcher. They
// create, rotate, and revoke public API keys. Key management
// also needs the Starter plan or better: the Free plan is
// refused with a 402.
const API_KEY_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageApiKeys(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, API_KEY_MANAGERS);
}

// ManageIntegrations in the backend map
// (config/permissions.php): Owner, Admin, Operations
// Manager, and Dispatcher. They manage webhook endpoints and
// accounting connections. Integration management also needs
// the Starter plan or better: the Free plan is refused with
// a 402.
const INTEGRATION_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
  "dispatcher",
];

export function canManageIntegrations(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, INTEGRATION_MANAGERS);
}

// ManageEnterprise in the backend map (config/permissions.php):
// Owner, Admin, and Operations Manager. They manage security
// policies, retention purges, disaster recovery drills, alert
// rules, SLOs, load tests, and security assessments. Enterprise
// management also needs the Growth plan or better: lower plans
// are refused with a 402.
const ENTERPRISE_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
];

export function canManageEnterprise(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, ENTERPRISE_MANAGERS);
}

// ManageAgency in the backend map (config/permissions.php):
// Owner, Admin, and Operations Manager. They manage partner
// links, carrier management, the agency dashboard, consolidated
// reporting, referral codes, commission rules, and reseller
// workflows. Agency management also needs the Agency plan:
// every other plan is refused with a 402.
const AGENCY_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
];

export function canManageAgency(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, AGENCY_MANAGERS);
}

// ManageBranding in the backend map (config/permissions.php):
// Owner, Admin, and Operations Manager. They edit branding
// and email templates. Branding writes also need the Agency
// plan: every other plan is refused with a 402. Agency
// partners scoped to a carrier may set that carrier's
// branding through the agency surface instead.
const BRANDING_MANAGERS: OrganizationRole[] = [
  "owner",
  "admin",
  "operations_manager",
];

export function canManageBranding(role: OrganizationRole | null | undefined): boolean {
  return isOneOf(role, BRANDING_MANAGERS);
}

export function roleLabel(role: OrganizationRole): string {
  switch (role) {
    case "owner":
      return "Owner";
    case "admin":
      return "Admin";
    case "operations_manager":
      return "Operations Manager";
    case "dispatcher":
      return "Dispatcher";
    case "billing_staff":
      return "Billing Staff";
    case "viewer":
      return "Viewer";
  }
}
