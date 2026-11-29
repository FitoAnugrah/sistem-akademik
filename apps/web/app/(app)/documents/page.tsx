"use client";

import React, { useEffect, useState, useTransition } from "react";
import Link from "next/link";
import {
  FileText,
  Download,
  Shield,
  Clock,
  ArrowRight,
  RotateCw,
  FolderOpen,
  FileCheck,
} from "lucide-react";
import { PageHeader } from "@/components/common/PageHeader";
import { StatCard } from "@/components/common/StatCard";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { Skeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { getStudentDocuments, getDocumentDownloadUrl } from "@/lib/api/document";
import { getApiErrorMessage } from "@/lib/api/client";
import { toast } from "@/hooks/useToast";
import type { DocumentItem, DocumentCategory } from "@/types/document";
import { cn } from "@/lib/utils";

const CATEGORY_TABS: { key: DocumentCategory | "all"; label: string }[] = [
  { key: "all", label: "Semua Dokumen" },
  { key: "academic", label: "Akademik" },
  { key: "finance", label: "Keuangan" },
  { key: "identity", label: "Identitas" },
  { key: "other", label: "Lainnya" },
];

export default function DocumentsPage() {
  const [documents, setDocuments] = useState<DocumentItem[]>([]);
  const [activeCategory, setActiveCategory] = useState<DocumentCategory | "all">("all");
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const [downloadingId, setDownloadingId] = useState<string | null>(null);
  const [, startTransition] = useTransition();

  const fetchDocuments = async (cat: DocumentCategory | "all" = activeCategory) => {
    try {
      setIsLoading(true);
      setError(null);
      const data = await getStudentDocuments({
        category: cat,
      });
      setDocuments(data);
    } catch (err: unknown) {
      setError(getApiErrorMessage(err));
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    let cancelled = false;
    getStudentDocuments({ category: activeCategory })
      .then((data) => {
        if (!cancelled) {
          setDocuments(data);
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
  }, [activeCategory]);

  const handleDownload = async (doc: DocumentItem) => {
    try {
      setDownloadingId(doc.id);
      const res = await getDocumentDownloadUrl(doc.id);
      if (res?.download_url) {
        window.open(res.download_url, "_blank", "noopener,noreferrer");
      }
    } catch (err: unknown) {
      toast({
        title: "Gagal mengunduh dokumen",
        description:
          err instanceof Error
            ? err.message
            : "Gagal membuat tautan unduhan dokumen. Silakan coba lagi.",
        variant: "destructive",
      });
    } finally {
      setDownloadingId(null);
    }
  };

  const totalAcademic = documents.filter((d) => d.category === "academic").length;
  const totalFinance = documents.filter((d) => d.category === "finance").length;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Dokumen Mahasiswa"
        description="Akses berkas akademik resmi, bukti pembayaran, dan dokumen administrasi kampus secara terenkripsi."
        actions={
          <Button
            variant="outline"
            size="sm"
            onClick={() => fetchDocuments(activeCategory)}
            disabled={isLoading}
            className="gap-2"
          >
            <RotateCw className={cn("h-4 w-4", isLoading && "animate-spin")} />
            Perbarui
          </Button>
        }
      />

      {/* Summary KPI Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard
          title="Total Dokumen"
          value={isLoading ? null : documents.length}
          subtitle="Tersimpan di storage aman"
          icon={FileText}
        />
        <StatCard
          title="Dokumen Akademik"
          value={isLoading ? null : totalAcademic}
          subtitle="KHS, KRS & transkrip"
          icon={FolderOpen}
        />
        <StatCard
          title="Dokumen Keuangan"
          value={isLoading ? null : totalFinance}
          subtitle="Bukti bayar & kwitansi"
          icon={FileCheck}
        />
        <StatCard
          title="Keamanan Akses"
          value="Private"
          subtitle="Signed URL 15 menit"
          icon={Shield}
        />
      </div>

      {/* Filter Tabs */}
      <div className="border-b border-gray-200">
        <nav className="flex space-x-6 overflow-x-auto pb-px" aria-label="Tabs">
          {CATEGORY_TABS.map((tab) => {
            const isActive = activeCategory === tab.key;
            return (
              <button
                key={tab.key}
                onClick={() => {
                  startTransition(() => {
                    setActiveCategory(tab.key);
                  });
                }}
                className={cn(
                  "whitespace-nowrap py-3 px-1 border-b-2 font-medium text-sm transition-colors",
                  isActive
                    ? "border-blue-600 text-blue-600"
                    : "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300"
                )}
              >
                {tab.label}
              </button>
            );
          })}
        </nav>
      </div>

      {/* Content Area */}
      {isLoading ? (
        <div className="space-y-3">
          <Skeleton className="h-16 w-full rounded-xl" />
          <Skeleton className="h-16 w-full rounded-xl" />
          <Skeleton className="h-16 w-full rounded-xl" />
        </div>
      ) : error ? (
        <ErrorState
          title="Gagal Memuat Dokumen"
          description={error}
          onRetry={() => fetchDocuments(activeCategory)}
        />
      ) : documents.length === 0 ? (
        <EmptyState
          icon={FolderOpen}
          title="Belum Ada Dokumen"
          description={
            activeCategory === "all"
              ? "Belum ada dokumen yang terdaftar untuk akun mahasiswa Anda."
              : `Belum ada dokumen dengan kategori "${CATEGORY_TABS.find((t) => t.key === activeCategory)?.label}".`
          }
        />
      ) : (
        <div className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
          <div className="divide-y divide-gray-100">
            {documents.map((doc) => (
              <div
                key={doc.id}
                className="p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 hover:bg-gray-50 transition-colors"
              >
                <div className="flex items-start gap-3 min-w-0">
                  <div className="p-2.5 rounded-lg bg-blue-50 text-blue-600 flex-shrink-0 mt-0.5">
                    <FileText className="h-5 w-5" />
                  </div>
                  <div className="min-w-0">
                    <div className="flex items-center gap-2 flex-wrap">
                      <h3 className="font-medium text-gray-900 truncate">
                        {doc.title}
                      </h3>
                      <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">
                        {doc.category_label}
                      </span>
                    </div>
                    {doc.description && (
                      <p className="text-sm text-gray-500 mt-0.5 line-clamp-1">
                        {doc.description}
                      </p>
                    )}
                    <div className="flex items-center gap-4 text-xs text-gray-400 mt-1.5 flex-wrap">
                      <span>Ukuran: {doc.file_size_label}</span>
                      <span>Format: {doc.mime_type}</span>
                      <span className="flex items-center gap-1">
                        <Clock className="h-3 w-3" />
                        Diunggah:{" "}
                        {new Date(doc.created_at).toLocaleDateString("id-ID", {
                          day: "numeric",
                          month: "short",
                          year: "numeric",
                        })}
                      </span>
                    </div>
                  </div>
                </div>

                <div className="flex items-center gap-2 w-full sm:w-auto justify-end flex-shrink-0">
                  <Link href={`/documents/${doc.id}`}>
                    <Button variant="ghost" size="sm" className="gap-1.5 text-xs">
                      Detail
                      <ArrowRight className="h-3.5 w-3.5" />
                    </Button>
                  </Link>

                  <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handleDownload(doc)}
                    disabled={downloadingId === doc.id}
                    className="gap-1.5 text-xs text-blue-600 hover:text-blue-700"
                  >
                    {downloadingId === doc.id ? (
                      <RotateCw className="h-3.5 w-3.5 animate-spin" />
                    ) : (
                      <Download className="h-3.5 w-3.5" />
                    )}
                    Unduh
                  </Button>
                </div>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
