<?php

declare(strict_types=1);

namespace Provemark\C2paVerifier\Report;

/**
 * The status codes of C2PA 2.4 §15.2.2 this verifier can emit, verbatim
 * (SPEC-010; SPEC-011 adds the three assertion.hashedURI / undeclared
 * codes, SPEC-012 the six of the data hash, SPEC-014 the two of the
 * signing credential's trust, SPEC-015 signingCredential.expired, SPEC-017 the six of the timestamp, SPEC-018 assertion.action.malformed). No word of our own: a case enters here only
 * through the spec that emits it. One code comes from an older table:
 * signingCredential.expired, in the C2PA 1.0–2.1 tables and gone from 2.2
 * on, kept because c2pa-rs still emits it; 2.4 names that case
 * claimSignature.outsideValidity (§15.8.2). Success, informational and
 * failure are the table's three kinds: the successes are
 * claimSignature.validated, assertion.hashedURI.match, assertion.dataHash.match and
 * signingCredential.trusted; the one informational so far is
 * assertion.dataHash.additionalExclusionsPresent.
 */
enum StatusCode: string
{
    case ClaimSignatureValidated = 'claimSignature.validated';
    // SPEC-039: a success, beside every verified signature, as c2patool reports it (C2PA 2.4 §15.8 names it)
    case ClaimSignatureInsideValidity = 'claimSignature.insideValidity';
    case ClaimSignatureMismatch = 'claimSignature.mismatch';
    case ClaimSignatureMissing = 'claimSignature.missing';
    case AlgorithmUnsupported = 'algorithm.unsupported';
    case SigningCredentialInvalid = 'signingCredential.invalid';
    case ClaimMissing = 'claim.missing';
    case ClaimMultiple = 'claim.multiple';
    case ClaimCborInvalid = 'claim.cbor.invalid';
    case ClaimMalformed = 'claim.malformed';
    case AssertionJsonInvalid = 'assertion.json.invalid';
    // SPEC-088: an assertion's CBOR that does not decode (§15.10.3.1), as c2pa-rs logs it; it was general.error
    case AssertionCborInvalid = 'assertion.cbor.invalid';
    case AssertionMissing = 'assertion.missing';
    // SPEC-040: a claim entry naming another manifest (§15.10.3.1)
    case AssertionOutsideManifest = 'assertion.outsideManifest';
    case AssertionHashedUriMatch = 'assertion.hashedURI.match';
    case AssertionHashedUriMismatch = 'assertion.hashedURI.mismatch';
    // SPEC-034 amendment 3: an icon that is not a hashed URI (§10.2.3.2, §15.10.3.3), as c2pa 0.91.11 reports it
    case HashedUriMissing = 'hashedURI.missing';
    case AssertionUndeclared = 'assertion.undeclared';
    case AssertionActionMalformed = 'assertion.action.malformed';
    case AssertionActionIngredientMismatch = 'assertion.action.ingredientMismatch';   // SPEC-033
    case AssertionActionSoftBindingMissing = 'assertion.action.softBindingMissing';   // SPEC-033
    case AssertionExternalReferenceMalformed = 'assertion.external-reference.malformed';   // SPEC-032
    case AssertionCloudDataMalformed = 'assertion.cloud-data.malformed';   // SPEC-063
    case AssertionCloudDataHardBinding = 'assertion.cloud-data.hardBinding';   // SPEC-063
    case AssertionCloudDataActions = 'assertion.cloud-data.actions';   // SPEC-063
    case ManifestTextCorruptedWrapper = 'manifest.text.corruptedWrapper';   // SPEC-060 amendment 3
    case ManifestTextMultipleWrappers = 'manifest.text.multipleWrappers';   // SPEC-060 amendment 3; not emitted since amendment 4 (C2PA 2.5: no manifest)
    case AssertionTimestampMalformed = 'assertion.timestamp.malformed';   // SPEC-064
    case AssertionAlternativeContentRepresentationMalformed = 'assertion.alternativeContentRepresentation.malformed';   // SPEC-065
    case AssertionAlternativeContentRepresentationHashMismatch = 'assertion.alternativeContentRepresentation.hashMismatch';   // SPEC-065
    case AssertionAlternativeContentRepresentationMatch = 'assertion.alternativeContentRepresentation.match';   // SPEC-065
    case AssertionDataHashMatch = 'assertion.dataHash.match';
    case AssertionDataHashMismatch = 'assertion.dataHash.mismatch';
    case AssertionBmffHashMatch = 'assertion.bmffHash.match';
    case AssertionBmffHashMismatch = 'assertion.bmffHash.mismatch';
    case AssertionDataHashMalformed = 'assertion.dataHash.malformed';
    case AssertionDataHashAdditionalExclusionsPresent = 'assertion.dataHash.additionalExclusionsPresent';
    case ClaimHardBindingsMissing = 'claim.hardBindings.missing';
    case AssertionMultipleHardBindings = 'assertion.multipleHardBindings';
    case SigningCredentialTrusted = 'signingCredential.trusted';
    case SigningCredentialUntrusted = 'signingCredential.untrusted';
    case SigningCredentialExpired = 'signingCredential.expired';
    case TimeStampValidated = 'timeStamp.validated';
    case TimeStampTrusted = 'timeStamp.trusted';
    case TimeStampMalformed = 'timeStamp.malformed';
    case TimeStampMismatch = 'timeStamp.mismatch';
    case TimeStampOutsideValidity = 'timeStamp.outsideValidity';
    case TimeStampUntrusted = 'timeStamp.untrusted';
    case IngredientManifestValidated = 'ingredient.manifest.validated';
    case IngredientManifestMismatch = 'ingredient.manifest.mismatch';
    case IngredientManifestMissing = 'ingredient.manifest.missing';
    case IngredientUnknownProvenance = 'ingredient.unknownProvenance';
    case AssertionIngredientMalformed = 'assertion.ingredient.malformed';
    case ManifestUpdateInvalid = 'manifest.update.invalid';
    case ManifestUpdateWrongParents = 'manifest.update.wrongParents';
    case ManifestMultipleParents = 'manifest.multipleParents';
    // SPEC-030: revocation as far as it can be known without a network — the OCSP
    // responses a signer staples into its own signature. The header carrying them is
    // unprotected, so a stapled response may lower trust and never raise it.
    case SigningCredentialOcspRevoked = 'signingCredential.ocsp.revoked';
    case SigningCredentialOcspNotRevoked = 'signingCredential.ocsp.notRevoked';
    case SigningCredentialOcspUnknown = 'signingCredential.ocsp.unknown';
    case SigningCredentialOcspSkipped = 'signingCredential.ocsp.skipped';
    // SPEC-086: the caller's revocation source was asked and gave nothing usable (C2PA 2.4 §15.9.2); informational
    case SigningCredentialOcspInaccessible = 'signingCredential.ocsp.inaccessible';
    // SPEC-035: redactions (C2PA 2.4 §6.8, §15.10.3.1) and the claim-signature method an ingredient
    // whose manifest lost a redacted assertion is checked by instead of its box hash (§15.11.3.3.1)
    case AssertionActionRedacted = 'assertion.action.redacted';
    case AssertionNotRedacted = 'assertion.notRedacted';
    case AssertionSelfRedacted = 'assertion.selfRedacted';
    case IngredientClaimSignatureValidated = 'ingredient.claimSignature.validated';
    case IngredientClaimSignatureMismatch = 'ingredient.claimSignature.mismatch';
    case IngredientClaimSignatureMissing = 'ingredient.claimSignature.missing';
    // SPEC-036: a redacted hard binding (§6.8; the §15 table, which deprecates assertion.dataHash.redacted for it)
    case AssertionHardBindingRedacted = 'assertion.hardBinding.redacted';
    // SPEC-037: a c2pa.redacted action whose reference resolves to nothing (§15.10.3.2.3)
    case AssertionActionRedactionMismatch = 'assertion.action.redactionMismatch';
    // SPEC-038 (amendment 1): the shape c2pa-rs refuses before it hashes (§15 table)
    case AssertionBmffHashMalformed = 'assertion.bmffHash.malformed';
    // SPEC-038: informational — exclusions beyond the C2PA box, ftyp and mfra (as c2patool 0.28.0 reports it)
    case AssertionBmffHashAdditionalExclusionsPresent = 'assertion.bmffHash.additionalExclusionsPresent';
    // SPEC-090: the general box hash, for JPEG (C2PA 2.4 §15.12.3)
    case AssertionBoxesHashMatch = 'assertion.boxesHash.match';
    case AssertionBoxesHashMismatch = 'assertion.boxesHash.mismatch';
    case AssertionBoxesHashMalformed = 'assertion.boxesHash.malformed';
    case AssertionBoxesHashUnknownBox = 'assertion.boxesHash.unknownBox';
    case AssertionBoxesHashAdditionalExclusionsPresent = 'assertion.boxesHash.additionalExclusionsPresent';
    // SPEC-094: the multi-asset hash, read when the hard binding mismatches (C2PA 2.4 §15.12.4)
    case AssertionMultiAssetHashMatch = 'assertion.multiAssetHash.match';
    case AssertionMultiAssetHashMalformed = 'assertion.multiAssetHash.malformed';
    case AssertionMultiAssetHashMissingPart = 'assertion.multiAssetHash.missingPart';
    case AssertionMultiAssetHashMismatch = 'assertion.multiAssetHash.mismatch';
    // SPEC-095 amendment 1: the envelope of a CAWG identity assertion (CAWG Identity Assertion 1.4 §7.2)
    case CawgIdentityCborInvalid = 'cawg.identity.cbor.invalid';
    case CawgIdentityPadInvalid = 'cawg.identity.pad.invalid';
    case CawgIdentityAssertionMismatch = 'cawg.identity.assertion.mismatch';
    case CawgIdentityAssertionDuplicate = 'cawg.identity.assertion.duplicate';
    case CawgIdentityHardBindingMissing = 'cawg.identity.hard_binding_missing';
    case CawgIdentityHardBindingIncorrect = 'cawg.identity.hard_binding_incorrect';   // SPEC-095 amendment 20
    case CawgIdentitySigTypeUnknown = 'cawg.identity.sig_type.unknown';   // SPEC-095 amendment 21
    case CawgIdentityNetworkTrafficBlocked = 'cawg.identity.network_traffic_blocked';   // SPEC-095 amendment 27: never fetched
    // SPEC-095 amendment 2: the ICA credential (CAWG Identity Assertion 1.4 §8.1.5.6)
    case CawgIcaInvalidCoseSign1 = 'cawg.ica.invalid_cose_sign1';
    case CawgIcaInvalidAlg = 'cawg.ica.invalid_alg';
    case CawgIcaInvalidContentType = 'cawg.ica.invalid_content_type';
    case CawgIcaInvalidVerifiableCredential = 'cawg.ica.invalid_verifiable_credential';
    case CawgIcaInvalidIssuer = 'cawg.ica.invalid_issuer';
    case CawgIcaDidUnsupportedMethod = 'cawg.ica.did_unsupported_method';
    // SPEC-095 amendment 3: the issuer's key and the COSE signature (§8.1.5.2.3, §8.1.5.2.4)
    case CawgIcaDidUnavailable = 'cawg.ica.did_unavailable';
    case CawgIcaInvalidDidDocument = 'cawg.ica.invalid_did_document';
    case CawgIcaSignatureMismatch = 'cawg.ica.signature_mismatch';
    // SPEC-095 amendment 4: the issuer's trust (§8.1.5.2.3) and the success of §8.1.5.5
    case CawgIcaUntrustedIssuer = 'cawg.ica.untrusted_issuer';
    case CawgIcaCredentialValid = 'cawg.ica.credential_valid';
    case CawgIcaValidFromMissing = 'cawg.ica.valid_from.missing';
    case CawgIcaValidFromInvalid = 'cawg.ica.valid_from.invalid';
    case CawgIcaValidUntilInvalid = 'cawg.ica.valid_until.invalid';
    case CawgIcaSignerPayloadMismatch = 'cawg.ica.signer_payload.mismatch';
    case CawgIcaVerifiedIdentitiesMissing = 'cawg.ica.verified_identities.missing';
    case CawgIcaVerifiedIdentitiesInvalid = 'cawg.ica.verified_identities.invalid';
    // SPEC-095 amendment 13: the credential's own time stamp (§8.1.5.2.5)
    case CawgIcaTimeStampValidated = 'cawg.ica.time_stamp.validated';
    case CawgIcaTimeStampInvalid = 'cawg.ica.time_stamp.invalid';

