"use client";

import React from "react";
import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import {
  BookOpen,
  ClipboardCheck,
  CreditCard,
  GraduationCap,
  HardDrive,
  Receipt,
  Upload,
  Users,
  ArrowRight,
  BarChart2,
} from "lucide-react";
import {
  getAdminInvoiceSummary,
  getAdminKrsList,
  getLecturerClasses,
  getMasterCounts,
  getStorageHealth,
} from "@/lib/api/admin";
import { PageHeader } from "@/components/common/PageHeader";
import { StatCard } from "@/components/common/StatCard";
import { StatusBadge } from "@/components/common/StatusBadge";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import type { UserResource } from "@/types/api";

function formatIdrMajor(amount: number): string {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(amount);
}

export function AdminDashboardView({ user }: { user: UserResource }) {
  const krsQuery = useQuery({
    queryKey: ["admin-dashboard-krs"],
    queryFn: () => getAdminKrsList({ status: "submitted", per_page: 5 }),
    staleTime: 30_000,
  });

  const invoicesQuery = useQuery({
    queryKey: ["admin-dashboard-invoices-summary"],
    queryFn: getAdminInvoiceSummary,
    staleTime: 30_000,
  });

  const masterQuery = useQuery({
    queryKey: ["admin-dashboard-master"],
    queryFn: getMasterCounts,
    staleTime: 60_000,
  });

  const storageQuery = useQuery({
    queryKey: ["admin-dashboard-storage"],
    queryFn: getStorageHealth,
    staleTime: 60_000,
    retry: false,
  });

  if (krsQuery.isLoading || invoicesQuery.isLoading || masterQuery.isLoading) {
    return (
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <CardSkeleton />
        <CardSkeleton />
        <CardSkeleton />
        <CardSkeleton />
      </div>
    );
  }

  if (krsQuery.isError && invoicesQuery.isError && masterQuery.isError) {
    return (
      <ErrorState
        title="Gagal Memuat Dashboard Admin"
        description="Terjadi kendala saat mengambil ringkasan administrasi."
        onRetry={() => {
          void krsQuery.refetch();
          void invoicesQuery.refetch();
          void masterQuery.refetch();
        }}
      />
    );
  }

  const submittedKrsTotal = krsQuery.data?.total ?? 0;
  const recentKrs = krsQuery.data?.items ?? [];
  const invoicesTotal = invoicesQuery.data?.total_invoices ?? 0;
  const master = masterQuery.data;

  return (
    <div className="space-y-8">
      <PageHeader
        title={`Dashboard Super Admin — ${user.name}`}
        description="Kendali penuh pengguna, master data akademik, peninjauan KRS, nilai, tagihan, dan dokumen."
        badge={<StatusBadge status="active" label="Role: Super Admin" />}
      />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard
          title="KRS Menunggu Review"
          value={submittedKrsTotal}
          icon={ClipboardCheck}
          subtitle="Status submitted"
          isAvailable
        />
        <StatCard
          title="Total Tagihan"
          value={invoicesTotal}
          icon={Receipt}
          subtitle="Dari endpoint /admin/invoices"
          isAvailable
        />
        <StatCard
          title="Mata Kuliah & Kelas"
          value={master ? `${master.coursesCount} / ${master.classesCount}` : "-"}
          icon={BookOpen}
          subtitle={`${master?.lecturersCount ?? 0} dosen • ${master?.periodsCount ?? 0} periode`}
          isAvailable={Boolean(master)}
        />
        <StatCard
          title="Kesehatan Storage"
          value={storageQuery.data ? storageQuery.data.status.toUpperCase() : "Cek Gagal"}
          icon={HardDrive}
          subtitle={
            storageQuery.data
              ? `${storageQuery.data.driver} (${storageQuery.data.latency_ms} ms)`
              : "Endpoint /health/storage"
          }
          isAvailable={Boolean(storageQuery.data)}
        />
      </div>

      {/* Quick actions */}
      <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
        <Link href="/admin/krs" className="rounded-xl border bg-card p-4 hover:bg-muted/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-sm font-semibold">Peninjauan KRS</span>
            <ArrowRight className="size-4 text-muted-foreground" />
          </div>
          <p className="mt-1 text-xs text-muted-foreground">Setujui atau tolak pengajuan KRS mahasiswa.</p>
        </Link>
        <Link href="/lecturer/classes" className="rounded-xl border bg-card p-4 hover:bg-muted/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-sm font-semibold">Kelas & Nilai</span>
            <ArrowRight className="size-4 text-muted-foreground" />
          </div>
          <p className="mt-1 text-xs text-muted-foreground">Lihat kelas perkuliahan dan kelola nilai.</p>
        </Link>
        <Link href="/admin/invoices" className="rounded-xl border bg-card p-4 hover:bg-muted/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-sm font-semibold">Manajemen Tagihan</span>
            <ArrowRight className="size-4 text-muted-foreground" />
          </div>
          <p className="mt-1 text-xs text-muted-foreground">Pantau dan kelola invoice mahasiswa.</p>
        </Link>
        <Link href="/admin/documents" className="rounded-xl border bg-card p-4 hover:bg-muted/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-sm font-semibold">Upload Dokumen</span>
            <ArrowRight className="size-4 text-muted-foreground" />
          </div>
          <p className="mt-1 text-xs text-muted-foreground">Unggah KHS, transkrip, surat, atau bukti bayar.</p>
        </Link>
      </div>

      {/* Recent submitted KRS */}
      <div className="rounded-xl border bg-card p-5 space-y-4">
        <div className="flex items-center justify-between">
          <h2 className="text-base font-semibold">Pengajuan KRS Terbaru</h2>
          <Link href="/admin/krs">
            <Button variant="outline" size="sm" className="text-xs">
              Lihat Semua
            </Button>
          </Link>
        </div>
        {recentKrs.length === 0 ? (
          <p className="text-sm text-muted-foreground">Tidak ada pengajuan KRS berstatus submitted saat ini.</p>
        ) : (
          <div className="divide-y">
            {recentKrs.map((item) => (
              <div key={item.id} className="flex items-center justify-between py-2.5 text-sm">
                <div>
                  <p className="font-medium">{item.student?.full_name ?? "Mahasiswa"}</p>
                  <p className="text-xs text-muted-foreground">
                    {item.student?.nim ?? "-"} • {item.total_credits} SKS
                  </p>
                </div>
                <StatusBadge status={item.status} />
              </div>
            ))}
          </div>
        )}
      </div>

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <Link href="/admin/users" className="rounded-xl border bg-card p-4 hover:bg-muted/40 transition-colors">
          <p className="text-sm font-semibold">Manajemen Pengguna</p>
          <p className="mt-1 text-xs text-muted-foreground">Kelola akun mahasiswa, dosen, dan staf keuangan.</p>
        </Link>
        <Link href="/admin/master" className="rounded-xl border bg-card p-4 hover:bg-muted/40 transition-colors">
          <p className="text-sm font-semibold">Master Data Akademik</p>
          <p className="mt-1 text-xs text-muted-foreground">Kelola fakultas, prodi, periode, mata kuliah, kelas, dan jadwal.</p>
        </Link>
        <Link href="/admin/grades" className="rounded-xl border bg-card p-4 hover:bg-muted/40 transition-colors">
          <p className="text-sm font-semibold">Manajemen & Override Nilai</p>
          <p className="mt-1 text-xs text-muted-foreground">Tinjau dan revisi nilai resmi mahasiswa.</p>
        </Link>
      </div>
    </div>
  );
}

