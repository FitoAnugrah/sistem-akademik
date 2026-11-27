"use client";

import React, { useEffect, useState, useTransition } from "react";
import Link from "next/link";
import {
  CreditCard,
  Calendar,
  Clock,
  CheckCircle2,
  AlertTriangle,
  FileText,
  ArrowRight,
  Copy,
  Check,
  RotateCw,
  Info,
  ShieldCheck,
} from "lucide-react";
import { PageHeader } from "@/components/common/PageHeader";
import { StatCard } from "@/components/common/StatCard";
import { StatusBadge } from "@/components/common/StatusBadge";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { Skeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { getStudentInvoices } from "@/lib/api/billing";
import { getApiErrorMessage } from "@/lib/api/client";
import type { Invoice, BillingSummaryMeta } from "@/types/billing";
import { cn } from "@/lib/utils";

const STATUS_TABS = [
  { key: "all", label: "Semua" },
  { key: "issued", label: "Belum Dibayar" },
  { key: "overdue", label: "Jatuh Tempo" },
  { key: "partially_paid", label: "Sebagian" },
  { key: "paid", label: "Lunas" },
  { key: "cancelled", label: "Dibatalkan" },
];

export default function BillingPage() {
  const [invoices, setInvoices] = useState<Invoice[]>([]);
  const [meta, setMeta] = useState<BillingSummaryMeta | undefined>(undefined);
  const [activeStatus, setActiveStatus] = useState<string>("all");
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const [copiedId, setCopiedId] = useState<string | null>(null);
  const [showPhase8Modal, setShowPhase8Modal] = useState<boolean>(false);
  const [selectedInvoiceForPayment, setSelectedInvoiceForPayment] = useState<Invoice | null>(null);
  const [, startTransition] = useTransition();

  const fetchInvoices = async (statusFilter?: string) => {
    try {
      setIsLoading(true);
      setError(null);
      const res = await getStudentInvoices({
        status: statusFilter ?? activeStatus,
      });
      setInvoices(res.invoices);
      setMeta(res.meta);
    } catch (err: unknown) {
      setError(getApiErrorMessage(err));
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    let cancelled = false;
    getStudentInvoices({ status: "all" })
      .then((res) => {
        if (!cancelled) {
          setInvoices(res.invoices);
          setMeta(res.meta);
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
  }, []);

  const handleTabChange = (key: string) => {
    setActiveStatus(key);
    startTransition(() => {
      fetchInvoices(key);
    });
  };

  const handleCopyInvoiceNumber = (num: string) => {
    navigator.clipboard.writeText(num);
    setCopiedId(num);
    setTimeout(() => setCopiedId(null), 2000);
  };

  const openPaymentModal = (invoice: Invoice) => {
    setSelectedInvoiceForPayment(invoice);
    setShowPhase8Modal(true);
  };

  const totalUnpaidFormatted = meta?.formatted_total_unpaid ?? "Rp 0";
  const totalPaidFormatted = meta?.formatted_total_paid ?? "Rp 0";
  const overdueCount = meta?.overdue_count ?? 0;

  return (
    <div className="space-y-6 pb-12">
      {/* Header */}
      <PageHeader
        title="Tagihan & Pembayaran"
        description="Kelola dan pantau kewajiban biaya pendidikan, itemisasi tagihan, dan riwayat pembayaran Anda."
        actions={
          <Button
            variant="outline"
            size="sm"
            onClick={() => fetchInvoices()}
            disabled={isLoading}
            className="flex items-center gap-1.5 text-xs"
          >
            <RotateCw className={cn("size-3.5", isLoading && "animate-spin")} />
            <span>Segarkan</span>
          </Button>
        }
      />

      {/* KPI Stats Grid */}
      <section aria-label="Ringkasan Kewajiban Pembayaran">
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <StatCard
            title="Total Belum Dibayar"
            value={totalUnpaidFormatted}
            icon={CreditCard}
            subtitle="Sisa kewajiban seluruh tagihan aktif"
            className="border-amber-500/20 bg-amber-500/[0.03]"
          />
          <StatCard
            title="Tagihan Jatuh Tempo"
            value={overdueCount > 0 ? `${overdueCount} Tagihan` : "Tidak Ada"}
            icon={AlertTriangle}
            subtitle={overdueCount > 0 ? "Melewati batas waktu pembayaran" : "Semua tagihan dalam batas tempo"}
            className={overdueCount > 0 ? "border-rose-500/30 bg-rose-500/[0.04]" : ""}
          />
          <StatCard
            title="Total Pembayaran Lunas"
            value={totalPaidFormatted}
            icon={CheckCircle2}
            subtitle="Akumulasi tagihan yang telah diselesaikan"
          />
          <StatCard
            title="Jumlah Invoice"
            value={invoices.length > 0 ? `${invoices.length} Terdaftar` : "0"}
            icon={FileText}
            subtitle="Tagihan tercatat dalam akun Anda"
          />
        </div>
      </section>

      {/* Filter Tabs */}
      <div className="flex flex-wrap items-center gap-1.5 border-b pb-3">
        {STATUS_TABS.map((tab) => {
          const isActive = activeStatus === tab.key;
          return (
            <button
              key={tab.key}
              onClick={() => handleTabChange(tab.key)}
              className={cn(
                "rounded-lg px-3.5 py-1.5 text-xs font-medium transition-all",
                isActive
                  ? "bg-primary text-primary-foreground shadow-sm"
                  : "bg-muted/40 text-muted-foreground hover:bg-muted hover:text-foreground"
              )}
            >
              {tab.label}
            </button>
          );
        })}
      </div>

      {/* Content Area */}
      {isLoading ? (
        <div className="space-y-4">
          <Skeleton className="h-28 rounded-xl" />
          <Skeleton className="h-28 rounded-xl" />
          <Skeleton className="h-28 rounded-xl" />
        </div>
      ) : error ? (
        <ErrorState
          title="Gagal Memuat Data Tagihan"
          description={error}
          onRetry={() => fetchInvoices()}
        />
      ) : invoices.length === 0 ? (
        <EmptyState
          title="Tidak Ada Tagihan"
          description={
            activeStatus === "all"
              ? "Anda tidak memiliki tagihan aktif pada sistem."
              : `Tidak ditemukan invoice dengan status "${STATUS_TABS.find((t) => t.key === activeStatus)?.label}".`
          }
        />
      ) : (
        <div className="grid grid-cols-1 gap-4">
          {invoices.map((inv) => {
            const isSettled = inv.status === "paid";
            const isOverdue = inv.is_overdue || inv.status === "overdue";

            return (
              <div
                key={inv.id}
                className={cn(
                  "relative flex flex-col justify-between rounded-xl border bg-card p-5 shadow-sm transition-all hover:border-primary/40 hover:shadow-md",
                  isOverdue && "border-rose-500/30 bg-rose-500/[0.01]",
                  isSettled && "border-emerald-500/20 bg-emerald-500/[0.01]"
                )}
              >
                {/* Card Top: Number, Badges, Period */}
                <div className="flex flex-wrap items-start justify-between gap-3 border-b pb-3.5">
                  <div className="space-y-1">
                    <div className="flex items-center gap-2">
                      <span className="font-mono text-sm font-bold tracking-tight text-foreground">
                        {inv.invoice_number}
                      </span>
                      <button
                        onClick={() => handleCopyInvoiceNumber(inv.invoice_number)}
                        title="Salin nomor invoice"
                        className="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                      >
                        {copiedId === inv.invoice_number ? (
                          <Check className="size-3.5 text-emerald-600" />
                        ) : (
                          <Copy className="size-3.5" />
                        )}
                      </button>
                    </div>
                    <div className="flex items-center gap-2 text-xs text-muted-foreground">
                      <Calendar className="size-3.5 shrink-0" />
                      <span>
                        Diterbitkan:{" "}
                        {new Date(inv.issued_at).toLocaleDateString("id-ID", {
                          day: "numeric",
                          month: "long",
                          year: "numeric",
                        })}
                      </span>
                      {inv.academic_period && (
                        <>
                          <span>•</span>
                          <span className="rounded bg-muted px-1.5 py-0.5 font-medium text-foreground">
                            {inv.academic_period.name}
                          </span>
                        </>
                      )}
                    </div>
                  </div>

                  <div className="flex items-center gap-2">
                    <StatusBadge status={inv.status} label={inv.status_label} />
                  </div>
                </div>

                {/* Card Middle: Items Preview and Financial Breakdown */}
                <div className="grid grid-cols-1 gap-4 py-4 md:grid-cols-3">
                  {/* Items preview */}
                  <div className="space-y-1.5 md:col-span-2">
                    <span className="text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                      Rincian Komponen Tagihan ({inv.items?.length ?? inv.items_count ?? 1} item)
                    </span>
                    <div className="space-y-1">
                      {inv.items && inv.items.length > 0 ? (
                        inv.items.slice(0, 3).map((item) => (
                          <div
                            key={item.id}
                            className="flex items-center justify-between text-xs text-foreground/90"
                          >
                            <span className="truncate pr-2">
                              • {item.description}
                            </span>
                            <span className="font-mono font-medium text-muted-foreground shrink-0">
                              {item.formatted_total}
                            </span>
                          </div>
                        ))
                      ) : (
                        <p className="text-xs text-muted-foreground">
                          {inv.notes ?? "Tagihan biaya akademik universitas"}
                        </p>
                      )}
                      {inv.items && inv.items.length > 3 && (
                        <p className="text-[11px] text-muted-foreground italic">
                          +{inv.items.length - 3} item lainnya...
                        </p>
                      )}
                    </div>
                  </div>

                  {/* Totals & Due date */}
                  <div className="flex flex-col justify-center rounded-lg bg-muted/30 p-3 text-right">
                    <span className="text-xs text-muted-foreground">Total Kewajiban</span>
                    <span className="text-xl font-bold tracking-tight text-foreground">
                      {inv.formatted_total}
                    </span>
                    {inv.is_payable ? (
                      <div className="mt-1 flex items-center justify-end gap-1.5 text-xs text-amber-600 dark:text-amber-400">
                        <Clock className="size-3.5 shrink-0" />
                        <span>
                          Jatuh tempo:{" "}
                          {new Date(inv.due_at).toLocaleDateString("id-ID", {
                            day: "numeric",
                            month: "short",
                            year: "numeric",
                          })}
                        </span>
                      </div>
                    ) : isSettled ? (
                      <div className="mt-1 flex items-center justify-end gap-1 text-xs text-emerald-600 dark:text-emerald-400">
                        <CheckCircle2 className="size-3.5 shrink-0" />
                        <span>Lunas Sepenuhnya</span>
                      </div>
                    ) : null}
                  </div>
                </div>

                {/* Card Footer: Action Buttons */}
                <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-3">
                  <div className="text-xs text-muted-foreground">
                    {isSettled ? (
                      <span className="text-emerald-600 dark:text-emerald-400 font-medium">
                        ✓ Pembayaran telah diverifikasi secara administratif.
                      </span>
                    ) : inv.paid_total > 0 ? (
                      <span>
                        Telah terbayar: <strong className="font-mono text-foreground">{inv.formatted_paid_total}</strong> (Sisa: <strong className="font-mono text-amber-600">{inv.formatted_remaining_balance}</strong>)
                      </span>
                    ) : (
                      <span>Silakan selesaikan pembayaran sebelum tanggal jatuh tempo.</span>
                    )}
                  </div>

                  <div className="flex items-center gap-2">
                    <Link href={`/billing/${inv.id}`}>
                      <Button variant="outline" size="sm" className="text-xs">
                        <span>Lihat Rincian</span>
                        <ArrowRight className="size-3.5 ml-1" />
                      </Button>
                    </Link>

                    {inv.is_payable && (
                      <Button
                        size="sm"
                        onClick={() => openPaymentModal(inv)}
                        className="text-xs font-semibold shadow-sm"
                      >
                        <CreditCard className="size-3.5 mr-1" />
                        <span>Bayar Tagihan</span>
                      </Button>
                    )}
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* Phase 8 Payment Boundary Modal */}
      {showPhase8Modal && selectedInvoiceForPayment && (
        <div
          role="dialog"
          aria-modal="true"
          className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm animate-in fade-in duration-200"
        >
          <div className="w-full max-w-md rounded-2xl border bg-card p-6 shadow-2xl space-y-4">
            <div className="flex items-start justify-between gap-3">
              <div className="flex items-center gap-3">
                <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                  <ShieldCheck className="size-5" />
                </div>
                <div>
                  <h3 className="text-base font-semibold text-foreground">
                    Instruksi Pembayaran Tagihan
                  </h3>
                  <p className="text-xs text-muted-foreground font-mono">
                    {selectedInvoiceForPayment.invoice_number}
                  </p>
                </div>
              </div>
              <button
                onClick={() => setShowPhase8Modal(false)}
                className="rounded-lg p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
              >
                ✕
              </button>
            </div>

            <div className="rounded-xl border bg-muted/40 p-4 space-y-2">
              <div className="flex items-center justify-between text-xs">
                <span className="text-muted-foreground">Total Kewajiban:</span>
                <span className="font-bold text-foreground">
                  {selectedInvoiceForPayment.formatted_total}
                </span>
              </div>
              <div className="flex items-center justify-between text-xs">
                <span className="text-muted-foreground">Sisa Pembayaran:</span>
                <span className="font-mono font-bold text-amber-600">
                  {selectedInvoiceForPayment.formatted_remaining_balance}
                </span>
              </div>
              <div className="flex items-center justify-between text-xs">
                <span className="text-muted-foreground">Batas Waktu:</span>
                <span className="text-foreground">
                  {new Date(selectedInvoiceForPayment.due_at).toLocaleDateString("id-ID", {
                    day: "numeric",
                    month: "long",
                    year: "numeric",
                  })}
                </span>
              </div>
            </div>

            {/* Strict Phase 8 Boundary Notice */}
            <div className="rounded-xl border border-blue-500/20 bg-blue-500/[0.06] p-4 text-xs space-y-2">
              <div className="flex items-center gap-2 font-semibold text-blue-700 dark:text-blue-300">
                <Info className="size-4 shrink-0" />
                <span>Integrasi Payment Gateway Otomatis (Fase 8)</span>
              </div>
              <p className="text-muted-foreground leading-relaxed">
                Pembayaran daring otomatis via Virtual Account & QRIS terintegrasi akan diaktifkan pada <strong>Fase 8</strong>.
              </p>
              <p className="text-muted-foreground leading-relaxed">
                Saat ini, Anda dapat melakukan pembayaran manual/teller melalui loket Bagian Keuangan Kampus dengan menunjukkan nomor invoice di atas. Staff keuangan akan mencatat dan memverifikasi pelunasan Anda.
              </p>
            </div>

            <div className="flex justify-end gap-2 pt-2">
              <Button
                variant="outline"
                size="sm"
                onClick={() => setShowPhase8Modal(false)}
              >
                Tutup
              </Button>
              <Link href={`/billing/${selectedInvoiceForPayment.id}`}>
                <Button size="sm" onClick={() => setShowPhase8Modal(false)}>
                  Lihat Faktur Lengkap
                </Button>
              </Link>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
