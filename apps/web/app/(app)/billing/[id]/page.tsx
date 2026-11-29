"use client";

import React, { useEffect, useState, use } from "react";
import Link from "next/link";
import {
  ArrowLeft,
  Calendar,
  Clock,
  CheckCircle2,
  AlertCircle,
  Copy,
  Check,
  Building2,
  User,
  CreditCard,
  Printer,
  Info,
} from "lucide-react";
import { StatusBadge } from "@/components/common/StatusBadge";
import { Skeleton } from "@/components/common/LoadingSkeleton";
import { ErrorState } from "@/components/common/ErrorState";
import { Button } from "@/components/ui/button";
import { getPaymentStatus, getStudentInvoiceDetail, initiateInvoicePayment } from "@/lib/api/billing";
import { getApiErrorMessage } from "@/lib/api/client";
import type { Invoice } from "@/types/billing";
import { cn } from "@/lib/utils";
import { useSearchParams } from "next/navigation";
import { Loader2, RefreshCw } from "lucide-react";

interface PageProps {
  params: Promise<{ id: string }>;
}

export default function InvoiceDetailPage({ params }: PageProps) {
  const { id } = use(params);
  const searchParams = useSearchParams();
  const paymentReturnStatus = searchParams.get("payment") || searchParams.get("status");
  const returnedTransactionId = searchParams.get("transaction_id") || searchParams.get("trx_id");

  const [invoice, setInvoice] = useState<Invoice | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const [copied, setCopied] = useState<boolean>(false);
  const [isPaying, setIsPaying] = useState<boolean>(false);
  const [paymentError, setPaymentError] = useState<string | null>(null);

  const fetchInvoice = async () => {
    try {
      setIsLoading(true);
      setError(null);
      const data = await getStudentInvoiceDetail(id);
      setInvoice(data);
    } catch (err: unknown) {
      setError(getApiErrorMessage(err));
    } finally {
      setIsLoading(false);
    }
  };

  const handlePayNow = async () => {
    if (!invoice || isPaying) return;
    try {
      setIsPaying(true);
      setPaymentError(null);
      const res = await initiateInvoicePayment(invoice.id);
      if (res && res.checkout_url) {
        window.location.href = res.checkout_url;
      } else {
        throw new Error("Tautan halaman pembayaran tidak tersedia saat ini. Silakan coba lagi atau hubungi bagian keuangan.");
      }
    } catch (err: unknown) {
      setPaymentError(getApiErrorMessage(err));
      setIsPaying(false);
    }
  };

  useEffect(() => {
    let cancelled = false;
    let pollTimer: ReturnType<typeof setTimeout> | null = null;

    const loadInvoice = async (attempt = 0) => {
      try {
        if (attempt === 0 && returnedTransactionId && (paymentReturnStatus === "completed" || paymentReturnStatus === "success")) {
          await getPaymentStatus(returnedTransactionId).catch(() => null);
        }

        const data = await getStudentInvoiceDetail(id);
        if (cancelled) return;

        setInvoice(data);
        setError(null);

        const isReturnedSuccess = paymentReturnStatus === "completed" || paymentReturnStatus === "success";
        if (isReturnedSuccess && data.status !== "paid" && attempt < 5) {
          pollTimer = setTimeout(() => {
            void loadInvoice(attempt + 1);
          }, 2000);
        }
      } catch (err: unknown) {
        if (!cancelled) {
          setError(getApiErrorMessage(err));
        }
      } finally {
        if (!cancelled && attempt === 0) {
          setIsLoading(false);
        }
      }
    };

    void loadInvoice(0);

    return () => {
      cancelled = true;
      if (pollTimer) clearTimeout(pollTimer);
    };
  }, [id, paymentReturnStatus, returnedTransactionId]);

  const handleCopy = (text: string) => {
    navigator.clipboard.writeText(text);
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  if (isLoading) {
    return (
      <div className="space-y-6 pb-12">
        <div className="flex items-center gap-3">
          <Skeleton className="h-9 w-24 rounded-lg" />
          <Skeleton className="h-9 w-48 rounded-lg" />
        </div>
        <Skeleton className="h-44 rounded-xl" />
        <Skeleton className="h-64 rounded-xl" />
      </div>
    );
  }

  if (error || !invoice) {
    return (
      <div className="space-y-6 pb-12">
        <Link href="/billing">
          <Button variant="ghost" size="sm" className="gap-1.5 text-xs">
            <ArrowLeft className="size-3.5" />
            <span>Kembali ke Tagihan</span>
          </Button>
        </Link>
        <ErrorState
          title="Tidak Dapat Mengakses Tagihan"
          description={error ?? "Tagihan tidak ditemukan atau Anda tidak berhak mengakses invoice ini."}
          onRetry={() => fetchInvoice()}
        />
      </div>
    );
  }

  const isSettled = invoice.status === "paid";
  const isOverdue = invoice.is_overdue || invoice.status === "overdue";

  return (
    <div className="space-y-6 pb-16">
      {/* Top Navigation & Actions */}
      <div className="flex flex-wrap items-center justify-between gap-3">
        <Link href="/billing">
          <Button variant="outline" size="sm" className="gap-1.5 text-xs">
            <ArrowLeft className="size-3.5" />
            <span>Kembali ke Daftar Tagihan</span>
          </Button>
        </Link>

        <div className="flex items-center gap-2">
          <Button
            variant="outline"
            size="sm"
            onClick={() => window.print()}
            className="gap-1.5 text-xs"
          >
            <Printer className="size-3.5" />
            <span>Cetak Faktur</span>
          </Button>
        </div>
      </div>

      {/* Payment Return Status Banner */}
      {(paymentReturnStatus === "completed" || paymentReturnStatus === "success") && (
        <div className="flex items-center gap-3 rounded-xl border border-emerald-500/30 bg-emerald-50 dark:bg-emerald-900/20 px-4 py-3 text-emerald-700 dark:text-emerald-300">
          <CheckCircle2 className="size-5 shrink-0" />
          <div>
            <p className="text-sm font-semibold">Pembayaran Berhasil Diproses</p>
            <p className="text-xs mt-0.5 text-emerald-600 dark:text-emerald-400">
              Gateway melaporkan transaksi sukses. Status tagihan akan diperbarui otomatis setelah verifikasi server diterima.
            </p>
          </div>
          <Button variant="ghost" size="sm" className="ml-auto shrink-0 gap-1.5 text-xs" onClick={() => fetchInvoice()}>
            <RefreshCw className="size-3.5" />
            Segarkan
          </Button>
        </div>
      )}
      {paymentReturnStatus === "failed" && (
        <div className="flex items-center gap-3 rounded-xl border border-rose-500/30 bg-rose-50 dark:bg-rose-900/20 px-4 py-3 text-rose-700 dark:text-rose-300">
          <AlertCircle className="size-5 shrink-0" />
          <div>
            <p className="text-sm font-semibold">Pembayaran Tidak Berhasil</p>
            <p className="text-xs mt-0.5 text-rose-600 dark:text-rose-400">
              Transaksi dibatalkan atau gagal diproses oleh gateway. Silakan coba kembali.
            </p>
          </div>
        </div>
      )}

      {/* Invoice Hero Card */}
      <div
        className={cn(
          "rounded-2xl border bg-card p-6 shadow-sm",
          isSettled && "border-emerald-500/30 bg-emerald-500/[0.01]",
          isOverdue && "border-rose-500/30 bg-rose-500/[0.01]"
        )}
      >
        <div className="flex flex-wrap items-start justify-between gap-4 border-b pb-5">
          <div className="space-y-1.5">
            <span className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
              Faktur Tagihan Resmi Mahasiswa
            </span>
            <div className="flex items-center gap-2.5">
              <h1 className="text-xl font-bold tracking-tight text-foreground font-mono sm:text-2xl">
                {invoice.invoice_number}
              </h1>
              <button
                onClick={() => handleCopy(invoice.invoice_number)}
                title="Salin nomor invoice"
                className="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
              >
                {copied ? (
                  <Check className="size-4 text-emerald-600" />
                ) : (
                  <Copy className="size-4" />
                )}
              </button>
            </div>
            <p className="text-xs text-muted-foreground">
              {invoice.notes ?? "Tagihan Biaya Pendidikan Terintegrasi"}
            </p>
          </div>

          <div className="flex flex-col items-end gap-1.5">
            <StatusBadge status={invoice.status} label={invoice.status_label} />
            {isSettled && invoice.paid_at && (
              <span className="text-[11px] text-emerald-600 font-medium">
                Diverifikasi Lunas:{" "}
                {new Date(invoice.paid_at).toLocaleDateString("id-ID", {
                  day: "numeric",
                  month: "short",
                  year: "numeric",
                })}
              </span>
            )}
          </div>
        </div>

        {/* Info Grid: Dates & Context */}
        <div className="grid grid-cols-1 gap-4 pt-5 sm:grid-cols-2 lg:grid-cols-4">
          <div className="space-y-1">
            <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
              <Calendar className="size-3.5" />
              <span>Tanggal Penerbitan</span>
            </div>
            <p className="text-sm font-semibold text-foreground">
              {new Date(invoice.issued_at).toLocaleDateString("id-ID", {
                day: "numeric",
                month: "long",
                year: "numeric",
              })}
            </p>
          </div>

          <div className="space-y-1">
            <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
              <Clock className="size-3.5" />
              <span>Batas Waktu Pembayaran</span>
            </div>
            <p className={cn("text-sm font-semibold", isOverdue ? "text-rose-600" : "text-foreground")}>
              {new Date(invoice.due_at).toLocaleDateString("id-ID", {
                day: "numeric",
                month: "long",
                year: "numeric",
              })}
            </p>
          </div>

          <div className="space-y-1">
            <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
              <Building2 className="size-3.5" />
              <span>Periode Akademik</span>
            </div>
            <p className="text-sm font-semibold text-foreground">
              {invoice.academic_period?.name ?? "Tidak terikat periode"}
            </p>
          </div>

          <div className="space-y-1">
            <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
              <User className="size-3.5" />
              <span>Penerima Tagihan</span>
            </div>
            <p className="text-sm font-semibold text-foreground truncate">
              {invoice.student?.full_name ?? "Mahasiswa Terdaftar"} ({invoice.student?.nim})
            </p>
          </div>
        </div>
      </div>

      {/* Main Breakdown: Items Table + Payment Summary */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Left 2 Cols: Itemized Line Items */}
        <div className="space-y-4 lg:col-span-2">
          <div className="rounded-xl border bg-card p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b pb-3">
              <h2 className="text-base font-semibold text-foreground">
                Rincian Item Pembayaran
              </h2>
              <span className="text-xs text-muted-foreground">
                {invoice.items?.length ?? 0} Komponen Biaya
              </span>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full text-left text-xs">
                <thead>
                  <tr className="border-b text-muted-foreground">
                    <th className="pb-2.5 font-semibold">Kode</th>
                    <th className="pb-2.5 font-semibold">Deskripsi</th>
                    <th className="pb-2.5 text-center font-semibold">Qty</th>
                    <th className="pb-2.5 text-right font-semibold">Tarif Satuan</th>
                    <th className="pb-2.5 text-right font-semibold">Subtotal</th>
                  </tr>
                </thead>
                <tbody className="divide-y">
                  {invoice.items && invoice.items.length > 0 ? (
                    invoice.items.map((item) => (
                      <tr key={item.id} className="hover:bg-muted/30">
                        <td className="py-3 font-mono font-medium text-foreground">
                          {item.code}
                        </td>
                        <td className="py-3 text-foreground/90">
                          {item.description}
                        </td>
                        <td className="py-3 text-center font-mono">
                          {item.quantity}
                        </td>
                        <td className="py-3 text-right font-mono text-muted-foreground">
                          {item.formatted_unit_price}
                        </td>
                        <td className="py-3 text-right font-mono font-bold text-foreground">
                          {item.formatted_total}
                        </td>
                      </tr>
                    ))
                  ) : (
                    <tr>
                      <td colSpan={5} className="py-6 text-center text-muted-foreground">
                        Tidak ada rincian item tagihan.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>

          {/* Phase 8 Boundary Notice & Offline Procedure */}
          <div className="rounded-xl border border-blue-500/20 bg-blue-500/[0.05] p-5 space-y-3">
            <div className="flex items-center gap-2.5">
              <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-500/10 text-blue-600">
                <Info className="size-4" />
              </div>
              <div>
                <h3 className="text-sm font-semibold text-blue-900 dark:text-blue-200">
                  Panduan Pembayaran — Fase 7 & 8
                </h3>
                <p className="text-xs text-blue-700/80 dark:text-blue-300/80">
                  Status Integrasi Modul Keuangan & Pembayaran Kampus
                </p>
              </div>
            </div>

            <p className="text-xs leading-relaxed text-foreground/80">
              Sistem saat ini berada pada <strong>Fase 7 (Billing & Invoicing)</strong>. Seluruh data tagihan, itemisasi, dan histori pembayaran telah terdata secara terpusat pada server akademik.
            </p>
            <p className="text-xs leading-relaxed text-foreground/80">
              Integrasi langsung <em>Payment Gateway</em> (Virtual Account otomatis, QRIS dinamis, dan kartu debit/kredit) akan aktif pada <strong>Fase 8</strong>. Untuk melakukan pelunasan tagihan ini:
            </p>
            <ul className="list-disc pl-5 text-xs text-foreground/80 space-y-1">
              <li>Tunjukkan nomor faktur <strong>{invoice.invoice_number}</strong> ke loket Bagian Keuangan Kampus.</li>
              <li>Lakukan pembayaran melalui teller bank mitra atau kasir keuangan kampus.</li>
              <li>Petugas keuangan akan memverifikasi dan memperbarui status faktur ini menjadi <strong>Lunas</strong>.</li>
            </ul>
          </div>
        </div>

        {/* Right 1 Col: Financial Summary Card */}
        <div className="space-y-4">
          <div className="rounded-xl border bg-card p-5 shadow-sm space-y-4">
            <h2 className="text-base font-semibold text-foreground border-b pb-3">
              Ringkasan Pembayaran
            </h2>

            <div className="space-y-2.5 text-xs">
              <div className="flex justify-between text-muted-foreground">
                <span>Subtotal Item:</span>
                <span className="font-mono text-foreground font-medium">
                  {invoice.formatted_subtotal}
                </span>
              </div>

              {invoice.discount > 0 && (
                <div className="flex justify-between text-emerald-600">
                  <span>Potongan / Beasiswa:</span>
                  <span className="font-mono font-medium">
                    - {invoice.formatted_discount}
                  </span>
                </div>
              )}

              <div className="border-t pt-2 flex justify-between font-semibold text-foreground">
                <span className="text-sm">Total Tagihan:</span>
                <span className="text-base font-bold font-mono text-primary">
                  {invoice.formatted_total}
                </span>
              </div>

              <div className="flex justify-between text-muted-foreground pt-1">
                <span>Telah Terbayar:</span>
                <span className="font-mono text-foreground font-medium">
                  {invoice.formatted_paid_total}
                </span>
              </div>

              <div className="rounded-lg bg-muted/40 p-3 border space-y-1">
                <div className="flex justify-between text-xs font-semibold">
                  <span className="text-muted-foreground">Sisa Kewajiban:</span>
                  <span className={cn("font-mono text-sm font-bold", invoice.remaining_balance > 0 ? "text-amber-600" : "text-emerald-600")}>
                    {invoice.formatted_remaining_balance}
                  </span>
                </div>
                {invoice.remaining_balance === 0 ? (
                  <p className="text-[11px] text-emerald-600 flex items-center gap-1">
                    <CheckCircle2 className="size-3" />
                    <span>Seluruh kewajiban telah lunas.</span>
                  </p>
                ) : (
                  <p className="text-[11px] text-amber-600 flex items-center gap-1">
                    <AlertCircle className="size-3" />
                    <span>Wajib dilunasi sebelum due date.</span>
                  </p>
                )}
              </div>
            </div>

            {/* Lifecycle progress */}
            <div className="border-t pt-4 space-y-2">
              <span className="text-xs font-semibold text-muted-foreground">
                Status Alur Pembayaran
              </span>
              <div className="space-y-2 text-xs">
                <div className="flex items-center gap-2 text-foreground">
                  <CheckCircle2 className="size-4 text-emerald-500 shrink-0" />
                  <span>Faktur Diterbitkan & Terverifikasi</span>
                </div>
                <div className="flex items-center gap-2">
                  {isSettled ? (
                    <CheckCircle2 className="size-4 text-emerald-500 shrink-0" />
                  ) : isOverdue ? (
                    <AlertCircle className="size-4 text-rose-500 shrink-0" />
                  ) : (
                    <Clock className="size-4 text-amber-500 shrink-0" />
                  )}
                  <span className={cn(isSettled ? "text-foreground" : isOverdue ? "text-rose-600 font-medium" : "text-muted-foreground")}>
                    {isSettled
                      ? "Pembayaran Terverifikasi (Lunas)"
                      : isOverdue
                      ? "Melewati Batas Waktu Jatuh Tempo"
                      : "Menunggu Pelunasan"}
                  </span>
                </div>
              </div>
            </div>

            {/* CTA */}
            {invoice.is_payable && (
              <div className="pt-2 space-y-2">
                {paymentError && (
                  <div className="flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 dark:bg-rose-900/20 dark:border-rose-700 px-3 py-2">
                    <AlertCircle className="size-3.5 mt-0.5 shrink-0 text-rose-500" />
                    <p className="text-[11px] text-rose-600 dark:text-rose-400 leading-snug">{paymentError}</p>
                  </div>
                )}
                <Button
                  id="btn-pay-invoice"
                  className="w-full text-xs font-semibold"
                  disabled={isPaying}
                  onClick={handlePayNow}
                >
                  {isPaying ? (
                    <>
                      <Loader2 className="size-3.5 mr-1.5 animate-spin" />
                      <span>Menginisiasi Sesi Pembayaran...</span>
                    </>
                  ) : (
                    <>
                      <CreditCard className="size-3.5 mr-1.5" />
                      <span>Bayar Tagihan Ini via Gateway</span>
                    </>
                  )}
                </Button>
                <p className="text-[10px] text-center text-muted-foreground">
                  Anda akan diarahkan ke halaman checkout gateway yang aman.
                </p>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