export function FinanceDashboardView({ user }: { user: UserResource }) {
  const summaryQuery = useQuery({
    queryKey: ["finance-dashboard-invoice-summary"],
    queryFn: getAdminInvoiceSummary,
    staleTime: 30_000,
  });

  if (summaryQuery.isLoading) {
    return (
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <CardSkeleton />
        <CardSkeleton />
        <CardSkeleton />
      </div>
    );
  }

  if (summaryQuery.isError || !summaryQuery.data) {
    return (
      <ErrorState
        title="Gagal Memuat Dashboard Keuangan"
        description="Tidak dapat memuat ringkasan tagihan dari /api/v1/admin/invoices/summary."
        onRetry={() => summaryQuery.refetch()}
      />
    );
  }

  const summary = summaryQuery.data;

  return (
    <div className="space-y-8">
      <PageHeader
        title={`Dashboard Keuangan — ${user.name}`}
        description="Pengelolaan tagihan mahasiswa, status pembayaran, dan unggah bukti pembayaran."
        badge={<StatusBadge status="active" label="Role: Finance" />}
      />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <StatCard
          title="Tagihan Belum Lunas"
          value={summary.unpaid_count}
          icon={CreditCard}
          subtitle={`${summary.overdue_count} jatuh tempo • Sisa ${formatIdrMajor(summary.total_remaining_balance)}`}
          isAvailable
        />
        <StatCard
          title="Tagihan Lunas"
          value={summary.paid_count}
          icon={Receipt}
          subtitle={`Dari total ${summary.total_invoices} invoice`}
          isAvailable
        />
        <StatCard
          title="Total Pembayaran Masuk"
          value={formatIdrMajor(summary.total_paid_amount)}
          icon={Users}
          subtitle={`Total tagihan ${formatIdrMajor(summary.total_billed_amount)}`}
          isAvailable
        />
      </div>

      <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
        <Link href="/admin/invoices" className="rounded-xl border bg-card p-5 hover:bg-muted/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-sm font-semibold">Kelola Tagihan Mahasiswa</span>
            <ArrowRight className="size-4 text-muted-foreground" />
          </div>
          <p className="mt-1 text-xs text-muted-foreground">
            Lihat daftar tagihan, filter status, dan kelola pembatalan tagihan.
          </p>
        </Link>
        <Link href="/admin/documents" className="rounded-xl border bg-card p-5 hover:bg-muted/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-sm font-semibold">Upload Bukti Pembayaran</span>
            <Upload className="size-4 text-muted-foreground" />
          </div>
          <p className="mt-1 text-xs text-muted-foreground">
            Unggah dokumen kategori payment_proof untuk mahasiswa.
          </p>
        </Link>
      </div>
    </div>
  );
}

