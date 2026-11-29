"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { CheckCircle2, ClipboardCheck, XCircle } from "lucide-react";
import {
  approveAdminKrs,
  getAdminKrsList,
  rejectAdminKrs,
} from "@/lib/api/admin";
import { getApiErrorMessage } from "@/lib/api/client";
import { PageHeader } from "@/components/common/PageHeader";
import { StatusBadge } from "@/components/common/StatusBadge";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { toast } from "@/hooks/useToast";

const STATUS_FILTERS = [
  { key: "submitted", label: "Menunggu Review" },
  { key: "approved", label: "Disetujui" },
  { key: "rejected", label: "Ditolak" },
  { key: "", label: "Semua" },
];

export default function AdminKrsPage() {
  const queryClient = useQueryClient();
  const [statusFilter, setStatusFilter] = useState("submitted");
  const [rejectingId, setRejectingId] = useState<string | null>(null);
  const [rejectReason, setRejectReason] = useState("");

  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ["admin-krs-list", statusFilter],
    queryFn: () =>
      getAdminKrsList({
        status: statusFilter || undefined,
        per_page: 25,
      }),
  });

  const approveMutation = useMutation({
    mutationFn: approveAdminKrs,
    onSuccess: () => {
      toast({ title: "KRS disetujui", description: "Status KRS telah diperbarui." });
      void queryClient.invalidateQueries({ queryKey: ["admin-krs-list"] });
    },
    onError: (err) => {
      toast({
        title: "Gagal menyetujui KRS",
        description: getApiErrorMessage(err),
        variant: "destructive",
      });
    },
  });

  const rejectMutation = useMutation({
    mutationFn: ({ id, reason }: { id: string; reason: string }) =>
      rejectAdminKrs(id, reason),
    onSuccess: () => {
      setRejectingId(null);
      setRejectReason("");
      toast({ title: "KRS ditolak", description: "Catatan evaluasi telah dikirim." });
      void queryClient.invalidateQueries({ queryKey: ["admin-krs-list"] });
    },
    onError: (err) => {
      toast({
        title: "Gagal menolak KRS",
        description: getApiErrorMessage(err),
        variant: "destructive",
      });
    },
  });

  const items = data?.items ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Peninjauan KRS Mahasiswa"
        description="Setujui atau tolak pengajuan KRS mahasiswa berdasarkan hasil evaluasi akademik."
      />

      <div className="flex flex-wrap gap-2">
        {STATUS_FILTERS.map((tab) => (
          <Button
            key={tab.key || "all"}
            variant={statusFilter === tab.key ? "default" : "outline"}
            size="sm"
            onClick={() => setStatusFilter(tab.key)}
          >
            {tab.label}
          </Button>
        ))}
      </div>

      {isLoading ? (
        <div className="space-y-3">
          <CardSkeleton />
          <CardSkeleton />
        </div>
      ) : isError ? (
        <ErrorState
          title="Gagal Memuat Daftar KRS"
          description="Tidak dapat mengambil data pengajuan KRS dari server."
          onRetry={() => refetch()}
        />
      ) : items.length === 0 ? (
        <EmptyState
          icon={ClipboardCheck}
          title="Belum Ada Pengajuan KRS"
          description="Tidak ditemukan pengajuan KRS pada filter status saat ini."
        />
      ) : (
        <div className="space-y-3">
          {items.map((krs) => (
            <div key={krs.id} className="rounded-xl border bg-card p-4 space-y-3">
              <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <div className="flex items-center gap-2">
                    <p className="font-semibold text-sm">
                      {krs.student?.full_name ?? "Mahasiswa"} ({krs.student?.nim ?? "-"})
                    </p>
                    <StatusBadge status={krs.status} />
                  </div>
                  <p className="text-xs text-muted-foreground mt-0.5">
                    {krs.student?.program?.name ?? "-"} • {krs.academic_period?.name ?? "-"} •{" "}
                    {krs.total_credits} SKS
                  </p>
                </div>

                {krs.status === "submitted" && (
                  <div className="flex items-center gap-2">
                    <Button
                      size="sm"
                      disabled={approveMutation.isPending}
                      onClick={() => approveMutation.mutate(krs.id)}
                      className="gap-1.5 text-xs"
                    >
                      <CheckCircle2 className="size-3.5" />
                      Setujui
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => {
                        setRejectingId(krs.id);
                        setRejectReason("");
                      }}
                      className="gap-1.5 text-xs text-destructive"
                    >
                      <XCircle className="size-3.5" />
                      Tolak
                    </Button>
                  </div>
                )}
              </div>

              {rejectingId === krs.id && (
                <div className="flex flex-col gap-2 border-t pt-3 sm:flex-row sm:items-center">
                  <Input
                    value={rejectReason}
                    onChange={(e) => setRejectReason(e.target.value)}
                    placeholder="Alasan penolakan (minimal 10 karakter)..."
                    className="flex-1 text-xs"
                  />
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      variant="destructive"
                      disabled={
                        rejectReason.trim().length < 10 || rejectMutation.isPending
                      }
                      onClick={() =>
                        rejectMutation.mutate({ id: krs.id, reason: rejectReason.trim() })
                      }
                      className="text-xs"
                    >
                      Kirim Penolakan
                    </Button>
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={() => setRejectingId(null)}
                      className="text-xs"
                    >
                      Batal
                    </Button>
                  </div>
                </div>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
