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
        if ($user->hasAnyRole(['finance', 'superadmin'])) {
            return true;
        }

        return $document->belongsToUser($user);
    }

    /**
     * Student / lecturer: may NOT upload documents.
     * Finance: can ONLY upload payment_proof documents.
     * Admin: can upload any allowed document category.
     */
    public function create(User $user, ?string $category = null): bool
    {
        if ($user->hasRole('superadmin')) {
            return $category === null || in_array($category, Document::ALLOWED_CATEGORIES, true);
        }

        if ($user->hasRole('finance')) {
            return $category === Document::CATEGORY_PAYMENT_PROOF;
        }

        return false;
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
        if ($user->hasAnyRole(['finance', 'superadmin'])) {
            return true;
        }

        return $document->belongsToUser($user);
    }

    /**
     * Only admin can soft-delete documents.
     * Finance and students may not delete.
     */
    public function delete(User $user, Document $document): bool
    {
        return $user->hasRole('superadmin');
    }
}
