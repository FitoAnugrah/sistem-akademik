"use client";

import React, { useEffect, useState, use } from "react";
import Link from "next/link";
import {
  ArrowLeft,
  FileText,
  Download,
  Shield,
  RotateCw,
  Calendar,
  HardDrive,
  FileCode,
} from "lucide-react";
import { Skeleton } from "@/components/common/LoadingSkeleton";
import { ErrorState } from "@/components/common/ErrorState";
import { Button } from "@/components/ui/button";
import { getDocumentDetail, getDocumentDownloadUrl } from "@/lib/api/document";
import { getApiErrorMessage } from "@/lib/api/client";
import type { DocumentItem } from "@/types/document";

interface PageProps {
  params: Promise<{ id: string }>;
}

export default function DocumentDetailPage({ params }: PageProps) {
  const { id } = use(params);

  const [document, setDocument] = useState<DocumentItem | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const [isDownloading, setIsDownloading] = useState<boolean>(false);

  const fetchDetail = async () => {
    try {
      setIsLoading(true);
      setError(null);
      const data = await getDocumentDetail(id);
      setDocument(data);
    } catch (err: unknown) {
      setError(getApiErrorMessage(err));
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    let cancelled = false;
    getDocumentDetail(id)
      .then((data) => {
        if (!cancelled) {
          setDocument(data);
          setError(null);
        }
      })
      .catch((err: unknown) => {
        if (!cancelled) {
          setError(getApiErrorMessage(err));
        }
      })
      .finally(() => {
        if (!cancelled) {
          setIsLoading(false);
        }
      });
    return () => {
      cancelled = true;
    };
  }, [id]);

  const handleDownload = async () => {
    if (!document) return;
    try {
      setIsDownloading(true);
      const res = await getDocumentDownloadUrl(document.id);
      if (res?.download_url) {
        window.open(res.download_url, "_blank", "noopener,noreferrer");
      }
    } catch (err: unknown) {
      alert(
        err instanceof Error
          ? err.message
          : "Gagal membuat tautan unduhan dokumen aman."
      );
    } finally {
      setIsDownloading(false);
    }
  };

  if (isLoading) {
    return (
      <div className="space-y-6">
        <Skeleton className="h-8 w-48 rounded" />
        <Skeleton className="h-64 w-full rounded-2xl" />
      </div>
    );
  }

  if (error || !document) {
    return (
      <div className="space-y-6">
        <Link href="/documents">
          <Button variant="ghost" size="sm" className="gap-2">
            <ArrowLeft className="h-4 w-4" />
            Kembali ke Daftar Dokumen
          </Button>
        </Link>
        <ErrorState
          title="Dokumen Tidak Ditemukan"
          description={error ?? "Informasi dokumen tidak dapat diakses."}
          onRetry={fetchDetail}
        />
      </div>
    );
  }

  return (
    <div className="space-y-6 max-w-4xl">
      {/* Back button */}
      <div>
        <Link href="/documents">
          <Button variant="ghost" size="sm" className="gap-2 text-gray-600 hover:text-gray-900">
            <ArrowLeft className="h-4 w-4" />
            Kembali ke Daftar Dokumen
          </Button>
        </Link>
      </div>

      {/* Main Document Card */}
      <div className="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        {/* Card Header Banner */}
        <div className="bg-gradient-to-r from-blue-600 to-indigo-700 px-6 py-8 text-white">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div className="flex items-start gap-4">
              <div className="p-3 bg-white/10 backdrop-blur rounded-xl">
                <FileText className="h-8 w-8 text-white" />
              </div>
              <div>
                <span className="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white/20 text-white mb-2">
                  {document.category_label}
                </span>
                <h1 className="text-xl sm:text-2xl font-bold">{document.title}</h1>
                {document.description && (
                  <p className="text-blue-100 text-sm mt-1">{document.description}</p>
                )}
              </div>
            </div>

            <Button
              onClick={handleDownload}
              disabled={isDownloading}
              className="bg-white text-blue-700 hover:bg-blue-50 font-semibold gap-2 shadow-md flex-shrink-0"
            >
              {isDownloading ? (
                <RotateCw className="h-4 w-4 animate-spin" />
              ) : (
                <Download className="h-4 w-4" />
              )}
              Unduh Berkas
            </Button>
          </div>
        </div>

        {/* Card Body Metadata */}
        <div className="p-6 space-y-6">
          <h2 className="text-base font-semibold text-gray-900">Informasi Berkas</h2>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="flex items-center gap-3 p-3.5 rounded-xl bg-gray-50 border border-gray-100">
              <HardDrive className="h-5 w-5 text-gray-400" />
              <div>
                <p className="text-xs text-gray-500">Ukuran File</p>
                <p className="text-sm font-medium text-gray-900">
                  {document.file_size_label} ({document.file_size_bytes.toLocaleString()} bytes)
                </p>
              </div>
            </div>

            <div className="flex items-center gap-3 p-3.5 rounded-xl bg-gray-50 border border-gray-100">
              <FileCode className="h-5 w-5 text-gray-400" />
              <div>
                <p className="text-xs text-gray-500">Tipe MIME</p>
                <p className="text-sm font-medium text-gray-900">{document.mime_type}</p>
              </div>
            </div>

            <div className="flex items-center gap-3 p-3.5 rounded-xl bg-gray-50 border border-gray-100">
              <Calendar className="h-5 w-5 text-gray-400" />
              <div>
                <p className="text-xs text-gray-500">Waktu Diunggah</p>
                <p className="text-sm font-medium text-gray-900">
                  {new Date(document.created_at).toLocaleString("id-ID", {
                    dateStyle: "medium",
                    timeStyle: "short",
                  })}
                </p>
              </div>
            </div>

            <div className="flex items-center gap-3 p-3.5 rounded-xl bg-gray-50 border border-gray-100">
              <Shield className="h-5 w-5 text-gray-400" />
              <div>
                <p className="text-xs text-gray-500">Tingkat Privasi</p>
                <p className="text-sm font-medium text-gray-900">
                  {document.is_private ? "Private SIAKAD (Signed URL)" : "Public Cloud"}
                </p>
              </div>
            </div>
          </div>

          {/* Security Notice Box */}
          <div className="rounded-xl bg-blue-50 border border-blue-200 p-4 text-xs text-blue-800 space-y-1">
            <p className="font-semibold flex items-center gap-1.5">
              <Shield className="h-4 w-4" />
              Perlindungan Hak Akses Dokumen
            </p>
            <p className="text-blue-700">
              Dokumen ini disimpan di storage terisolasi dan hanya dapat diakses melalui URL sementara bertanda tangan digital (HMAC signed) yang berlaku selama 15 menit. Tautan unduhan dibuat khusus untuk sesi mahasiswa Anda dan tidak dapat dibagikan kepada publik.
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}
