<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/**
 * Authorization policy for document access.
 *
 * VM1 is the authoritative authorization boundary for all document operations.
 * The storage provider (VM2) has no knowledge of user identity or SIAKAD permissions.
 * ALL authorization decisions are made here, server-side.
 */
class DocumentPolicy
{
    /**
     * Student: can list their own documents only.
     * Admin roles: can list all documents.
     */
    public function viewAny(User $user): bool
    {
        return true; // Filtering to own docs is enforced in the controller/service
    }

    /**
     * Student: can view their own document metadata.
     * Admin roles: can view any document metadata.
     */
    public function view(User $user, Document $document): bool
    {
        if ($user->hasAnyRole(['finance', 'academic_admin', 'super_admin'])) {
            return true;
        }

        return $document->belongsToUser($user);
    }

    /**
     * Student: may NOT upload documents (admin-upload only in Phase 9).
     * Finance admin: can upload payment_proof documents.
     * Academic admin: can upload khs, transcript, letter documents.
     * Super admin: can upload any document.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['finance', 'academic_admin', 'super_admin']);
    }

    /**
     * Student: can download their own private documents (signed URL).
     * Admin roles: can download any document.
     *
     * Note: Even with policy approval, expired documents should be rejected
     * at the service layer (expired_at check).
     */
    public function download(User $user, Document $document): bool
    {
        if ($user->hasAnyRole(['finance', 'academic_admin', 'super_admin'])) {
            return true;
        }

        return $document->belongsToUser($user);
    }

    /**
     * Only super_admin and academic_admin can soft-delete documents.
     * Finance admin and students may not delete.
     */
    public function delete(User $user, Document $document): bool
    {
        return $user->hasAnyRole(['academic_admin', 'super_admin']);
    }
}
