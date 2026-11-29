"use client";

import React from "react";
import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import {
  GraduationCap,
  Calendar,
  CreditCard,
  BookOpen,
  FileText,
  Clock,
  ArrowRight,
  Sparkles,
} from "lucide-react";
import { getDashboardSummary } from "@/lib/api/student";
import { useAuth } from "@/lib/auth/session";
import { extractRoleSlugs, getPrimaryRole } from "@/lib/auth/roles";
import {
  AdminDashboardView,
  FinanceDashboardView,
  LecturerDashboardView,
} from "@/components/dashboard/RoleDashboards";
import { PageHeader } from "@/components/common/PageHeader";
import { StatCard } from "@/components/common/StatCard";
import { StatusBadge } from "@/components/common/StatusBadge";
import { ScheduleCard } from "@/components/schedule/ScheduleCard";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

function getGreeting(): string {
  const hour = new Date().getHours();
  if (hour < 11) return "Selamat Pagi";
  if (hour < 15) return "Selamat Siang";
  if (hour < 18) return "Selamat Sore";
  return "Selamat Malam";
}

export default function DashboardPage() {
  const { user } = useAuth();
  const primaryRole = getPrimaryRole(extractRoleSlugs(user));

  if (user && primaryRole === "superadmin") {
    return <AdminDashboardView user={user} />;
  }

  if (user && primaryRole === "finance") {
    return <FinanceDashboardView user={user} />;
  }

  if (user && primaryRole === "lecturer") {
    return <LecturerDashboardView user={user} />;
  }

  return <StudentDashboardView />;
}