    // SPEC-095 amendment 14: the credential's revocation status (§8.1.5.2.7), both failures
    case CawgIcaRevocationUnsupported = 'cawg.ica.revocation.unsupported';

    case CawgIcaRevocationUnavailable = 'cawg.ica.revocation.unavailable';

    // SPEC-095 amendment 15: a status list the caller gave (§8.1.5.2.7)
    case CawgIcaCredentialNotRevoked = 'cawg.ica.credential.not_revoked';

    case CawgIcaCredentialRevoked = 'cawg.ica.credential.revoked';
    // SPEC-096: the identity's outcome and revocation (CAWG Identity Assertion 1.4 §7.2)
    case CawgIdentityTrusted = 'cawg.identity.trusted';
    case CawgIdentityWellFormed = 'cawg.identity.well-formed';
    case CawgIdentityCredentialRevoked = 'cawg.identity.credential_revoked';
    // SPEC-096: the cawg.x509.cose credential (§8.2.2.4); time_of_signing.* and ocsp.inaccessible left out on purpose
    case CawgX509AlgorithmUnsupported = 'cawg.x509.algorithm.unsupported';
    case CawgX509CredentialTrusted = 'cawg.x509.credential.trusted';
    case CawgX509CredentialUntrusted = 'cawg.x509.credential.untrusted';
    case CawgX509SignatureValidated = 'cawg.x509.signature.validated';
    case CawgX509SignatureMismatch = 'cawg.x509.signature.mismatch';
    case CawgX509SignatureInsideValidity = 'cawg.x509.signature.inside_validity';
    case CawgX509SignatureOutsideValidity = 'cawg.x509.signature.outside_validity';
    case CawgX509TimeStampTrusted = 'cawg.x509.time_stamp.trusted';
    case CawgX509TimeStampValidated = 'cawg.x509.time_stamp.validated';
    case CawgX509TimeStampMalformed = 'cawg.x509.time_stamp.malformed';
    case CawgX509TimeStampMismatch = 'cawg.x509.time_stamp.mismatch';
    case CawgX509TimeStampUntrusted = 'cawg.x509.time_stamp.untrusted';
    case CawgX509TimeStampOutsideValidity = 'cawg.x509.time_stamp.outside_validity';
    case CawgX509TimeStampCredentialInvalid = 'cawg.x509.time_stamp.credential_invalid';
    case CawgX509OcspNotRevoked = 'cawg.x509.ocsp.not_revoked';
    case CawgX509OcspSkipped = 'cawg.x509.ocsp.skipped';
    case CawgX509OcspUnknown = 'cawg.x509.ocsp.unknown';
    case GeneralError = 'general.error';