export function LecturerDashboardView({ user }: { user: UserResource }) {
  const classesQuery = useQuery({
    queryKey: ["lecturer-dashboard-classes"],
    queryFn: () => getLecturerClasses(),
    staleTime: 30_000,
  });

  if (classesQuery.isLoading) {
    return (
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <CardSkeleton />
        <CardSkeleton />
        <CardSkeleton />
      </div>
    );
  }

  if (classesQuery.isError) {
    return (
      <ErrorState
        title="Gagal Memuat Dashboard Dosen"
        description="Tidak dapat memuat daftar kelas dari /api/v1/lecturer/classes."
        onRetry={() => classesQuery.refetch()}
      />
    );
  }

  const classes = classesQuery.data ?? [];
  const totalStudents = classes.reduce((sum, c) => sum + (c.enrolled_count ?? 0), 0);
  const totalPublished = classes.reduce((sum, c) => sum + (c.published_count ?? 0), 0);

  return (
    <div className="space-y-8">
      <PageHeader
        title={`Dashboard Dosen — ${user.name}`}
        description="Ringkasan kelas yang diampu dan status pengisian nilai mahasiswa."
        badge={<StatusBadge status="active" label="Role: Lecturer" />}
      />

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <StatCard
          title="Kelas Diampu"
          value={classes.length}
          icon={GraduationCap}
          subtitle="Periode aktif & historis"
          isAvailable
        />
        <StatCard
          title="Total Mahasiswa Terdaftar"
          value={totalStudents}
          icon={Users}
          subtitle="KRS disetujui"
          isAvailable
        />
        <StatCard
          title="Nilai Dipublikasikan"
          value={totalPublished}
          icon={BarChart2}
          subtitle="Seluruh kelas diampu"
          isAvailable
        />
      </div>

      <div className="rounded-xl border bg-card p-5 space-y-4">
        <div className="flex items-center justify-between">
          <h2 className="text-base font-semibold">Kelas Perkuliahan Anda</h2>
          <Link href="/lecturer/classes">
            <Button size="sm" className="text-xs gap-1.5">
              <span>Kelola Kelas & Nilai</span>
              <ArrowRight className="size-3.5" />
            </Button>
          </Link>
        </div>
        {classes.length === 0 ? (
          <p className="text-sm text-muted-foreground">Belum ada kelas perkuliahan yang ditugaskan.</p>
        ) : (
          <div className="divide-y">
            {classes.slice(0, 6).map((cls) => (
              <div key={cls.id} className="flex items-center justify-between py-2.5 text-sm">
                <div>
                  <p className="font-medium">
                    {cls.course?.code} — {cls.course?.name} ({cls.class_code})
                  </p>
                  <p className="text-xs text-muted-foreground">
                    {cls.enrolled_count} mahasiswa • {cls.published_count} nilai dipublikasikan
                  </p>
                </div>
                <Link href="/lecturer/classes">
                  <Button variant="outline" size="sm" className="text-xs">
                    Input Nilai
                  </Button>
                </Link>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
