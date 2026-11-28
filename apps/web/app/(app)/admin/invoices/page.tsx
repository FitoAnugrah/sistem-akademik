"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Receipt, XCircle } from "lucide-react";
import { cancelAdminInvoice, getAdminInvoices } from "@/lib/api/admin";
import { getApiErrorMessage } from "@/lib/api/client";
import { PageHeader } from "@/components/common/PageHeader";
import { StatusBadge } from "@/components/common/StatusBadge";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { formatDate, formatRupiah } from "@/lib/utils";
import { toast } from "@/hooks/useToast";

const STATUS_TABS = [
  { key: "all", label: "Semua" },
  { key: "issued", label: "Belum Dibayar" },
  { key: "overdue", label: "Jatuh Tempo" },
  { key: "partially_paid", label: "Sebagian" },
  { key: "paid", label: "Lunas" },
  { key: "cancelled", label: "Dibatalkan" },
];

export default function AdminInvoicesPage() {
  const queryClient = useQueryClient();
  const [status, setStatus] = useState("all");

  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ["admin-invoices", status],
    queryFn: () => getAdminInvoices({ status, per_page: 25 }),
  });

  const cancelMutation = useMutation({
    mutationFn: (invoiceId: string) =>
      cancelAdminInvoice(invoiceId, "Dibatalkan oleh pengelola keuangan."),
    onSuccess: () => {
      toast({ title: "Tagihan dibatalkan", description: "Status invoice diperbarui." });
      void queryClient.invalidateQueries({ queryKey: ["admin-invoices"] });
    },
    onError: (err) => {
      toast({
        title: "Gagal membatalkan tagihan",
        description: getApiErrorMessage(err),
        variant: "destructive",
      });
    },
  });

  const invoices = data?.invoices ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Manajemen Tagihan Mahasiswa"
        description="Pantau status pembayaran dan kelola tagihan kuliah mahasiswa."
      />

      <div className="flex flex-wrap gap-2">
        {STATUS_TABS.map((tab) => (
          <Button
            key={tab.key}
            size="sm"
            variant={status === tab.key ? "default" : "outline"}
            onClick={() => setStatus(tab.key)}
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
          title="Gagal Memuat Tagihan"
          description="Tidak dapat memuat data dari /api/v1/admin/invoices."
          onRetry={() => refetch()}
        />
      ) : invoices.length === 0 ? (
        <EmptyState
          icon={Receipt}
          title="Belum Ada Tagihan"
          description="Tidak ada tagihan pada filter status ini."
        />
      ) : (
        <div className="space-y-3">
          {invoices.map((inv) => (
            <div
              key={inv.id}
              className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
            >
              <div>
                <div className="flex items-center gap-2">
                  <span className="font-mono text-sm font-semibold">
                    {inv.invoice_number}
                  </span>
                  <StatusBadge status={inv.status} />
                </div>
                <p className="text-xs text-muted-foreground mt-1">
                  Total: {formatRupiah(inv.total)} • Sisa: {formatRupiah(inv.remaining_balance)} •
                  Jatuh tempo: {inv.due_at ? formatDate(inv.due_at) : "-"}
                </p>
              </div>

              {["draft", "issued", "overdue"].includes(inv.status) && (
                <Button
                  size="sm"
                  variant="outline"
                  disabled={cancelMutation.isPending}
                  onClick={() => cancelMutation.mutate(inv.id)}
                  className="gap-1.5 text-xs text-destructive"
                >
                  <XCircle className="size-3.5" />
                  Batalkan
                </Button>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