    public function isSuccess(): bool
    {
        return $this === self::ClaimSignatureValidated || $this === self::ClaimSignatureInsideValidity || $this === self::AssertionHashedUriMatch || $this === self::AssertionDataHashMatch || $this === self::AssertionBmffHashMatch || $this === self::AssertionBoxesHashMatch || $this === self::SigningCredentialTrusted
            || $this === self::TimeStampValidated || $this === self::TimeStampTrusted
            || $this === self::IngredientManifestValidated   // SPEC-021: the ingredient's manifest box hashed as recorded
            || $this === self::AssertionAlternativeContentRepresentationMatch   // SPEC-065
            || $this === self::AssertionMultiAssetHashMatch   // SPEC-094
            || $this === self::CawgIcaCredentialValid   // SPEC-095 amendment 4 (CAWG 1.4 §8.1.5.5)
            || $this === self::CawgIcaTimeStampValidated || $this === self::CawgIcaCredentialNotRevoked   // SPEC-095 amendment 13 (§8.1.5.2.5); its twin .invalid a failure (§8.1.5.6)
            || $this === self::CawgIdentityTrusted || $this === self::CawgIdentityWellFormed   // SPEC-096 (CAWG 1.4 §7.2)
            || $this === self::CawgX509CredentialTrusted || $this === self::CawgX509SignatureValidated || $this === self::CawgX509SignatureInsideValidity
            || $this === self::CawgX509TimeStampTrusted || $this === self::CawgX509TimeStampValidated || $this === self::CawgX509OcspNotRevoked   // SPEC-096 (§8.2.2.4)
            || $this === self::SigningCredentialOcspNotRevoked;   // SPEC-030 — and its explanation says how little that proves
    }

