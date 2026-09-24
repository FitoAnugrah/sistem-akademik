export type DocumentCategory = 'academic' | 'finance' | 'identity' | 'other';

export interface DocumentItem {
  id: string;
  student_id: string;
  category: DocumentCategory;
  category_label: string;
  title: string;
  description: string | null;
  mime_type: string;
  file_size_bytes: number;
  file_size_label: string;
  status: 'active' | 'archived' | 'expired';
  is_private: boolean;
  is_expired: boolean;
  issued_at: string | null;
  expires_at: string | null;
  created_at: string;
  metadata?: Record<string, unknown> | null;
}

export interface DocumentDownloadResult {
  download_url: string;
  expires_in_seconds: number;
  is_temporary: boolean;
  expires_at: string;
}

export interface DocumentFilterParams {
  category?: DocumentCategory | 'all';
  status?: string;
  page?: number;
  per_page?: number;
}