function StudentDashboardView() {
  const {
    data: summary,
    isLoading,
    isError,
    refetch,
  } = useQuery({
    queryKey: ["dashboard-summary"],
    queryFn: getDashboardSummary,
    staleTime: 60_000,
  });

  if (isLoading) {
    return (
      <div className="space-y-8">
        <div className="space-y-2">
          <div className="h-8 w-64 animate-pulse rounded-md bg-muted" />
          <div className="h-4 w-96 animate-pulse rounded-md bg-muted" />
        </div>
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <CardSkeleton />
          <CardSkeleton />
          <CardSkeleton />
          <CardSkeleton />
        </div>
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
          <div className="lg:col-span-2">
            <CardSkeleton />
          </div>
          <div>
            <CardSkeleton />
          </div>
        </div>
      </div>
    );
  }

  if (isError || !summary) {
    return (
      <ErrorState
        title="Gagal Memuat Dashboard"
        description="Terjadi kendala saat mengambil data ringkasan akademik. Silakan coba lagi."
        onRetry={() => refetch()}
      />
    );
  }

  const { student, academic_period, kpi, next_schedule, krs, billing } = summary;
  const greeting = getGreeting();

  return (
    <div className="space-y-8">
      {/* Header with Greeting & Academic Status */}
      <PageHeader
        title={`${greeting}, ${student.full_name}`}
        description={`${student.nim} • Program Studi ${student.program.name} (${student.program.degree})`}
        badge={
          <StatusBadge
            status={student.academic_status}
            label={kpi.academic_status.label}
          />
        }
      />

      {/* Active Academic Period Banner */}
      {academic_period && (
        <div className="flex flex-col gap-3 rounded-xl border bg-muted/30 p-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-center gap-3">
            <div className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <Calendar className="size-4.5" />
            </div>
            <div>
              <p className="text-xs font-medium text-muted-foreground">
                Periode Akademik Aktif
              </p>
              <p className="text-sm font-semibold text-foreground">
                {academic_period.name} ({academic_period.code})
              </p>
            </div>
          </div>
          <Link href="/schedule">
            <Button variant="outline" size="sm" className="gap-1.5 text-xs">
              <span>Lihat Jadwal Semester</span>
              <ArrowRight className="size-3.5" />
            </Button>
          </Link>
        </div>
      )}

      {/* KPI Cards Grid */}
      <section aria-label="Statistik Akademik">
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {/* Semester */}
          <StatCard
            title="Semester Berjalan"
            value={student.current_semester}
            icon={GraduationCap}
            subtitle={`Angkatan ${student.entry_year}`}
            isAvailable={kpi.semester.is_available}
          />

          {/* Status Akademik */}
          <StatCard
            title="Status Akademik"
            value={kpi.academic_status.label}
            icon={Sparkles}
            subtitle={`Terdaftar di ${student.program.faculty_name ?? "Fakultas"}`}
            isAvailable={kpi.academic_status.is_available}
          />

          {/* IPK & SKS */}
          <StatCard
            title="Indeks Prestasi Kumulatif (IPK)"
            value={kpi.gpa.value}
            icon={BookOpen}
            subtitle={kpi.total_credits.is_available ? `Total ${kpi.total_credits.label} diselesaikan` : undefined}
            isAvailable={kpi.gpa.is_available}
            note={kpi.gpa.note}
          />

          {/* Tagihan Aktif - Unavailable in Phase 4 */}
          <StatCard
            title="Tagihan Semester"
            value={kpi.active_billing.value}
            icon={CreditCard}
            isAvailable={kpi.active_billing.is_available}
            note={kpi.active_billing.note}
          />
        </div>
      </section>

      {/* Main Content Grid: Upcoming Schedule + Module Placeholders */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Left 2 cols: Next Upcoming Class */}
        <section
          className="space-y-4 lg:col-span-2"
          aria-label="Jadwal Perkuliahan Terdekat"
        >
          <div className="flex items-center justify-between">
            <div className="space-y-0.5">
              <h2 className="text-lg font-semibold tracking-tight text-foreground">
                Jadwal Perkuliahan Terdekat
              </h2>
              <p className="text-xs text-muted-foreground">
                Sesi kelas yang akan datang pada periode berjalan
              </p>
            </div>
            <Link
              href="/schedule"
              className="text-xs font-medium text-primary hover:underline"
            >
              Semua Jadwal →
            </Link>
          </div>

          {next_schedule ? (
            <div className="relative overflow-hidden rounded-xl border border-primary/20 bg-gradient-to-br from-card to-primary/5 p-5 shadow-sm">
              <div className="flex items-center gap-2 text-xs font-semibold text-primary">
                <Clock className="size-4" />
                <span>Hari {next_schedule.day_name} Terdekat</span>
              </div>
              <div className="mt-3">
                <ScheduleCard schedule={next_schedule} />
              </div>
            </div>
          ) : (
            <div className="flex flex-col items-center justify-center rounded-xl border border-dashed p-8 text-center">
              <Clock className="size-8 text-muted-foreground/50" />
              <p className="mt-2 text-sm font-medium text-foreground">
                Tidak ada jadwal perkuliahan terdekat
              </p>
              <p className="mt-1 text-xs text-muted-foreground">
                Jadwal sesi kelas untuk periode ini belum tersedia atau sudah berakhir.
              </p>
            </div>
          )}
        </section>

        {/* Right 1 col: Safe Modular Future Placeholders */}
        <section
          className="space-y-4"
          aria-label="Informasi Modul Akademik"
        >
          <div className="space-y-0.5">
            <h2 className="text-lg font-semibold tracking-tight text-foreground">
              Layanan Akademik
            </h2>
            <p className="text-xs text-muted-foreground">
              Status modul dan fitur akademik
            </p>
          </div>

          <div className="space-y-3">
            {/* KRS Live Status */}
            <div className="rounded-xl border bg-card p-4 transition-all hover:border-primary/40">
              <div className="flex items-start justify-between gap-2">
                <div className="flex items-center gap-2.5">
                  <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <BookOpen className="size-4" />
                  </div>
                  <div>
                    <h3 className="text-sm font-semibold text-foreground">
                      Kartu Rencana Studi (KRS)
                    </h3>
                    <p className="text-xs text-muted-foreground">
                      Rencana & pengambilan mata kuliah
                    </p>
                  </div>
                </div>
                <span
                  className={cn(
                    "rounded px-2 py-0.5 text-[10px] font-medium",
                    krs?.status === "approved" && "border border-emerald-500/20 bg-emerald-500/10 text-emerald-600",
                    krs?.status === "submitted" && "border border-blue-500/20 bg-blue-500/10 text-blue-600",
                    krs?.status === "rejected" && "border border-rose-500/20 bg-rose-500/10 text-rose-600",
                    krs?.status === "draft" && "border border-amber-500/20 bg-amber-500/10 text-amber-600",
                    !["approved", "submitted", "rejected", "draft"].includes(krs?.status ?? "") && "bg-muted text-muted-foreground"
                  )}
                >
                  {krs?.label ?? "Belum Tersedia"}
                </span>
              </div>
              <div className="mt-3 flex items-center justify-between gap-2 border-t pt-3">
                <span className="text-xs text-muted-foreground">
                  {krs?.status === "approved"
                    ? "KRS periode ini telah disetujui DPA."
                    : krs?.status === "submitted"
                    ? "Menunggu peninjauan oleh DPA."
                    : krs?.status === "rejected"
                    ? "Silakan perbaiki pemilihan kelas Anda."
                    : krs?.status === "draft"
                    ? "Draft KRS belum diajukan ke DPA."
                    : "KRS periode ini belum diisi."}
                </span>
                <Link
                  href="/krs"
                  className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                  <span>Buka KRS</span>
                  <ArrowRight className="size-3" />
                </Link>
              </div>
            </div>

            {/* Billing Live Status */}
            <div className="rounded-xl border bg-card p-4 transition-all hover:border-primary/40">
              <div className="flex items-start justify-between gap-2">
                <div className="flex items-center gap-2.5">
                  <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <CreditCard className="size-4" />
                  </div>
                  <div>
                    <h3 className="text-sm font-semibold text-foreground">
                      Tagihan & Pembayaran
                    </h3>
                    <p className="text-xs text-muted-foreground">
                      Informasi UKT dan pembayaran
                    </p>
                  </div>
                </div>
                <span
                  className={cn(
                    "rounded px-2 py-0.5 text-[10px] font-medium",
                    billing?.status === "paid" && "border border-emerald-500/20 bg-emerald-500/10 text-emerald-600",
                    billing?.status === "issued" && "border border-amber-500/20 bg-amber-500/10 text-amber-600",
                    billing?.status === "overdue" && "border border-rose-500/20 bg-rose-500/10 text-rose-600",
                    billing?.status === "partially_paid" && "border border-blue-500/20 bg-blue-500/10 text-blue-600",
                    !["paid", "issued", "overdue", "partially_paid"].includes(billing?.status ?? "") && "bg-muted text-muted-foreground"
                  )}
                >
                  {billing?.status === "paid"
                    ? "Lunas"
                    : billing?.status === "issued"
                    ? "Belum Dibayar"
                    : billing?.status === "overdue"
                    ? "Jatuh Tempo"
                    : billing?.status === "partially_paid"
                    ? "Sebagian"
                    : "Belum Ada Tagihan"}
                </span>
              </div>
              <div className="mt-3 flex items-center justify-between gap-2 border-t pt-3">
                <span className="text-xs text-muted-foreground truncate">
                  {billing?.status === "paid"
                    ? "Semua kewajiban tagihan telah lunas."
                    : billing?.status === "overdue"
                    ? "Terdapat tagihan melewati batas tempo."
                    : billing?.is_available && kpi.active_billing.value
                    ? `Kewajiban: ${kpi.active_billing.value}`
                    : "Belum ada tagihan aktif."}
                </span>
                <Link
                  href="/billing"
                  className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline shrink-0"
                >
                  <span>Buka Tagihan</span>
                  <ArrowRight className="size-3" />
                </Link>
              </div>
            </div>

            {/* Documents Card */}
            <div className="rounded-xl border bg-card p-4 transition-all hover:border-primary/40">
              <div className="flex items-start justify-between gap-2">
                <div className="flex items-center gap-2.5">
                  <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <FileText className="size-4" />
                  </div>
                  <div>
                    <h3 className="text-sm font-semibold text-foreground">
                      Dokumen Akademik
                    </h3>
                    <p className="text-xs text-muted-foreground">
                      KHS, transkrip, surat keterangan
                    </p>
                  </div>
                </div>
                <span className="rounded border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-medium text-emerald-600">
                  Tersedia
                </span>
              </div>
              <div className="mt-3 flex items-center justify-between gap-2 border-t pt-3">
                <span className="text-xs text-muted-foreground">
                  Unduh berkas akademik & bukti pembayaran resmi.
                </span>
                <Link
                  href="/documents"
                  className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline shrink-0"
                >
                  <span>Buka Dokumen</span>
                  <ArrowRight className="size-3" />
                </Link>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  );
}
