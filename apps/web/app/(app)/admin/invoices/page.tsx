"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { CheckCircle2, Plus, Receipt, XCircle } from "lucide-react";
import {
  cancelAdminInvoice,
  createAdminInvoice,
  getAdminInvoices,
  getAdminUsers,
  getMasterList,
  recordAdminManualPayment,
} from "@/lib/api/admin";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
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
  const [showCreate, setShowCreate] = useState(false);
  const [studentId, setStudentId] = useState("");
  const [periodId, setPeriodId] = useState("");
  const [dueAt, setDueAt] = useState("");
  const [itemDesc, setItemDesc] = useState("UKT Semester");
  const [itemPrice, setItemPrice] = useState("3500000");

  const studentsQuery = useQuery({
    queryKey: ["admin-invoice-students"],
    queryFn: () => getAdminUsers({ role: "student", per_page: 100 }),
    enabled: showCreate,
  });

  const periodsQuery = useQuery({
    queryKey: ["admin-invoice-periods"],
    queryFn: () => getMasterList<{ id: string; name: string }>("academic-periods"),
    enabled: showCreate,
  });

  const createMutation = useMutation({
    mutationFn: () =>
      createAdminInvoice({
        student_id: studentId,
        academic_period_id: periodId,
        due_at: dueAt,
        items: [{ code: "UKT", description: itemDesc, quantity: 1, unit_price: Number(itemPrice) }],
      }),
    onSuccess: () => {
      toast({ title: "Tagihan dibuat", description: "Tagihan baru telah diterbitkan." });
      setShowCreate(false);
      void queryClient.invalidateQueries({ queryKey: ["admin-invoices"] });
    },
    onError: (err) => {
      toast({ title: "Gagal membuat tagihan", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const payMutation = useMutation({
    mutationFn: ({ id, amount }: { id: string; amount: number }) =>
      recordAdminManualPayment(id, { amount, note: "Verifikasi manual oleh Super Admin / Keuangan." }),
    onSuccess: () => {
      toast({ title: "Pembayaran dicatat", description: "Tagihan telah ditandai lunas." });
      void queryClient.invalidateQueries({ queryKey: ["admin-invoices"] });
    },
    onError: (err) => {
      toast({ title: "Gagal mencatat pembayaran", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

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
        description="Pantau status pembayaran, buat tagihan baru, dan verifikasi pelunasan manual."
        actions={
          <Button size="sm" onClick={() => setShowCreate((v) => !v)} className="gap-1.5">
            <Plus className="size-4" />
            <span>{showCreate ? "Tutup Form" : "Buat Tagihan"}</span>
          </Button>
        }
      />

      {showCreate && (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            createMutation.mutate();
          }}
          className="rounded-xl border bg-card p-5 space-y-4"
        >
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div className="space-y-1">
              <Label>Mahasiswa</Label>
              <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={studentId} onChange={(e) => setStudentId(e.target.value)} required>
                <option value="">Pilih Mahasiswa...</option>
                {(studentsQuery.data?.items ?? []).filter((u) => u.student).map((u) => (
                  <option key={u.student!.id} value={u.student!.id}>{u.student!.nim} — {u.name}</option>
                ))}
              </select>
            </div>
            <div className="space-y-1">
              <Label>Periode Akademik</Label>
              <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={periodId} onChange={(e) => setPeriodId(e.target.value)} required>
                <option value="">Pilih Periode...</option>
                {(periodsQuery.data ?? []).map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
              </select>
            </div>
            <div className="space-y-1"><Label>Jatuh Tempo</Label><Input type="date" value={dueAt} onChange={(e) => setDueAt(e.target.value)} required /></div>
            <div className="space-y-1"><Label>Keterangan Item</Label><Input value={itemDesc} onChange={(e) => setItemDesc(e.target.value)} required /></div>
            <div className="space-y-1"><Label>Nominal (Rp)</Label><Input type="number" min={1000} value={itemPrice} onChange={(e) => setItemPrice(e.target.value)} required /></div>
          </div>
          <div className="flex justify-end">
            <Button type="submit" size="sm" disabled={createMutation.isPending}>
              {createMutation.isPending ? "Menyimpan..." : "Terbitkan Tagihan"}
            </Button>
          </div>
        </form>
      )}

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

              {["draft", "issued", "overdue", "partially_paid"].includes(inv.status) && (
                <div className="flex items-center gap-2">
                  <Button
                    size="sm"
                    disabled={payMutation.isPending}
                    onClick={() => payMutation.mutate({ id: inv.id, amount: inv.remaining_balance })}
                    className="gap-1.5 text-xs"
                  >
                    <CheckCircle2 className="size-3.5" />
                    Tandai Lunas
                  </Button>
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
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