    public function isInformational(): bool
    {
        // every timeStamp failure is informational: a broken timestamp costs the time, never the verdict (C2PA 2.4 §15; c2pa-rs; SPEC-017)
        return $this === self::AssertionDataHashAdditionalExclusionsPresent
            || $this === self::IngredientUnknownProvenance                 // SPEC-020: an ingredient without a manifest (§15.11.3.3)
            || $this === self::IngredientClaimSignatureValidated           // SPEC-035: as c2patool 0.28.0 records it
            || $this === self::AssertionBmffHashAdditionalExclusionsPresent   // SPEC-038, as its data-hash twin
            || $this === self::AssertionBoxesHashAdditionalExclusionsPresent   // SPEC-090, as its twins
            || $this === self::TimeStampMalformed || $this === self::TimeStampMismatch || $this === self::TimeStampOutsideValidity || $this === self::TimeStampUntrusted
            // SPEC-030: a response this verifier could not use costs nothing. The header is
            // unsigned, so failing a file over one would let an attacker deny any valid asset
            // by editing a byte no signature covers.
            || $this === self::SigningCredentialOcspSkipped || $this === self::SigningCredentialOcspUnknown
            || $this === self::SigningCredentialOcspInaccessible   // SPEC-086: an unanswered query, as c2pa-rs records it
            // SPEC-096: the identity's time stamp and revocation, informational as CAWG 1.4 §8.2.2.4 names them
            || $this === self::CawgX509TimeStampMalformed || $this === self::CawgX509TimeStampMismatch || $this === self::CawgX509TimeStampUntrusted
            || $this === self::CawgX509TimeStampOutsideValidity || $this === self::CawgX509TimeStampCredentialInvalid
            || $this === self::CawgX509OcspSkipped || $this === self::CawgX509OcspUnknown;
    }

    public function isFailure(): bool
    {
        return ! $this->isSuccess() && ! $this->isInformational();
    }
}
